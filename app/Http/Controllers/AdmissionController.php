<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Division;
use App\Models\MeritList;
use App\Models\SchoolClass;
use App\Services\ActivityLogger;
use App\Services\AdmissionService;
use App\Services\ExportService;
use App\Services\FileUploadService;
use App\Support\AdmissionRules;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdmissionController extends Controller
{
    public function __construct(protected AdmissionService $service) {}

    public function index(Request $request)
    {
        $q = AdmissionApplication::with(['course', 'academicYear'])
            ->when($request->filled('q'), fn ($x) => $x->where(fn ($w) => $w->where('application_no', 'like', "%{$request->q}%")
                ->orWhere('first_name', 'like', "%{$request->q}%")->orWhere('last_name', 'like', "%{$request->q}%")->orWhere('phone', 'like', "%{$request->q}%")))
            ->when($request->filled('status'), fn ($x) => $x->where('status', $request->status))
            ->when($request->filled('course_id'), fn ($x) => $x->where('course_id', $request->course_id))
            ->when($request->filled('academic_year_id'), fn ($x) => $x->where('academic_year_id', $request->academic_year_id))
            ->when($request->filled('mode'), fn ($x) => $x->where('mode', $request->mode))
            ->when($request->filled('from'), fn ($x) => $x->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($x) => $x->whereDate('created_at', '<=', $request->to));
        $applications = $q->latest('id')->paginate($this->perPage())->withQueryString();
        $counts = AdmissionApplication::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');

        return view('admissions.index', [
            'applications' => $applications, 'counts' => $counts,
            'courses' => Course::orderBy('name')->get(), 'years' => AcademicYear::orderByDesc('start_date')->get(),
        ]);
    }

    public function create()
    {
        return view('admissions.form', $this->formData(new AdmissionApplication(['nationality' => 'Indian', 'category' => 'GENERAL', 'state' => 'Maharashtra'])));
    }

    public function store(Request $request)
    {
        $collegeId = $this->collegeId();
        $data = $request->validate(AdmissionRules::rules($collegeId, true), AdmissionRules::messages());
        $docs = $request->file('documents', []);
        unset($data['photo'], $data['documents']);
        $app = $this->service->createApplication($data + ['college_id' => $collegeId], 'offline', $request->file('photo'), $docs);

        return redirect()->route('admissions.show', $app)->with('success', "Application {$app->application_no} created.");
    }

    public function show(AdmissionApplication $admission)
    {
        $admission->load(['course', 'academicYear', 'campus', 'documents.verifier', 'verifications.verifier', 'verifications.document', 'eligibility.verifier', 'approvals.decider', 'student', 'creator']);
        $classes = SchoolClass::where('course_id', $admission->course_id)->where('academic_year_id', $admission->academic_year_id)->orderBy('year_no')->get();

        return view('admissions.show', ['app' => $admission, 'classes' => $classes]);
    }

    public function edit(AdmissionApplication $admission)
    {
        abort_if(in_array($admission->status, ['admitted', 'cancelled'], true), 422, 'Admitted or cancelled applications cannot be edited.');

        return view('admissions.form', $this->formData($admission));
    }

    public function update(Request $request, AdmissionApplication $admission)
    {
        abort_if(in_array($admission->status, ['admitted', 'cancelled'], true), 422);
        $data = $request->validate(AdmissionRules::rules($admission->college_id), AdmissionRules::messages());
        unset($data['photo']);
        if ($request->hasFile('photo')) {
            $data['photo'] = app(FileUploadService::class)->storePrivate($request->file('photo'), "admissions/{$admission->college_id}/photos")['path'];
        }
        $data['merit_score'] = $data['percentage'];
        $admission->update($data);
        ActivityLogger::log('admissions', 'update', "Application {$admission->application_no} updated", $admission);

        return redirect()->route('admissions.show', $admission)->with('success', 'Application updated.');
    }

    public function uploadDocument(Request $request, AdmissionApplication $admission)
    {
        $request->validate([
            'document_type' => ['required', Rule::in(array_keys(AdmissionApplication::DOCUMENT_TYPES))],
            'file' => FileUploadService::docRule(),
        ]);
        $this->service->uploadDocument($admission, $request->document_type, $request->file('file'));

        return back()->with('success', 'Document uploaded and sent for verification.');
    }

    public function admit(Request $request, AdmissionApplication $admission)
    {
        $classIds = SchoolClass::where('course_id', $admission->course_id)->pluck('id')->all();
        $data = $request->validate([
            'class_id' => ['nullable', Rule::in($classIds)],
            'division_id' => ['nullable', Rule::in(Division::whereIn('class_id', $classIds ?: [0])->pluck('id')->all())],
            'roll_no' => ['nullable', 'string', 'max:20'],
            'admission_date' => ['required', 'date', 'before_or_equal:today'],
        ]);
        $student = $this->service->admit($admission, $data);

        return redirect()->route('students.show', $student)->with('success', "Admission confirmed. Admission No: {$student->admission_no}, Student ID: {$student->student_uid}");
    }

    public function cancel(Request $request, AdmissionApplication $admission)
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->service->cancel($admission, $request->reason);

        return back()->with('success', 'Admission cancelled.');
    }

    public function print(AdmissionApplication $admission, ExportService $export)
    {
        $admission->load(['course', 'academicYear', 'college', 'documents']);

        return $export->pdf('pdf.application', ['app' => $admission, 'college' => $admission->college], "application-{$admission->id}.pdf");
    }

    public function meritLists()
    {
        return view('admissions.merit-index', [
            'lists' => MeritList::with(['course', 'academicYear'])->withCount('entries')->latest()->paginate(20),
            'courses' => Course::orderBy('name')->get(), 'years' => AcademicYear::orderByDesc('start_date')->get(),
        ]);
    }

    public function meritGenerate(Request $request)
    {
        $collegeId = $this->collegeId();
        $data = $request->validate([
            'course_id' => ['required', Rule::in(Course::where('college_id', $collegeId)->pluck('id')->all())],
            'academic_year_id' => ['required', Rule::in(AcademicYear::where('college_id', $collegeId)->pluck('id')->all())],
            'name' => ['required', 'string', 'max:191'],
        ]);
        $list = $this->service->generateMeritList($collegeId, (int) $data['academic_year_id'], (int) $data['course_id'], $data['name']);

        return redirect()->route('admissions.merit.show', $list)->with('success', 'Merit list generated.');
    }

    public function meritShow(Request $request, MeritList $meritList, ExportService $export)
    {
        $meritList->load(['course', 'academicYear', 'entries' => fn ($q) => $q->orderBy('rank'), 'entries.application']);
        if ($request->query('format') === 'pdf') {
            return $export->pdf('pdf.merit-list', ['list' => $meritList], 'merit-list-'.$meritList->id.'.pdf');
        }
        if ($request->query('format') === 'xlsx') {
            $rows = $meritList->entries->map(fn ($e) => [$e->rank, $e->application->application_no, $e->application->full_name, $e->application->category,
                $e->application->gender, (float) $e->application->percentage, (float) $e->score, $e->application->statusLabel()]);

            return $export->excel($meritList->name, ['Rank', 'Application No', 'Name', 'Category', 'Gender', 'Percentage', 'Merit Score', 'Status'], $rows, 'merit-list-'.$meritList->id.'.xlsx');
        }

        return view('admissions.merit-show', ['list' => $meritList]);
    }

    protected function formData(AdmissionApplication $app): array
    {
        return [
            'app' => $app,
            'courses' => Course::where('is_active', true)->orderBy('name')->get()->mapWithKeys(fn ($c) => [$c->id => "{$c->code} – {$c->name}"]),
            'years' => AcademicYear::orderByDesc('start_date')->get()->mapWithKeys(fn ($y) => [$y->id => $y->name.($y->is_current ? ' (current)' : '')]),
            'campuses' => Campus::orderBy('name')->pluck('name', 'id'),
            'currentYear' => AcademicYear::where('is_current', true)->value('id'),
        ];
    }
}
