<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Examination;
use App\Models\ExamSubject;
use App\Models\Mark;
use App\Models\Result;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Services\ActivityLogger;
use App\Services\ExamService;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExaminationController extends Controller
{
    public function __construct(protected ExamService $service) {}

    public function index(Request $request)
    {
        $exams = Examination::with(['course', 'academicYear', 'schoolClass'])->withCount('examSubjects')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('course_id'), fn ($q) => $q->where('course_id', $request->course_id))
            ->latest('start_date')->paginate(20)->withQueryString();

        return view('exams.index', ['exams' => $exams, 'courses' => Course::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('exams.form', $this->formData(new Examination(['exam_type' => 'semester', 'status' => 'scheduled'])));
    }

    public function store(Request $request)
    {
        $cid = $this->collegeId();
        $exam = Examination::create($this->validated($request, $cid) + ['college_id' => $cid, 'status' => 'scheduled']);
        ActivityLogger::log('exams', 'create', "Examination {$exam->name} created", $exam);

        return redirect()->route('exams.show', $exam)->with('success', 'Examination created. Add subjects to build the exam timetable.');
    }

    public function edit(Examination $exam)
    {
        return view('exams.form', $this->formData($exam));
    }

    public function update(Request $request, Examination $exam)
    {
        abort_if($exam->status === 'published', 422, 'Published examinations cannot be edited.');
        $exam->update($this->validated($request, $exam->college_id));

        return redirect()->route('exams.show', $exam)->with('success', 'Examination updated.');
    }

    public function destroy(Examination $exam)
    {
        abort_if($exam->status === 'published', 422, 'Published examinations cannot be deleted.');
        $exam->delete();
        ActivityLogger::log('exams', 'delete', "Examination {$exam->name} deleted", $exam);

        return redirect()->route('exams.index')->with('success', 'Examination deleted.');
    }

    public function show(Examination $exam)
    {
        $exam->load(['examSubjects.subject', 'course', 'academicYear', 'schoolClass', 'semester']);
        $entered = Mark::whereIn('exam_subject_id', $exam->examSubjects->pluck('id'))->selectRaw('exam_subject_id, COUNT(*) n')->groupBy('exam_subject_id')->pluck('n', 'exam_subject_id');

        return view('exams.show', [
            'exam' => $exam, 'entered' => $entered, 'studentCount' => $exam->studentsQuery()->count(),
            'subjects' => Subject::where('course_id', $exam->course_id)
                ->when($exam->semester_id, fn ($q) => $q->where(fn ($w) => $w->where('semester_id', $exam->semester_id)->orWhereNull('semester_id')))
                ->whereNotIn('id', $exam->examSubjects->pluck('subject_id'))->orderBy('name')->get(),
            'resultCount' => Result::where('examination_id', $exam->id)->count(),
        ]);
    }

    public function addSubject(Request $request, Examination $exam)
    {
        abort_if($exam->status === 'published', 422);
        $data = $request->validate([
            'subject_id' => ['required', Rule::in(Subject::where('course_id', $exam->course_id)->pluck('id')->all()), Rule::unique('exam_subjects')->where('examination_id', $exam->id)],
            'exam_date' => ['nullable', 'date'], 'start_time' => ['nullable', 'date_format:H:i'], 'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'max_theory' => ['required', 'numeric', 'min:0', 'max:1000'], 'max_internal' => ['required', 'numeric', 'min:0', 'max:1000'],
            'max_practical' => ['required', 'numeric', 'min:0', 'max:1000'], 'passing_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
        abort_if(($data['max_theory'] + $data['max_internal'] + $data['max_practical']) <= 0, 422, 'Total maximum marks must be more than zero.');
        $exam->examSubjects()->create($data);

        return back()->with('success', 'Subject added to the exam timetable.');
    }

    public function removeSubject(ExamSubject $examSubject)
    {
        $exam = Examination::findOrFail($examSubject->examination_id);
        abort_if($exam->status === 'published', 422);
        abort_if($examSubject->marks()->exists(), 422, 'Marks are already entered for this subject.');
        $examSubject->delete();

        return back()->with('success', 'Subject removed.');
    }

    public function marksForm(ExamSubject $examSubject)
    {
        $exam = Examination::findOrFail($examSubject->examination_id);

        return view('exams.marks', [
            'es' => $examSubject->load('subject'), 'exam' => $exam,
            'students' => $exam->studentsQuery()->get(),
            'marks' => Mark::where('exam_subject_id', $examSubject->id)->get()->keyBy('student_id'),
        ]);
    }

    public function marksSave(Request $request, ExamSubject $examSubject)
    {
        $exam = Examination::findOrFail($examSubject->examination_id);
        $request->validate([
            'marks' => ['required', 'array'],
            'marks.*.theory' => ['nullable', 'numeric', 'min:0', 'max:'.$examSubject->max_theory],
            'marks.*.internal' => ['nullable', 'numeric', 'min:0', 'max:'.$examSubject->max_internal],
            'marks.*.practical' => ['nullable', 'numeric', 'min:0', 'max:'.$examSubject->max_practical],
        ]);
        $valid = $exam->studentsQuery()->pluck('id')->all();
        $rows = array_intersect_key($request->input('marks', []), array_flip($valid));
        $n = $this->service->saveMarks($examSubject, $rows);

        return back()->with('success', "Marks saved for {$n} students.");
    }

    public function compute(Examination $exam)
    {
        $n = $this->service->computeResults($exam);

        return redirect()->route('exams.results', $exam)->with('success', "Results computed for {$n} students.");
    }

    public function publish(Examination $exam)
    {
        $this->service->publish($exam);

        return back()->with('success', 'Results published. Students can now view them in the portal.');
    }

    public function results(Request $request, Examination $exam, ExportService $export)
    {
        $exam->load(['course', 'academicYear', 'examSubjects.subject']);
        $results = Result::with('student')->where('examination_id', $exam->id)->orderByRaw('`rank` IS NULL')->orderBy('rank')->orderByDesc('percentage')->get();
        if ($request->query('format') === 'pdf') {
            return $export->pdf('pdf.results', ['exam' => $exam, 'results' => $results], 'results-'.$exam->id.'.pdf', 'landscape');
        }
        if ($request->query('format') === 'xlsx') {
            return $export->excel('Results '.$exam->name, ['Rank', 'Admission No', 'Roll', 'Student', 'Marks', 'Max', '%', 'Grade', 'SGPA', 'Result'],
                $results->map(fn ($r) => [$r->rank, $r->student?->admission_no, $r->student?->roll_no, $r->student?->full_name, (float) $r->total_marks, (float) $r->max_marks,
                    (float) $r->percentage, $r->grade, $r->sgpa, strtoupper($r->result_status)]), 'results-'.$exam->id.'.xlsx');
        }

        return view('exams.results', ['exam' => $exam, 'results' => $results]);
    }

    public function marksheet(Examination $exam, Student $student, ExportService $export)
    {
        $user = auth()->user();
        abort_unless($user->hasAnyPermission(['exams.view', 'exams.manage', 'marks.enter']) || ((int) $user->student_id === $student->id && $exam->status === 'published'), 403);
        $exam->load(['course', 'academicYear', 'semester', 'examSubjects.subject']);
        $marks = Mark::whereIn('exam_subject_id', $exam->examSubjects->pluck('id'))->where('student_id', $student->id)->get()->keyBy('exam_subject_id');
        $result = Result::where('examination_id', $exam->id)->where('student_id', $student->id)->first();

        return $export->pdf('pdf.marksheet', ['exam' => $exam, 's' => $student->load(['schoolClass', 'division']), 'marks' => $marks, 'result' => $result, 'college' => $exam->college],
            'marksheet-'.$student->student_uid.'.pdf');
    }

    protected function formData(Examination $exam): array
    {
        return [
            'exam' => $exam,
            'courses' => Course::orderBy('name')->get()->mapWithKeys(fn ($c) => [$c->id => "{$c->code} – {$c->name}"]),
            'years' => AcademicYear::orderByDesc('start_date')->pluck('name', 'id'),
            'currentYear' => AcademicYear::where('is_current', true)->value('id'),
        ];
    }

    protected function validated(Request $request, int $cid): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'academic_year_id' => ['required', Rule::in(AcademicYear::where('college_id', $cid)->pluck('id')->all())],
            'course_id' => ['required', Rule::in(Course::where('college_id', $cid)->pluck('id')->all())],
            'semester_id' => ['nullable', Rule::in(Semester::where('course_id', $request->course_id)->pluck('id')->all())],
            'class_id' => ['nullable', Rule::in(SchoolClass::where('course_id', $request->course_id)->pluck('id')->all())],
            'exam_type' => ['required', Rule::in(['internal', 'semester', 'practical', 'final'])],
            'start_date' => ['nullable', 'date'], 'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
    }
}
