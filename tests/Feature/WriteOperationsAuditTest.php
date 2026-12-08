<?php

namespace Tests\Feature;

use App\Models;
use App\Models\User;
use App\Support\Tenancy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/** Pre-delivery audit: data-changing screens that the module tests did not yet exercise. */
class WriteOperationsAuditTest extends TestCase
{
    private function collegeB(): int
    {
        return (int) Models\College::withoutGlobalScopes()->orderByDesc('id')->value('id');
    }

    public function test_student_and_staff_attendance_are_saved_and_validated(): void
    {
        $admin = $this->loginAs('collegeadmin');
        $student = Models\Student::whereNotNull('class_id')->where('college_id', $admin->college_id)->firstOrFail();
        $date = now()->subDay()->toDateString();

        $this->post(route('attendance.students.save'), ['class_id' => $student->class_id, 'date' => $date, 'status' => [$student->id => 'absent']])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('absent', Models\AttendanceRecord::where('student_id', $student->id)->latest('id')->value('status'));

        // future date and another college's class are refused
        $this->post(route('attendance.students.save'), ['class_id' => $student->class_id, 'date' => now()->addDays(3)->toDateString(), 'status' => [$student->id => 'present']])
            ->assertSessionHasErrors('date');
        $classB = Models\SchoolClass::withoutGlobalScope('college')->where('college_id', $this->collegeB())->value('id');
        $this->post(route('attendance.students.save'), ['class_id' => $classB, 'date' => $date, 'status' => [$student->id => 'present']])
            ->assertSessionHasErrors('class_id');

        // staff attendance: own employee saved, other college's employee silently ignored
        $emp = Models\Employee::where('college_id', $admin->college_id)->firstOrFail();
        $empB = Models\Employee::withoutGlobalScope('college')->where('college_id', $this->collegeB())->firstOrFail();
        $day = now()->subDays(40)->toDateString();
        $this->post(route('attendance.staff.save'), ['date' => $day, 'status' => [$emp->id => 'half_day', $empB->id => 'absent']])->assertSessionHasNoErrors();
        $this->assertSame('half_day', Models\StaffAttendance::where('employee_id', $emp->id)->whereDate('attendance_date', $day)->value('status'));
        $this->assertFalse(Models\StaffAttendance::withoutGlobalScope('college')->where('employee_id', $empB->id)->whereDate('attendance_date', $day)->exists());
    }

    public function test_student_status_change_and_document_upload(): void
    {
        $admin = $this->loginAs('collegeadmin');
        $student = Models\Student::where('college_id', $admin->college_id)->where('status', 'active')->firstOrFail();

        $this->post(route('students.status', $student), ['status' => 'suspended'])->assertSessionHasErrors('remarks');
        $this->post(route('students.status', $student), ['status' => 'suspended', 'remarks' => 'Audit check'])->assertSessionHasNoErrors();
        $this->assertSame('suspended', $student->fresh()->status);
        $this->assertTrue(Models\StudentHistory::where('student_id', $student->id)->where('event', 'status')->exists());

        $type = array_key_first(Models\AdmissionApplication::DOCUMENT_TYPES);
        $before = Models\StudentDocument::where('student_id', $student->id)->count();
        $this->post(route('students.documents.upload', $student), ['document_type' => $type, 'file' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php')])
            ->assertSessionHasErrors('file');
        $this->post(route('students.documents.upload', $student), ['document_type' => $type, 'file' => UploadedFile::fake()->create('tc.pdf', 50, 'application/pdf')])
            ->assertSessionHasNoErrors();
        $doc = Models\StudentDocument::where('student_id', $student->id)->latest('id')->first();
        $this->assertSame($before + 1, Models\StudentDocument::where('student_id', $student->id)->count());
        $this->assertStringNotContainsString('public', str_replace('\\', '/', $doc->file_path));
        // the stored file is served only through the authorised route
        $this->get(route('files.studentDocument', $doc))->assertOk();
        $this->loginAs('librarian');
        $this->get(route('files.studentDocument', $doc))->assertForbidden();
    }

    public function test_user_administration_rules(): void
    {
        $admin = $this->loginAs('collegeadmin');
        $faculty = User::where('email', 'faculty@campussetu.local')->firstOrFail();
        $otherCollegeUser = User::where('email', 'sitadmin@campussetu.local')->firstOrFail();

        $this->post(route('users.toggle', $faculty))->assertRedirect();
        $this->assertFalse($faculty->fresh()->is_active);
        $this->post(route('users.toggle', $faculty))->assertRedirect();
        $this->assertTrue($faculty->fresh()->is_active);

        $this->assertContains($this->post(route('users.toggle', $admin))->getStatusCode(), [422]);
        $this->assertContains($this->post(route('users.toggle', $otherCollegeUser))->getStatusCode(), [403, 404]);
        $this->assertTrue($otherCollegeUser->fresh()->is_active);

        $this->post(route('users.resetPassword', $faculty), ['password' => 'weak'])->assertSessionHasErrors('password');
        $this->post(route('users.resetPassword', $faculty), ['password' => 'Faculty2026x'])->assertSessionHasNoErrors();
        $this->assertTrue($faculty->fresh()->must_change_password);

        // role permissions are global: only the Super Admin may change them
        $role = Models\Role::where('slug', 'faculty')->firstOrFail();
        $this->put(route('roles.update', $role), ['permissions' => []])->assertForbidden();
        $this->loginAs('admin');
        $perm = Models\Permission::where('slug', 'library.view')->value('id');
        $this->put(route('roles.update', $role), ['permissions' => [$perm]])->assertRedirect();
        $this->assertSame(['library.view'], $role->permissions()->pluck('slug')->all());
        $this->put(route('roles.update', Models\Role::where('slug', 'super-admin')->first()), ['permissions' => []])->assertForbidden();
    }

    public function test_invoice_and_certificate_cancellation_and_fine_waiver(): void
    {
        $this->loginAs('collegeadmin');
        $paid = Models\StudentInvoice::whereHas('payments', fn ($q) => $q->where('status', 'success'))->firstOrFail();
        $this->post(route('fees.invoices.cancel', $paid), ['reason' => 'Audit'])->assertSessionHas('error');
        $this->assertNotSame('cancelled', $paid->fresh()->status);

        $unpaid = Models\StudentInvoice::whereDoesntHave('payments')->where('status', '!=', 'cancelled')->first();
        if ($unpaid) {
            $this->post(route('fees.invoices.cancel', $unpaid), [])->assertSessionHasErrors('reason');
            $this->post(route('fees.invoices.cancel', $unpaid), ['reason' => 'Duplicate invoice'])->assertSessionHasNoErrors();
            $this->assertSame('cancelled', $unpaid->fresh()->status);
            $this->assertEquals(0, (float) $unpaid->fresh()->balance_amount);
        }

        $cert = Models\Certificate::where('status', '!=', 'cancelled')->firstOrFail();
        $this->post(route('certificates.cancel', $cert), ['reason' => 'x'])->assertSessionHasErrors('reason');
        $this->post(route('certificates.cancel', $cert), ['reason' => 'Issued in error'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $cert->fresh()->status);

        $fine = Models\LibraryFine::where('status', 'unpaid')->first();
        if (! $fine) {
            $issue = Models\BookIssue::firstOrFail();
            $fine = Models\LibraryFine::create(['college_id' => $issue->college_id, 'book_issue_id' => $issue->id, 'student_id' => $issue->student_id,
                'employee_id' => $issue->employee_id, 'days_late' => 3, 'amount' => 6, 'status' => 'unpaid']);
        }
        $this->loginAs('librarian');
        $this->post(route('library.fines.waive', $fine))->assertRedirect();
        $this->assertSame('waived', $fine->fresh()->status);
    }

    public function test_forgot_password_does_not_reveal_accounts_and_reset_link_works(): void
    {
        Notification::fake();
        $a = $this->post(route('password.email'), ['email' => 'nobody@nowhere.test'])->assertRedirect();
        $b = $this->post(route('password.email'), ['email' => 'hr@campussetu.local'])->assertRedirect();
        $this->assertSame($a->getSession()->get('success'), $b->getSession()->get('success'));

        $user = User::where('email', 'hr@campussetu.local')->firstOrFail();
        $token = Password::createToken($user);
        $this->post(route('password.update'), ['token' => 'wrong', 'email' => $user->email, 'password' => 'NewHr2026x', 'password_confirmation' => 'NewHr2026x'])
            ->assertSessionHasErrors('email');
        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => 'NewHr2026x', 'password_confirmation' => 'NewHr2026x'])
            ->assertRedirect(route('login'));
        $this->post('/login', ['login' => $user->email, 'password' => 'NewHr2026x'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_college_switch_and_public_status_lookup_are_restricted(): void
    {
        $this->loginAs('collegeadmin');
        $this->post(route('college.switch'), ['college_id' => $this->collegeB()])->assertForbidden();
        $this->loginAs('trust');
        $this->post(route('college.switch'), ['college_id' => $this->collegeB()])->assertRedirect(route('dashboard'));

        auth()->logout();
        Tenancy::flush();
        $app = Models\AdmissionApplication::withoutGlobalScopes()->firstOrFail();
        $wrong = $this->post(route('apply.status.lookup'), ['application_no' => $app->application_no, 'dob' => '1900-01-01']);
        $this->assertNotContains($wrong->getStatusCode(), [500]);
        $this->assertNull(session('applicant_app_id'));
        $this->post(route('apply.status.lookup'), ['application_no' => $app->application_no, 'dob' => $app->dob->toDateString()]);
        $this->assertSame($app->id, session('applicant_app_id'));
    }

    public function test_college_settings_update(): void
    {
        $admin = $this->loginAs('collegeadmin');
        $college = Models\College::findOrFail($admin->college_id);
        $this->put(route('settings.update'), ['section' => 'college', 'name' => ''])->assertSessionHasErrors('name');
        $this->put(route('settings.update'), ['section' => 'college', 'name' => $college->name, 'phone' => '020-11112222', 'email' => 'office@college.test',
            'logo' => UploadedFile::fake()->create('logo.php', 5, 'application/x-php')])->assertSessionHasErrors('logo');
        $this->put(route('settings.update'), ['section' => 'college', 'name' => $college->name, 'phone' => '020-11112222', 'email' => 'office@college.test',
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200)])->assertSessionHasNoErrors();
        $college->refresh();
        $this->assertSame('020-11112222', $college->phone);
        $this->assertNotEmpty($college->logo);
        @unlink(public_path($college->logo));
    }

    public function test_user_edit_cannot_escalate_roles_or_move_user_to_another_college(): void
    {
        $admin = $this->loginAs('collegeadmin');
        $faculty = User::where('email', 'faculty@campussetu.local')->firstOrFail();
        $base = ['name' => $faculty->name, 'email' => $faculty->email, 'username' => $faculty->username, 'is_active' => 1];
        $superId = Models\Role::where('slug', 'super-admin')->value('id');
        $trustId = Models\Role::where('slug', 'trust-admin')->value('id');
        $hodId = Models\Role::where('slug', 'hod')->value('id');

        $this->put(route('users.update', $faculty), $base + ['college_id' => $admin->college_id, 'roles' => [$superId]])->assertSessionHasErrors('roles.0');
        $this->put(route('users.update', $faculty), $base + ['college_id' => $admin->college_id, 'roles' => [$trustId]])->assertSessionHasErrors('roles.0');
        $this->put(route('users.update', $faculty), $base + ['college_id' => $this->collegeB(), 'roles' => [$hodId]])->assertSessionHasErrors('college_id');
        $this->assertFalse($faculty->fresh()->isSuperAdmin());
        $this->assertSame($admin->college_id, $faculty->fresh()->college_id);

        $this->put(route('users.update', $faculty), $base + ['college_id' => $admin->college_id, 'roles' => [$hodId], 'phone' => '9876500001'])->assertSessionHasNoErrors();
        $this->assertSame(['hod'], $faculty->fresh()->roles->pluck('slug')->all());
    }

    public function test_admission_cancellation_student_login_and_delete_rules(): void
    {
        $this->loginAs('collegeadmin');
        $admitted = Models\AdmissionApplication::where('status', 'admitted')->whereNotNull('student_id')->firstOrFail();
        $this->post(route('admissions.cancel', $admitted), [])->assertSessionHasErrors('reason');
        $this->post(route('admissions.cancel', $admitted), ['reason' => 'Parent request'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $admitted->fresh()->status);
        $this->assertSame('cancelled', Models\Student::withoutGlobalScopes()->find($admitted->student_id)->status);
        $this->post(route('admissions.cancel', $admitted), ['reason' => 'Again'])->assertSessionHasErrors('status');

        // portal login: created once, must change password, second attempt refused
        $student = Models\Student::whereNotIn('id', User::whereNotNull('student_id')->pluck('student_id'))->firstOrFail();
        $this->post(route('students.createLogin', $student))->assertRedirect();
        $login = User::where('student_id', $student->id)->firstOrFail();
        $this->assertTrue($login->must_change_password);
        $this->assertTrue($login->hasRole('student'));
        $this->assertSame(422, $this->post(route('students.createLogin', $student))->getStatusCode());

        // a student with fee payments cannot be deleted; one without is soft-deleted
        $payer = Models\Student::whereHas('payments', fn ($q) => $q->where('status', 'success'))->firstOrFail();
        $this->assertSame(422, $this->delete(route('students.destroy', $payer))->getStatusCode());
        $this->assertNull($payer->fresh()->deleted_at);
        $free = Models\Student::whereDoesntHave('payments')->firstOrFail();
        $this->delete(route('students.destroy', $free))->assertRedirect(route('students.index'));
        $this->assertSoftDeleted('students', ['id' => $free->id]);
    }
}
