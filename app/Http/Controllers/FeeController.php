<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\BankAccount;
use App\Models\Concession;
use App\Models\Course;
use App\Models\FeeCategory;
use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\Scholarship;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Services\ActivityLogger;
use App\Services\ExportService;
use App\Services\FeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FeeController extends Controller
{
    public function __construct(protected FeeService $service) {}

    /* ---------------- Fee structures ---------------- */

    public function structures(Request $request)
    {
        $structures = FeeStructure::with(['course', 'academicYear'])->withCount('invoices')
            ->when($request->filled('course_id'), fn ($q) => $q->where('course_id', $request->course_id))
            ->when($request->filled('academic_year_id'), fn ($q) => $q->where('academic_year_id', $request->academic_year_id))
            ->latest()->paginate($this->perPage())->withQueryString();

        return view('fees.structures.index', ['structures' => $structures, 'courses' => Course::orderBy('name')->get(), 'years' => AcademicYear::orderByDesc('start_date')->get()]);
    }

    public function structureShow(FeeStructure $structure)
    {
        $structure->load(['items.feeCategory', 'installments', 'course', 'academicYear']);
        $invoices = $structure->invoices()->with('student')->latest()->paginate(25);

        return view('fees.structures.show', compact('structure', 'invoices'));
    }

    public function structureCreate()
    {
        return view('fees.structures.form', $this->structureFormData(new FeeStructure(['year_no' => 1, 'is_active' => true])));
    }

    public function structureStore(Request $request)
    {
        $cid = $this->collegeId();
        [$data, $items, $installments] = $this->validateStructure($request, $cid);
        $structure = DB::transaction(function () use ($cid, $data, $items, $installments) {
            $s = FeeStructure::create($data + ['college_id' => $cid, 'total_amount' => array_sum(array_column($items, 'amount'))]);
            $s->items()->createMany($items);
            $s->installments()->createMany($installments);

            return $s;
        });
        ActivityLogger::log('fees', 'structure_create', "Fee structure {$structure->name} created", $structure);

        return redirect()->route('fees.structures.show', $structure)->with('success', 'Fee structure saved.');
    }

    public function structureEdit(FeeStructure $structure)
    {
        return view('fees.structures.form', $this->structureFormData($structure->load(['items', 'installments'])));
    }

    public function structureUpdate(Request $request, FeeStructure $structure)
    {
        [$data, $items, $installments] = $this->validateStructure($request, $structure->college_id);
        if ($structure->invoices()->where('status', '!=', 'cancelled')->exists()
            && abs(array_sum(array_column($items, 'amount')) - (float) $structure->total_amount) > 0.001) {
            throw ValidationException::withMessages(['items' => 'Invoices have already been raised from this structure, so fee amounts cannot be changed. Create a new structure instead.']);
        }
        DB::transaction(function () use ($structure, $data, $items, $installments) {
            $structure->update($data + ['total_amount' => array_sum(array_column($items, 'amount'))]);
            $structure->items()->delete();
            $structure->items()->createMany($items);
            $structure->installments()->delete();
            $structure->installments()->createMany($installments);
        });
        ActivityLogger::log('fees', 'structure_update', "Fee structure {$structure->name} updated", $structure);

        return redirect()->route('fees.structures.show', $structure)->with('success', 'Fee structure updated.');
    }

    public function structureDestroy(FeeStructure $structure)
    {
        if ($structure->invoices()->where('status', '!=', 'cancelled')->exists()) {
            return back()->with('error', 'Invoices exist for this structure. Deactivate it instead of deleting.');
        }
        $structure->delete();
        ActivityLogger::log('fees', 'structure_delete', "Fee structure {$structure->name} deleted", $structure);

        return redirect()->route('fees.structures.index')->with('success', 'Fee structure deleted.');
    }

    public function bulkInvoices(FeeStructure $structure)
    {
        abort_unless($structure->is_active, 422, 'This fee structure is inactive.');
        [$created, $skipped] = $this->service->bulkGenerate($structure);

        return back()->with('success', "{$created} invoices raised. {$skipped} skipped (already invoiced).");
    }

    /* ---------------- Invoices ---------------- */

    public function invoices(Request $request)
    {
        $invoices = StudentInvoice::with(['student', 'academicYear'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('invoice_no', 'like', '%'.$request->q.'%')
                ->orWhereHas('student', fn ($s) => $this->studentSearch($s, $request->q))))
            ->latest('invoice_date')->latest('id')->paginate($this->perPage())->withQueryString();

        return view('fees.invoices.index', ['invoices' => $invoices, 'structures' => FeeStructure::where('is_active', true)->orderBy('name')->get()]);
    }

    public function invoiceShow(StudentInvoice $invoice)
    {
        $invoice->load(['student.course', 'items', 'payments.receipt', 'payments.receiver', 'concessions.approver', 'scholarships', 'academicYear', 'feeStructure']);

        return view('fees.invoices.show', ['invoice' => $invoice, 'modes' => Payment::MODES, 'banks' => BankAccount::pluck('name', 'id')]);
    }

    public function invoiceStore(Request $request)
    {
        $data = $request->validate([
            'admission_no' => ['required_without:student_id', 'nullable', 'string', 'max:40'],
            'student_id' => ['nullable', 'integer'],
            'fee_structure_id' => ['required', 'integer'],
            'due_date' => ['nullable', 'date'],
        ]);
        $student = ! empty($data['student_id']) ? Student::find($data['student_id']) : Student::where('admission_no', trim($data['admission_no']))->first();
        if (! $student) {
            throw ValidationException::withMessages(['admission_no' => 'Student not found (or belongs to another college).']);
        }
        $structure = FeeStructure::where('college_id', $student->college_id)->find($data['fee_structure_id']);
        if (! $structure) {
            throw ValidationException::withMessages(['fee_structure_id' => 'This fee structure does not belong to the student\'s college.']);
        }
        $invoice = $this->service->generateInvoice($student, $structure, $data['due_date'] ?? null);

        return redirect()->route('fees.invoices.show', $invoice)->with('success', "Invoice {$invoice->invoice_no} raised.");
    }

    public function invoiceCancel(Request $request, StudentInvoice $invoice)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        if ($invoice->payments()->where('status', 'success')->exists()) {
            return back()->with('error', 'Cancel the payments on this invoice first.');
        }
        $invoice->update(['status' => 'cancelled', 'balance_amount' => 0, 'remarks' => 'Cancelled: '.$data['reason']]);
        ActivityLogger::log('fees', 'invoice_cancel', "Invoice {$invoice->invoice_no} cancelled: {$data['reason']}", $invoice);

        return back()->with('success', 'Invoice cancelled.');
    }

    /* ---------------- Collection ---------------- */

    public function collectSearch(Request $request)
    {
        $students = collect();
        if ($request->filled('q')) {
            $students = Student::with(['course', 'invoices' => fn ($q) => $q->whereIn('status', ['unpaid', 'partial'])])
                ->where(fn ($s) => $this->studentSearch($s, $request->q))->limit(20)->get();
        }

        return view('fees.collect', ['students' => $students]);
    }

    public function collect(Request $request, StudentInvoice $invoice)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:99999999'],
            'mode' => ['required', Rule::in(array_keys(Payment::MODES))],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'bank_account_id' => ['nullable', Rule::requiredIf($request->mode !== 'cash'), Rule::in(BankAccount::where('college_id', $invoice->college_id)->pluck('id')->all())],
            'reference_no' => ['nullable', Rule::requiredIf(in_array($request->mode, ['cheque', 'dd', 'upi', 'bank_transfer', 'online'])), 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ], ['bank_account_id.required' => 'Select the bank account for non-cash payments.', 'reference_no.required' => 'Enter the cheque / DD / transaction reference number.']);
        $payment = $this->service->collectPayment($invoice, $data);

        return redirect()->route('fees.invoices.show', $invoice)->with('success', "Payment received. Receipt {$payment->receipt->receipt_no}.")
            ->with('print_receipt', route('fees.receipt', $payment));
    }

    public function receipt(Payment $payment, ExportService $export)
    {
        $payment->load(['receipt', 'invoice.items', 'student.course', 'receiver', 'bankAccount']);
        abort_unless($payment->receipt, 404);
        $payment->receipt->increment('print_count');

        return $export->pdf('pdf.receipt', ['p' => $payment, 'college' => $payment->student?->college], 'receipt-'.str_replace('/', '-', $payment->receipt->receipt_no).'.pdf');
    }

    public function payments(Request $request, ExportService $export)
    {
        $query = Payment::with(['student', 'receipt', 'invoice', 'receiver'])
            ->when($request->filled('from'), fn ($q) => $q->whereDate('payment_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('payment_date', '<=', $request->to))
            ->when($request->filled('mode'), fn ($q) => $q->where('mode', $request->mode))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->whereHas('receipt', fn ($r) => $r->where('receipt_no', 'like', '%'.$request->q.'%'))
                ->orWhereHas('student', fn ($s) => $this->studentSearch($s, $request->q))))
            ->latest('payment_date')->latest('id');
        if ($request->query('format') === 'xlsx') {
            $rows = $query->get();

            return $export->excel('Fee Payments', ['Date', 'Receipt', 'Student', 'Admission No', 'Mode', 'Reference', 'Amount', 'Status'],
                $rows->map(fn ($p) => [$p->payment_date?->format('d-m-Y'), $p->receipt?->receipt_no, $p->student?->full_name, $p->student?->admission_no, $p->mode, $p->reference_no, (float) $p->amount, $p->status]),
                'payments.xlsx', ['', '', '', '', '', 'TOTAL', $rows->where('status', 'success')->sum('amount')]);
        }
        $total = (clone $query)->where('status', 'success')->sum('amount');

        return view('fees.payments', ['payments' => $query->paginate($this->perPage())->withQueryString(), 'total' => $total, 'modes' => Payment::MODES]);
    }

    public function cancelPayment(Request $request, Payment $payment)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $this->service->cancelPayment($payment, $data['reason']);

        return back()->with('success', 'Payment cancelled and reversed in the ledger.');
    }

    public function outstanding(Request $request, ExportService $export)
    {
        $query = StudentInvoice::with(['student.course', 'student.schoolClass'])->whereIn('status', ['unpaid', 'partial'])
            ->when($request->filled('course_id'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('course_id', $request->course_id)))
            ->when($request->boolean('overdue'), fn ($q) => $q->whereDate('due_date', '<', now()))
            ->orderBy('due_date');
        if ($request->query('format') === 'xlsx' || $request->query('format') === 'pdf') {
            $rows = $query->get();
            if ($request->query('format') === 'pdf') {
                return $export->pdf('pdf.report', ['title' => 'Outstanding Fees', 'columns' => ['Invoice', 'Student', 'Adm No', 'Course', 'Due Date', 'Net', 'Paid', 'Balance'],
                    'rows' => $rows->map(fn ($i) => [$i->invoice_no, $i->student?->full_name, $i->student?->admission_no, $i->student?->course?->code, $i->due_date?->format('d-m-Y'), money($i->net_amount), money($i->paid_amount), money($i->balance_amount)]),
                    'footer' => 'Total outstanding: '.money($rows->sum('balance_amount'))], 'outstanding.pdf', 'landscape');
            }

            return $export->excel('Outstanding Fees', ['Invoice', 'Student', 'Admission No', 'Course', 'Due Date', 'Net', 'Paid', 'Balance'],
                $rows->map(fn ($i) => [$i->invoice_no, $i->student?->full_name, $i->student?->admission_no, $i->student?->course?->code, $i->due_date?->format('d-m-Y'), (float) $i->net_amount, (float) $i->paid_amount, (float) $i->balance_amount]),
                'outstanding.xlsx', ['', '', '', '', 'TOTAL', '', '', $rows->sum('balance_amount')]);
        }
        $total = (clone $query)->sum('balance_amount');

        return view('fees.outstanding', ['invoices' => $query->paginate($this->perPage())->withQueryString(), 'total' => $total, 'courses' => Course::orderBy('name')->get()]);
    }

    /* ---------------- Concessions & scholarships ---------------- */

    public function concessions()
    {
        return view('fees.concessions', ['concessions' => Concession::with(['student', 'invoice', 'approver'])->latest()->paginate($this->perPage())]);
    }

    public function concessionStore(Request $request, StudentInvoice $invoice)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['percentage', 'fixed'])],
            'value' => ['required', 'numeric', 'min:0.01', $request->type === 'percentage' ? 'max:100' : 'max:99999999'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        $c = $this->service->applyConcession($invoice, $data['type'], (float) $data['value'], $data['reason']);

        return back()->with('success', 'Concession of '.money($c->amount).' applied.');
    }

    public function scholarships(Request $request)
    {
        $scholarships = Scholarship::with(['student', 'invoice'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate($this->perPage())->withQueryString();

        return view('fees.scholarships', ['scholarships' => $scholarships, 'banks' => BankAccount::pluck('name', 'id')]);
    }

    public function scholarshipStore(Request $request)
    {
        $cid = $this->collegeId();
        $data = $request->validate([
            'admission_no' => ['required', 'string', 'max:40'],
            'scheme_name' => ['required', 'string', 'max:191'],
            'provider' => ['required', Rule::in(['Government', 'Private', 'Institute'])],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:1', 'max:99999999'],
            'sanctioned_date' => ['nullable', 'date'],
            'invoice_no' => ['nullable', 'string', 'max:40'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        $student = Student::where('college_id', $cid)->where('admission_no', $data['admission_no'])->first();
        if (! $student) {
            throw ValidationException::withMessages(['admission_no' => 'No student with this admission number in the selected college.']);
        }
        $invoiceId = null;
        if (! empty($data['invoice_no'])) {
            $invoiceId = StudentInvoice::where('student_id', $student->id)->where('invoice_no', $data['invoice_no'])->value('id');
            if (! $invoiceId) {
                throw ValidationException::withMessages(['invoice_no' => 'Invoice not found for this student.']);
            }
        }
        $s = Scholarship::create(['college_id' => $cid, 'student_id' => $student->id, 'student_invoice_id' => $invoiceId, 'status' => 'applied']
            + collect($data)->only(['scheme_name', 'provider', 'reference_no', 'amount', 'sanctioned_date', 'remarks'])->all());
        ActivityLogger::log('fees', 'scholarship_create', "Scholarship {$s->scheme_name} recorded for {$student->admission_no}", $s);

        return back()->with('success', 'Scholarship recorded.');
    }

    public function scholarshipStatus(Request $request, Scholarship $scholarship)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['sanctioned', 'received', 'rejected'])],
            'mode' => ['nullable', Rule::in(array_keys(Payment::MODES))],
            'bank_account_id' => ['nullable', Rule::in(BankAccount::where('college_id', $scholarship->college_id)->pluck('id')->all())],
        ]);
        if ($scholarship->status === 'received') {
            return back()->with('error', 'Scholarship already received; status cannot change.');
        }
        if ($data['status'] === 'received') {
            $this->service->receiveScholarship($scholarship, $data['mode'] ?? 'bank_transfer', $data['bank_account_id'] ?? null);
        } else {
            $scholarship->update(['status' => $data['status'], 'sanctioned_date' => $data['status'] === 'sanctioned' ? ($scholarship->sanctioned_date ?? now()) : $scholarship->sanctioned_date]);
            ActivityLogger::log('fees', 'scholarship_status', "Scholarship {$scholarship->scheme_name} marked {$data['status']}", $scholarship);
        }

        return back()->with('success', 'Scholarship status updated.');
    }

    /* ---------------- helpers ---------------- */

    protected function studentSearch($q, string $term)
    {
        $term = trim($term);

        return $q->where(fn ($w) => $w->where('admission_no', 'like', "%{$term}%")->orWhere('student_uid', 'like', "%{$term}%")
            ->orWhere('phone', 'like', "%{$term}%")->orWhereRaw("CONCAT_WS(' ', first_name, middle_name, last_name) LIKE ?", ["%{$term}%"]));
    }

    protected function structureFormData(FeeStructure $structure): array
    {
        return [
            'structure' => $structure,
            'courses' => Course::orderBy('name')->get()->mapWithKeys(fn ($c) => [$c->id => "{$c->code} – {$c->name}"]),
            'years' => AcademicYear::orderByDesc('start_date')->pluck('name', 'id'),
            'categories' => FeeCategory::orderBy('name')->get(),
            'studentCategories' => array_combine(AdmissionApplication::CATEGORIES, AdmissionApplication::CATEGORIES),
        ];
    }

    protected function validateStructure(Request $request, int $cid): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'academic_year_id' => ['required', Rule::in(AcademicYear::where('college_id', $cid)->pluck('id')->all())],
            'course_id' => ['required', Rule::in(Course::where('college_id', $cid)->pluck('id')->all())],
            'year_no' => ['required', 'integer', 'min:1', 'max:6'],
            'student_category' => ['nullable', Rule::in(AdmissionApplication::CATEGORIES)],
            'is_active' => ['nullable', 'boolean'],
            'items' => ['required', 'array'],
            'items.*' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'installments' => ['nullable', 'array'],
            'installments.*.name' => ['nullable', 'string', 'max:100'],
            'installments.*.due_date' => ['nullable', 'date'],
            'installments.*.amount' => ['nullable', 'numeric', 'min:0'],
        ]);
        $validCats = FeeCategory::where('college_id', $cid)->pluck('id')->all();
        $items = [];
        foreach ($data['items'] as $catId => $amount) {
            if ((float) $amount > 0 && in_array((int) $catId, $validCats, true)) {
                $items[] = ['fee_category_id' => (int) $catId, 'amount' => round((float) $amount, 2)];
            }
        }
        if (! $items) {
            throw ValidationException::withMessages(['items' => 'Enter an amount for at least one fee head.']);
        }
        $installments = [];
        $seq = 1;
        foreach ($data['installments'] ?? [] as $row) {
            if (! empty($row['name']) && ! empty($row['due_date']) && (float) ($row['amount'] ?? 0) > 0) {
                $installments[] = ['name' => $row['name'], 'due_date' => $row['due_date'], 'amount' => round((float) $row['amount'], 2), 'sequence' => $seq++];
            }
        }
        $total = array_sum(array_column($items, 'amount'));
        if ($installments && abs(array_sum(array_column($installments, 'amount')) - $total) > 0.01) {
            throw ValidationException::withMessages(['installments' => 'Installment amounts must add up to the total fee ('.money($total).').']);
        }
        unset($data['items'], $data['installments']);
        $data['is_active'] = $request->boolean('is_active');

        return [$data, $items, $installments];
    }
}
