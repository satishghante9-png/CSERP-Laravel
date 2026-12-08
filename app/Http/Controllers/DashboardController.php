<?php

namespace App\Http\Controllers;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AttendanceRecord;
use App\Models\College;
use App\Models\Course;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Payment;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\SystemNotification;
use App\Support\Tenancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user->hasPermission('dashboard.view')) {
            return $user->hasPermission('portal.student') ? redirect()->route('portal.profile') : abort(403);
        }
        $ids = Tenancy::scopeIds();
        $today = now()->toDateString();

        $stats = [
            'students' => Student::where('status', 'active')->count(),
            'new_admissions' => AdmissionApplication::where('created_at', '>=', now()->startOfMonth())->count(),
            'admitted_month' => AdmissionApplication::where('status', 'admitted')->where('updated_at', '>=', now()->startOfMonth())->count(),
            'colleges' => College::count(),
            'courses' => Course::where('is_active', true)->count(),
            'departments' => Department::count(),
            'fee_today' => (float) Payment::where('status', 'success')->whereDate('payment_date', $today)->sum('amount'),
            'fee_month' => (float) Payment::where('status', 'success')->where('payment_date', '>=', now()->startOfMonth()->toDateString())->sum('amount'),
            'pending_fees' => (float) StudentInvoice::whereIn('status', ['unpaid', 'partial'])->sum('balance_amount'),
            'staff' => Employee::where('status', 'active')->count(),
            'teaching' => Employee::where('status', 'active')->where('staff_type', 'teaching')->count(),
            'pending_docs' => AdmissionDocument::where('status', 'pending')->count(),
            'pending_eligibility' => AdmissionApplication::where('status', 'documents_verified')->count(),
            'pending_principal' => AdmissionApplication::where('status', 'eligible')->count(),
            'pending_leaves' => Leave::where('status', 'pending')->count(),
        ];

        $attToday = AttendanceRecord::query()->join('attendance', 'attendance.id', '=', 'attendance_records.attendance_id')
            ->whereDate('attendance.attendance_date', $today)
            ->when($ids !== null, fn ($q) => $q->whereIn('attendance.college_id', $ids))
            ->selectRaw("COUNT(*) total, SUM(attendance_records.status IN ('present','late')) present")->first();
        $stats['student_att_pct'] = $attToday && $attToday->total ? round($attToday->present * 100 / $attToday->total, 1) : null;
        $staffAtt = StaffAttendance::whereDate('attendance_date', $today)->selectRaw("COUNT(*) total, SUM(status IN ('present','late','half_day')) present")->first();
        $stats['staff_att_pct'] = $staffAtt && $staffAtt->total ? round($staffAtt->present * 100 / $staffAtt->total, 1) : null;

        // Charts: last 12 months
        $months = collect(range(11, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
        $from = $months->first()->toDateString();
        $admByMonth = AdmissionApplication::where('created_at', '>=', $from)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) c")->groupBy('ym')->pluck('c', 'ym');
        $feeByMonth = Payment::where('status', 'success')->where('payment_date', '>=', $from)
            ->selectRaw("DATE_FORMAT(payment_date, '%Y-%m') ym, SUM(amount) s")->groupBy('ym')->pluck('s', 'ym');
        $charts = [
            'labels' => $months->map(fn ($m) => $m->format('M y'))->values(),
            'admissions' => $months->map(fn ($m) => (int) ($admByMonth[$m->format('Y-m')] ?? 0))->values(),
            'fees' => $months->map(fn ($m) => round((float) ($feeByMonth[$m->format('Y-m')] ?? 0), 2))->values(),
        ];
        $byCourse = Student::where('status', 'active')->select('course_id', DB::raw('COUNT(*) c'))->groupBy('course_id')
            ->with('course:id,code,name')->get()->map(fn ($r) => ['label' => $r->course?->code ?? '-', 'value' => $r->c]);
        $byStatus = AdmissionApplication::select('status', DB::raw('COUNT(*) c'))->groupBy('status')->pluck('c', 'status');

        $recentPayments = Payment::with(['student', 'receipt'])->where('status', 'success')->latest()->limit(6)->get();
        $recentApplications = AdmissionApplication::with('course')->latest()->limit(6)->get();
        $notifications = SystemNotification::visibleTo($user)->latest()->limit(5)->get();

        return view('dashboard', compact('stats', 'charts', 'byCourse', 'byStatus', 'recentPayments', 'recentApplications', 'notifications'));
    }

    public function switchCollege(Request $request)
    {
        $id = $request->input('college_id');
        if (! Tenancy::setActiveCollege($id ? (int) $id : null)) {
            abort(403, 'You cannot access that college.');
        }

        return redirect()->route('dashboard')->with('success', $id ? 'Switched college.' : 'Showing all colleges.');
    }
}
