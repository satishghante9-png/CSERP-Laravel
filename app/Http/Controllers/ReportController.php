<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AccountTransaction;
use App\Models\AdmissionApplication;
use App\Models\BookIssue;
use App\Models\College;
use App\Models\Course;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Examination;
use App\Models\Payment;
use App\Models\PayrollRecord;
use App\Models\Result;
use App\Models\SchoolClass;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * All reports share one registry: title, group, permission, filters and a builder that returns
 * ['columns' => [...], 'rows' => [[...]], 'money' => [col indexes], 'totals' => [...]].
 * Every report can be viewed on screen, as PDF or as Excel.
 */
class ReportController extends Controller
{
    protected function registry(): array
    {
        return [
            'student-register' => ['Student Register', 'Students & Academics', 'reports.view', ['academic_year_id', 'course_id', 'class_id', 'status'], 'people'],
            'course-wise' => ['Course-wise Student Strength', 'Students & Academics', 'reports.view', ['academic_year_id'], 'diagram-3'],
            'college-wise' => ['College-wise Summary', 'Students & Academics', 'reports.view', [], 'buildings'],
            'admissions' => ['Admission Applications', 'Students & Academics', 'reports.view', ['academic_year_id', 'course_id', 'status', 'from', 'to'], 'person-plus'],
            'attendance' => ['Monthly Student Attendance', 'Students & Academics', 'reports.view', ['class_id', 'month'], 'calendar-check'],
            'exam-results' => ['Examination Results', 'Students & Academics', 'reports.view', ['examination_id'], 'trophy'],
            'library' => ['Library Issued / Overdue Books', 'Students & Academics', 'reports.view', ['overdue'], 'book'],
            'staff' => ['Staff Register', 'HR', 'reports.view', ['department_id', 'status'], 'person-badge'],
            'staff-attendance' => ['Monthly Staff Attendance', 'HR', 'reports.view', ['month'], 'calendar2-week'],
            'payroll' => ['Payroll Register', 'HR', 'reports.financial', ['month'], 'wallet'],
            'fee-collection' => ['Fee Collection', 'Finance', 'reports.financial', ['from', 'to', 'course_id', 'mode'], 'cash-stack'],
            'daily-collection' => ['Day-wise Collection Summary', 'Finance', 'reports.financial', ['from', 'to'], 'calendar-day'],
            'outstanding' => ['Outstanding Fees', 'Finance', 'reports.financial', ['course_id', 'overdue'], 'hourglass-split'],
            'income-expense' => ['Income and Expenditure', 'Finance', 'reports.financial', ['from', 'to'], 'graph-up-arrow'],
        ];
    }

    public function index()
    {
        $user = auth()->user();
        $reports = collect($this->registry())->filter(fn ($r) => $user->hasPermission($r[2]))->groupBy(fn ($r) => $r[1], true);

        return view('reports.index', ['groups' => $reports]);
    }

    public function show(Request $request, string $key, ExportService $export)
    {
        $reg = $this->registry();
        abort_unless(isset($reg[$key]), 404);
        [$title, , $perm, $filters] = $reg[$key];
        abort_unless(auth()->user()->hasPermission($perm), 403);

        $method = 'build'.str_replace(' ', '', ucwords(str_replace('-', ' ', $key)));
        $report = $this->{$method}($request);
        $report += ['money' => [], 'totals' => [], 'subtitle' => null];
        $title = $report['title'] ?? $title;
        $format = $request->query('format');

        if ($format === 'xlsx') {
            return $export->excel($title, $report['columns'], $report['rows'], $key.'-'.now()->format('Ymd').'.xlsx', $report['totals']);
        }
        $display = collect($report['rows'])->map(fn ($r) => $this->formatRow(array_values((array) $r), $report['money']));
        $totals = $report['totals'] ? $this->formatRow($report['totals'], $report['money']) : [];
        if ($format === 'pdf') {
            return $export->pdf('pdf.report', ['title' => $title, 'subtitle' => $report['subtitle'], 'columns' => $report['columns'], 'rows' => $display, 'totals' => $totals],
                $key.'.pdf', count($report['columns']) > 6 ? 'landscape' : 'portrait');
        }

        return view('reports.show', [
            'key' => $key, 'title' => $title, 'subtitle' => $report['subtitle'], 'filters' => $filters, 'columns' => $report['columns'],
            'rows' => $display, 'totals' => $totals, 'money' => $report['money'], 'options' => $this->filterOptions($filters),
        ]);
    }

    /* ======================= builders ======================= */

    protected function buildStudentRegister(Request $r): array
    {
        $rows = Student::with(['course', 'schoolClass', 'division', 'father'])
            ->when($r->filled('academic_year_id'), fn ($q) => $q->where('academic_year_id', $r->academic_year_id))
            ->when($r->filled('course_id'), fn ($q) => $q->where('course_id', $r->course_id))
            ->when($r->filled('class_id'), fn ($q) => $q->where('class_id', $r->class_id))
            ->when($r->filled('status'), fn ($q) => $q->where('status', $r->status))
            ->orderBy('admission_no')->get()
            ->map(fn ($s) => [$s->admission_no, $s->student_uid, $s->full_name, $s->father?->name, ucfirst($s->gender), $s->dob?->format('d-m-Y'), $s->category,
                $s->course?->code, trim(($s->schoolClass?->name ?? '').' '.($s->division?->name ?? '')), $s->roll_no, $s->phone, $s->admission_date?->format('d-m-Y'), ucfirst($s->status)]);

        return ['columns' => ['Admission No', 'Student ID', 'Name', 'Father', 'Gender', 'DOB', 'Category', 'Course', 'Class', 'Roll', 'Phone', 'Admitted', 'Status'], 'rows' => $rows,
            'subtitle' => $rows->count().' students'];
    }

    protected function buildCourseWise(Request $r): array
    {
        $rows = Student::query()->where('status', 'active')
            ->when($r->filled('academic_year_id'), fn ($q) => $q->where('academic_year_id', $r->academic_year_id))
            ->selectRaw("course_id, class_id, SUM(gender='male') male, SUM(gender='female') female, SUM(gender NOT IN ('male','female')) other, COUNT(*) total")
            ->groupBy('course_id', 'class_id')->get();
        $courses = Course::withoutGlobalScopes()->whereIn('id', $rows->pluck('course_id'))->pluck('name', 'id');
        $classes = SchoolClass::withoutGlobalScopes()->whereIn('id', $rows->pluck('class_id')->filter())->pluck('name', 'id');
        $data = $rows->sortBy(fn ($x) => ($courses[$x->course_id] ?? '').($classes[$x->class_id] ?? ''))
            ->map(fn ($x) => [$courses[$x->course_id] ?? '-', $classes[$x->class_id] ?? '(no class)', (int) $x->male, (int) $x->female, (int) $x->other, (int) $x->total])->values();

        return ['columns' => ['Course', 'Class', 'Male', 'Female', 'Other', 'Total'], 'rows' => $data,
            'totals' => ['TOTAL', '', $data->sum(2), $data->sum(3), $data->sum(4), $data->sum(5)]];
    }

    protected function buildCollegeWise(Request $r): array
    {
        $rows = College::orderBy('name')->get()->map(function ($c) {
            $cid = $c->id;

            return [$c->code, $c->name,
                Student::withoutGlobalScope('college')->where('college_id', $cid)->where('status', 'active')->count(),
                AdmissionApplication::withoutGlobalScope('college')->where('college_id', $cid)->whereIn('status', ['submitted', 'documents_verified', 'eligible', 'approved'])->count(),
                Employee::withoutGlobalScope('college')->where('college_id', $cid)->where('status', 'active')->count(),
                auth()->user()->hasPermission('reports.financial') ? (float) Payment::withoutGlobalScope('college')->where('college_id', $cid)->where('status', 'success')->whereYear('payment_date', now()->year)->sum('amount') : null,
                auth()->user()->hasPermission('reports.financial') ? (float) StudentInvoice::withoutGlobalScope('college')->where('college_id', $cid)->whereIn('status', ['unpaid', 'partial'])->sum('balance_amount') : null,
            ];
        });

        return ['columns' => ['Code', 'College', 'Active Students', 'Pending Applications', 'Active Staff', 'Fees Collected '.now()->year, 'Outstanding'], 'rows' => $rows, 'money' => [5, 6],
            'totals' => ['TOTAL', '', $rows->sum(2), $rows->sum(3), $rows->sum(4), $rows->sum(5), $rows->sum(6)]];
    }

    protected function buildAdmissions(Request $r): array
    {
        $rows = AdmissionApplication::with(['course', 'academicYear'])
            ->when($r->filled('academic_year_id'), fn ($q) => $q->where('academic_year_id', $r->academic_year_id))
            ->when($r->filled('course_id'), fn ($q) => $q->where('course_id', $r->course_id))
            ->when($r->filled('status'), fn ($q) => $q->where('status', $r->status))
            ->when($r->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $r->from))
            ->when($r->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $r->to))
            ->orderBy('application_no')->get()
            ->map(fn ($a) => [$a->application_no, $a->created_at->format('d-m-Y'), $a->full_name, ucfirst((string) $a->gender), $a->category, $a->phone, $a->course?->code,
                $a->percentage !== null ? (float) $a->percentage : null, $a->merit_score !== null ? (float) $a->merit_score : null, ucwords(str_replace('_', ' ', $a->status))]);

        return ['columns' => ['Application No', 'Date', 'Applicant', 'Gender', 'Category', 'Phone', 'Course', 'Prev %', 'Merit', 'Status'], 'rows' => $rows,
            'subtitle' => $rows->count().' applications'];
    }

    protected function buildAttendance(Request $r): array
    {
        $month = $r->input('month', now()->format('Y-m'));
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();
        if (! $r->filled('class_id')) {
            return ['columns' => ['Select a class to view the report'], 'rows' => collect()];
        }
        $class = SchoolClass::findOrFail($r->class_id);
        $rows = AttendanceController::monthlySummary($class->id, $r->input('division_id'), $start)
            ->map(fn ($x) => [$x->student->roll_no, $x->student->admission_no, $x->student->full_name, $x->present, $x->late, $x->absent, $x->leave, $x->total, $x->percent !== null ? $x->percent.'%' : '-']);

        return ['columns' => ['Roll', 'Admission No', 'Student', 'Present', 'Late', 'Absent', 'Leave', 'Sessions', '%'], 'rows' => $rows,
            'title' => "Attendance – {$class->name} – ".$start->format('F Y')];
    }

    protected function buildExamResults(Request $r): array
    {
        if (! $r->filled('examination_id')) {
            return ['columns' => ['Select an examination'], 'rows' => collect()];
        }
        $exam = Examination::with('course')->findOrFail($r->examination_id);
        $rows = Result::with('student')->where('examination_id', $exam->id)->orderByRaw('`rank` IS NULL')->orderBy('rank')->get()
            ->map(fn ($x) => [$x->rank, $x->student?->admission_no, $x->student?->full_name, (float) $x->total_marks, (float) $x->max_marks, (float) $x->percentage, $x->grade, $x->sgpa, strtoupper($x->result_status)]);

        return ['columns' => ['Rank', 'Admission No', 'Student', 'Marks', 'Max', '%', 'Grade', 'SGPA', 'Result'], 'rows' => $rows,
            'title' => 'Results – '.$exam->name, 'subtitle' => $exam->course?->name.' · Pass '.$rows->where(8, 'PASS')->count().' / '.$rows->count()];
    }

    protected function buildLibrary(Request $r): array
    {
        $rows = BookIssue::with(['book', 'student', 'employee'])->where('status', 'issued')
            ->when($r->boolean('overdue'), fn ($q) => $q->whereDate('due_date', '<', now()))->orderBy('due_date')->get()
            ->map(fn ($i) => [$i->book?->accession_no, $i->book?->title, $i->borrowerName(), $i->borrower_type === 'student' ? $i->student?->admission_no : $i->employee?->employee_code,
                $i->issue_date->format('d-m-Y'), $i->due_date->format('d-m-Y'), max(0, (int) $i->due_date->diffInDays(now()->startOfDay(), false))]);

        return ['columns' => ['Acc No', 'Title', 'Borrower', 'Adm No / Code', 'Issued', 'Due', 'Days Late'], 'rows' => $rows];
    }

    protected function buildStaff(Request $r): array
    {
        $rows = Employee::with(['department', 'designation'])
            ->when($r->filled('department_id'), fn ($q) => $q->where('department_id', $r->department_id))
            ->where('status', $r->input('status') ?: 'active')->orderBy('employee_code')->get()
            ->map(fn ($e) => [$e->employee_code, $e->full_name, $e->designation?->name, $e->department?->name, ucfirst($e->staff_type), ucfirst($e->employment_type),
                $e->qualification, $e->phone, $e->joining_date?->format('d-m-Y')]);

        return ['columns' => ['Code', 'Name', 'Designation', 'Department', 'Type', 'Employment', 'Qualification', 'Phone', 'Joined'], 'rows' => $rows, 'subtitle' => $rows->count().' employees'];
    }

    protected function buildStaffAttendance(Request $r): array
    {
        $month = $r->input('month', now()->format('Y-m'));
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01');
        $counts = StaffAttendance::whereBetween('attendance_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->selectRaw('employee_id, status, COUNT(*) n')->groupBy('employee_id', 'status')->get()->groupBy('employee_id');
        $rows = Employee::where('status', 'active')->orderBy('employee_code')->get()->map(function ($e) use ($counts) {
            $c = ($counts[$e->id] ?? collect())->pluck('n', 'status');

            return [$e->employee_code, $e->full_name, (int) ($c['present'] ?? 0), (int) ($c['late'] ?? 0), (int) ($c['half_day'] ?? 0), (int) ($c['leave'] ?? 0), (int) ($c['absent'] ?? 0), (int) $c->sum()];
        });

        return ['columns' => ['Code', 'Employee', 'Present', 'Late', 'Half Day', 'Leave', 'Absent', 'Marked Days'], 'rows' => $rows, 'title' => 'Staff Attendance – '.$start->format('F Y')];
    }

    protected function buildPayroll(Request $r): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $r->input('month', now()->format('Y-m')).'-01');
        $rows = PayrollRecord::with('employee')->where('year', $start->year)->where('month', $start->month)->orderBy('id')->get()
            ->map(fn ($p) => [$p->employee?->employee_code, $p->employee?->full_name, (float) $p->paid_days, (float) $p->gross_salary, (float) $p->pf, (float) $p->professional_tax,
                (float) $p->tds + (float) $p->other_deductions, (float) $p->net_salary, ucfirst($p->status)]);

        return ['columns' => ['Code', 'Employee', 'Paid Days', 'Gross', 'PF', 'Prof Tax', 'TDS + Other', 'Net', 'Status'], 'rows' => $rows, 'money' => [3, 4, 5, 6, 7],
            'totals' => ['TOTAL', '', '', $rows->sum(3), $rows->sum(4), $rows->sum(5), $rows->sum(6), $rows->sum(7), ''], 'title' => 'Payroll Register – '.$start->format('F Y')];
    }

    protected function buildFeeCollection(Request $r): array
    {
        [$from, $to] = $this->range($r);
        $rows = Payment::with(['student.course', 'receipt', 'receiver'])->where('status', 'success')->whereBetween('payment_date', [$from, $to])
            ->when($r->filled('mode'), fn ($q) => $q->where('mode', $r->mode))
            ->when($r->filled('course_id'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('course_id', $r->course_id)))
            ->orderBy('payment_date')->orderBy('id')->get()
            ->map(fn ($p) => [$p->payment_date->format('d-m-Y'), $p->receipt?->receipt_no, $p->student?->admission_no, $p->student?->full_name, $p->student?->course?->code,
                Payment::MODES[$p->mode] ?? $p->mode, $p->reference_no, (float) $p->amount, $p->receiver?->name]);

        return ['columns' => ['Date', 'Receipt', 'Admission No', 'Student', 'Course', 'Mode', 'Reference', 'Amount', 'Received by'], 'rows' => $rows, 'money' => [7],
            'totals' => ['TOTAL', '', '', '', '', '', '', $rows->sum(7), ''], 'subtitle' => $this->rangeLabel($from, $to)];
    }

    protected function buildDailyCollection(Request $r): array
    {
        [$from, $to] = $this->range($r);
        $data = Payment::where('status', 'success')->whereBetween('payment_date', [$from, $to])
            ->selectRaw("payment_date d, COUNT(*) n, SUM(CASE WHEN mode='cash' THEN amount ELSE 0 END) cash, SUM(CASE WHEN mode<>'cash' THEN amount ELSE 0 END) other, SUM(amount) total")
            ->groupBy('payment_date')->orderBy('payment_date')->get()
            ->map(fn ($x) => [Carbon::parse($x->d)->format('d-m-Y'), (int) $x->n, (float) $x->cash, (float) $x->other, (float) $x->total]);

        return ['columns' => ['Date', 'Receipts', 'Cash', 'Bank / UPI / Other', 'Total'], 'rows' => $data, 'money' => [2, 3, 4],
            'totals' => ['TOTAL', $data->sum(1), $data->sum(2), $data->sum(3), $data->sum(4)], 'subtitle' => $this->rangeLabel($from, $to)];
    }

    protected function buildOutstanding(Request $r): array
    {
        $rows = StudentInvoice::with(['student.course'])->whereIn('status', ['unpaid', 'partial'])
            ->when($r->filled('course_id'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('course_id', $r->course_id)))
            ->when($r->boolean('overdue'), fn ($q) => $q->whereDate('due_date', '<', now()))->orderBy('due_date')->get()
            ->map(fn ($i) => [$i->invoice_no, $i->student?->admission_no, $i->student?->full_name, $i->student?->course?->code, $i->student?->phone, $i->due_date?->format('d-m-Y'),
                (float) $i->net_amount, (float) $i->paid_amount, (float) $i->balance_amount]);

        return ['columns' => ['Invoice', 'Admission No', 'Student', 'Course', 'Phone', 'Due', 'Net', 'Paid', 'Balance'], 'rows' => $rows, 'money' => [6, 7, 8],
            'totals' => ['TOTAL', '', '', '', '', '', $rows->sum(6), $rows->sum(7), $rows->sum(8)]];
    }

    protected function buildIncomeExpense(Request $r): array
    {
        [$from, $to] = $this->range($r);
        $rows = AccountTransaction::whereBetween('txn_date', [$from, $to])
            ->selectRaw("head, SUM(CASE WHEN direction='credit' THEN amount ELSE 0 END) cr, SUM(CASE WHEN direction='debit' THEN amount ELSE 0 END) dr")
            ->groupBy('head')->orderBy('head')->get()->map(fn ($x) => [$x->head, (float) $x->cr, (float) $x->dr]);
        $in = $rows->sum(1);
        $out = $rows->sum(2);

        return ['columns' => ['Account Head', 'Income / Receipts', 'Expenditure / Payments'], 'rows' => $rows, 'money' => [1, 2],
            'totals' => ['TOTAL (surplus '.money($in - $out).')', $in, $out], 'subtitle' => $this->rangeLabel($from, $to)];
    }

    /* ======================= helpers ======================= */

    protected function formatRow(array $row, array $moneyCols): array
    {
        foreach ($moneyCols as $i) {
            if (isset($row[$i]) && is_numeric($row[$i])) {
                $row[$i] = money($row[$i]);
            }
        }

        return $row;
    }

    protected function range(Request $r): array
    {
        $from = $r->date('from')?->toDateString() ?? now()->startOfMonth()->toDateString();
        $to = $r->date('to')?->toDateString() ?? now()->toDateString();

        return $from > $to ? [$to, $from] : [$from, $to];
    }

    protected function rangeLabel(string $from, string $to): string
    {
        return Carbon::parse($from)->format('d-m-Y').' to '.Carbon::parse($to)->format('d-m-Y');
    }

    protected function filterOptions(array $filters): array
    {
        $o = [];
        foreach ($filters as $f) {
            $o[$f] = match ($f) {
                'academic_year_id' => AcademicYear::orderByDesc('start_date')->pluck('name', 'id'),
                'course_id' => Course::orderBy('name')->pluck('name', 'id'),
                'class_id' => SchoolClass::orderBy('name')->pluck('name', 'id'),
                'department_id' => Department::orderBy('name')->pluck('name', 'id'),
                'examination_id' => Examination::latest('start_date')->pluck('name', 'id'),
                'mode' => collect(Payment::MODES),
                default => null,
            };
        }

        return $o;
    }
}
