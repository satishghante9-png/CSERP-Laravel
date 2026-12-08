<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceRecord;
use App\Models\Division;
use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\Subject;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function studentForm(Request $request)
    {
        $date = $request->input('date', now()->toDateString());
        $students = collect();
        $existing = collect();
        $class = $request->filled('class_id') ? SchoolClass::find($request->class_id) : null;
        if ($class) {
            $students = Student::where('class_id', $class->id)->where('status', 'active')
                ->when($request->filled('division_id'), fn ($q) => $q->where('division_id', $request->division_id))
                ->orderByRaw('CAST(roll_no AS UNSIGNED)')->orderBy('first_name')->get();
            $session = Attendance::where('class_id', $class->id)->where('division_id', $request->input('division_id') ?: null)
                ->where('subject_id', $request->input('subject_id') ?: null)->whereDate('attendance_date', $date)->where('period_no', (int) $request->input('period_no', 0))->first();
            $existing = $session ? $session->records->keyBy('student_id') : collect();
        }

        return view('attendance.students', [
            'classes' => SchoolClass::with('academicYear')->orderBy('name')->get(), 'class' => $class, 'date' => $date,
            'subjects' => $class ? Subject::where('course_id', $class->course_id)->orderBy('name')->get() : collect(),
            'divisions' => $class ? Division::where('class_id', $class->id)->get() : collect(),
            'students' => $students, 'existing' => $existing,
        ]);
    }

    public function studentSave(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', Rule::in(SchoolClass::pluck('id')->all())],
            'division_id' => ['nullable', Rule::in(Division::where('class_id', $request->class_id)->pluck('id')->all())],
            // only a subject of the selected class's course (and therefore of an authorised college)
            'subject_id' => ['nullable', 'integer', Rule::in(Subject::whereIn('course_id', SchoolClass::whereKey($request->class_id)->pluck('course_id'))->pluck('id')->all())],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'period_no' => ['nullable', 'integer', 'min:0', 'max:12'],
            'status' => ['required', 'array'],
            'status.*' => ['required', Rule::in(['present', 'absent', 'late', 'leave'])],
        ]);
        $class = SchoolClass::findOrFail($data['class_id']);
        $validStudents = Student::where('class_id', $class->id)->pluck('id')->all();
        $count = 0;
        DB::transaction(function () use ($data, $class, $validStudents, &$count) {
            $att = Attendance::firstOrCreate([
                'college_id' => $class->college_id, 'class_id' => $class->id, 'division_id' => $data['division_id'] ?? null,
                'subject_id' => $data['subject_id'] ?? null, 'attendance_date' => $data['date'], 'period_no' => (int) ($data['period_no'] ?? 0),
            ], ['academic_year_id' => $class->academic_year_id, 'taken_by' => auth()->id()]);
            foreach ($data['status'] as $studentId => $status) {
                if (! in_array((int) $studentId, $validStudents, true)) {
                    continue;
                }
                AttendanceRecord::updateOrCreate(['attendance_id' => $att->id, 'student_id' => $studentId], ['status' => $status]);
                $count++;
            }
        });
        ActivityLogger::log('attendance', 'mark', "Attendance marked for {$class->name} on {$data['date']} ({$count} students)", $class);

        return redirect()->route('attendance.students', $request->only('class_id', 'division_id', 'subject_id', 'date', 'period_no'))->with('success', "Attendance saved for {$count} students.");
    }

    public function studentReport(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        $start = Carbon::parse($month.'-01');
        $rows = collect();
        if ($request->filled('class_id')) {
            $rows = $this->monthlySummary((int) $request->class_id, $request->input('division_id'), $start);
        }

        return view('attendance.student-report', ['classes' => SchoolClass::with('academicYear')->orderBy('name')->get(), 'rows' => $rows, 'month' => $month,
            'divisions' => $request->filled('class_id') ? Division::where('class_id', $request->class_id)->get() : collect()]);
    }

    public static function monthlySummary(int $classId, $divisionId, Carbon $start)
    {
        $end = $start->copy()->endOfMonth();

        return Student::where('class_id', $classId)->when($divisionId, fn ($q) => $q->where('division_id', $divisionId))->where('status', 'active')
            ->orderByRaw('CAST(roll_no AS UNSIGNED)')->get()->map(function ($s) use ($start, $end) {
                $c = AttendanceRecord::where('student_id', $s->id)->whereHas('attendance', fn ($q) => $q->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()]))
                    ->selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status');
                $total = $c->sum();
                $present = ($c['present'] ?? 0) + ($c['late'] ?? 0);

                return (object) ['student' => $s, 'present' => $c['present'] ?? 0, 'late' => $c['late'] ?? 0, 'absent' => $c['absent'] ?? 0, 'leave' => $c['leave'] ?? 0,
                    'total' => $total, 'percent' => $total ? round($present * 100 / $total, 1) : null];
            });
    }

    public function staffForm(Request $request)
    {
        $date = $request->input('date', now()->toDateString());

        return view('attendance.staff', [
            'date' => $date,
            'employees' => Employee::with(['designation', 'department'])->where('status', 'active')->orderBy('first_name')->get(),
            'existing' => StaffAttendance::whereDate('attendance_date', $date)->get()->keyBy('employee_id'),
        ]);
    }

    public function staffSave(Request $request)
    {
        $cid = $this->collegeId();
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', 'array'], 'status.*' => ['required', Rule::in(['present', 'absent', 'half_day', 'leave', 'late'])],
            'check_in' => ['array'], 'check_in.*' => ['nullable', 'date_format:H:i'],
            'check_out' => ['array'], 'check_out.*' => ['nullable', 'date_format:H:i'],
        ]);
        $valid = Employee::where('college_id', $cid)->pluck('id')->all();
        $n = 0;
        DB::transaction(function () use ($data, $valid, $cid, &$n) {
            foreach ($data['status'] as $empId => $status) {
                if (! in_array((int) $empId, $valid, true)) {
                    continue;
                }
                StaffAttendance::updateOrCreate(['employee_id' => $empId, 'attendance_date' => $data['date']], ['college_id' => $cid, 'status' => $status,
                    'check_in' => $data['check_in'][$empId] ?? null, 'check_out' => $data['check_out'][$empId] ?? null, 'marked_by' => auth()->id()]);
                $n++;
            }
        });
        ActivityLogger::log('attendance', 'staff', "Staff attendance marked for {$data['date']} ({$n} staff)", null, [], $cid);

        return redirect()->route('attendance.staff', ['date' => $data['date']])->with('success', "Staff attendance saved ({$n}).");
    }

    public function staffReport(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        $start = Carbon::parse($month.'-01');
        $end = $start->copy()->endOfMonth();
        $rows = Employee::with('designation')->where('status', 'active')->orderBy('first_name')->get()->map(function ($e) use ($start, $end) {
            $c = StaffAttendance::where('employee_id', $e->id)->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
                ->selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status');

            return (object) ['employee' => $e, 'counts' => $c, 'total' => $c->sum()];
        });

        return view('attendance.staff-report', compact('rows', 'month'));
    }
}
