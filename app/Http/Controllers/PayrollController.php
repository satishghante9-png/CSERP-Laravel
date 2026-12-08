<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Payment;
use App\Models\PayrollRecord;
use App\Services\ExportService;
use App\Services\PayrollService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PayrollController extends Controller
{
    public function __construct(protected PayrollService $service) {}

    public function index(Request $request, ExportService $export)
    {
        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);
        $records = PayrollRecord::with('employee.designation')->where('year', $year)->where('month', $month)->orderBy('id')->get();
        if ($request->query('format') === 'xlsx') {
            return $export->excel("Payroll {$month}-{$year}", ['Code', 'Employee', 'Designation', 'Paid Days', 'Gross', 'PF', 'Prof Tax', 'TDS', 'Other Ded', 'Net', 'Status', 'Bank A/c', 'IFSC'],
                $records->map(fn ($r) => [$r->employee?->employee_code, $r->employee?->full_name, $r->employee?->designation?->name, (float) $r->paid_days, (float) $r->gross_salary,
                    (float) $r->pf, (float) $r->professional_tax, (float) $r->tds, (float) $r->other_deductions, (float) $r->net_salary, $r->status, $r->employee?->bank_account_no, $r->employee?->ifsc_code]),
                "payroll-{$year}-{$month}.xlsx", ['', 'TOTAL', '', '', $records->sum('gross_salary'), '', '', '', '', $records->sum('net_salary')]);
        }

        return view('payroll.index', [
            'records' => $records, 'year' => $year, 'month' => $month,
            'banks' => BankAccount::pluck('name', 'id'), 'modes' => Payment::MODES,
            'workingDays' => PayrollService::workingDays($year, $month),
        ]);
    }

    public function generate(Request $request)
    {
        $cid = $this->collegeId();
        $data = $request->validate(['year' => ['required', 'integer', 'min:2000', 'max:'.(now()->year + 1)], 'month' => ['required', 'integer', 'min:1', 'max:12']]);
        if (now()->startOfMonth()->lt(\Illuminate\Support\Carbon::create($data['year'], $data['month'], 1))) {
            return back()->with('error', 'Payroll cannot be generated for a future month.');
        }
        [$generated, $skipped] = $this->service->generate($cid, $data['year'], $data['month']);

        return redirect()->route('payroll.index', $data)->with('success', "Payroll generated for {$generated} employees. {$skipped} skipped (no salary structure or already paid).");
    }

    public function pay(Request $request, PayrollRecord $payroll)
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(array_keys(Payment::MODES))],
            'paid_on' => ['nullable', 'date', 'before_or_equal:today'],
            'bank_account_id' => ['nullable', Rule::requiredIf($request->mode !== 'cash'), Rule::in(BankAccount::where('college_id', $payroll->college_id)->pluck('id')->all())],
        ], ['bank_account_id.required' => 'Select the bank account for non-cash salary payment.']);
        $this->service->markPaid($payroll, $data['mode'], $data['paid_on'] ?? null, $data['bank_account_id'] ?? null);

        return back()->with('success', 'Salary marked as paid and posted to the books.');
    }

    public function slip(PayrollRecord $payroll, ExportService $export)
    {
        $user = auth()->user();
        abort_unless($user->hasAnyPermission(['payroll.manage', 'hr.manage']) || ((int) $user->employee_id === (int) $payroll->employee_id), 403);
        $payroll->load('employee.designation', 'employee.department');

        return $export->pdf('pdf.salary-slip', ['r' => $payroll, 'college' => $payroll->college], "salary-slip-{$payroll->year}-{$payroll->month}.pdf");
    }
}
