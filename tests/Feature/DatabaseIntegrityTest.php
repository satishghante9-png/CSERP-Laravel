<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Services\SequenceService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Schema, relationships, constraints and financial consistency of the demo data. */
class DatabaseIntegrityTest extends TestCase
{
    public function test_all_required_tables_exist(): void
    {
        $required = ['users', 'roles', 'permissions', 'permission_role', 'role_user', 'trusts', 'colleges', 'campuses', 'academic_years', 'departments', 'courses',
            'semesters', 'classes', 'divisions', 'subjects', 'settings', 'activity_logs', 'login_histories', 'admission_applications', 'admission_documents',
            'document_verifications', 'eligibility_records', 'admission_approvals', 'merit_lists', 'merit_list_entries', 'students', 'student_addresses', 'student_parents',
            'student_documents', 'student_enrollments', 'student_histories', 'academic_calendar_events', 'faculty_allocations', 'timetables', 'timetable_entries',
            'attendance', 'attendance_records', 'examinations', 'exam_subjects', 'marks', 'results', 'grades', 'fee_categories', 'fee_structures', 'fee_structure_items',
            'fee_installments', 'student_invoices', 'student_invoice_items', 'payments', 'payment_receipts', 'concessions', 'scholarships', 'bank_accounts', 'account_heads',
            'incomes', 'expenses', 'account_transactions', 'designations', 'employees', 'staff_attendance', 'leave_types', 'leaves', 'salary_structures', 'payroll_records',
            'book_categories', 'books', 'book_issues', 'book_returns', 'library_fines', 'certificate_types', 'certificates', 'system_notifications', 'notification_reads',
            'message_logs', 'backups', 'sequences'];
        foreach ($required as $t) {
            $this->assertTrue(Schema::hasTable($t), "Table {$t} missing");
        }
    }

    public function test_foreign_keys_are_defined(): void
    {
        $count = DB::selectOne('SELECT COUNT(*) c FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()')->c;
        $this->assertGreaterThan(150, $count, 'Expected the schema to be protected by foreign keys');
        $fk = DB::selectOne("SELECT DELETE_RULE r FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME='payments' AND REFERENCED_TABLE_NAME='student_invoices'");
        $this->assertSame('RESTRICT', $fk->r, 'Payments must never be deleted together with an invoice');
    }

    public function test_tables_use_innodb_for_transactions(): void
    {
        $others = DB::select("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND ENGINE <> 'InnoDB'");
        $this->assertSame([], $others);
    }

    public function test_admission_number_is_unique(): void
    {
        $s = Student::withoutGlobalScopes()->first();
        $this->expectException(QueryException::class);
        DB::table('students')->insert(array_merge(collect($s->getAttributes())->except(['id', 'student_uid', 'application_id'])->all(), ['student_uid' => 'X-'.uniqid()]));
    }

    public function test_course_with_students_cannot_be_deleted(): void
    {
        $course = Course::withoutGlobalScopes()->whereHas('students')->first() ?? Course::withoutGlobalScopes()->find(Student::withoutGlobalScopes()->value('course_id'));
        $this->expectException(QueryException::class);
        DB::table('courses')->where('id', $course->id)->delete();
    }

    public function test_student_delete_is_soft(): void
    {
        $s = Student::withoutGlobalScopes()->doesntHave('invoices')->first() ?? Student::withoutGlobalScopes()->first();
        $s->delete();
        $this->assertSoftDeleted('students', ['id' => $s->id]);
    }

    public function test_sequence_numbers_never_repeat(): void
    {
        $seq = app(SequenceService::class);
        $cid = Student::withoutGlobalScopes()->value('college_id');
        $numbers = collect(range(1, 50))->map(fn () => $seq->generate($cid, 'test_seq', 'T/{CODE}/{YEAR}/{SEQ:4}'));
        $this->assertSame(50, $numbers->unique()->count());
    }

    public function test_invoice_balances_are_consistent_with_payments(): void
    {
        foreach (StudentInvoice::withoutGlobalScopes()->where('status', '!=', 'cancelled')->get() as $inv) {
            $paid = Payment::withoutGlobalScopes()->where('student_invoice_id', $inv->id)->where('status', 'success')->sum('amount');
            $this->assertEqualsWithDelta((float) $paid, (float) $inv->paid_amount, 0.01, "Paid mismatch on {$inv->invoice_no}");
            $this->assertEqualsWithDelta((float) $inv->gross_amount - (float) $inv->concession_amount - (float) $inv->scholarship_amount, (float) $inv->net_amount, 0.01, "Net mismatch on {$inv->invoice_no}");
            $this->assertEqualsWithDelta((float) $inv->net_amount - (float) $inv->paid_amount, (float) $inv->balance_amount, 0.01, "Balance mismatch on {$inv->invoice_no}");
        }
    }

    public function test_every_successful_payment_has_a_receipt_and_ledger_entry(): void
    {
        foreach (Payment::withoutGlobalScopes()->where('status', 'success')->get() as $p) {
            $this->assertTrue($p->receipt()->withoutGlobalScopes()->exists(), "Payment {$p->id} without receipt");
            $this->assertTrue(DB::table('account_transactions')->where('source_type', Payment::class)->where('source_id', $p->id)->exists(), "Payment {$p->id} not in books");
        }
    }

    public function test_demo_data_relationships_load(): void
    {
        $s = Student::withoutGlobalScopes()->with(['course', 'schoolClass', 'academicYear', 'college', 'invoices', 'father', 'documents', 'enrollments'])->first();
        $this->assertNotNull($s->course);
        $this->assertNotNull($s->college);
        $this->assertNotNull($s->academicYear);
        $this->assertNotNull($s->college->trust);
    }
}
