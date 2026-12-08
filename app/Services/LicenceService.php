<?php

namespace App\Services;

use App\Models\College;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Licence activation (D5 / P2 / P3).
 *
 * A licence key is issued and signed by SAISCOM. Format (whitespace is ignored, so a key wrapped by e-mail still works):
 *   CSELIC1.<base64url(JSON details)>.<base64url(ECDSA P-256 / SHA-256 signature of "CSELIC1.<payload>")>
 * The signature is checked with a SAISCOM PUBLIC key built into the program (config/campussetu_licence_keys.php);
 * no secret exists on the customer's computer. Nothing is sent anywhere: activation is fully offline (P3).
 *
 * The licence never locks or hides customer data (P2): in every state login, records, backup, restore and export
 * keep working. The state is only shown (banner + Licence page).
 *
 * Stored in files under storage/app/licence (no database change):
 *   licence.json         the active key, who activated it, history of earlier keys
 *   installation-id.txt  this installation's ID (SAISCOM can bind a key to it)
 */
class LicenceService
{
    public const PREFIX = 'CSELIC1';

    public function dir(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'licence');
    }

    protected function file(): string
    {
        return $this->dir().DIRECTORY_SEPARATOR.'licence.json';
    }

    public function installationId(): string
    {
        $f = $this->dir().DIRECTORY_SEPARATOR.'installation-id.txt';
        $id = is_file($f) ? trim((string) file_get_contents($f)) : '';
        if (! Str::isUuid($id)) {
            $id = (string) Str::uuid();
            $this->ensureDir();
            file_put_contents($f, $id, LOCK_EX);
        }

        return $id;
    }

    // ------------------------------------------------------------------ reading a key

    /** Removes spaces / line breaks that e-mail or copy-paste may add. */
    public function normalise(string $key): string
    {
        return preg_replace('/\s+/', '', $key) ?? '';
    }

    /**
     * Checks a key completely and returns its details. Throws RuntimeException with a plain-language reason.
     */
    public function parse(string $key): array
    {
        $key = $this->normalise($key);
        if ($key === '') {
            throw new RuntimeException('Enter the licence key.');
        }
        if (strlen($key) > 4000) {
            throw new RuntimeException('This is not a CampusSetuERP licence key (too long).');
        }
        $parts = explode('.', $key);
        if (count($parts) !== 3 || $parts[0] !== self::PREFIX) {
            throw new RuntimeException('This is not a CampusSetuERP licence key. Copy the complete key from the SAISCOM licence letter or e-mail, starting with '.self::PREFIX.'.');
        }
        $json = $this->b64d($parts[1]);
        $sig = $this->b64d($parts[2]);
        $d = $json === null ? null : json_decode($json, true);
        if (! is_array($d) || $sig === null) {
            throw new RuntimeException('The licence key is incomplete or was changed. Copy the complete key again.');
        }

        $kid = (string) ($d['kid'] ?? '');
        $keys = (array) config('campussetu_licence_keys', []);
        if ($kid === '' || ! isset($keys[$kid])) {
            throw new RuntimeException('The licence key was not signed by a SAISCOM key that this installation trusts.');
        }
        if ($this->isTestKid($kid) && ! config('campussetu.licence.allow_test_keys')) {
            throw new RuntimeException('This is a SAISCOM TEST licence key. It cannot be used on a college installation; ask SAISCOM for your licence key.');
        }
        $ok = @openssl_verify(self::PREFIX.'.'.$parts[1], $sig, $keys[$kid], OPENSSL_ALGO_SHA256);
        if ($ok !== 1) {
            throw new RuntimeException('The licence key is not genuine: the SAISCOM signature does not match. Copy the complete key again or contact SAISCOM.');
        }

        // Signed, so the content is SAISCOM's; still check it is well-formed.
        if (! preg_match('/^CSE-\d{6}$/', (string) ($d['tenant_id'] ?? ''))) {
            throw new RuntimeException('The licence key has no valid Tenant ID. Contact SAISCOM.');
        }
        foreach (['issued_at', 'valid_until'] as $f) {
            if (! is_string($d[$f] ?? null) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $d[$f]) || ! checkdate((int) substr($d[$f], 5, 2), (int) substr($d[$f], 8, 2), (int) substr($d[$f], 0, 4))) {
                throw new RuntimeException('The licence key has an invalid date. Contact SAISCOM.');
            }
        }
        if ($d['valid_until'] < $d['issued_at']) {
            throw new RuntimeException('The licence key has an invalid validity period. Contact SAISCOM.');
        }
        $inst = $d['installation_id'] ?? null;
        if ($inst !== null && $inst !== '' && strcasecmp((string) $inst, $this->installationId()) !== 0) {
            throw new RuntimeException('This licence key was issued for another computer (Installation ID '.$inst.'). Give SAISCOM the Installation ID shown on this page to get a key for this computer.');
        }

        return [
            'kid' => $kid,
            'test' => $this->isTestKid($kid),
            'licence_no' => mb_substr((string) ($d['licence_no'] ?? ''), 0, 40),
            'tenant_id' => $d['tenant_id'],
            'licensee' => mb_substr((string) ($d['licensee'] ?? ''), 0, 150),
            'plan' => mb_substr((string) ($d['plan'] ?? 'Standard'), 0, 40),
            'colleges' => isset($d['colleges']) && is_int($d['colleges']) && $d['colleges'] > 0 ? $d['colleges'] : null,
            'issued_at' => $d['issued_at'],
            'valid_until' => $d['valid_until'],
            'grace_days' => isset($d['grace_days']) && is_int($d['grace_days']) && $d['grace_days'] >= 0 && $d['grace_days'] <= 365
                ? $d['grace_days'] : (int) config('campussetu.licence.grace_days', 30),
            'installation_id' => $inst ?: null,
            'key_sha256' => hash('sha256', $key),
        ];
    }

    protected function isTestKid(string $kid): bool
    {
        return str_starts_with(strtoupper($kid), 'LIC-TEST-');
    }

    protected function b64d(string $s): ?string
    {
        if ($s === '' || ! preg_match('/^[A-Za-z0-9_-]+$/', $s)) {
            return null;
        }
        $r = base64_decode(strtr($s, '-_', '+/').str_repeat('=', (4 - strlen($s) % 4) % 4), true);

        return $r === false ? null : $r;
    }

    // ------------------------------------------------------------------ state

    /** Licence state from the dates: active / grace / expired. */
    public function stateFor(array $lic, ?Carbon $today = null): array
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $until = Carbon::parse($lic['valid_until'])->startOfDay();
        $graceEnd = $until->copy()->addDays($lic['grace_days']);
        if ($today->lte($until)) {
            $left = (int) $today->diffInDays($until);

            return ['state' => 'active', 'days_left' => $left, 'expiring_soon' => $left <= 30, 'grace_ends' => $graceEnd->toDateString()];
        }
        if ($today->lte($graceEnd)) {
            return ['state' => 'grace', 'days_left' => (int) $today->diffInDays($graceEnd), 'expiring_soon' => true, 'grace_ends' => $graceEnd->toDateString()];
        }

        return ['state' => 'expired', 'days_left' => 0, 'expiring_soon' => true, 'grace_ends' => $graceEnd->toDateString()];
    }

    protected function read(): array
    {
        $f = $this->file();
        $data = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;

        return is_array($data) ? $data : ['history' => []];
    }

    /**
     * Full status for the page and the banner. The stored key is re-verified every time, so a changed file
     * or a key SAISCOM has withdrawn from the program shows as invalid.
     */
    public function status(): array
    {
        $data = $this->read();
        $s =['state' => 'unlicensed', 'licence' => null, 'error' => null, 'activated_at' => $data['activated_at'] ?? null,
            'activated_by' => $data['activated_by'] ?? null, 'history' => $data['history'] ?? [], 'clock_warning' => false,
            'college_count' => $this->collegeCount(), 'over_colleges' => false];
        if (! empty($data['key'])) {
            try {
                $lic = $this->parse((string) $data['key']);
                $s = array_merge($s, $this->stateFor($lic), ['licence' => $lic]);
                $s['over_colleges'] = $lic['colleges'] !== null && $s['college_count'] > $lic['colleges'];
                // Clock check: today earlier than a date already seen means the PC clock was set back. Reported only, never locks data.
                $seen = max((string) ($data['last_seen'] ?? ''), $lic['issued_at']);
                $s['clock_warning'] = now()->toDateString() < $seen;
            } catch (RuntimeException $e) {
                $s['state'] = 'invalid';
                $s['error'] = $e->getMessage();
            }
        }

        return $s;
    }

    /** Remembers the latest date seen (for the clock check). Called from the Licence page only. */
    public function touchLastSeen(): void
    {
        $data = $this->read();
        $today = now()->toDateString();
        if (! empty($data['key']) && $today > (string) ($data['last_seen'] ?? '')) {
            $data['last_seen'] = $today;
            $this->write($data);
        }
    }

    public function collegeCount(): int
    {
        try {
            return College::query()->where('is_active', true)->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    // ------------------------------------------------------------------ activation

    /** Who may enter a licence key: the Local Super Admin and Trust Admins. */
    public function canManage(?User $u): bool
    {
        return $u !== null && ($u->isSuperAdmin() || $u->hasRole('trust-admin'));
    }

    /**
     * Checks a key for activation (all rules) and returns its details plus warnings. Does not store anything.
     */
    public function check(string $key, User $user): array
    {
        $lic = $this->parse($key);
        $state = $this->stateFor($lic);
        if ($state['state'] === 'expired') {
            throw new RuntimeException("This licence key ended on {$lic['valid_until']} (grace period over on {$state['grace_ends']}). Ask SAISCOM for a renewed key.");
        }
        $cur = $this->status();
        $warnings = [];
        if ($cur['licence']) {
            $c = $cur['licence'];
            if ($c['key_sha256'] === $lic['key_sha256']) {
                throw new RuntimeException('This licence key is already active on this installation.');
            }
            if ($c['tenant_id'] !== $lic['tenant_id']) {
                // One Trust / one Tenant per installation (D3, D7): only the Local Super Admin may change the Tenant.
                if (! $user->isSuperAdmin()) {
                    throw new RuntimeException("This key is for another customer ({$lic['tenant_id']}); this installation is licensed to {$c['tenant_id']}. Only the Super Admin can change this. Contact SAISCOM if this is a mistake.");
                }
                $warnings[] = "This key is for a different Tenant ID ({$lic['tenant_id']}) than the current licence ({$c['tenant_id']}). Continue only if SAISCOM told you to.";
            } elseif ($lic['issued_at'] < $c['issued_at'] && $cur['state'] !== 'invalid') {
                throw new RuntimeException("This key (issued {$lic['issued_at']}) is older than the active licence (issued {$c['issued_at']}). Use the newest key from SAISCOM.");
            }
        }
        if ($lic['colleges'] !== null && $this->collegeCount() > $lic['colleges']) {
            $warnings[] = "This licence covers {$lic['colleges']} college(s), but {$this->collegeCount()} are active on this installation. Contact SAISCOM to extend it. Nothing is blocked.";
        }
        if ($lic['test']) {
            $warnings[] = 'This is a SAISCOM TEST licence (test installations only).';
        }

        return ['licence' => $lic + $this->stateFor($lic), 'warnings' => $warnings];
    }

    public function activate(string $key, User $user): array
    {
        $checked = $this->check($key, $user);
        $lic = $checked['licence'];
        $data = $this->read();
        $history = $data['history'] ?? [];
        if (! empty($data['key'])) {
            array_unshift($history, ['key_sha256' => hash('sha256', $this->normalise((string) $data['key'])),
                'tenant_id' => $data['tenant_id'] ?? null, 'valid_until' => $data['valid_until'] ?? null,
                'activated_at' => $data['activated_at'] ?? null, 'activated_by' => $data['activated_by'] ?? null,
                'replaced_at' => now()->toIso8601String()]);
        }
        $this->write([
            'key' => $this->normalise($key),
            'tenant_id' => $lic['tenant_id'],
            'valid_until' => $lic['valid_until'],
            'activated_at' => now()->toIso8601String(),
            'activated_by' => ['id' => $user->id, 'name' => $user->name, 'role' => $user->isSuperAdmin() ? 'super-admin' : 'trust-admin'],
            'last_seen' => max(now()->toDateString(), (string) ($data['last_seen'] ?? '')),
            'history' => array_slice($history, 0, 50),
        ]);

        return $checked;
    }

    protected function ensureDir(): void
    {
        if (! is_dir($this->dir())) {
            mkdir($this->dir(), 0775, true);
        }
    }

    protected function write(array $data): void
    {
        $this->ensureDir();
        $tmp = $this->file().'.tmp';
        file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
        if (! @rename($tmp, $this->file())) {
            @copy($tmp, $this->file());
            @unlink($tmp);
        }
    }
}
