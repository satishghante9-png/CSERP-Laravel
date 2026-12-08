<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Software Updates tab (v1.0.2).
 *
 * Checks an uploaded SAISCOM update package (or the update kit that contains it) the same way the
 * Windows updater does: safe zip paths, RSA/SHA-256 signature of manifest.json by a trusted SAISCOM key,
 * the SHA-256 of every file, version rules, no database migration, and whether the installed program
 * files are exactly the version the package expects. It never installs anything: the browser only
 * records the approval (Q1), and a Windows Administrator runs the update kit, which reads that approval.
 *
 * Records are kept in files under storage/app/updates (no database change):
 *   web-approvals.json   uploaded packages and their approval status
 *   inbox/               verified packages
 */
class UpdatePackageService
{
    public const FORMAT = 'campussetu-update/1';

    /** Paths an update package may never touch (same list as the updater). */
    public const DENIED = ['.env', 'storage/', 'vendor/', 'bootstrap/cache/', 'bootstrap/installed-paths.php', 'public/uploads/', 'database/', 'node_modules/', '.git/'];

    public function dir(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'updates');
    }

    public function approvalsFile(): string
    {
        return $this->dir().DIRECTORY_SEPARATOR.'web-approvals.json';
    }

    /** Where the Windows updater writes its history: ProgramData for Setup.exe installations, storage for the XAMPP package. */
    public function historyFile(): string
    {
        if ($this->isServiceInstallation()) {
            return rtrim((string) (getenv('ProgramData') ?: 'C:\\ProgramData'), '\\/').'\\CampusSetuERP\\Updates\\update-history.jsonl';
        }

        return $this->dir().DIRECTORY_SEPARATOR.'update-history.jsonl';
    }

    public function isServiceInstallation(): bool
    {
        return is_file(base_path('bootstrap/installed-paths.php'));
    }

    // ------------------------------------------------------------------ checking a package

    /**
     * Full check of an uploaded file. Returns ['ok' => bool, 'errors' => [...], 'warnings' => [...], ...details].
     * $packagePath receives the path of the verified inner package (a kit is unpacked to a temporary file).
     */
    public function inspect(string $uploadPath, ?string &$packagePath = null): array
    {
        $r = ['ok' => false, 'errors' => [], 'warnings' => [], 'files' => [], 'version' => null, 'from_versions' => [],
            'release_date' => null, 'channel' => null, 'key_id' => null, 'package_sha256' => null, 'manifest_sha256' => null,
            'current_version' => (string) config('campussetu.version')];
        $packagePath = null;
        try {
            $packagePath = $this->locatePackage($uploadPath);
            $r['package_sha256'] = hash_file('sha256', $packagePath);
            $this->checkPackage($packagePath, $r);
        } catch (RuntimeException $e) {
            $r['errors'][] = $e->getMessage();
        }
        $r['ok'] = $r['errors'] === [];

        return $r;
    }

    /** Accepts the package itself, or the update kit zip that contains exactly one CampusSetuERP-Update-v*.zip. */
    protected function locatePackage(string $path): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('The file is not a readable ZIP file (damaged or incomplete download).');
        }
        try {
            if ($zip->locateName('manifest.json') !== false) {
                return $path;
            }
            $inner = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                if (preg_match('#^(?:[^/]+/)?CampusSetuERP-Update-v\d{1,3}\.\d{1,3}\.\d{1,3}\.zip$#', $name)) {
                    $inner[] = $name;
                }
            }
            if (count($inner) !== 1) {
                throw new RuntimeException('This is not a CampusSetuERP update package or update kit.');
            }
            $stat = $zip->statName($inner[0]);
            if (! $stat || $stat['size'] > $this->maxBytes()) {
                throw new RuntimeException('The update package inside the kit is too large.');
            }
            $tmp = $this->tempFile();
            $in = $zip->getStream($inner[0]);
            $out = fopen($tmp, 'wb');
            if (! $in || ! $out) {
                throw new RuntimeException('The update package inside the kit cannot be read.');
            }
            stream_copy_to_stream($in, $out);
            fclose($in);
            fclose($out);

            return $tmp;
        } finally {
            $zip->close();
        }
    }

    protected function checkPackage(string $path, array &$r): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('The update package is not a readable ZIP file.');
        }
        try {
            // 1. safe and expected entries only
            $entries = [];
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $st = $zip->statIndex($i);
                $name = (string) $st['name'];
                if ($name === '' || str_contains($name, '\\') || str_contains($name, ':') || str_starts_with($name, '/')
                    || in_array('..', explode('/', $name), true)) {
                    throw new RuntimeException('Unsafe path inside the package: '.$name);
                }
                if (str_ends_with($name, '/')) {
                    continue;
                }
                if (! in_array($name, ['manifest.json', 'manifest.sig'], true) && ! str_starts_with($name, 'files/')) {
                    throw new RuntimeException('Unexpected file inside the package: '.$name);
                }
                $total += (int) $st['size'];
                $entries[$name] = true;
            }
            if ($total > 500 * 1024 * 1024) {
                throw new RuntimeException('The package is too large.');
            }
            // 2. signature by a trusted SAISCOM key, over the exact manifest bytes
            $manifestBytes = $zip->getFromName('manifest.json');
            $sigText = $zip->getFromName('manifest.sig');
            if ($manifestBytes === false || $sigText === false) {
                throw new RuntimeException('The package has no signed manifest. It is not an official CampusSetuERP update.');
            }
            $m = json_decode($manifestBytes, true);
            if (! is_array($m)) {
                throw new RuntimeException('The package manifest is unreadable.');
            }
            $r['manifest_sha256'] = hash('sha256', $manifestBytes);
            $kid = (string) ($m['signing_key_id'] ?? '');
            $r['key_id'] = $kid;
            $keys = (array) config('campussetu_update_keys', []);
            if (! isset($keys[$kid])) {
                throw new RuntimeException("The package is signed with an unknown key ({$kid}). It is not an official CampusSetuERP update.");
            }
            $sig = base64_decode(trim($sigText), true);
            if ($sig === false || openssl_verify($manifestBytes, $sig, $keys[$kid], OPENSSL_ALGO_SHA256) !== 1) {
                throw new RuntimeException('INVALID SIGNATURE: the package was not signed by SAISCOM or has been changed.');
            }
            // 3. manifest rules
            if (($m['format'] ?? '') !== self::FORMAT || ($m['product'] ?? '') !== config('campussetu.product')) {
                throw new RuntimeException('The package is not a CampusSetuERP update of a supported format.');
            }
            // manifest format campussetu-update/1 (Build-UpdatePackage.ps1): one from_version, one to_version
            $r['version'] = (string) ($m['to_version'] ?? '');
            $r['from_versions'] = array_values(array_filter([(string) ($m['from_version'] ?? '')]));
            $r['release_date'] = (string) ($m['release_date'] ?? '');
            $r['channel'] = (string) ($m['channel'] ?? '');
            if (! preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}$/', $r['version'])) {
                throw new RuntimeException('The package version is invalid.');
            }
            if ($r['channel'] !== 'release') {
                if (! config('campussetu.updates.allow_test_packages')) {
                    throw new RuntimeException('This is a SAISCOM TEST package (not for customer use). It was refused.');
                }
                $r['warnings'][] = 'TEST package: accepted only because test packages are allowed on this installation.';
            } elseif (! str_starts_with($kid, 'REL-')) {
                throw new RuntimeException('A release package must be signed with a SAISCOM release key.');
            }
            if (! empty($m['requires_migration'])) {
                throw new RuntimeException('This package needs a database change. Such updates are not installed with the update kit; contact SAISCOM.');
            }
            // 4. version rules (downgrades only through SAISCOM with written authorisation, never from this page)
            $current = $r['current_version'];
            $cmp = version_compare($r['version'], $current);
            if ($cmp === 0) {
                throw new RuntimeException("Version {$current} is already installed.");
            }
            if ($cmp < 0) {
                throw new RuntimeException("This package ({$r['version']}) is older than the installed version {$current}. Downgrades are not done from this page.");
            }
            if (! in_array($current, $r['from_versions'], true)) {
                throw new RuntimeException("This package updates version ".implode(', ', $r['from_versions'])." only; this installation is {$current}.");
            }
            // 5. every file: allowed path, present, exact hash; then compare with the installed file
            $listed = [];
            $blocking = [];
            foreach ((array) ($m['files'] ?? []) as $f) {
                $p = (string) ($f['path'] ?? '');
                if ($p === '' || str_contains($p, '\\') || in_array('..', explode('/', $p), true) || str_starts_with($p, '/')) {
                    throw new RuntimeException('Unsafe file path in the manifest: '.$p);
                }
                foreach (self::DENIED as $d) {
                    if (str_starts_with(strtolower($p), $d)) {
                        throw new RuntimeException('The package tries to change a protected path: '.$p);
                    }
                }
                if (! in_array($f['action'] ?? '', ['replace', 'add'], true) || ! in_array($f['when'] ?? '', ['always', 'if-present'], true)) {
                    throw new RuntimeException('Unsupported file instruction in the manifest: '.$p);
                }
                $content = $zip->getFromName('files/'.$p);
                if ($content === false) {
                    throw new RuntimeException("The package is incomplete: {$p} is missing.");
                }
                if (! hash_equals((string) ($f['sha256'] ?? ''), hash('sha256', $content)) || strlen($content) !== (int) ($f['size'] ?? -1)) {
                    throw new RuntimeException("The package is corrupted or was modified: {$p} does not match the signed manifest.");
                }
                $listed['files/'.$p] = true;
                $installed = base_path(str_replace('/', DIRECTORY_SEPARATOR, $p));
                $have = is_file($installed) ? hash_file('sha256', $installed) : null;
                $bases = array_map('strval', (array) ($f['base_sha256'] ?? []));
                if ($have === null) {
                    $status = match (true) {
                        $f['when'] === 'if-present' => 'not used on this installation (skipped)',
                        $f['action'] === 'add' => 'new file',
                        default => 'MISSING on this installation',
                    };
                } elseif ($have === $f['sha256']) {
                    $status = 'already the new version';
                } elseif (in_array($have, $bases, true)) {
                    $status = $f['action'] === 'add' ? 'new file' : 'will be replaced';
                } else {
                    $status = 'CHANGED LOCALLY';
                }
                if (in_array($status, ['MISSING on this installation', 'CHANGED LOCALLY'], true)) {
                    $blocking[] = "{$p} ({$status})";
                }
                $r['files'][] = ['path' => $p, 'action' => $f['action'], 'status' => $status];
            }
            if ($r['files'] === []) {
                throw new RuntimeException('The package contains no files.');
            }
            foreach (array_keys($entries) as $name) {
                if (str_starts_with($name, 'files/') && ! isset($listed[$name])) {
                    throw new RuntimeException('The package contains a file that is not in the signed manifest: '.$name);
                }
            }
            if ($blocking !== []) {
                throw new RuntimeException('This installation is not CampusSetuERP '.$current.' as supplied, so the package cannot be applied safely. Differences: '.implode(', ', $blocking).'. Contact SAISCOM support.');
            }
        } finally {
            $zip->close();
        }
    }

    // ------------------------------------------------------------------ records

    /** All records, newest first. */
    public function records(): array
    {
        $data = $this->readJson();
        usort($data, fn ($a, $b) => strcmp((string) ($b['uploaded_at'] ?? ''), (string) ($a['uploaded_at'] ?? '')));

        return $data;
    }

    public function find(string $id): ?array
    {
        foreach ($this->readJson() as $rec) {
            if (($rec['id'] ?? null) === $id) {
                return $rec;
            }
        }

        return null;
    }

    /** Stores a verified package and records it as "awaiting approval". Older open records for the same version are replaced. */
    public function register(array $inspection, string $packagePath, User $by, string $originalName): array
    {
        $id = (string) Str::ulid();
        $dir = $this->dir().DIRECTORY_SEPARATOR.'inbox';
        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException('Cannot create the update folder.');
        }
        $stored = $dir.DIRECTORY_SEPARATOR.'CampusSetuERP-Update-v'.$inspection['version'].'-'.substr($inspection['package_sha256'], 0, 12).'.zip';
        if (! copy($packagePath, $stored) || hash_file('sha256', $stored) !== $inspection['package_sha256']) {
            throw new RuntimeException('The verified package could not be stored.');
        }
        $record = [
            'id' => $id, 'status' => 'awaiting-approval',
            'version' => $inspection['version'], 'from_version' => $inspection['current_version'],
            'release_date' => $inspection['release_date'], 'channel' => $inspection['channel'], 'key_id' => $inspection['key_id'],
            'package_sha256' => $inspection['package_sha256'], 'manifest_sha256' => $inspection['manifest_sha256'],
            'package_file' => basename($stored), 'uploaded_name' => mb_substr($originalName, 0, 120),
            'files' => $inspection['files'], 'warnings' => $inspection['warnings'],
            'uploaded_by' => ['user_id' => $by->id, 'name' => $by->name], 'uploaded_at' => now()->toIso8601String(),
        ];
        $this->mutate(function (array $data) use ($record) {
            foreach ($data as &$old) {
                if (($old['version'] ?? null) === $record['version'] && in_array($old['status'] ?? '', ['awaiting-approval', 'approved'], true)) {
                    $old['status'] = 'replaced';
                    $old['closed_at'] = now()->toIso8601String();
                }
            }
            $data[] = $record;

            return $data;
        });

        return $record;
    }

    /** Q1: the Trust Admin approves; only where no active Trust Admin exists may the Local Super Admin approve. */
    public function activeTrustAdminCount(): int
    {
        return User::query()->where('is_active', true)->whereHas('roles', fn ($q) => $q->where('slug', 'trust-admin'))->count();
    }

    public function approverRole(User $user): ?string
    {
        if (! $user->is_active) {
            return null;
        }
        if ($this->activeTrustAdminCount() > 0) {
            return $user->hasRole('trust-admin') ? 'trust-admin' : null;
        }

        return $user->isSuperAdmin() ? 'super-admin' : null;
    }

    /** Re-checks the stored package, then records the approval. */
    public function approve(string $id, User $user, string $reference): array
    {
        $role = $this->approverRole($user);
        if ($role === null) {
            throw new RuntimeException($this->activeTrustAdminCount() > 0
                ? 'This institution has a Trust Admin, so the Trust Admin must approve the update (Q1).'
                : 'Only the Local Super Admin can approve updates on this installation (there is no Trust Admin).');
        }
        $rec = $this->find($id);
        if (! $rec || $rec['status'] !== 'awaiting-approval') {
            throw new RuntimeException('This update is not waiting for approval.');
        }
        $stored = $this->dir().DIRECTORY_SEPARATOR.'inbox'.DIRECTORY_SEPARATOR.$rec['package_file'];
        if (! is_file($stored)) {
            throw new RuntimeException('The uploaded package is no longer on the server. Upload it again.');
        }
        $check = $this->inspect($stored);
        if (! $check['ok'] || $check['package_sha256'] !== $rec['package_sha256'] || $check['manifest_sha256'] !== $rec['manifest_sha256']) {
            throw new RuntimeException('The package failed its re-check and cannot be approved: '.implode(' ', $check['errors'] ?: ['the stored file changed.']));
        }
        $approval = [
            'user_id' => $user->id, 'name' => $user->name, 'login' => $user->email ?: $user->username, 'role' => $role,
            'approved_at' => now()->toIso8601String(), 'target_version' => $rec['version'], 'reference' => $reference,
        ];
        $this->mutate(function (array $data) use ($id, $approval) {
            foreach ($data as &$r) {
                if (($r['id'] ?? null) === $id && ($r['status'] ?? '') === 'awaiting-approval') {
                    $r['status'] = 'approved';
                    $r['approval'] = $approval;
                }
            }

            return $data;
        });

        return $this->find($id);
    }

    public function withdraw(string $id, User $user): array
    {
        $rec = $this->find($id);
        if (! $rec || ! in_array($rec['status'], ['awaiting-approval', 'approved'], true)) {
            throw new RuntimeException('This update cannot be withdrawn.');
        }
        $this->mutate(function (array $data) use ($id, $user) {
            foreach ($data as &$r) {
                if (($r['id'] ?? null) === $id) {
                    $r['status'] = 'withdrawn';
                    $r['closed_at'] = now()->toIso8601String();
                    $r['withdrawn_by'] = ['user_id' => $user->id, 'name' => $user->name];
                }
            }

            return $data;
        });

        return $this->find($id);
    }

    /** Update history written by the Windows updater (newest first). */
    public function history(int $limit = 50): array
    {
        $file = $this->historyFile();
        if (! is_file($file)) {
            return [];
        }
        $rows = [];
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
            $j = json_decode($line, true);
            if (is_array($j)) {
                $rows[] = $j;
            }
        }

        return array_slice(array_reverse($rows), 0, $limit);
    }

    public function maxBytes(): int
    {
        return (int) config('campussetu.updates.max_upload_mb', 50) * 1024 * 1024;
    }

    public function tempFile(): string
    {
        $dir = $this->dir().DIRECTORY_SEPARATOR.'tmp';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir.DIRECTORY_SEPARATOR.Str::random(24).'.zip';
    }

    protected function readJson(): array
    {
        $f = $this->approvalsFile();
        if (! is_file($f)) {
            return [];
        }
        $d = json_decode((string) file_get_contents($f), true);

        return is_array($d) ? $d : [];
    }

    /** Read-modify-write under an exclusive lock. */
    protected function mutate(callable $change): void
    {
        if (! is_dir($this->dir())) {
            mkdir($this->dir(), 0775, true);
        }
        $h = fopen($this->approvalsFile(), 'c+');
        if (! $h || ! flock($h, LOCK_EX)) {
            throw new RuntimeException('The update record file is busy. Try again.');
        }
        try {
            $raw = stream_get_contents($h);
            $data = json_decode((string) $raw, true);
            $data = $change(is_array($data) ? $data : []);
            ftruncate($h, 0);
            rewind($h);
            fwrite($h, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            fflush($h);
        } finally {
            flock($h, LOCK_UN);
            fclose($h);
        }
    }
}
