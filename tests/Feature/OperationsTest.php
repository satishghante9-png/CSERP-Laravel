<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookIssue;
use App\Models\Certificate;
use App\Models\CertificateType;
use App\Models\Employee;
use App\Models\Examination;
use App\Models\ExamSubject;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\LibraryFine;
use App\Models\Mark;
use App\Models\PayrollRecord;
use App\Models\Result;
use App\Models\Role;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SystemNotification;
use App\Models\User;
use Tests\TestCase;

/** Examinations, library, HR / payroll / leave, certificates and notifications. */
class OperationsTest extends TestCase
{
    public function test_examination_marks_results_and_publishing(): void
    {
        $this->loginAs('exam');
        $student = Student::where('status', 'active')->whereNotNull('class_id')->first();
        $this->post(route('exams.store'), ['name' => 'Unit Test I', 'academic_year_id' => $student->academic_year_id, 'course_id' => $student->course_id,
            'class_id' => $student->class_id, 'exam_type' => 'internal', 'start_date' => now()->toDateString(), 'end_date' => now()->addDays(3)->toDateString()])->assertSessionHasNoErrors();
        $exam = Examination::latest('id')->first();
        $subject = Subject::where('course_id', $student->course_id)->first();
        $this->post(route('exams.subjects.store', $exam), ['subject_id' => $subject->id, 'max_theory' => 60, 'max_internal' => 20, 'max_practical' => 20, 'passing_percent' => 40])->assertSessionHasNoErrors();
        $es = ExamSubject::where('examination_id', $exam->id)->first();

        $students = $exam->studentsQuery()->get();
        $this->assertGreaterThan(0, $students->count());
        // marks above maximum are rejected
        $this->post(route('exams.marks.save', $es), ['marks' => [$student->id => ['theory' => 75]]])->assertSessionHasErrors();
        $marks = $students->mapWithKeys(fn ($s, $i) => [$s->id => ['theory' => $i === 0 ? 10 : 50, 'internal' => 15, 'practical' => 15, 'absent' => 0]])->all();
        $this->post(route('exams.marks.save', $es), ['marks' => $marks])->assertSessionHasNoErrors();
        $this->assertSame($students->count(), Mark::where('exam_subject_id', $es->id)->count());

        $this->post(route('exams.compute', $exam))->assertRedirect(route('exams.results', $exam));
        $this->assertSame($students->count(), Result::where('examination_id', $exam->id)->count());
        $top = Result::where('examination_id', $exam->id)->orderBy('rank')->first();
        $this->assertEquals(1, $top->rank);
        $this->assertEquals(80, (float) $top->percentage);

        $this->post(route('exams.publish', $exam))->assertRedirect();
        $this->assertSame('published', $exam->fresh()->status);
        // published exams are locked
        $this->post(route('exams.marks.save', $es), ['marks' => $marks]);
        $this->delete(route('exams.destroy', $exam))->assertStatus(422);
        $this->get(route('exams.marksheet', [$exam, $top->student_id]))->assertOk();
    }

    public function test_library_issue_limit_return_and_fine(): void
    {
        $this->loginAs('librarian');
        $cat = BookCategory::first();
        $this->post(route('library.books.store'), ['book_category_id' => $cat->id, 'accession_no' => 'ACC-T-1', 'title' => 'Test Driven Laravel', 'quantity' => 1])->assertSessionHasNoErrors();
        $book = Book::where('accession_no', 'ACC-T-1')->firstOrFail();
        $this->assertSame(1, $book->available_quantity);
        $student = Student::where('status', 'active')->first();
        LibraryFine::where('student_id', $student->id)->update(['status' => 'paid']);
        BookIssue::where('student_id', $student->id)->where('status', 'issued')->update(['status' => 'returned']);

        $this->post(route('library.issue'), ['accession_no' => 'ACC-T-1', 'borrower_type' => 'student', 'borrower_code' => $student->admission_no,
            'issue_date' => now()->subDays(20)->toDateString(), 'due_date' => now()->subDays(5)->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame(0, $book->fresh()->available_quantity);
        // no copy left
        $this->post(route('library.issue'), ['accession_no' => 'ACC-T-1', 'borrower_type' => 'student', 'borrower_code' => $student->admission_no])->assertSessionHasErrors('book_id');
        // cannot delete a book that is out
        $this->delete(route('library.books.destroy', $book));
        $this->assertNotNull($book->fresh());

        $issue = BookIssue::where('book_id', $book->id)->where('status', 'issued')->firstOrFail();
        $this->post(route('library.return', $issue), ['condition' => 'good'])->assertSessionHasNoErrors();
        $this->assertSame(1, $book->fresh()->available_quantity);
        $fine = LibraryFine::where('book_issue_id', $issue->id)->firstOrFail();
        $this->assertEquals(5 * (float) setting('library_fine_per_day', 2, $book->college_id), (float) $fine->amount);
        $this->post(route('library.fines.pay', $fine))->assertSessionHasNoErrors();
        $this->assertSame('paid', $fine->fresh()->status);
    }

    public function test_employee_salary_payroll_and_leave(): void
    {
        $this->loginAs('hr');
        $this->post(route('employees.store'), ['first_name' => 'Kiran', 'last_name' => 'Joshi', 'gender' => 'male', 'staff_type' => 'teaching', 'employment_type' => 'permanent',
            'status' => 'active', 'phone' => '9876512345', 'pan_no' => 'ABCDE1234F', 'ifsc_code' => 'SBIN0001234'])->assertSessionHasNoErrors();
        $emp = Employee::where('phone', '9876512345')->firstOrFail();
        $this->assertNotEmpty($emp->employee_code);
        $this->post(route('employees.store'), ['first_name' => 'Bad', 'staff_type' => 'teaching', 'employment_type' => 'permanent', 'status' => 'active', 'pan_no' => '1234'])->assertSessionHasErrors('pan_no');

        $this->put(route('employees.salary', $emp), ['basic' => 30000, 'da' => 6000, 'hra' => 3000, 'pf' => 1800, 'professional_tax' => 200])->assertSessionHasNoErrors();
        $month = now()->subMonth();
        $this->post(route('payroll.generate'), ['year' => $month->year, 'month' => $month->month])->assertSessionHasNoErrors();
        $rec = PayrollRecord::where('employee_id', $emp->id)->where('year', $month->year)->where('month', $month->month)->firstOrFail();
        $this->assertEquals(39000, (float) $rec->gross_salary);
        $this->assertEquals(37000, (float) $rec->net_salary);
        $this->post(route('payroll.pay', $rec), ['mode' => 'cash'])->assertSessionHasNoErrors();
        $this->assertSame('paid', $rec->fresh()->status);
        $this->post(route('payroll.pay', $rec), ['mode' => 'cash'])->assertSessionHasErrors();
        $this->get(route('payroll.slip', $rec))->assertOk();
        // future month refused
        $this->post(route('payroll.generate'), ['year' => now()->addYear()->year, 'month' => 1]);
        $this->assertFalse(PayrollRecord::where('year', now()->addYear()->year)->exists());

        // create login for the employee and apply leave as that user
        $faculty = Role::firstWhere('slug', 'faculty');
        $this->post(route('employees.createLogin', $emp), ['email' => 'kiran@example.com', 'role_id' => $faculty->id])->assertSessionHasNoErrors()->assertRedirect();
        $user = User::where('email', 'kiran@example.com')->firstOrFail();
        $this->assertTrue($user->must_change_password);
        $user->update(['must_change_password' => false]);
        $this->actingAs($user);
        $type = LeaveType::where('college_id', $emp->college_id)->first();
        $this->post(route('leaves.store'), ['leave_type_id' => $type->id, 'from_date' => now()->addDays(2)->toDateString(), 'to_date' => now()->addDays(3)->toDateString(), 'reason' => 'Family function'])->assertSessionHasNoErrors();
        $leave = Leave::where('employee_id', $emp->id)->firstOrFail();
        $this->assertEquals(2, (float) $leave->days);
        $this->post(route('leaves.store'), ['leave_type_id' => $type->id, 'from_date' => now()->addDays(3)->toDateString(), 'to_date' => now()->addDays(4)->toDateString(), 'reason' => 'Overlap'])->assertSessionHasErrors('from_date');

        $this->loginAs('hr');
        $this->post(route('leaves.decide', $leave), ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame('approved', $leave->fresh()->status);
    }

    public function test_certificate_issue_and_leaving_certificate_marks_student_left(): void
    {
        $this->loginAs('collegeadmin');
        $student = Student::where('status', 'active')->whereHas('user')->first() ?? Student::where('status', 'active')->first();
        $bonafide = CertificateType::where('college_id', $student->college_id)->where('code', 'bonafide')->firstOrFail();
        $this->post(route('certificates.preview'), ['student_id' => $student->id, 'certificate_type_id' => $bonafide->id, 'purpose' => 'Bank loan'])
            ->assertOk()->assertSee($student->full_name)->assertSee('Bank loan');
        $this->post(route('certificates.store'), ['student_id' => $student->id, 'certificate_type_id' => $bonafide->id, 'purpose' => 'Bank loan'])->assertRedirect();
        $cert = Certificate::where('student_id', $student->id)->latest('id')->firstOrFail();
        $this->assertStringStartsWith('BONAFIDE/', $cert->certificate_no);
        $this->get(route('certificates.pdf', $cert))->assertOk();

        $lc = CertificateType::where('college_id', $student->college_id)->where('code', 'leaving')->firstOrFail();
        $this->post(route('certificates.store'), ['student_id' => $student->id, 'certificate_type_id' => $lc->id, 'reason' => 'Completed course', 'leaving_date' => now()->toDateString(), 'mark_left' => 1])->assertRedirect();
        $this->assertSame('left', $student->fresh()->status);
        // a second LC is refused
        $this->post(route('certificates.store'), ['student_id' => $student->id, 'certificate_type_id' => $lc->id])->assertSessionHasErrors('certificate_type_id');
        // XSS in the editable text is neutralised
        $this->post(route('certificates.store'), ['student_id' => $student->id, 'certificate_type_id' => $bonafide->id, 'content' => '<script>alert(1)</script>Hello']);
        $this->assertStringNotContainsString('<script>', Certificate::latest('id')->first()->content);
    }

    public function test_notification_reaches_audience_and_can_be_read(): void
    {
        $this->loginAs('collegeadmin');
        $this->post(route('notifications.store'), ['title' => 'Holiday notice', 'message' => 'College closed on Monday', 'type' => 'info', 'audience' => 'students', 'send_sms' => 1])->assertRedirect();
        $n = SystemNotification::where('title', 'Holiday notice')->firstOrFail();
        $this->assertTrue(\App\Models\MessageLog::where('system_notification_id', $n->id)->where('channel', 'sms')->exists(), 'SMS logged');

        $student = $this->loginAs('student');
        $this->get(route('notifications.index'))->assertSee('Holiday notice');
        $this->post(route('notifications.read', $n))->assertRedirect();
        $this->assertTrue($n->readers()->where('users.id', $student->id)->exists());

        $this->loginAs('accountant'); // staff, not targeted
        $this->get(route('notifications.index'))->assertDontSee('Holiday notice');
    }
}
