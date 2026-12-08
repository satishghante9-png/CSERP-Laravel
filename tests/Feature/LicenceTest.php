<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Services\LicenceService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Licence page (D5 / P2): SAISCOM-signed licence key, offline check, activation with password, never locks data.
 * Uses throw-away EC keys generated per test run (never a SAISCOM key) and a temporary storage folder.
 */
class LicenceTest extends TestCase
{
    protected static ?array $keys = null;

    protected string $tmp;

    protected const KID = 'LIC-REL-20990101-unittest00000000';

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cse-lic-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->tmp.'/app');
        $this->app->useStoragePath($this->tmp);
        self::$keys ??= ['trusted' => $this->newKey(), 'other' => $this->newKey()];
        config([
            'campussetu_licence_keys' => [self::KID => self::$keys['trusted']['public'], 'LIC-TEST-20990101-unittest00000000' => self::$keys['trusted']['public']],
            'campussetu.licence.allow_test_keys' => false,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    protected function newKey(): array
    {
        $opts = ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'];
        $key = @openssl_pkey_new($opts);
        foreach ([dirname(PHP_BINARY).'/extras/ssl/openssl.cnf', getenv('OPENSSL_CONF') ?: ''] as $cnf) {
            if ($key === false && $cnf && is_file($cnf)) {
                $key = openssl_pkey_new($opts + ['config' => $cnf]);
            }
        }
        $this->assertNotFalse($key, 'OpenSSL key generation is needed for this test.');

        return ['private' => $key, 'public' => openssl_pkey_get_details($key)['key']];
    }

    protected function b64u(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    /** A licence key like New-LicenceKey.php makes. */
    protected function key(array $over = [], string $signer = 'trusted'): string
    {
        $p = array_filter(array_merge([
            'kid' => self::KID, 'licence_no' => 'L-UT-1', 'tenant_id' => 'CSE-000001', 'licensee' => 'SANKALP PRATISHTHAN',
            'plan' => 'Standard', 'colleges' => 50, 'issued_at' => now()->toDateString(),
            'valid_until' => now()->addYear()->toDateString(), 'grace_days' => 30,
        ], $over), fn ($v) => $v !== null);
        $body = 'CSELIC1.'.$this->b64u(json_encode($p, JSON_UNESCAPED_SLASHES));
        openssl_sign($body, $sig, self::$keys[$signer]['private'], OPENSSL_ALGO_SHA256);

        return $body.'.'.$this->b64u($sig);
    }

    protected function activate(string $key, string $password = 'Admin@123')
    {
        $this->post(route('licence.check'), ['licence_key' => $key])->assertRedirect(route('licence.index'));

        return $this->post(route('licence.activate'), ['password' => $password, 'confirm' => '1']);
    }

    protected function state(): string
    {
        return (new LicenceService)->status()['state'];
    }

    /* ------------------------------------------------------------------ access */

    public function test_page_is_for_super_admin_and_trust_admin_only(): void
    {
        $this->loginAs('admin');
        $this->get(route('licence.index'))->assertOk()->assertSee('Enter licence key')->assertSee('Installation ID');
        $this->get(route('dashboard'))->assertSee(route('licence.index'), false);
        $this->loginAs('trust');
        $this->get(route('licence.index'))->assertOk();
        $this->loginAs('collegeadmin');
        $this->get(route('licence.index'))->assertForbidden();
        $this->post(route('licence.check'), ['licence_key' => $this->key()])->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertDontSee(route('licence.index'), false);
    }

    /* ------------------------------------------------------------------ activation */

    public function test_genuine_key_is_shown_then_activated_with_password(): void
    {
        $this->loginAs('admin');
        $this->get(route('dashboard'))->assertSee('no licence key yet');
        $key = $this->key();
        // Spaces / line breaks from e-mail are ignored.
        $this->post(route('licence.check'), ['licence_key' => "  ".chunk_split($key, 60, "\r\n")])->assertRedirect(route('licence.index'));
        $this->get(route('licence.index'))->assertSee('Genuine SAISCOM licence key')->assertSee('SANKALP PRATISHTHAN')->assertSee('CSE-000001');
        $this->assertSame('unlicensed', $this->state(), 'Checking must not activate.');

        $this->post(route('licence.activate'), ['password' => 'wrong', 'confirm' => '1'])->assertSessionHasErrors('password');
        $this->assertSame('unlicensed', $this->state());

        $this->post(route('licence.activate'), ['password' => 'Admin@123', 'confirm' => '1'])->assertSessionHas('success');
        $this->assertSame('active', $this->state());
        $this->get(route('dashboard'))->assertOk()->assertDontSee('no licence key yet');

        $log = ActivityLog::where('module', 'licence')->where('action', 'activated')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString($key, json_encode($log->toArray()), 'The key itself is never logged.');
    }

    public function test_licence_file_upload_works(): void
    {
        $this->loginAs('trust');
        $f = $this->tmp.'/customer.lic';
        file_put_contents($f, $this->key()."\r\n");
        $this->post(route('licence.check'), ['licence_file' => new UploadedFile($f, 'customer.lic', 'text/plain', null, true)])->assertRedirect();
        $this->post(route('licence.activate'), ['password' => 'Demo@123', 'confirm' => '1'])->assertSessionHas('success');
        $this->assertSame('active', $this->state());
    }

    public function test_bad_keys_are_refused_and_nothing_changes(): void
    {
        $this->loginAs('admin');
        $good = $this->key();
        [$a, $b, $c] = explode('.', $good);
        $payload = json_decode(base64_decode(strtr($b, '-_', '+/')), true);
        $payload['valid_until'] = '2099-12-31';
        $bad = [
            'not a key' => 'hello',
            'tampered' => $a.'.'.$this->b64u(json_encode($payload)).'.'.$c,
            'untrusted signer' => $this->key([], 'other'),
            'unknown key id' => $this->key(['kid' => 'LIC-REL-20990101-unknown000000000']),
            'test key' => $this->key(['kid' => 'LIC-TEST-20990101-unittest00000000']),
            'expired' => $this->key(['issued_at' => now()->subYear()->toDateString(), 'valid_until' => now()->subDays(31)->toDateString()]),
            'other computer' => $this->key(['installation_id' => '11111111-2222-3333-4444-555555555555']),
            'bad tenant' => $this->key(['tenant_id' => 'XYZ']),
        ];
        foreach ($bad as $why => $k) {
            $this->post(route('licence.check'), ['licence_key' => $k])->assertSessionHas('licence_error');
            $this->post(route('licence.activate'), ['password' => 'Admin@123', 'confirm' => '1']);
            $this->assertSame('unlicensed', $this->state(), "Refused: $why");
        }
        $this->assertGreaterThanOrEqual(count($bad), ActivityLog::where('module', 'licence')->where('action', 'rejected')->count());
    }

    public function test_test_keys_allowed_only_when_switched_on(): void
    {
        config(['campussetu.licence.allow_test_keys' => true]);
        $this->loginAs('admin');
        $this->activate($this->key(['kid' => 'LIC-TEST-20990101-unittest00000000']))->assertSessionHas('success');
        $this->get(route('licence.index'))->assertSee('TEST licence');
    }

    public function test_key_bound_to_this_installation_is_accepted(): void
    {
        $this->loginAs('admin');
        $id = (new LicenceService)->installationId();
        $this->activate($this->key(['installation_id' => $id]))->assertSessionHas('success');
        $this->assertSame('active', $this->state());
    }

    public function test_renewal_older_key_and_other_tenant_rules(): void
    {
        $this->loginAs('admin');
        $this->activate($this->key(['issued_at' => now()->subDays(10)->toDateString()]))->assertSessionHas('success');
        // An older key cannot replace a newer one.
        $this->post(route('licence.check'), ['licence_key' => $this->key(['issued_at' => now()->subDays(20)->toDateString()])])->assertSessionHas('licence_error');
        // Renewal with a newer key works and the old one goes to history.
        $this->activate($this->key(['valid_until' => now()->addYears(2)->toDateString(), 'licence_no' => 'L-UT-2']))->assertSessionHas('success');
        $s = (new LicenceService)->status();
        $this->assertSame('L-UT-2', $s['licence']['licence_no']);
        $this->assertCount(1, $s['history']);

        // A key for another Tenant: refused for a Trust Admin, allowed for the Super Admin with a warning.
        $other = $this->key(['tenant_id' => 'CSE-000002', 'licensee' => 'OTHER TRUST']);
        $this->loginAs('trust');
        $this->post(route('licence.check'), ['licence_key' => $other])->assertSessionHas('licence_error');
        $this->loginAs('admin');
        $this->post(route('licence.check'), ['licence_key' => $other]);
        $this->get(route('licence.index'))->assertSee('different Tenant ID');
    }

    /* ------------------------------------------------------------------ states (P2) */

    public function test_grace_and_expiry_never_lock_data(): void
    {
        $this->loginAs('admin');
        $this->activate($this->key(['issued_at' => now()->subMonths(2)->toDateString(), 'valid_until' => now()->subDays(5)->toDateString()]))->assertSessionHas('success');
        $this->assertSame('grace', $this->state());
        $this->get(route('dashboard'))->assertOk()->assertSee('Grace period');

        $svc = new LicenceService;
        $lic = $svc->status()['licence'];
        $this->assertSame('expired', $svc->stateFor($lic, now()->addDays(40))['state']);
        $this->assertSame('active', $svc->stateFor($lic, now()->subDays(10))['state']);

        // Expired: everything still opens.
        $this->travel(40)->days();
        $this->assertSame('expired', $this->state());
        foreach (['dashboard', 'students.index', 'backups.index', 'licence.index'] as $r) {
            $this->get(route($r))->assertOk();
        }
        $this->get(route('dashboard'))->assertSee('grace period is over');
    }

    public function test_changed_licence_file_shows_invalid(): void
    {
        $this->loginAs('admin');
        $this->activate($this->key())->assertSessionHas('success');
        $f = storage_path('app/licence/licence.json');
        $data = json_decode(file_get_contents($f), true);
        $data['key'] = $this->key([], 'other');
        file_put_contents($f, json_encode($data));
        $this->assertSame('invalid', $this->state());
        $this->get(route('dashboard'))->assertOk()->assertSee('not valid any more');
    }
}
