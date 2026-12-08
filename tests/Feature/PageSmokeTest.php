<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use App\Models\Backup;
use App\Models\Certificate;
use App\Models\Employee;
use App\Models\Examination;
use App\Models\ExamSubject;
use App\Models\FeeStructure;
use App\Models\MeritList;
use App\Models\Payment;
use App\Models\PayrollRecord;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\Timetable;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Opens every screen of the application and fails on any server error. */
class PageSmokeTest extends TestCase
{
    /** All GET routes that need no parameter. */
    protected function simplePages(): array
    {
        $skip = ['logout', 'login', 'password.request', 'password.reset', 'apply.success', 'masters.options', 'portal.*', 'apply.courses'];
        $urls = [];
        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true) || $route->parameterNames() || ! $route->getName()) {
                continue;
            }
            if (collect($skip)->contains(fn ($p) => \Illuminate\Support\Str::is($p, $route->getName())) || str_starts_with($route->uri(), '_') || str_starts_with($route->uri(), 'storage') || str_starts_with($route->uri(), 'up')) {
                continue;
            }
            $urls[$route->getName()] = '/'.ltrim($route->uri(), '/');
        }

        return $urls;
    }

    /** Pages that need a record id, filled from the demo data. */
    protected function recordPages(): array
    {
        $inv = StudentInvoice::withoutGlobalScopes()->whereHas('payments')->first();
        $exam = Examination::withoutGlobalScopes()->first();
        $res = \App\Models\Result::where('examination_id', $exam->id)->first();

        $tt = Timetable::withoutGlobalScopes()->first();

        return array_filter([
            $tt ? route('timetables.show', $tt) : null,
            route('admissions.show', AdmissionApplication::withoutGlobalScopes()->first()),
            route('admissions.edit', AdmissionApplication::withoutGlobalScopes()->where('status', 'submitted')->first() ?? AdmissionApplication::withoutGlobalScopes()->first()),
            route('admissions.print', AdmissionApplication::withoutGlobalScopes()->first()),
            route('admissions.merit.show', MeritList::withoutGlobalScopes()->first()),
            route('students.show', Student::withoutGlobalScopes()->first()),
            route('students.edit', Student::withoutGlobalScopes()->first()),
            route('students.idCard', Student::withoutGlobalScopes()->first()),
            route('exams.show', $exam), route('exams.edit', $exam), route('exams.results', $exam),
            route('exams.results', [$exam, 'format' => 'pdf']), route('exams.results', [$exam, 'format' => 'xlsx']),
            route('exams.marks', ExamSubject::where('examination_id', $exam->id)->first()),
            route('exams.marksheet', [$exam, $res->student_id]),
            route('fees.structures.show', FeeStructure::withoutGlobalScopes()->first()),
            route('fees.structures.edit', FeeStructure::withoutGlobalScopes()->first()),
            route('fees.invoices.show', $inv),
            route('fees.receipt', Payment::withoutGlobalScopes()->first()),
            route('fees.payments.index', ['format' => 'xlsx']),
            route('fees.outstanding', ['format' => 'pdf']), route('fees.outstanding', ['format' => 'xlsx']),
            route('accounts.cashbook', ['format' => 'pdf']), route('accounts.bankbook', ['format' => 'xlsx']),
            route('accounts.daily', ['format' => 'pdf']),
            route('employees.show', Employee::withoutGlobalScopes()->first()),
            route('employees.edit', Employee::withoutGlobalScopes()->first()),
            route('payroll.slip', PayrollRecord::withoutGlobalScopes()->first()),
            route('payroll.index', ['year' => now()->year, 'month' => now()->month, 'format' => 'xlsx']),
            route('certificates.pdf', Certificate::withoutGlobalScopes()->first()),
            route('certificates.create', ['admission_no' => Student::withoutGlobalScopes()->first()->admission_no]),
            route('users.edit', 2),
            route('roles.edit', 3),
            route('masters.index', 'colleges'), route('masters.create', 'courses'), route('masters.index', 'subjects'),
            route('masters.index', 'fee-categories'), route('masters.index', 'certificate-types'),
            route('attendance.students.report', ['class_id' => \App\Models\SchoolClass::withoutGlobalScopes()->first()->id, 'month' => now()->format('Y-m')]),
        ]);
    }

    public function test_every_page_opens_for_super_admin(): void
    {
        $this->loginAs('admin');
        $failures = [];
        foreach (array_merge(array_values($this->simplePages()), $this->recordPages()) as $url) {
            $status = $this->get($url)->getStatusCode();
            if ($status >= 500 || $status === 404) {
                $failures[] = "{$status} {$url}";
            }
        }
        $this->assertSame([], $failures, "Pages failing:\n".implode("\n", $failures));
    }

    public function test_every_page_opens_for_college_admin_with_active_college(): void
    {
        $this->loginAs('collegeadmin');
        $failures = [];
        foreach (array_merge(array_values($this->simplePages()), $this->recordPages()) as $url) {
            $status = $this->get($url)->getStatusCode();
            if ($status >= 500) {
                $failures[] = "{$status} {$url}";
            }
        }
        $this->assertSame([], $failures, "Pages failing:\n".implode("\n", $failures));
    }

    public function test_every_report_opens_in_html_pdf_and_excel(): void
    {
        $this->loginAs('collegeadmin');
        $exam = Examination::first();
        $class = \App\Models\SchoolClass::first();
        foreach (['student-register', 'course-wise', 'college-wise', 'admissions', 'attendance', 'exam-results', 'library', 'staff', 'staff-attendance', 'payroll',
            'fee-collection', 'daily-collection', 'outstanding', 'income-expense'] as $key) {
            $params = ['examination_id' => $exam->id, 'class_id' => $class->id, 'from' => now()->subYear()->toDateString(), 'to' => now()->toDateString()];
            $this->get(route('reports.show', [$key] + $params))->assertOk();
            $pdf = $this->get(route('reports.show', [$key, 'format' => 'pdf'] + $params));
            $pdf->assertOk();
            $this->assertStringContainsString('application/pdf', $pdf->headers->get('Content-Type'), "{$key} PDF");
            $xlsx = $this->get(route('reports.show', [$key, 'format' => 'xlsx'] + $params));
            $xlsx->assertOk();
            $this->assertStringContainsString('spreadsheetml', $xlsx->headers->get('Content-Type'), "{$key} Excel");
        }
    }

    public function test_student_portal_pages_open(): void
    {
        $user = $this->loginAs('student');
        $this->get(route('dashboard'))->assertRedirect(route('portal.profile'));
        foreach (['portal.profile', 'portal.fees', 'portal.attendance', 'portal.results', 'portal.timetable', 'notifications.index'] as $name) {
            $this->get(route($name))->assertOk();
        }
        $payment = Payment::withoutGlobalScopes()->where('student_id', $user->student_id)->first();
        if ($payment) {
            $this->get(route('portal.receipt', $payment))->assertOk();
        }
    }

    public function test_backup_page_opens(): void
    {
        $this->loginAs('admin');
        $this->get(route('backups.index'))->assertOk();
    }
}
