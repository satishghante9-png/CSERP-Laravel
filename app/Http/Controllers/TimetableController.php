<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Division;
use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Timetable;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TimetableController extends Controller
{
    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];

    public function index()
    {
        return view('timetables.index', ['timetables' => Timetable::with(['schoolClass', 'division', 'academicYear'])->withCount('entries')->latest()->paginate(20)]);
    }

    public function create()
    {
        return view('timetables.create', ['classes' => SchoolClass::with('academicYear')->orderBy('name')->get(), 'years' => AcademicYear::orderByDesc('start_date')->get()]);
    }

    public function store(Request $request)
    {
        $cid = $this->collegeId();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'academic_year_id' => ['required', Rule::in(AcademicYear::where('college_id', $cid)->pluck('id')->all())],
            'class_id' => ['required', Rule::in(SchoolClass::where('college_id', $cid)->pluck('id')->all())],
            'division_id' => ['nullable', Rule::in(Division::where('class_id', $request->class_id)->pluck('id')->all())],
            'effective_from' => ['nullable', 'date'],
        ]);
        $tt = Timetable::create($data + ['college_id' => $cid, 'is_active' => true]);
        ActivityLogger::log('academics', 'timetable', "Timetable {$tt->name} created", $tt);

        return redirect()->route('timetables.show', $tt)->with('success', 'Timetable created. Now fill in the periods.');
    }

    public function show(Timetable $timetable)
    {
        $timetable->load(['entries.subject', 'entries.employee', 'schoolClass', 'division', 'academicYear']);
        $class = $timetable->schoolClass;

        return view('timetables.show', [
            'tt' => $timetable, 'days' => self::DAYS, 'periods' => max(6, (int) $timetable->entries->max('period_no')),
            'grid' => $timetable->entries->keyBy(fn ($e) => $e->day_of_week.'-'.$e->period_no),
            'subjects' => Subject::where('course_id', $class?->course_id)->orderBy('name')->get(),
            'teachers' => Employee::where('staff_type', 'teaching')->where('status', 'active')->orderBy('first_name')->get(),
        ]);
    }

    public function update(Request $request, Timetable $timetable)
    {
        $subjects = Subject::where('course_id', $timetable->schoolClass?->course_id)->pluck('id')->all();
        $teachers = Employee::where('staff_type', 'teaching')->pluck('id')->all();
        $request->validate([
            'entries' => ['array'],
            'entries.*.*.subject_id' => ['nullable', Rule::in($subjects)],
            'entries.*.*.employee_id' => ['nullable', Rule::in($teachers)],
            'entries.*.*.start_time' => ['nullable', 'date_format:H:i'],
            'entries.*.*.end_time' => ['nullable', 'date_format:H:i'],
            'entries.*.*.room' => ['nullable', 'string', 'max:30'],
        ]);
        DB::transaction(function () use ($request, $timetable) {
            $timetable->entries()->delete();
            foreach ($request->input('entries', []) as $day => $periods) {
                foreach ($periods as $period => $e) {
                    if (empty($e['subject_id']) || ! isset(self::DAYS[(int) $day])) {
                        continue;
                    }
                    $timetable->entries()->create(['day_of_week' => (int) $day, 'period_no' => (int) $period, 'subject_id' => $e['subject_id'],
                        'employee_id' => $e['employee_id'] ?: null, 'start_time' => $e['start_time'] ?: null, 'end_time' => $e['end_time'] ?: null, 'room' => $e['room'] ?: null]);
                }
            }
        });
        ActivityLogger::log('academics', 'timetable', "Timetable {$timetable->name} updated", $timetable);

        return back()->with('success', 'Timetable saved.');
    }

    public function destroy(Timetable $timetable)
    {
        $timetable->delete();

        return redirect()->route('timetables.index')->with('success', 'Timetable deleted.');
    }
}
