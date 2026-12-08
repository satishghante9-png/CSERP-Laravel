<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use ZipArchive;

/**
 * v1.0.2 Software Updates tab: upload + SAISCOM signature check + in-app approval (Q1). Nothing is installed from the browser.
 * Uses a throw-away key generated per test run (never a SAISCOM key) and a temporary storage folder.
 */
class SoftwareUpdatesTest extends TestCase
{
    protected static ?array $keys = null;

    protected string $tmp;

    /** A real installed program file used as the update target; it must never be changed by these tests. */
    protected string $target = 'resources/views/updates/index.blade.php';

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cse-upd-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->tmp.'/app');
        $this->app->useStoragePath($this->tmp);
        self::$keys ??= ['trusted' => $this->newKey(), 'other' => $this->newKey()];
        config([
            'campussetu_update_keys' => ['REL-20990101-unittest000000' => self::$keys['trusted']['public'], 'TEST-20990101-unittest00000' => self::$keys['trusted']['public']],
            'campussetu.updates.allow_test_packages' => false,
            'campussetu.updates.download_url' => '',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    protected function newKey(): array
    {
        $opts = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $key = @openssl_pkey_new($opts);
        foreach ([dirname(PHP_BINARY).'/extras/ssl/openssl.cnf', getenv('OPENSSL_CONF') ?: ''] as $cnf) {
            if ($key === false && $cnf && is_file($cnf)) {
                $key = openssl_pkey_new($opts + ['config' => $cnf]);
            }
        }
        $this->assertNotFalse($key, 'OpenSSL key generation is needed for this test.');

        return ['private' => $key, 'public' => openssl_pkey_get_details($key)['key']];
    }

    /** Builds a signed package changing $this->target; $tweak may alter the manifest, files or signing. */
    protected function package(array $tweak = []): string
    {
        $installed = base_path($this->target);
        $content = $tweak['content'] ?? (file_get_contents($installed)."\n{{-- unit test update --}}\n");
        $current = (string) config('campussetu.version');
        // Same fields, names and order as the manifests written by Build-UpdatePackage.ps1 (format campussetu-update/1).
        $to = $tweak['version'] ?? '9.9.9';
        $manifest = [
            'format' => 'campussetu-update/1', 'product' => 'CampusSetuERP', 'package' => 'CampusSetuERP-Update-v'.$to,
            'channel' => $tweak['channel'] ?? 'release',
            'from_version' => $tweak['from_version'] ?? $current, 'to_version' => $to,
            'release_date' => '2099-01-01', 'created_utc' => '2099-01-01T00:00:00Z',
            'signing_key_id' => $tweak['key_id'] ?? 'REL-20990101-unittest000000', 'min_updater_version' => '1.0.0',
            'requires_migration' => $tweak['requires_migration'] ?? false, 'post_update_artisan' => ['optimize:clear'],
            'files' => [[
                'path' => $tweak['path'] ?? $this->target, 'action' => 'replace', 'when' => 'always',
                'sha256' => hash('sha256', $content), 'size' => strlen($content),
                'base_sha256' => $tweak['base'] ?? [hash_file('sha256', $installed)],
            ]],
        ];
        foreach ($tweak['drop'] ?? [] as $key) {
            unset($manifest[$key]);
        }
        $bytes = json_encode($manifest, JSON_UNESCAPED_SLASHES);
        openssl_sign($bytes, $sig, (self::$keys[$tweak['signer'] ?? 'trusted'])['private'], OPENSSL_ALGO_SHA256);
        if (isset($tweak['after_sign'])) {
            $bytes = ($tweak['after_sign'])($bytes);
        }
        $zipPath = $this->tmp.'/pkg-'.bin2hex(random_bytes(4)).'.zip';
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString('manifest.json', $bytes);
        $zip->addFromString('manifest.sig', base64_encode($sig));
        $zip->addFromString('files/'.($tweak['path'] ?? $this->target), $tweak['shipped'] ?? $content);
        foreach ($tweak['extra'] ?? [] as $name => $data) {
            $zip->addFromString($name, $data);
        }
        $zip->close();

        return $zipPath;
    }

    protected function upload(string $zipPath, string $name = 'CampusSetuERP-Update-v9.9.9.zip')
    {
        return $this->post(route('updates.upload'), ['package' => new UploadedFile($zipPath, $name, 'application/zip', null, true)]);
    }

    protected function records(): array
    {
        $f = storage_path('app/updates/web-approvals.json');

        return is_file($f) ? json_decode(file_get_contents($f), true) : [];
    }

    protected function uploadValid(): array
    {
        $this->loginAs('admin');
        $this->upload($this->package())->assertRedirect(route('updates.index'))->assertSessionHas('success');
        $recs = $this->records();
        $this->assertCount(1, $recs);

        return $recs[0];
    }

    /* ------------------------------------------------------------------ access */

    public function test_tab_is_for_super_admin_and_trust_admin_only(): void
    {
        $this->loginAs('admin');
        $this->get(route('updates.index'))->assertOk()->assertSee('Software Updates')->assertSee('v'.config('campussetu.version'));
        $this->get(route('dashboard'))->assertSee(route('updates.index'), false);
        $this->loginAs('trust');
        $this->get(route('updates.index'))->assertOk();
        $this->loginAs('collegeadmin');
        $this->get(route('updates.index'))->assertForbidden();
        $this->upload($this->package())->assertForbidden();
        $this->get(route('dashboard'))->assertDontSee(route('updates.index'), false);
        $this->assertSame([], $this->records());
    }

    /* ------------------------------------------------------------------ verification */

    public function test_genuine_package_is_verified_stored_and_awaits_approval_without_changing_any_program_file(): void
    {
        $before = hash_file('sha256', base_path($this->target));
        $rec = $this->uploadValid();
        $this->assertSame('awaiting-approval', $rec['status']);
        $this->assertSame('9.9.9', $rec['version']);
        $this->assertSame('will be replaced', $rec['files'][0]['status']);
        $this->assertFileExists(storage_path('app/updates/inbox/'.$rec['package_file']));
        $this->assertSame($before, hash_file('sha256', base_path($this->target)), 'uploading must not install anything');
        $this->get(route('updates.index'))->assertSee('Genuine SAISCOM update')->assertSee('Waiting for approval');
        $this->assertTrue(ActivityLog::withoutGlobalScopes()->where('module', 'updates')->where('action', 'verified')->exists());
    }

    public function test_update_kit_containing_the_package_is_accepted(): void
    {
        $kit = $this->tmp.'/kit.zip';
        $zip = new ZipArchive;
        $zip->open($kit, ZipArchive::CREATE);
        $zip->addFile($this->package(), 'CampusSetuERP-UpdateKit-v9.9.9/CampusSetuERP-Update-v9.9.9.zip');
        $zip->addFromString('CampusSetuERP-UpdateKit-v9.9.9/UPDATE-CAMPUSSETUERP.bat', '@echo off');
        $zip->close();
        $this->loginAs('admin');
        $this->upload($kit, 'CampusSetuERP-UpdateKit-v9.9.9.zip')->assertSessionHas('success');
        $this->assertSame('awaiting-approval', $this->records()[0]['status']);
    }

    /** @return array<string, array{0: array, 1: string}> */
    public static function rejectedPackages(): array
    {
        return [
            'file changed inside the package' => [['shipped' => 'tampered'], 'corrupted or was modified'],
            'manifest changed after signing' => [['after_sign' => fn ($b) => str_replace('9.9.9', '9.9.8', $b)], 'INVALID SIGNATURE'],
            'signed by an untrusted key' => [['signer' => 'other'], 'INVALID SIGNATURE'],
            'unknown key id' => [['key_id' => 'REL-20990101-unknown00000000'], 'unknown key'],
            'test channel not allowed' => [['channel' => 'test', 'key_id' => 'TEST-20990101-unittest00000'], 'TEST package'],
            'release signed with a test key' => [['key_id' => 'TEST-20990101-unittest00000'], 'release key'],
            'needs a database migration' => [['requires_migration' => true], 'database change'],
            'same version' => [['version' => 'CURRENT'], 'already installed'],
            'older version' => [['version' => '0.0.1'], 'older than the installed version'],
            'for another installed version' => [['from_version' => '0.9.0'], 'updates version 0.9.0 only'],
            'manifest without to_version' => [['drop' => ['to_version']], 'version is invalid'],
            'protected path .env' => [['path' => '.env'], 'protected path'],
            'path traversal in the zip' => [['extra' => ['files/../../evil.txt' => 'x']], 'Unsafe path'],
            'file not in the signed list' => [['extra' => ['files/app/Evil.php' => '<?php']], 'not in the signed manifest'],
            'installed file changed locally' => [['base' => [str_repeat('a', 64)]], 'CHANGED LOCALLY'],
        ];
    }

    #[DataProvider('rejectedPackages')]
    public function test_bad_packages_are_refused_and_nothing_is_stored(array $tweak, string $message): void
    {
        if (($tweak['version'] ?? null) === 'CURRENT') {
            $tweak['version'] = (string) config('campussetu.version');
        }
        $before = hash_file('sha256', base_path($this->target));
        $this->loginAs('admin');
        $this->upload($this->package($tweak))->assertRedirect(route('updates.index'))->assertSessionHas('update_rejected');
        $this->assertStringContainsString($message, implode(' ', session('update_rejected')['errors']));
        $this->assertSame([], $this->records());
        $this->assertSame([], glob(storage_path('app/updates/inbox/*')) ?: []);
        $this->assertSame($before, hash_file('sha256', base_path($this->target)));
        $this->assertTrue(ActivityLog::withoutGlobalScopes()->where('module', 'updates')->where('action', 'rejected')->exists());
    }

    public function test_non_zip_and_damaged_files_are_refused(): void
    {
        $this->loginAs('admin');
        $txt = $this->tmp.'/notes.txt';
        file_put_contents($txt, 'hello');
        $this->upload($txt, 'notes.txt')->assertSessionHasErrors('package');
        $bad = $this->tmp.'/bad.zip';
        file_put_contents($bad, 'PK not really a zip');
        $this->upload($bad, 'bad.zip')->assertSessionHas('update_rejected');
        $this->assertSame([], $this->records());
    }

    public function test_test_packages_are_accepted_only_where_allowed_with_a_warning(): void
    {
        config(['campussetu.updates.allow_test_packages' => true]);
        $this->loginAs('admin');
        $this->upload($this->package(['channel' => 'test', 'key_id' => 'TEST-20990101-unittest00000']))->assertSessionHas('success');
        $this->assertStringContainsString('TEST package', $this->records()[0]['warnings'][0]);
    }

    /* ------------------------------------------------------------------ approval (Q1) */

    public function test_trust_admin_approves_with_password_and_reference_and_the_approval_is_recorded(): void
    {
        $rec = $this->uploadValid();
        // Q1: a Trust Admin exists, so the Super Admin may not approve
        $this->loginAs('admin');
        $this->post(route('updates.approve', $rec['id']), ['reference' => 'R-1', 'password' => env('ADMIN_PASSWORD'), 'confirm' => '1'])->assertSessionHas('error');
        $this->assertSame('awaiting-approval', $this->records()[0]['status']);

        $trust = $this->loginAs('trust');
        $this->post(route('updates.approve', $rec['id']), ['reference' => 'R-1', 'password' => 'wrong', 'confirm' => '1'])->assertSessionHasErrors('password');
        $this->post(route('updates.approve', $rec['id']), ['reference' => 'R-1', 'password' => env('DEMO_PASSWORD')])->assertSessionHasErrors('confirm');
        $this->assertSame('awaiting-approval', $this->records()[0]['status']);

        $this->post(route('updates.approve', $rec['id']), ['reference' => 'TRUST-RES-2027-04', 'password' => env('DEMO_PASSWORD'), 'confirm' => '1'])->assertSessionHas('success');
        $r = $this->records()[0];
        $this->assertSame('approved', $r['status']);
        $this->assertSame($trust->id, $r['approval']['user_id']);
        $this->assertSame('trust-admin', $r['approval']['role']);
        $this->assertSame('TRUST-RES-2027-04', $r['approval']['reference']);
        $this->assertSame('9.9.9', $r['approval']['target_version']);
        $this->assertNotEmpty($r['approval']['approved_at']);
        $log = ActivityLog::withoutGlobalScopes()->where('module', 'updates')->where('action', 'approved')->latest('id')->firstOrFail();
        $this->assertStringNotContainsString((string) env('DEMO_PASSWORD'), json_encode($log->getAttributes()));
        $this->get(route('updates.index'))->assertSee('Approved by')->assertSee('UPDATE-CAMPUSSETUERP.bat');
    }

    public function test_local_super_admin_approves_only_when_no_active_trust_admin_exists(): void
    {
        $rec = $this->uploadValid();
        User::whereHas('roles', fn ($q) => $q->where('slug', 'trust-admin'))->update(['is_active' => false]);
        $admin = $this->loginAs('admin');
        $this->post(route('updates.approve', $rec['id']), ['reference' => 'LSA-1', 'password' => env('ADMIN_PASSWORD'), 'confirm' => '1'])->assertSessionHas('success');
        $r = $this->records()[0];
        $this->assertSame('approved', $r['status']);
        $this->assertSame('super-admin', $r['approval']['role']);
        $this->assertSame($admin->id, $r['approval']['user_id']);
    }

    public function test_approval_is_refused_when_the_stored_package_was_changed_after_upload(): void
    {
        $rec = $this->uploadValid();
        file_put_contents(storage_path('app/updates/inbox/'.$rec['package_file']), 'changed on disk');
        $this->loginAs('trust');
        $this->post(route('updates.approve', $rec['id']), ['reference' => 'R', 'password' => env('DEMO_PASSWORD'), 'confirm' => '1'])->assertSessionHas('error');
        $this->assertSame('awaiting-approval', $this->records()[0]['status']);
    }

    public function test_withdraw_and_new_upload_replaces_an_open_one(): void
    {
        $first = $this->uploadValid();
        $this->upload($this->package())->assertSessionHas('success');
        $byId = collect($this->records())->keyBy('id');
        $this->assertSame('replaced', $byId[$first['id']]['status']);
        $second = collect($this->records())->firstWhere('status', 'awaiting-approval');
        $this->post(route('updates.withdraw', $second['id']))->assertSessionHas('success');
        $this->assertSame('withdrawn', collect($this->records())->keyBy('id')[$second['id']]['status']);
        $this->loginAs('trust');
        $this->post(route('updates.approve', $second['id']), ['reference' => 'R', 'password' => env('DEMO_PASSWORD'), 'confirm' => '1'])->assertSessionHas('error');
    }

    public function test_update_history_written_by_the_update_kit_is_shown(): void
    {
        File::ensureDirectoryExists(storage_path('app/updates'));
        file_put_contents(storage_path('app/updates/update-history.jsonl'), "\xEF\xBB\xBF".json_encode([
            'action' => 'update', 'from_version' => '1.0.1', 'to_version' => '1.0.2', 'result' => 'SUCCESS', 'started_at' => '2026-12-08T10:00:00+05:30',
            'approval' => ['user_id' => 2, 'role' => 'trust-admin', 'reference' => 'HIST-REF-77'],
        ])."\n");
        $this->loginAs('trust');
        $this->get(route('updates.index'))->assertSee('HIST-REF-77')->assertSee('SUCCESS');
    }
}
