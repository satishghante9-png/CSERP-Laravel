<?php

namespace App\Services;

use App\Models\Concession;
use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\PaymentReceipt;
use App\Models\Scholarship;
use App\Models\Student;
use App\Models\StudentHistory;
use App\Models\StudentInvoice;
use App\Support\NumberToWords;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All money operations run inside database transactions with row locks so that
 * balances and receipt numbers can never get out of step.
 */
class FeeService
{
    public function __construct(protected SequenceService $seq, protected LedgerService $ledger) {}

    public function generateInvoice(Student $student, FeeStructure $structure, ?string $dueDate = null): StudentInvoice
    {
        return DB::transaction(function () use ($student, $structure, $dueDate) {
            $exists = StudentInvoice::withoutGlobalScopes()->where('student_id', $student->id)->where('fee_structure_id', $structure->id)
                ->where('status', '!=', 'cancelled')->lockForUpdate()->exists();
            if ($exists) {
                throw ValidationException::withMessages(['student' => "An invoice for '{$structure->name}' already exists for {$student->full_name}."]);
            }
            $structure->loadMissing('items.feeCategory', 'installments');
            $gross = round((float) $structure->items->sum('amount'), 2);
            if ($gross <= 0) {
                throw ValidationException::withMessages(['structure' => 'The fee structure has no fee heads / amount.']);
            }
            $invoice = StudentInvoice::withoutGlobalScopes()->create([
                'college_id' => $student->college_id,
                'student_id' => $student->id,
                'academic_year_id' => $structure->academic_year_id,
                'fee_structure_id' => $structure->id,
                'invoice_no' => $this->seq->generate($student->college_id, 'invoice', 'INV/{CODE}/{YEAR}/{SEQ:6}'),
                'invoice_date' => now()->toDateString(),
                'due_date' => $dueDate ?? $structure->installments->first()?->due_date ?? now()->addDays(30)->toDateString(),
                'gross_amount' => $gross,
                'net_amount' => $gross,
                'balance_amount' => $gross,
                'status' => 'unpaid',
                'created_by' => auth()->id(),
            ]);
            foreach ($structure->items as $item) {
                $invoice->items()->create(['fee_category_id' => $item->fee_category_id, 'description' => $item->feeCategory?->name ?? 'Fee', 'amount' => $item->amount]);
            }
            ActivityLogger::log('fees', 'invoice', "Invoice {$invoice->invoice_no} of ".money($gross)." raised for {$student->admission_no}", $invoice);

            return $invoice;
        });
    }

    /** Raise invoices for all active students of the structure's course / year. Returns [created, skipped]. */
    public function bulkGenerate(FeeStructure $structure): array
    {
        $students = Student::withoutGlobalScope('college')->where('college_id', $structure->college_id)->where('course_id', $structure->course_id)
            ->where('status', 'active')
            ->when($structure->student_category, fn ($q) => $q->where('category', $structure->student_category))
            ->where(function ($q) use ($structure) {
                $q->whereHas('schoolClass', fn ($c) => $c->withoutGlobalScopes()->where('year_no', $structure->year_no))
                    ->orWhere(fn ($x) => $x->whereNull('class_id')->where('academic_year_id', $structure->academic_year_id));
            })->get();
        $created = 0;
        $skipped = 0;
        foreach ($students as $s) {
            try {
                $this->generateInvoice($s, $structure);
                $created++;
            } catch (ValidationException) {
                $skipped++;
            }
        }

        return [$created, $skipped];
    }

    public function collectPayment(StudentInvoice $invoice, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $data) {
            $inv = StudentInvoice::withoutGlobalScopes()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $amount = round((float) $data['amount'], 2);
            if ($inv->status === 'cancelled') {
                throw ValidationException::withMessages(['amount' => 'This invoice is cancelled.']);
            }
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Amount must be greater than zero.']);
            }
            if ($amount > (float) $inv->balance_amount + 0.001) {
                throw ValidationException::withMessages(['amount' => 'Amount exceeds the outstanding balance of '.money($inv->balance_amount).'.']);
            }
            $payment = Payment::withoutGlobalScopes()->create([
                'college_id' => $inv->college_id,
                'student_id' => $inv->student_id,
                'student_invoice_id' => $inv->id,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'amount' => $amount,
                'mode' => $data['mode'],
                'bank_account_id' => $data['bank_account_id'] ?? null,
                'reference_no' => $data['reference_no'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'status' => 'success',
                'received_by' => auth()->id(),
            ]);
            $format = setting('receipt_prefix', 'RCPT', $inv->college_id).'/{CODE}/{YEAR}/{SEQ:6}';
            PaymentReceipt::withoutGlobalScopes()->create([
                'college_id' => $inv->college_id,
                'payment_id' => $payment->id,
                'receipt_no' => $this->seq->generate($inv->college_id, 'receipt', $format),
                'receipt_date' => $payment->payment_date,
                'amount' => $amount,
                'amount_in_words' => NumberToWords::rupees($amount),
                'status' => 'valid',
            ]);
            $student = Student::withoutGlobalScopes()->find($inv->student_id);
            $this->ledger->post($inv->college_id, $payment->payment_date, 'credit', $payment->mode, $amount, 'Student Fees',
                "Fee received from {$student?->full_name} ({$student?->admission_no}) against {$inv->invoice_no}", $payment, $payment->bank_account_id);
            $inv->recalculate();
            ActivityLogger::log('fees', 'collect', 'Fee '.money($amount)." collected on {$inv->invoice_no} ({$payment->mode})", $payment);

            return $payment->load('receipt');
        });
    }

    public function cancelPayment(Payment $payment, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $reason) {
            $p = Payment::withoutGlobalScopes()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($p->status === 'cancelled') {
                throw ValidationException::withMessages(['payment' => 'Payment is already cancelled.']);
            }
            $p->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => auth()->id(), 'cancel_reason' => $reason]);
            PaymentReceipt::withoutGlobalScopes()->where('payment_id', $p->id)->update(['status' => 'cancelled']);
            $receiptNo = PaymentReceipt::withoutGlobalScopes()->where('payment_id', $p->id)->value('receipt_no');
            $this->ledger->post($p->college_id, now()->toDateString(), 'debit', $p->mode, (float) $p->amount, 'Fee Refund / Reversal',
                "Reversal of receipt {$receiptNo}: {$reason}", $p, $p->bank_account_id);
            StudentInvoice::withoutGlobalScopes()->whereKey($p->student_invoice_id)->lockForUpdate()->first()?->recalculate();
            ActivityLogger::log('fees', 'cancel_payment', "Payment of ".money($p->amount)." (receipt {$receiptNo}) cancelled: {$reason}", $p);

            return $p;
        });
    }

    public function applyConcession(StudentInvoice $invoice, string $type, float $value, string $reason): Concession
    {
        return DB::transaction(function () use ($invoice, $type, $value, $reason) {
            $inv = StudentInvoice::withoutGlobalScopes()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $amount = round($type === 'percentage' ? $inv->gross_amount * min($value, 100) / 100 : $value, 2);
            if ($amount <= 0 || $amount > (float) $inv->balance_amount + 0.001) {
                throw ValidationException::withMessages(['value' => 'Concession must be more than zero and not exceed the outstanding balance ('.money($inv->balance_amount).').']);
            }
            $c = Concession::withoutGlobalScopes()->create(['college_id' => $inv->college_id, 'student_id' => $inv->student_id, 'student_invoice_id' => $inv->id,
                'type' => $type, 'value' => $value, 'amount' => $amount, 'reason' => $reason, 'approved_by' => auth()->id()]);
            $inv->recalculate();
            StudentHistory::create(['student_id' => $inv->student_id, 'event' => 'concession', 'description' => 'Concession of '.money($amount)." on {$inv->invoice_no}: {$reason}", 'created_by' => auth()->id()]);
            ActivityLogger::log('fees', 'concession', 'Concession '.money($amount)." on {$inv->invoice_no}", $c);

            return $c;
        });
    }

    /** When a scholarship is received it is credited to the invoice and to the ledger. */
    public function receiveScholarship(Scholarship $sch, string $mode = 'bank_transfer', ?int $bankAccountId = null): Scholarship
    {
        return DB::transaction(function () use ($sch, $mode, $bankAccountId) {
            $s = Scholarship::withoutGlobalScopes()->whereKey($sch->id)->lockForUpdate()->firstOrFail();
            if ($s->status === 'received') {
                throw ValidationException::withMessages(['status' => 'Scholarship is already received.']);
            }
            $inv = null;
            if ($s->student_invoice_id) {
                $inv = StudentInvoice::withoutGlobalScopes()->whereKey($s->student_invoice_id)->lockForUpdate()->firstOrFail();
                if ((float) $s->amount > (float) $inv->balance_amount + 0.001) {
                    throw ValidationException::withMessages(['amount' => 'Scholarship exceeds invoice balance ('.money($inv->balance_amount).').']);
                }
            }
            $s->update(['status' => 'received', 'applied_to_invoice' => (bool) $inv]);
            $this->ledger->post($s->college_id, now()->toDateString(), 'credit', $mode, (float) $s->amount, 'Scholarship Received',
                "{$s->scheme_name} for student #{$s->student_id}", $s, $bankAccountId);
            $inv?->recalculate();
            ActivityLogger::log('fees', 'scholarship', "Scholarship {$s->scheme_name} of ".money($s->amount).' received', $s);

            return $s;
        });
    }
}
