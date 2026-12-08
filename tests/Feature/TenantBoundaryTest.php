<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AdmissionDocument;
use App\Models\College;
use App\Models\Employee;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\Trust;
use App\Models\User;
use App\Support\Tenancy;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * v1.0.1 security corrections (approved decisions A1, P6, Q1/Q2 context):
 * rank-based user management, trust / college boundaries, settings scope, export audit logging
 * and preservation of the customer-owned Local Super Admin.
 */
class TenantBoundaryTest extends TestCase
{
    /** A second, unrelated trust with one college and its own Trust Admin. */
    protected function otherTrust(): array
    {
        $trust = Trust::withoutGlobalScopes()->create(['name' => 'Other Trust (test)', 'code' => 'OTT'.random_int(100, 999), 'is_active' => true]);
        $college = College::withoutGlobalScopes()->create(['trust_id' => $trust->id, 'name' => 'Other Trust College (test)', 'code' => 'OTC'.random_int(100, 999), 'is_active' => true]);
        $admin = $this->makeUser('othertrust@campussetu.local', 'trust-admin', null, $trust->id);

        return [$trust, $college, $admin];
    }

    protected function makeUser(string $email, string $role, ?int $collegeId, ?int $trustId): User
    {
        $u = User::create(['name' => 'Test '.$role, 'email' => $email, 'password' => 'Secret123', 'college_id' => $collegeId, 'trust_id' => $trustId, 'is_active' => true]);
        $u->roles()->sync([Role::where('slug', $role)->value('id')]);

        return $u;
    }

    /* ------------------------------------------------------------------ A. user management */

    public function test_college_admin_cannot_see_edit_or_reset_the_trust_admin(): void
    {
        $trustAdmin = User::where('email', 'trust@campussetu.local')->firstOrFail();
        $hash = $trustAdmin->password;
        $this->loginAs('collegeadmin');

        $this->assertStringNotContainsString('trust@campussetu.local', $this->get('/users')->assertOk()->getContent());
        $this->get("/users/{$trustAdmin->id}/edit")->assertForbidden();
        $this->post("/users/{$trustAdmin->id}/reset-password")->assertForbidden();
        $this->put("/users/{$trustAdmin->id}", ['name' => 'X', 'email' => 'hijack@example.com', 'roles' => [Role::where('slug', 'faculty')->value('id')]])->assertForbidden();
        $this->post("/users/{$trustAdmin->id}/toggle")->assertForbidden();
        $this->delete("/users/{$trustAdmin->id}")->assertForbidden();

        $trustAdmin->refresh();
        $this->assertSame($hash, $trustAdmin->password, 'Trust Admin password must be unchanged');
        $this->assertSame('trust@campussetu.local', $trustAdmin->email);
        $this->assertTrue($trustAdmin->is_active);
        $this->assertTrue($trustAdmin->hasRole('trust-admin'));
    }

    public function test_users_cannot_manage_peers_or_superiors_but_can_manage_lower_levels(): void
    {
        $me = $this->loginAs('collegeadmin');
        $peer = $this->makeUser('peer-collegeadmin@campussetu.local', 'college-admin', $me->college_id, $me->trust_id);
        $this->post("/users/{$peer->id}/reset-password")->assertForbidden();
        $this->get("/users/{$peer->id}/edit")->assertForbidden();

        $superAdmin = User::where('username', 'admin')->firstOrFail();
        $this->post("/users/{$superAdmin->id}/reset-password")->assertForbidden();

        $faculty = User::where('email', 'faculty@campussetu.local')->firstOrFail();
        $this->post("/users/{$faculty->id}/reset-password")->assertRedirect();
        $this->assertTrue($faculty->fresh()->must_change_password, 'College Admin may still reset a lower-level user');

        // A Trust Admin cannot reset another Trust Admin of the same trust (peer)
        $trustAdmin = $this->loginAs('trust');
        $peerTrust = $this->makeUser('peer-trust@campussetu.local', 'trust-admin', null, $trustAdmin->trust_id);
        $this->post("/users/{$peerTrust->id}/reset-password")->assertForbidden();
    }

    public function test_login_history_of_the_trust_admin_is_not_visible_to_a_college_admin(): void
    {
        $this->loginAs('collegeadmin');
        $this->assertStringNotContainsString('trust@campussetu.local', $this->get('/login-history')->assertOk()->getContent());
    }

    /* ------------------------------------------------------------------ B. trust and college boundaries */

    public function test_trust_admin_cannot_create_or_delete_trusts(): void
    {
        $this->loginAs('trust');
        $before = Trust::withoutGlobalScopes()->count();
        $this->get('/masters/trusts/create')->assertForbidden();
        $this->post('/masters/trusts', ['name' => 'Invisible Trust', 'code' => 'INV1', 'is_active' => 1])->assertForbidden();
        $own = Trust::withoutGlobalScopes()->firstOrFail();
        $this->delete("/masters/trusts/{$own->id}")->assertForbidden();
        $this->assertSame($before, Trust::withoutGlobalScopes()->count());
    }

    public function test_trust_admin_can_add_a_college_only_to_their_own_trust(): void
    {
        [$otherTrust] = $this->otherTrust();
        $me = $this->loginAs('trust');
        $before = College::withoutGlobalScopes()->count();

        $this->post('/masters/colleges', ['trust_id' => $otherTrust->id, 'name' => 'Sneaky College', 'code' => 'SNEAKY1', 'is_active' => 1])
            ->assertSessionHasErrors('trust_id');
        $this->assertSame($before, College::withoutGlobalScopes()->count());

        $this->post('/masters/colleges', ['trust_id' => $me->trust_id, 'name' => 'New Own College', 'code' => 'OWN1', 'is_active' => 1])->assertRedirect();
        $this->assertTrue(College::withoutGlobalScopes()->where('code', 'OWN1')->where('trust_id', $me->trust_id)->exists());
    }

    public function test_college_admin_cannot_create_colleges_even_with_institution_permission(): void
    {
        $role = Role::where('slug', 'college-admin')->firstOrFail();
        $role->permissions()->attach(\App\Models\Permission::where('slug', 'institution.manage')->value('id'));
        $me = $this->loginAs('collegeadmin');
        $this->post('/masters/colleges', ['trust_id' => $me->trust_id, 'name' => 'X', 'code' => 'XCOL', 'is_active' => 1])->assertForbidden();
        $this->post('/masters/trusts', ['name' => 'X', 'code' => 'XTR', 'is_active' => 1])->assertForbidden();
    }

    public function test_trust_admin_cannot_reach_another_trust_by_url_or_id(): void
    {
        [$otherTrust, $otherCollege, $otherAdmin] = $this->otherTrust();
        $this->loginAs('trust');

        $this->get("/masters/trusts/{$otherTrust->id}/edit")->assertNotFound();
        $this->put("/masters/trusts/{$otherTrust->id}", ['name' => 'Hijacked', 'code' => $otherTrust->code])->assertNotFound();
        $this->get("/masters/colleges/{$otherCollege->id}/edit")->assertNotFound();
        $this->delete("/masters/colleges/{$otherCollege->id}")->assertNotFound();
        $this->post('/switch-college', ['college_id' => $otherCollege->id])->assertForbidden();
        $this->get("/users/{$otherAdmin->id}/edit")->assertForbidden();
        $this->post("/users/{$otherAdmin->id}/reset-password")->assertForbidden();
        $this->assertStringNotContainsString('Other Trust College (test)', $this->get('/masters/colleges')->getContent());
        $this->assertSame('Other Trust (test)', $otherTrust->fresh()->name);
    }

    public function test_other_trust_admin_cannot_open_student_document_fee_or_staff_records(): void
    {
        [, $otherCollege] = $this->otherTrust();
        $student = Student::withoutGlobalScopes()->firstOrFail();
        $invoice = StudentInvoice::withoutGlobalScopes()->firstOrFail();
        $payment = Payment::withoutGlobalScopes()->firstOrFail();
        $document = AdmissionDocument::withoutGlobalScopes()->firstOrFail();
        $employee = Employee::withoutGlobalScopes()->firstOrFail();
        $this->loginAs('othertrust@campussetu.local');

        foreach ([
            "/students/{$student->id}", "/students/{$student->id}/edit", "/students/{$student->id}/id-card",
            "/files/student-photo/{$student->id}", "/files/admission-document/{$document->id}",
            "/fees/invoices/{$invoice->id}", "/fees/receipts/{$payment->id}",
            "/admissions/{$document->application_id}", "/employees/{$employee->id}",
        ] as $url) {
            $this->assertContains($this->get($url)->getStatusCode(), [403, 404], "Other trust must not open {$url}");
        }
        $this->post("/fees/invoices/{$invoice->id}/pay", ['amount' => 1, 'mode' => 'cash'])->assertNotFound();

        // Reports and exports contain only the other trust's own (empty) data
        $this->get('/reports/student-register?format=xlsx')->assertOk();
        $log = ActivityLog::withoutGlobalScopes()->where('module', 'export')->latest('id')->firstOrFail();
        $this->assertSame(0, $log->properties['rows']);
        $this->assertSame([$otherCollege->id], $log->properties['college_ids']);
    }

    /* ------------------------------------------------------------------ C. settings scope */

    public function test_trust_admin_all_colleges_save_reaches_neither_installation_defaults_nor_another_trust(): void
    {
        // M1 decision (8 Dec 2026): an "All colleges" save by a Trust Admin is refused (nothing is copied silently);
        // bulk changes use the separate, confirmed action tested in OneTrustAndSettingsScopeTest.
        [, $otherCollege] = $this->otherTrust();
        $globalBefore = Setting::whereNull('college_id')->where('key', 'receipt_prefix')->value('value');
        $me = $this->loginAs('trust');
        $this->post('/switch-college', ['college_id' => '']);
        $this->put('/settings', ['section' => 'receipt', 'receipt_prefix' => 'TRUSTA', 'receipt_footer' => 'f', 'receipt_signatory' => 's'])
            ->assertRedirect()->assertSessionHas('error');

        $this->assertSame($globalBefore, Setting::whereNull('college_id')->where('key', 'receipt_prefix')->value('value'), 'Installation-wide default must not change');
        $own = College::withoutGlobalScopes()->where('trust_id', $me->trust_id)->pluck('id');
        $this->assertGreaterThanOrEqual(2, $own->count());
        $this->assertSame(0, Setting::whereIn('college_id', $own)->where('value', 'TRUSTA')->count(), 'No college may be changed silently');
        $this->assertNull(Setting::where('college_id', $otherCollege->id)->where('key', 'receipt_prefix')->value('value'), 'Another trust must not be touched');
    }

    public function test_super_admin_all_colleges_still_edits_installation_defaults(): void
    {
        $this->loginAs('admin');
        $this->post('/switch-college', ['college_id' => '']);
        $this->put('/settings', ['section' => 'receipt', 'receipt_prefix' => 'GLOBAL', 'receipt_footer' => 'f', 'receipt_signatory' => 's'])->assertRedirect();
        $this->assertSame('GLOBAL', Setting::whereNull('college_id')->where('key', 'receipt_prefix')->value('value'));
    }

    /* ------------------------------------------------------------------ E. export audit logging */

    public function test_export_log_contains_only_approved_non_personal_metadata(): void
    {
        $student = Student::withoutGlobalScopes()->whereNotNull('phone')->firstOrFail();
        $accountant = $this->loginAs('accountant');
        $search = $student->first_name;
        $this->get('/fees/payments?format=xlsx&from=2026-01-01&to=2026-12-31&q='.urlencode($search))->assertOk();

        $log = ActivityLog::withoutGlobalScopes()->where('module', 'export')->latest('id')->firstOrFail();
        $this->assertSame($accountant->id, $log->user_id);
        $this->assertNotNull($log->created_at);
        $this->assertSame('xlsx', $log->action);
        $this->assertSame(['role', 'export_type', 'format', 'college_ids', 'course_id', 'date_range', 'rows'], array_keys($log->properties));
        $this->assertSame('accountant', $log->properties['role']);
        $this->assertSame('fees.payments.index', $log->properties['export_type']);
        $this->assertSame([$accountant->college_id], $log->properties['college_ids']);
        $this->assertSame(['from' => '2026-01-01', 'to' => '2026-12-31'], $log->properties['date_range']);
        $this->assertIsInt($log->properties['rows']);
        $this->assertNull($log->ip_address);
        $this->assertNull($log->user_agent);

        $raw = json_encode($log->getAttributes(), JSON_UNESCAPED_UNICODE);
        foreach ([$search, $student->last_name, $student->phone, $student->admission_no] as $personal) {
            $this->assertStringNotContainsString((string) $personal, $raw, 'Personal data or search text must never be logged');
        }
    }

    public function test_report_and_document_exports_are_logged_with_report_key_course_and_row_count(): void
    {
        $this->loginAs('collegeadmin');
        $courseId = \App\Models\Course::value('id');
        $this->get("/reports/student-register?format=pdf&course_id={$courseId}")->assertOk();
        $log = ActivityLog::withoutGlobalScopes()->where('module', 'export')->latest('id')->firstOrFail();
        $this->assertSame('reports.show:student-register', $log->properties['export_type']);
        $this->assertSame($courseId, $log->properties['course_id']);
        $this->assertSame(Student::where('course_id', $courseId)->count(), $log->properties['rows']);

        $student = Student::firstOrFail();
        $this->get("/students/{$student->id}/id-card")->assertOk();
        $log = ActivityLog::withoutGlobalScopes()->where('module', 'export')->latest('id')->firstOrFail();
        $this->assertSame('students.idCard', $log->properties['export_type']);
        $this->assertSame(1, $log->properties['rows']);
        $this->assertStringNotContainsString((string) $student->student_uid, json_encode($log->getAttributes()));
    }

    /* ------------------------------------------------------------------ F. customer-owned Local Super Admin */

    public function test_local_super_admin_still_logs_in_and_keeps_full_control(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $admin->forceFill(['password' => Hash::make('OwnerPass123'), 'must_change_password' => false])->save();
        $this->post('/login', ['login' => 'admin', 'password' => 'OwnerPass123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
        Tenancy::flush();
        foreach (['/dashboard', '/users', '/roles', '/backups', '/masters/trusts', '/settings'] as $url) {
            $this->get($url)->assertOk();
        }
        $trustAdmin = User::where('email', 'trust@campussetu.local')->firstOrFail();
        $this->post("/users/{$trustAdmin->id}/reset-password")->assertRedirect();
        $this->assertTrue($trustAdmin->fresh()->must_change_password, 'Super Admin can still reset the Trust Admin');
        $this->assertSame(1, User::whereHas('roles', fn ($r) => $r->where('slug', 'super-admin'))->count(), 'No extra (hidden) super admin exists');
    }
}
