<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Leave;
use App\Models\PayrollRecord;
use App\Models\StaffAttendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Monthly payroll. Paid days = present + late + approved paid leave + half days / 2.
 * If no attendance at all is recorded for an employee in the month, full pay is assumed.
 */
class PayrollService
{
    public function __construct(protected LedgerService $ledger) {}

    public static function workingDays(int $year, int $month): int
    {
        $start = Carbon::create($year, $month, 1);
        $days = 0;
        for ($d = $start->copy(); $d->month === $month; $d->addDay()) {
            if (! $d->isSunday()) {
                $days++;
            }
        }

        return $days;
    }

    /** @return array{0:int,1:int} [generated, skipped] */
    public function generate(int $collegeId, int $year, int $month): array
    {
        $working = self::workingDays($year, $month);
        $start = Carbon::create($year, $month, 1)->toDateString();
        $end = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
        $employees = Employee::withoutGlobalScope('college')->where('college_id', $collegeId)->where('status', 'active')->with('salaryStructure')->get();
        $generated = 0;
        $skipped = 0;

        foreach ($employees as $emp) {
            $ss = $emp->salaryStructure;
            if (! $ss) {
                $skipped++;
                continue;
            }
            $existing = PayrollRecord::withoutGlobalScopes()->where('employee_id', $emp->id)->where('year', $year)->where('month', $month)->first();
            if ($existing && $existing->status === 'paid') {
                $skipped++;
                continue;
            }
            $att = StaffAttendance::withoutGlobalScopes()->where('employee_id', $emp->id)->whereBetween('attendance_date', [$start, $end])->get();
            if ($att->isEmpty()) {
                $paid = $working;
            } else {
                $paidLeaveDays = (float) Leave::withoutGlobalScopes()->where('employee_id', $emp->id)->where('status', 'approved')
                    ->whereHas('leaveType', fn ($q) => $q->withoutGlobalScopes()->where('is_paid', true))
                    ->where('from_date', '<=', $end)->where('to_date', '>=', $start)->sum('days');
                $paid = $att->whereIn('status', ['present', 'late'])->count() + 0.5 * $att->where('status', 'half_day')->count()
                    + min($paidLeaveDays, $att->where('status', 'leave')->count());
                $paid = min($paid, $working);
            }
            $ratio = $working > 0 ? $paid / $working : 0;
            $earn = fn ($v) => round((float) $v * $ratio, 2);
            $row = [
                'college_id' => $collegeId, 'working_days' => $working, 'paid_days' => $paid,
                'basic' => $earn($ss->basic), 'hra' => $earn($ss->hra), 'da' => $earn($ss->da), 'ta' => $earn($ss->ta), 'other_allowances' => $earn($ss->other_allowances),
                'pf' => round((float) $ss->pf, 2), 'professional_tax' => round((float) $ss->professional_tax, 2), 'tds' => round((float) $ss->tds, 2), 'other_deductions' => round((float) $ss->other_deductions, 2),
                'status' => 'generated', 'generated_by' => auth()->id(),
            ];
            $row['gross_salary'] = round($row['basic'] + $row['hra'] + $row['da'] + $row['ta'] + $row['other_allowances'], 2);
            $row['total_deductions'] = round($row['pf'] + $row['professional_tax'] + $row['tds'] + $row['other_deductions'], 2);
            $row['net_salary'] = round(max(0, $row['gross_salary'] - $row['total_deductions']), 2);
            PayrollRecord::withoutGlobalScopes()->updateOrCreate(['employee_id' => $emp->id, 'year' => $year, 'month' => $month], $row);
            $generated++;
        }
        ActivityLogger::log('hr', 'payroll', "Payroll generated for {$month}/{$year}: {$generated} employees", null, [], $collegeId);

        return [$generated, $skipped];
    }

    public function markPaid(PayrollRecord $record, string $mode, ?string $date = null, ?int $bankAccountId = null): PayrollRecord
    {
        return DB::transaction(function () use ($record, $mode, $date, $bankAccountId) {
            $r = PayrollRecord::withoutGlobalScopes()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            if ($r->status === 'paid') {
                throw ValidationException::withMessages(['status' => 'Salary already paid.']);
            }
            $r->update(['status' => 'paid', 'paid_on' => $date ?? now()->toDateString(), 'payment_mode' => $mode]);
            $emp = Employee::withoutGlobalScopes()->find($r->employee_id);
            $this->ledger->post($r->college_id, $r->paid_on, 'debit', $mode, (float) $r->net_salary, 'Salary',
                "Salary {$r->period_label} - {$emp?->full_name} ({$emp?->employee_code})", $r, $bankAccountId);
            ActivityLogger::log('hr', 'salary_paid', "Salary {$r->period_label} paid to {$emp?->employee_code}", $r);

            return $r;
        });
    }
}
