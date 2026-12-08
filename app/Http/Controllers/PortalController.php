<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Payment;
use App\Models\Result;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\Timetable;
use App\Services\ExportService;
use Illuminate\Support\Carbon;

/** Student self-service: everything is limited to the logged-in student's own record. */
class PortalController extends Controller
{
    protected function student(): Student
    {
        $id = auth()->user()->student_id;
        abort_unless($id, 403, 'Your login is not linked to a student record. Please contact the college office.');

        return Student::withoutGlobalScope('college')->with(['course', 'schoolClass', 'division', 'academicYear', 'college', 'father', 'mother', 'permanentAddress'])->findOrFail($id);
    }

    public function profile()
    {
        $s = $this->student();

        return view('portal.profile', [
            's' => $s,
            'due' => StudentInvoice::withoutGlobalScope('college')->where('student_id', $s->id)->whereIn('status', ['unpaid', 'partial'])->sum('balance_amount'),
            'attendance' => $s->attendancePercent(),
            'latestResult' => Result::where('student_id', $s->id)->where('is_published', true)->with('examination')->latest()->first(),
        ]);
    }

    public function fees()
    {
        $s = $this->student();

        return view('portal.fees', [
            's' => $s,
            'invoices' => StudentInvoice::withoutGlobalScope('college')->with('items')->where('student_id', $s->id)->where('status', '!=', 'cancelled')->latest('invoice_date')->get(),
            'payments' => Payment::withoutGlobalScope('college')->with('receipt')->where('student_id', $s->id)->latest('payment_date')->get(),
        ]);
    }

    public function receipt(Payment $payment, ExportService $export)
    {
        $s = $this->student();
        abort_unless((int) $payment->student_id === $s->id, 403);
        $payment->load(['receipt', 'invoice.items', 'student.course', 'receiver', 'bankAccount']);
        abort_unless($payment->receipt, 404);

        return $export->pdf('pdf.receipt', ['p' => $payment, 'college' => $s->college], 'receipt.pdf');
    }

    public function attendance()
    {
        $s = $this->student();
        $records = AttendanceRecord::with(['attendance.subject'])->where('student_id', $s->id)
            ->whereHas('attendance', fn ($q) => $q->withoutGlobalScope('college')->where('attendance_date', '>=', now()->subMonths(6)->startOfMonth()))
            ->get()->sortByDesc(fn ($r) => $r->attendance?->attendance_date);
        $monthly = $records->groupBy(fn ($r) => Carbon::parse($r->attendance->attendance_date)->format('Y-m'))->map(function ($g) {
            $present = $g->whereIn('status', ['present', 'late'])->count();

            return ['total' => $g->count(), 'present' => $present, 'percent' => $g->count() ? round($present * 100 / $g->count(), 1) : null];
        });

        return view('portal.attendance', ['s' => $s, 'records' => $records->take(60), 'monthly' => $monthly, 'overall' => $s->attendancePercent()]);
    }

    public function results()
    {
        $s = $this->student();

        return view('portal.results', [
            's' => $s,
            'results' => Result::with('examination')->where('student_id', $s->id)->where('is_published', true)->latest()->get(),
        ]);
    }

    public function timetable()
    {
        $s = $this->student();
        $tt = $s->class_id ? Timetable::withoutGlobalScope('college')->with(['entries.subject', 'entries.employee'])->where('class_id', $s->class_id)->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('division_id')->orWhere('division_id', $s->division_id))
            ->orderByRaw('division_id IS NULL')->latest()->first() : null;

        return view('portal.timetable', [
            's' => $s, 'tt' => $tt, 'days' => TimetableController::DAYS,
            'periods' => $tt ? max(6, (int) $tt->entries->max('period_no')) : 0,
            'grid' => $tt ? $tt->entries->keyBy(fn ($e) => $e->day_of_week.'-'.$e->period_no) : collect(),
        ]);
    }
}
