<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\College;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Trust;
use App\Models\User;
use Tests\TestCase;

/**
 * v1.0.1 management decisions of 8 Dec 2026:
 * - BLOCKER-1 Option B: one Trust per installation (D3 / D7), enforced in the backend;
 * - M1: "All colleges" never silently copies settings to every college; bulk changes are an explicit,
 *   previewed and confirmed action limited to the ticked fields and the user's own colleges.
 */
class OneTrustAndSettingsScopeTest extends TestCase
{
    protected function trust(): Trust
    {
        return Trust::withoutGlobalScopes()->orderBy('id')->firstOrFail();
    }

    /** @return int[] the two demo colleges of the installation's trust */
    protected function ownColleges(): array
    {
        return College::withoutGlobalScopes()->where('trust_id', $this->trust()->id)->orderBy('id')->pluck('id')->all();
    }

    protected function snapshot(): array
    {
        return [
            'trust' => collect($this->trust()->fresh()->getAttributes())->except('updated_at')->all(),
            'trusts' => Trust::withoutGlobalScopes()->count(),
            'colleges' => College::withoutGlobalScopes()->count(),
            'students' => Student::withoutGlobalScopes()->count(),
            'users' => User::count(),
            'roles' => Role::count(),
        ];
    }

    protected function setOwn(int $collegeId, array $values): void
    {
        foreach ($values as $k => $v) {
            Setting::put($k, $v, $collegeId, 'receipt');
        }
    }

    protected function own(int $collegeId, string $key): ?string
    {
        return Setting::where('college_id', $collegeId)->where('key', $key)->value('value');
    }

    /* ================================================================== A. one Trust per installation */

    public function test_second_trust_creation_is_rejected_and_the_existing_trust_is_unchanged(): void
    {
        $before = $this->snapshot();
        $this->loginAs('admin');

        $this->get('/masters/trusts/create')->assertRedirect(route('masters.index', 'trusts'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'only one Trust per installation'));
        $this->post('/masters/trusts', ['name' => 'Second Trust', 'code' => 'SEC2', 'is_active' => 1])
            ->assertSessionHasErrors(['name' => 'This installation already has a trust ('.$this->trust()->name.'). CampusSetuERP allows only one Trust per installation: add more colleges under the existing trust. A different Trust or organisation needs its own separate installation.']);

        $this->assertFalse(Trust::withoutGlobalScopes()->where('code', 'SEC2')->exists());
        $this->assertSame($before, $this->snapshot(), 'Existing trust and all related records must be unchanged');
    }

    public function test_trusts_page_explains_the_rule_and_hides_add_new(): void
    {
        $this->loginAs('admin');
        $this->get('/masters/trusts')->assertOk()
            ->assertSee('One Trust per installation')
            ->assertDontSee(route('masters.create', 'trusts'));
    }

    public function test_the_first_trust_can_still_be_created_on_a_fresh_installation(): void
    {
        Trust::withoutGlobalScopes()->get()->each->delete(); // soft delete only (rolled back after the test): simulates an installation without a trust
        $this->loginAs('admin');
        $this->post('/masters/trusts', ['name' => 'First Trust', 'code' => 'FIRST1', 'is_active' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, Trust::withoutGlobalScope('access')->count());
        // and immediately afterwards a second one is refused again
        $this->post('/masters/trusts', ['name' => 'Another', 'code' => 'ANOTHER1', 'is_active' => 1])->assertSessionHasErrors('name');
        $this->assertSame(1, Trust::withoutGlobalScope('access')->count());
    }

    public function test_multiple_colleges_can_still_be_created_under_the_one_trust(): void
    {
        $trust = $this->trust();
        $me = $this->loginAs('trust');
        foreach (['NEWC1', 'NEWC2'] as $code) {
            $this->post('/masters/colleges', ['trust_id' => $trust->id, 'name' => "New College {$code}", 'code' => $code, 'is_active' => 1])
                ->assertSessionHasNoErrors()->assertRedirect();
        }
        $this->loginAs('admin');
        $this->post('/masters/colleges', ['trust_id' => $trust->id, 'name' => 'New College NEWC3', 'code' => 'NEWC3', 'is_active' => 1])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(3, College::withoutGlobalScopes()->whereIn('code', ['NEWC1', 'NEWC2', 'NEWC3'])->where('trust_id', $me->trust_id)->count());
        $this->assertSame(1, Trust::withoutGlobalScopes()->count());
    }

    public function test_unauthorised_users_cannot_create_another_trust(): void
    {
        Role::where('slug', 'college-admin')->firstOrFail()->permissions()
            ->attach(\App\Models\Permission::where('slug', 'institution.manage')->value('id'));
        $before = $this->snapshot();
        foreach (['trust', 'collegeadmin', 'accountant', 'faculty'] as $who) {
            $this->loginAs($who);
            $this->post('/masters/trusts', ['name' => "Trust by {$who}", 'code' => 'X'.strtoupper(substr($who, 0, 5)), 'is_active' => 1])->assertForbidden();
            $this->get('/masters/trusts/create')->assertForbidden();
        }
        $this->assertSame($before, $this->snapshot());
    }

    /* ================================================================== B. M1: settings scope */

    public function test_all_colleges_plain_save_by_a_trust_admin_changes_nothing(): void
    {
        [$a, $b] = $this->ownColleges();
        $this->setOwn($a, ['receipt_prefix' => 'AAA', 'receipt_footer' => 'Footer A']);
        $this->setOwn($b, ['receipt_prefix' => 'BBB', 'receipt_footer' => 'Footer B']);
        $global = Setting::whereNull('college_id')->where('key', 'receipt_prefix')->value('value');
        $rows = Setting::count();

        $this->loginAs('trust');
        $this->post('/switch-college', ['college_id' => '']);
        $this->get('/settings?tab=receipt')->assertOk()->assertSee('Apply to several colleges')->assertDontSee('Save Installation Defaults');
        $this->put('/settings', ['section' => 'receipt', 'receipt_prefix' => 'TRUSTA', 'receipt_footer' => 'X', 'receipt_signatory' => 'Y'])
            ->assertRedirect()->assertSessionHas('error');

        $this->assertSame('AAA', $this->own($a, 'receipt_prefix'));
        $this->assertSame('Footer A', $this->own($a, 'receipt_footer'));
        $this->assertSame('BBB', $this->own($b, 'receipt_prefix'));
        $this->assertSame('Footer B', $this->own($b, 'receipt_footer'));
        $this->assertSame($global, Setting::whereNull('college_id')->where('key', 'receipt_prefix')->value('value'));
        $this->assertSame($rows, Setting::count(), 'No settings row may be written');
    }

    public function test_editing_one_college_leaves_other_colleges_settings_unchanged(): void
    {
        [$a, $b] = $this->ownColleges();
        $this->setOwn($b, ['receipt_prefix' => 'BBB', 'receipt_footer' => 'Footer B', 'receipt_signatory' => 'Sig B']);
        $this->loginAs('trust');
        $this->post('/switch-college', ['college_id' => $a]);
        $this->put('/settings', ['section' => 'receipt', 'receipt_prefix' => 'NEWA', 'receipt_footer' => 'Footer new', 'receipt_signatory' => 'Sig new'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('NEWA', $this->own($a, 'receipt_prefix'));
        $this->assertSame(['BBB', 'Footer B', 'Sig B'], [$this->own($b, 'receipt_prefix'), $this->own($b, 'receipt_footer'), $this->own($b, 'receipt_signatory')]);
    }

    public function test_installation_defaults_saved_by_the_super_admin_do_not_override_college_values(): void
    {
        [$a] = $this->ownColleges();
        $this->setOwn($a, ['receipt_prefix' => 'AAA']);
        $this->loginAs('admin');
        $this->post('/switch-college', ['college_id' => '']);
        $this->put('/settings', ['section' => 'receipt', 'receipt_prefix' => 'GLOBAL', 'receipt_footer' => 'f', 'receipt_signatory' => 's'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('GLOBAL', Setting::whereNull('college_id')->where('key', 'receipt_prefix')->value('value'));
        $this->assertSame('AAA', $this->own($a, 'receipt_prefix'));
        Setting::flushCache();
        $this->assertSame('AAA', Setting::get('receipt_prefix', null, $a), 'The college keeps its own value');
    }

    public function test_bulk_apply_needs_preview_and_confirmation_and_changes_only_selected_fields_and_colleges(): void
    {
        [$a, $b] = $this->ownColleges();
        $this->setOwn($a, ['receipt_prefix' => 'AAA', 'receipt_footer' => 'Footer A', 'receipt_signatory' => 'Sig A']);
        $this->setOwn($b, ['receipt_prefix' => 'BBB', 'receipt_footer' => 'Footer B', 'receipt_signatory' => 'Sig B']);
        $this->loginAs('trust');
        $this->post('/switch-college', ['college_id' => '']);
        $this->get('/settings/bulk?section=receipt')->assertOk()->assertSee('Preview changes');

        $payload = ['section' => 'receipt', 'fields' => ['receipt_prefix'], 'colleges' => [$a],
            'values' => ['receipt_prefix' => 'BULK', 'receipt_footer' => 'MUST NOT BE APPLIED', 'receipt_signatory' => 'MUST NOT BE APPLIED']];
        $preview = $this->post('/settings/bulk/preview', $payload)->assertOk()->assertSee('AAA')->assertSee('BULK')->assertSee('will change')->getContent();
        $this->assertSame('AAA', $this->own($a, 'receipt_prefix'), 'Preview must not change anything');
        $this->assertSame(1, preg_match('/name="token" value="([a-f0-9]{64})"/', $preview, $m));
        $token = $m[1];

        // no confirmation -> nothing applied
        $this->post('/settings/bulk/apply', $payload + ['token' => $token])->assertSessionHasErrors('confirm');
        // values changed after the preview -> nothing applied
        $tampered = array_replace_recursive($payload, ['values' => ['receipt_prefix' => 'OTHER']]);
        $this->post('/settings/bulk/apply', $tampered + ['token' => $token, 'confirm' => 1])->assertSessionHas('error');
        // colleges changed after the preview -> nothing applied
        $this->post('/settings/bulk/apply', array_replace($payload, ['colleges' => [$a, $b]]) + ['token' => $token, 'confirm' => 1])->assertSessionHas('error');
        $this->assertSame('AAA', $this->own($a, 'receipt_prefix'));
        $this->assertSame('BBB', $this->own($b, 'receipt_prefix'));

        // confirmed and matching the preview -> applied to the ticked field of the ticked college only
        $this->post('/settings/bulk/apply', $payload + ['token' => $token, 'confirm' => 1])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame('BULK', $this->own($a, 'receipt_prefix'));
        $this->assertSame('Footer A', $this->own($a, 'receipt_footer'));
        $this->assertSame('Sig A', $this->own($a, 'receipt_signatory'));
        $this->assertSame(['BBB', 'Footer B', 'Sig B'], [$this->own($b, 'receipt_prefix'), $this->own($b, 'receipt_footer'), $this->own($b, 'receipt_signatory')]);

        $log = ActivityLog::withoutGlobalScopes()->where('module', 'settings')->where('action', 'bulk_apply')->latest('id')->firstOrFail();
        $this->assertSame(['receipt_prefix'], $log->properties['fields']);
        $this->assertSame([$a], $log->properties['colleges']);
    }

    public function test_bulk_values_are_validated_with_the_normal_rules(): void
    {
        [$a] = $this->ownColleges();
        $this->loginAs('trust');
        $this->post('/settings/bulk/preview', ['section' => 'admission', 'fields' => ['admission_no_format'], 'colleges' => [$a],
            'values' => ['admission_no_format' => 'NO-SEQUENCE']])->assertSessionHasErrors('values.admission_no_format');
        $this->post('/settings/bulk/preview', ['section' => 'receipt', 'fields' => ['not_a_setting'], 'colleges' => [$a], 'values' => []])
            ->assertSessionHasErrors('fields.0');
        $this->post('/settings/bulk/preview', ['section' => 'receipt', 'fields' => [], 'colleges' => [$a]])->assertSessionHasErrors('fields');
    }

    public function test_another_trusts_settings_cannot_be_changed(): void
    {
        // A second trust can no longer be created through the application. It is inserted directly here to prove
        // defence in depth: even in an (unsupported) database holding two trusts, nothing crosses the boundary.
        $other = Trust::withoutGlobalScopes()->create(['name' => 'Legacy Other Trust', 'code' => 'LOT'.random_int(100, 999), 'is_active' => true]);
        $otherCollege = College::withoutGlobalScopes()->create(['trust_id' => $other->id, 'name' => 'Legacy Other College', 'code' => 'LOC'.random_int(100, 999), 'is_active' => true]);
        $this->setOwn($otherCollege->id, ['receipt_prefix' => 'OTHER']);
        [$a] = $this->ownColleges();

        $this->loginAs('trust');
        $this->get('/settings/bulk?section=receipt')->assertOk()->assertDontSee('Legacy Other College');
        $payload = ['section' => 'receipt', 'fields' => ['receipt_prefix'], 'colleges' => [$otherCollege->id], 'values' => ['receipt_prefix' => 'HIJACK']];
        $this->post('/settings/bulk/preview', $payload)->assertSessionHasErrors('colleges.0');
        $this->post('/settings/bulk/apply', $payload + ['token' => str_repeat('a', 64), 'confirm' => 1])->assertSessionHasErrors('colleges.0');
        $this->post('/settings/bulk/apply', array_replace($payload, ['colleges' => [$a, $otherCollege->id]]) + ['token' => str_repeat('a', 64), 'confirm' => 1])
            ->assertSessionHasErrors('colleges.1');
        $this->post('/switch-college', ['college_id' => $otherCollege->id])->assertForbidden();

        $this->assertSame('OTHER', $this->own($otherCollege->id, 'receipt_prefix'));
    }

    public function test_college_admin_bulk_is_limited_to_their_own_college(): void
    {
        [$a, $b] = $this->ownColleges();
        $this->setOwn($b, ['receipt_prefix' => 'BBB']);
        $me = $this->loginAs('collegeadmin');
        $this->assertContains($me->college_id, [$a, $b]);
        $otherOwn = $me->college_id === $a ? $b : $a;
        $this->get('/settings')->assertOk()->assertDontSee('Apply to several colleges');
        $this->post('/settings/bulk/preview', ['section' => 'receipt', 'fields' => ['receipt_prefix'], 'colleges' => [$otherOwn], 'values' => ['receipt_prefix' => 'X']])
            ->assertSessionHasErrors('colleges.0');
        if ($otherOwn === $b) {
            $this->assertSame('BBB', $this->own($b, 'receipt_prefix'));
        }
    }

    public function test_existing_permissions_and_user_accounts_remain_functional(): void
    {
        $before = $this->snapshot();
        foreach (['admin', 'trust', 'collegeadmin', 'accountant', 'faculty'] as $who) {
            $this->loginAs($who);
            $this->get('/dashboard')->assertOk();
        }
        $this->loginAs('admin');
        foreach (['/users', '/roles', '/masters/trusts', '/masters/colleges', '/settings', '/settings/bulk?section=library'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->loginAs('collegeadmin');
        $this->get('/settings?tab=library')->assertOk()->assertSee('Save Settings for this College');
        $this->get('/users')->assertOk();
        $this->loginAs('accountant');
        $this->get('/settings')->assertForbidden();
        $this->get('/settings/bulk')->assertForbidden();
        $this->post('/settings/bulk/apply', [])->assertForbidden();
        $this->assertSame($before, $this->snapshot());
    }
}
