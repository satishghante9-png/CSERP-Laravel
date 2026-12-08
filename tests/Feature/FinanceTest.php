<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AccountHead;
use App\Models\AccountTransaction;
use App\Models\BankAccount;
use App\Models\Course;
use App\Models\FeeCategory;
use App\Models\FeeStructure;
use App\Models\Income;
use App\Models\Payment;
use App\Models\PaymentReceipt;
use App\Models\Student;
use App\Models\StudentInvoice;
use Tests\TestCase;

/** Fee structures, invoices, collection, receipts, concessions, cancellation and the cash / bank books. */
class FinanceTest extends TestCase
{
    protected function newInvoice(float $a = 30000, float $b = 5000): StudentInvoice
    {
        $this->loginAs('accountant');
        $student = Student::where('status', 'active')->first();
        $cats = FeeCategory::take(2)->get();
        $year = AcademicYear::where('is_current', true)->first();
        $this->post(route('fees.structures.store'), [
            'name' => 'Test Structure '.uniqid(), 'academic_year_id' => $year->id, 'course_id' => $student->course_id, 'year_no' => 1, 'is_active' => 1,
            'items' => [$cats[0]->id => $a, $cats[1]->id => $b],
            'installments' => [['name' => 'First', 'due_date' => now()->addDays(10)->toDateString(), 'amount' => $a], ['name' => 'Second', 'due_date' => now()->addDays(90)->toDateString(), 'amount' => $b]],
        ])->assertSessionHasNoErrors();
        $structure = FeeStructure::latest('id')->first();
        $this->assertEquals($a + $b, (float) $structure->total_amount);
        $this->post(route('fees.invoices.store'), ['admission_no' => $student->admission_no, 'fee_structure_id' => $structure->id])->assertSessionHasNoErrors();

        return StudentInvoice::where('fee_structure_id', $structure->id)->firstOrFail();
    }

    public function test_structure_installments_must_match_total(): void
    {
        $this->loginAs('accountant');
        $cat = FeeCategory::first();
        $this->post(route('fees.structures.store'), [
            'name' => 'Bad', 'academic_year_id' => AcademicYear::first()->id, 'course_id' => Course::first()->id, 'year_no' => 1,
            'items' => [$cat->id => 10000], 'installments' => [['name' => 'One', 'due_date' => now()->toDateString(), 'amount' => 9000]],
        ])->assertSessionHasErrors('installments');
    }

    public function test_invoice_collection_receipt_and_ledger(): void
    {
        $inv = $this->newInvoice();
        $this->assertSame('unpaid', $inv->status);
        $this->assertEquals(35000, (float) $inv->balance_amount);
        $this->assertCount(2, $inv->items);

        // duplicate invoice for the same structure is refused
        $this->post(route('fees.invoices.store'), ['admission_no' => $inv->student->admission_no, 'fee_structure_id' => $inv->fee_structure_id])->assertSessionHasErrors();

        // partial cash payment
        $cashBefore = AccountTransaction::where('book', 'cash')->sum('amount');
        $this->post(route('fees.collect', $inv), ['amount' => 10000, 'mode' => 'cash', 'payment_date' => now()->toDateString()])->assertSessionHasNoErrors()->assertRedirect();
        $inv->refresh();
        $this->assertSame('partial', $inv->status);
        $this->assertEquals(10000, (float) $inv->paid_amount);
        $this->assertEquals(25000, (float) $inv->balance_amount);
        $payment = Payment::where('student_invoice_id', $inv->id)->firstOrFail();
        $receipt = PaymentReceipt::where('payment_id', $payment->id)->firstOrFail();
        $this->assertNotEmpty($receipt->receipt_no);
        $this->assertStringContainsString('Ten Thousand', $receipt->amount_in_words);
        $this->assertEquals($cashBefore + 10000, AccountTransaction::where('book', 'cash')->sum('amount'));

        // overpayment is refused
        $this->post(route('fees.collect', $inv), ['amount' => 30000, 'mode' => 'cash', 'payment_date' => now()->toDateString()])->assertSessionHasErrors('amount');
        // non-cash payment needs bank + reference
        $this->post(route('fees.collect', $inv), ['amount' => 5000, 'mode' => 'upi', 'payment_date' => now()->toDateString()])->assertSessionHasErrors(['bank_account_id', 'reference_no']);
        // future date refused
        $this->post(route('fees.collect', $inv), ['amount' => 5000, 'mode' => 'cash', 'payment_date' => now()->addDay()->toDateString()])->assertSessionHasErrors('payment_date');

        // UPI payment completes the invoice and goes to the bank book
        $bank = BankAccount::first();
        $this->post(route('fees.collect', $inv), ['amount' => 25000, 'mode' => 'upi', 'payment_date' => now()->toDateString(), 'bank_account_id' => $bank->id, 'reference_no' => 'UPI123456'])->assertSessionHasNoErrors();
        $inv->refresh();
        $this->assertSame('paid', $inv->status);
        $this->assertEquals(0, (float) $inv->balance_amount);
        $this->assertTrue(AccountTransaction::where('book', 'bank')->where('bank_account_id', $bank->id)->where('amount', 25000)->exists());

        // receipt PDF
        $pdf = $this->get(route('fees.receipt', $payment));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertSame(1, $receipt->fresh()->print_count);

        // receipt numbers are unique
        $this->assertSame(PaymentReceipt::withoutGlobalScopes()->count(), PaymentReceipt::withoutGlobalScopes()->distinct('receipt_no')->count('receipt_no'));
    }

    public function test_payment_cancellation_reverses_invoice_and_ledger(): void
    {
        $inv = $this->newInvoice();
        $this->post(route('fees.collect', $inv), ['amount' => 12000, 'mode' => 'cash', 'payment_date' => now()->toDateString()]);
        $payment = Payment::where('student_invoice_id', $inv->id)->firstOrFail();
        $this->post(route('fees.payments.cancel', $payment), ['reason' => 'x'])->assertSessionHasErrors('reason');
        $this->post(route('fees.payments.cancel', $payment), ['reason' => 'Cheque bounced / wrong entry'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $payment->fresh()->status);
        $this->assertSame('cancelled', $payment->receipt->fresh()->status);
        $inv->refresh();
        $this->assertEquals(0, (float) $inv->paid_amount);
        $this->assertEquals(35000, (float) $inv->balance_amount);
        $this->assertSame('unpaid', $inv->status);
        $this->assertTrue(AccountTransaction::where('direction', 'debit')->where('source_id', $payment->id)->where('amount', 12000)->exists());
        // cannot cancel twice
        $this->post(route('fees.payments.cancel', $payment), ['reason' => 'again please'])->assertSessionHasErrors();
    }

    public function test_cashier_without_cancel_permission_cannot_cancel(): void
    {
        $payment = Payment::where('status', 'success')->firstOrFail();
        $this->loginAs('collegeadmin'); // has fees.collect but not fees.cancel
        $this->post(route('fees.payments.cancel', $payment), ['reason' => 'Trying to cancel'])->assertForbidden();
        $this->assertSame('success', $payment->fresh()->status);
    }

    public function test_concession_reduces_payable_amount(): void
    {
        $inv = $this->newInvoice(20000, 0.01);
        $this->post(route('fees.concessions.store', $inv), ['type' => 'percentage', 'value' => 10, 'reason' => 'Sibling concession'])->assertSessionHasNoErrors();
        $inv->refresh();
        $this->assertEquals(2000, (float) $inv->concession_amount);
        $this->assertEquals(18000.01, (float) $inv->net_amount);
        $this->post(route('fees.concessions.store', $inv), ['type' => 'fixed', 'value' => 999999, 'reason' => 'Too much concession'])->assertSessionHasErrors('value');
    }

    public function test_income_and_expense_are_posted_to_books_and_removed_on_delete(): void
    {
        $this->loginAs('accountant');
        $head = AccountHead::where('type', 'income')->first() ?? AccountHead::create(['name' => 'Donation', 'type' => 'income']);
        $this->post(route('accounts.incomes.store'), ['account_head_id' => $head->id, 'date' => now()->toDateString(), 'amount' => 5100, 'mode' => 'cash', 'party' => 'Alumni'])->assertSessionHasNoErrors();
        $income = Income::latest('id')->first();
        $this->assertTrue(AccountTransaction::where('source_type', Income::class)->where('source_id', $income->id)->where('direction', 'credit')->exists());
        $this->get(route('accounts.cashbook'))->assertOk()->assertSee('5,100');
        $this->delete(route('accounts.incomes.destroy', $income))->assertRedirect();
        $this->assertFalse(AccountTransaction::where('source_type', Income::class)->where('source_id', $income->id)->exists());

        $exp = AccountHead::where('type', 'expense')->first() ?? AccountHead::create(['name' => 'Electricity', 'type' => 'expense']);
        $this->post(route('accounts.expenses.store'), ['account_head_id' => $exp->id, 'date' => now()->toDateString(), 'amount' => 1500, 'mode' => 'cash'])->assertSessionHasNoErrors();
        $this->assertTrue(AccountTransaction::where('direction', 'debit')->where('amount', 1500)->exists());
    }

    public function test_financial_records_cannot_be_reached_by_unauthorised_roles(): void
    {
        $inv = StudentInvoice::first();
        foreach (['faculty', 'librarian', 'exam', 'documents'] as $who) {
            $this->loginAs($who);
            $this->get(route('fees.invoices.show', $inv))->assertForbidden();
            $this->get(route('accounts.cashbook'))->assertForbidden();
            $this->get(route('reports.show', 'fee-collection'))->assertForbidden();
        }
    }

    public function test_bulk_invoice_generation_skips_already_invoiced(): void
    {
        $this->loginAs('accountant');
        $structure = FeeStructure::where('is_active', true)->first();
        $this->post(route('fees.structures.generate', $structure))->assertRedirect();
        $count = StudentInvoice::where('fee_structure_id', $structure->id)->where('status', '!=', 'cancelled')->count();
        $this->post(route('fees.structures.generate', $structure))->assertRedirect();
        $this->assertSame($count, StudentInvoice::where('fee_structure_id', $structure->id)->where('status', '!=', 'cancelled')->count());
    }
}
