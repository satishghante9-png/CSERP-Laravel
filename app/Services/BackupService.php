<?php

namespace App\Services;

use App\Models\Backup;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Database and document backup / restore using the XAMPP MySQL tools (mysqldump / mysql).
 * Backups are written to storage/app/backups.
 */
class BackupService
{
    public function dir(): string
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    public function binary(string $name): string
    {
        $exe = PHP_OS_FAMILY === 'Windows' ? $name.'.exe' : $name;
        $candidates = array_filter([
            config('campussetu.mysql_bin_path'),
            'C:/xampp/mysql/bin', 'D:/xampp/mysql/bin', 'E:/xampp/mysql/bin',
        ]);
        foreach ($candidates as $dir) {
            $path = rtrim(str_replace('\\', '/', $dir), '/').'/'.$exe;
            if (is_file($path)) {
                return $path;
            }
        }

        return $exe; // fall back to PATH
    }

    protected function connection(?string $database = null): array
    {
        $c = config('database.connections.'.config('database.default'));

        return [
            'host' => $c['host'] ?? '127.0.0.1',
            'port' => (string) ($c['port'] ?? 3306),
            'username' => $c['username'] ?? 'root',
            'password' => (string) ($c['password'] ?? ''),
            'database' => $database ?? $c['database'],
        ];
    }

    protected function env(array $c): array
    {
        return $c['password'] !== '' ? ['MYSQL_PWD' => $c['password']] : [];
    }

    public function backupDatabase(string $trigger = 'manual', ?string $database = null, bool $record = true): string
    {
        $c = $this->connection($database);
        $file = 'db-'.$c['database'].'-'.date('Ymd-His').'.sql';
        $path = $this->dir().DIRECTORY_SEPARATOR.$file;
        $process = new Process([
            $this->binary('mysqldump'), '--host='.$c['host'], '--port='.$c['port'], '--user='.$c['username'],
            '--single-transaction', '--routines', '--triggers', '--add-drop-table', '--skip-comments',
            '--default-character-set=utf8mb4', '--result-file='.$path, $c['database'],
        ], null, $this->env($c), null, 600);
        $process->run();
        if (! $process->isSuccessful() || ! is_file($path) || filesize($path) === 0) {
            @unlink($path);
            $err = trim($process->getErrorOutput()) ?: 'mysqldump failed';
            if ($record) {
                $this->record(['type' => 'database', 'filename' => $file, 'status' => 'failed', 'trigger' => $trigger, 'notes' => mb_substr($err, 0, 1000), 'created_by' => auth()->id()]);
            }
            throw new RuntimeException('Database backup failed: '.$err);
        }
        if ($record && $this->record(['type' => 'database', 'filename' => $file, 'size' => filesize($path), 'status' => 'completed', 'trigger' => $trigger, 'created_by' => auth()->id()])) {
            ActivityLogger::log('backup', 'database', "Database backup {$file} created ({$trigger})");
        }

        return $path;
    }

    /** Writes a row to the backups register; returns false (without failing) when the table does not exist yet. */
    protected function record(array $row): bool
    {
        try {
            Backup::create($row);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Creates the target database if it is missing and returns how many tables it has.
     * Needed for disaster recovery: restoring onto a new PC or after the database was lost.
     */
    protected function prepareTarget(array $c): int
    {
        if (! preg_match('/^[A-Za-z0-9_]+$/', $c['database'])) {
            throw new RuntimeException('Invalid database name.');
        }
        $pdo = new \PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['username'], $c['password'], [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$c['database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $q = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?');
        $q->execute([$c['database']]);

        return (int) $q->fetchColumn();
    }

    public function restoreDatabase(string $filename, ?string $database = null, bool $safetyBackup = true): void
    {
        $path = $this->pathFor($filename);
        if (! str_ends_with(strtolower($path), '.sql')) {
            throw new RuntimeException('Only .sql backup files can be restored.');
        }
        $c = $this->connection($database);
        $existingTables = $this->prepareTarget($c);
        if ($safetyBackup && $existingTables > 0) {
            $this->backupDatabase('pre-restore', $database);
        }
        $process = new Process([
            $this->binary('mysql'), '--host='.$c['host'], '--port='.$c['port'], '--user='.$c['username'],
            '--default-character-set=utf8mb4', $c['database'],
        ], null, $this->env($c), null, 1200);
        $handle = fopen($path, 'rb');
        $process->setInput($handle);
        $process->run();
        if (is_resource($handle)) {
            fclose($handle);
        }
        if (! $process->isSuccessful()) {
            throw new RuntimeException('Restore failed: '.trim($process->getErrorOutput()));
        }
        if ($database === null) {
            try {
                \Illuminate\Support\Facades\Cache::flush(); // settings / permission caches must match the restored data
            } catch (\Throwable) {
            }
            \Illuminate\Support\Facades\DB::purge();
            $this->syncRecords();
            Backup::where('filename', $filename)->update(['restored_at' => now(), 'status' => 'restored']);
            ActivityLogger::log('backup', 'restore', "Database restored from {$filename}");
        }
    }

    public function backupDocuments(string $trigger = 'manual'): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP zip extension is not enabled.');
        }
        $file = 'documents-'.date('Ymd-His').'.zip';
        $path = $this->dir().DIRECTORY_SEPARATOR.$file;
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot create zip file.');
        }
        $sources = ['private' => storage_path('app/private'), 'uploads' => public_path('uploads')];
        $count = 0;
        foreach ($sources as $prefix => $dir) {
            if (! is_dir($dir)) {
                continue;
            }
            foreach (File::allFiles($dir) as $f) {
                $zip->addFile($f->getPathname(), $prefix.'/'.str_replace('\\', '/', $f->getRelativePathname()));
                $count++;
            }
        }
        if ($count === 0) {
            $zip->addFromString('README.txt', 'No documents existed at backup time.');
        }
        $zip->close();
        Backup::create(['type' => 'documents', 'filename' => $file, 'size' => filesize($path), 'status' => 'completed', 'trigger' => $trigger,
            'notes' => "{$count} files", 'created_by' => auth()->id()]);
        ActivityLogger::log('backup', 'documents', "Document backup {$file} created ({$count} files)");

        return $path;
    }

    public function restoreDocuments(string $filename): int
    {
        $path = $this->pathFor($filename);
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Cannot open zip file.');
        }
        $targets = ['private/' => storage_path('app/private'), 'uploads/' => public_path('uploads')];
        $n = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_contains($name, '..') || str_ends_with($name, '/')) {
                continue; // zip-slip protection
            }
            foreach ($targets as $prefix => $base) {
                if (str_starts_with($name, $prefix)) {
                    $dest = $base.'/'.substr($name, strlen($prefix));
                    File::ensureDirectoryExists(dirname($dest));
                    file_put_contents($dest, $zip->getFromIndex($i));
                    $n++;
                }
            }
        }
        $zip->close();
        ActivityLogger::log('backup', 'restore_documents', "Documents restored from {$filename} ({$n} files)");

        return $n;
    }

    public function pathFor(string $filename): string
    {
        $filename = basename($filename);
        $path = $this->dir().DIRECTORY_SEPARATOR.$filename;
        if (! preg_match('/^[A-Za-z0-9._-]+\.(sql|zip)$/', $filename) || ! is_file($path)) {
            throw new RuntimeException('Backup file not found.');
        }

        return $path;
    }

    /** Make sure every backup file on disk has a history row (e.g. after a restore). */
    public function syncRecords(): void
    {
        foreach ($this->backupFiles() as $f) {
            $name = basename($f);
            Backup::firstOrCreate(['filename' => $name], [
                'type' => str_ends_with($name, '.zip') ? 'documents' : 'database', 'size' => filesize($f), 'status' => 'completed', 'trigger' => 'manual',
                'notes' => 'Found on disk', 'created_at' => date('Y-m-d H:i:s', filemtime($f)),
            ]);
        }
    }

    /** @return string[] */
    public function backupFiles(): array
    {
        return array_values(array_filter(glob($this->dir().'/*') ?: [], fn ($f) => preg_match('/\.(sql|zip)$/i', $f)));
    }

    public function prune(int $days): int
    {
        $n = 0;
        foreach ($this->backupFiles() as $f) {
            if (filemtime($f) < time() - $days * 86400) {
                @unlink($f);
                Backup::where('filename', basename($f))->delete();
                $n++;
            }
        }

        return $n;
    }
}
