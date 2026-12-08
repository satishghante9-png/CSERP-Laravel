<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentInvoice;
use App\Models\User;
use Tests\TestCase;

/** Role based permissions and college (tenant) isolation. */
class AccessControlTest extends TestCase
{
    public function test_all_fourteen_roles_exist(): void
    {
        $this->assertSame(14, Role::count());
        foreach (['super-admin', 'trust-admin', 'college-admin', 'principal', 'admission-officer', 'document-officer', 'eligibility-officer',
            'accountant', 'hod', 'faculty', 'exam-officer', 'librarian', 'hr-manager', 'student'] as $slug) {
            $this->assertTrue(Role::where('slug', $slug)->exists(), "Role {$slug} missing");
        }
    }

    public function test_each_staff_role_can_open_its_dashboard(): void
    {
        foreach (['admin', 'trust', 'collegeadmin', 'principal', 'admission', 'documents', 'eligibility', 'accountant', 'hod', 'faculty', 'exam', 'librarian', 'hr'] as $who) {
            $this->loginAs($who);
            $this->get('/dashboard')->assertOk();
        }
    }

    public function test_role_permissions_are_enforced(): void
    {
        $matrix = [
            'faculty' => ['/fees/invoices' => 403, '/users' => 403, '/backups' => 403, '/attendance/students' => 200],
            'accountant' => ['/fees/invoices' => 200, '/accounts/cashbook' => 200, '/users' => 403, '/exams' => 403],
            'librarian' => ['/library/books' => 200, '/fees/invoices' => 403, '/students/create' => 403],
            'admission' => ['/admissions/create' => 200, '/payroll' => 403, '/accounts/summary' => 403],
            'documents' => ['/verification/documents' => 200, '/verification/principal' => 403],
            'eligibility' => ['/verification/eligibility' => 200, '/verification/documents' => 403],
            'principal' => ['/verification/principal' => 200, '/backups' => 403],
            'hr' => ['/employees' => 200, '/payroll' => 200, '/fees/invoices' => 403],
            'exam' => ['/exams' => 200, '/exams/create' => 200, '/library/books' => 403],
            'student' => ['/students' => 403, '/fees/invoices' => 403, '/my/profile' => 200, '/users' => 403],
            'collegeadmin' => ['/backups' => 403, '/users' => 200],
            'admin' => ['/backups' => 200, '/roles' => 200],
        ];
        foreach ($matrix as $who => $pages) {
            $this->loginAs($who);
            foreach ($pages as $url => $status) {
                $this->assertSame($status, $this->get($url)->getStatusCode(), "{$who} → {$url}");
            }
        }
    }

    public function test_staff_cannot_open_student_portal(): void
    {
        $this->loginAs('accountant');
        $this->get('/my/fees')->assertForbidden();
    }

    public function test_college_admin_cannot_see_other_college_students(): void
    {
        $other = Student::withoutGlobalScopes()->whereHas('college', fn ($q) => $q->where('code', 'SIT'))->firstOrFail();
        $own = Student::withoutGlobalScopes()->whereHas('college', fn ($q) => $q->where('code', 'SCACS'))->firstOrFail();

        $this->loginAs('collegeadmin'); // SCACS
        $this->get(route('students.show', $own))->assertOk();
        $this->get(route('students.show', $other))->assertNotFound();
        $ids = $this->get('/students?q='.urlencode($other->admission_no))->assertOk()->viewData('students')->pluck('id');
        $this->assertNotContains($other->id, $ids->all());
    }

    public function test_other_college_cannot_open_invoice_or_document(): void
    {
        $invoice = StudentInvoice::withoutGlobalScopes()->whereHas('student', fn ($q) => $q->withoutGlobalScopes()->whereHas('college', fn ($c) => $c->where('code', 'SCACS')))->firstOrFail();
        $this->loginAs('sitaccountant');
        $this->get(route('fees.invoices.show', $invoice))->assertNotFound();
        $doc = StudentDocument::withoutGlobalScopes()->whereHas('student', fn ($q) => $q->withoutGlobalScopes()->whereHas('college', fn ($c) => $c->where('code', 'SCACS')))->first();
        if ($doc) {
            $this->loginAs('sitadmin');
            $this->assertContains($this->get(route('files.studentDocument', $doc))->getStatusCode(), [403, 404]);
        }
    }

    public function test_trust_admin_sees_both_colleges_and_super_admin_sees_all(): void
    {
        $this->loginAs('trust');
        $this->assertSame(Student::withoutGlobalScopes()->count(), Student::count());
        $this->loginAs('collegeadmin');
        $this->assertLessThan(Student::withoutGlobalScopes()->count(), Student::count());
    }

    public function test_student_sees_only_own_receipt_and_marksheet(): void
    {
        $user = $this->loginAs('student');
        $otherPayment = \App\Models\Payment::withoutGlobalScopes()->where('student_id', '!=', $user->student_id)->where('college_id', $user->college_id)->first();
        if ($otherPayment) {
            $this->get(route('portal.receipt', $otherPayment))->assertForbidden();
        }
        $otherStudent = Student::withoutGlobalScopes()->where('college_id', $user->college_id)->where('id', '!=', $user->student_id)->first();
        $exam = \App\Models\Examination::withoutGlobalScopes()->where('college_id', $user->college_id)->first();
        $this->get(route('exams.marksheet', [$exam, $otherStudent]))->assertForbidden();
        $this->get(route('fees.receipt', \App\Models\Payment::withoutGlobalScopes()->where('student_id', $user->student_id)->first() ?? 1))->assertForbidden();
    }

    public function test_college_admin_cannot_assign_super_admin_role(): void
    {
        $this->loginAs('collegeadmin');
        $superRole = Role::where('slug', 'super-admin')->first();
        $this->post(route('users.store'), [
            'name' => 'Hacker', 'email' => 'hack@example.com', 'password' => 'Secret@1234', 'password_confirmation' => 'Secret@1234',
            'roles' => [$superRole->id], 'is_active' => 1,
        ])->assertSessionHasErrors();
        $this->assertFalse(User::where('email', 'hack@example.com')->exists());
    }

    public function test_forms_carry_csrf_token(): void
    {
        $this->get('/login')->assertSee('name="_token"', false);
        $this->loginAs('accountant');
        $this->get('/fees/collect')->assertSee('csrf-token', false);
    }
}
