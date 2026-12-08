<?php

namespace Tests\Feature;

use App\Services\BackupService;
use Illuminate\Http\UploadedFile;
use PDO;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Real backup and restore with the XAMPP mysqldump / mysql tools.
 * The restore goes into a separate scratch database so the test database is never overwritten.
 */
class BackupRestoreTest extends TestCase
{
    protected const SCRATCH = 'campussetuerp_backuptest';

    protected function mysql(string $sql): void
    {
        $c = config('database.connections.mysql');
        $p = new Process([app(BackupService::class)->binary('mysql'), '--host='.$c['host'], '--port='.$c['port'], '--user='.$c['username'], '-e', $sql],
            null, $c['password'] ? ['MYSQL_PWD' => $c['password']] : [], null, 60);
        $p->mustRun();
    }

    protected function scratchPdo(): PDO
    {
        $c = config('database.connections.mysql');

        return new PDO("mysql:host={$c['host']};port={$c['port']};dbname=".self::SCRATCH, $c['username'], $c['password']);
    }

    public function test_database_backup_and_restore_round_trip(): void
    {
        $service = app(BackupService::class);
        $db = config('database.connections.mysql.database');
        $path = $service->backupDatabase('test', $db, false);
        try {
            $this->assertFileExists($path);
            $sql = file_get_contents($path);
            $this->assertStringContainsString('CREATE TABLE `students`', $sql);
            $this->assertStringContainsString('INSERT INTO `payments`', $sql);

            $this->mysql('DROP DATABASE IF EXISTS `'.self::SCRATCH.'`; CREATE DATABASE `'.self::SCRATCH.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');
            $service->restoreDatabase(basename($path), self::SCRATCH, false);

            $pdo = $this->scratchPdo();
            foreach (['students', 'payments', 'payment_receipts', 'student_invoices', 'users', 'admission_applications', 'account_transactions'] as $table) {
                $orig = (int) \DB::connection()->getPdo()->query("SELECT COUNT(*) FROM `{$db}`.`{$table}`")->fetchColumn();
                $copy = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
                $this->assertSame($orig, $copy, "Row count of {$table} differs after restore");
            }
            $this->assertSame(
                \DB::connection()->getPdo()->query("SELECT SUM(amount) FROM `{$db}`.payments WHERE status='success'")->fetchColumn(),
                $pdo->query("SELECT SUM(amount) FROM payments WHERE status='success'")->fetchColumn(),
                'Fee totals differ after restore'
            );
        } finally {
            @unlink($path);
            $this->mysql('DROP DATABASE IF EXISTS `'.self::SCRATCH.'`');
        }
    }

    public function test_disaster_recovery_restore_into_missing_database_with_safety_backup_enabled(): void
    {
        $service = app(BackupService::class);
        $db = config('database.connections.mysql.database');
        $path = $service->backupDatabase('test', $db, false);
        $before = count($service->backupFiles());
        try {
            $this->mysql('DROP DATABASE IF EXISTS `'.self::SCRATCH.'`');
            // new PC / lost database: the target does not exist and has nothing to protect
            $service->restoreDatabase(basename($path), self::SCRATCH, true);
            $this->assertSame($before, count($service->backupFiles()), 'No safety backup expected for a missing database');
            $pdo = $this->scratchPdo();
            $this->assertSame(
                (int) \DB::connection()->getPdo()->query("SELECT COUNT(*) FROM `{$db}`.students")->fetchColumn(),
                (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn()
            );

            // restoring again over existing data takes a safety backup first
            $service->restoreDatabase(basename($path), self::SCRATCH, true);
            $after = $service->backupFiles();
            $this->assertSame($before + 1, count($after), 'A safety backup must be taken before overwriting data');
            foreach (array_diff($after, $service->backupFiles()) as $f) {
                @unlink($f);
            }
            foreach ($after as $f) {
                if (str_contains(basename($f), 'db-'.self::SCRATCH.'-')) {
                    @unlink($f);
                }
            }
        } finally {
            @unlink($path);
            $this->mysql('DROP DATABASE IF EXISTS `'.self::SCRATCH.'`');
        }
    }

    public function test_document_backup_and_restore(): void
    {
        $service = app(BackupService::class);
        $marker = 'backup-test/'.uniqid().'.txt';
        \Storage::disk('local')->put($marker, 'hello backup');
        $zip = $service->backupDocuments('test');
        try {
            \Storage::disk('local')->delete($marker);
            $this->assertFalse(\Storage::disk('local')->exists($marker));
            $n = $service->restoreDocuments(basename($zip));
            $this->assertGreaterThan(0, $n);
            $this->assertSame('hello backup', \Storage::disk('local')->get($marker));
        } finally {
            \Storage::disk('local')->deleteDirectory('backup-test');
            @unlink($zip);
        }
    }

    public function test_backup_screen_is_super_admin_only_and_restore_needs_password(): void
    {
        $this->loginAs('collegeadmin');
        $this->get(route('backups.index'))->assertForbidden();
        $this->post(route('backups.database'))->assertForbidden();

        $this->loginAs('admin');
        $this->post(route('backups.database'))->assertRedirect()->assertSessionHas('success');
        $backup = \App\Models\Backup::where('type', 'database')->where('status', 'completed')->latest('id')->firstOrFail();
        try {
            $this->post(route('backups.restore', $backup), ['confirm' => 'RESTORE', 'password' => 'wrong'])->assertSessionHasErrors('password');
            $this->post(route('backups.restore', $backup), ['confirm' => 'yes', 'password' => 'Admin@123'])->assertSessionHasErrors('confirm');
            $this->get(route('backups.download', $backup))->assertOk();
        } finally {
            @unlink(app(BackupService::class)->dir().DIRECTORY_SEPARATOR.$backup->filename);
        }
    }

    public function test_only_backup_files_can_be_uploaded_and_paths_are_safe(): void
    {
        $this->loginAs('admin');
        $this->post(route('backups.upload'), ['file' => UploadedFile::fake()->createWithContent('evil.php', '<?php echo 1;')])->assertSessionHasErrors('file');
        $this->post(route('backups.upload'), ['file' => UploadedFile::fake()->createWithContent('notes.sql', 'hello world')])->assertSessionHasErrors('file');
        $this->expectException(\RuntimeException::class);
        app(BackupService::class)->pathFor('../../.env');
    }
}
