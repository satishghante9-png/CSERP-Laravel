<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\College;
use App\Models\Course;
use App\Services\AdmissionService;
use App\Services\FileUploadService;
use App\Support\AdmissionRules;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Public online admission (no login). Applicants check status and re-upload rejected
 * documents using application number + date of birth.
 */
class OnlineAdmissionController extends Controller
{
    public function __construct(protected AdmissionService $service) {}

    protected function openColleges()
    {
        return College::withoutGlobalScopes()->where('is_active', true)->orderBy('name')->get()
            ->filter(fn ($c) => setting('online_admission_open', '1', $c->id) === '1')->values();
    }

    public function form()
    {
        return view('public.apply', ['colleges' => $this->openColleges(), 'instructions' => setting('admission_instructions', null, null)]);
    }

    public function courses(Request $request)
    {
        $collegeId = (int) $request->query('college_id');
        abort_unless($this->openColleges()->contains('id', $collegeId), 404);

        return response()->json([
            'courses' => Course::withoutGlobalScopes()->where('college_id', $collegeId)->where('is_active', true)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'code', 'min_eligibility_percent']),
            'year' => AcademicYear::currentFor($collegeId)?->only(['id', 'name']),
        ]);
    }

    public function submit(Request $request)
    {
        $request->validate(['college_id' => ['required', Rule::in($this->openColleges()->pluck('id')->all())], 'declaration' => ['accepted']]);
        $collegeId = (int) $request->college_id;
        $year = AcademicYear::currentFor($collegeId);
        abort_unless($year, 422, 'Admissions are not open for this college.');
        $request->merge(['academic_year_id' => $year->id]);
        $data = $request->validate(array_merge(AdmissionRules::rules($collegeId, true), ['photo' => FileUploadService::imageRule(true)]), AdmissionRules::messages());
        $docs = $request->file('documents', []);
        unset($data['photo'], $data['documents']);
        $app = $this->service->createApplication($data + ['college_id' => $collegeId], 'online', $request->file('photo'), $docs);
        session(['applicant_app_id' => $app->id]);

        return redirect()->route('apply.success', $app->application_no);
    }

    public function success(string $applicationNo)
    {
        $app = AdmissionApplication::withoutGlobalScopes()->where('application_no', $applicationNo)->firstOrFail();
        abort_unless(session('applicant_app_id') === $app->id, 403);

        return view('public.apply-success', ['app' => $app->load(['course' => fn ($q) => $q->withoutGlobalScopes()])]);
    }

    public function statusForm()
    {
        $app = session('applicant_app_id') ? AdmissionApplication::withoutGlobalScopes()->with(['course' => fn ($q) => $q->withoutGlobalScopes(), 'documents' => fn ($q) => $q->withoutGlobalScopes()])->find(session('applicant_app_id')) : null;

        return view('public.status', ['app' => $app]);
    }

    public function statusLookup(Request $request)
    {
        $data = $request->validate(['application_no' => ['required', 'string', 'max:40'], 'dob' => ['required', 'date']]);
        $app = AdmissionApplication::withoutGlobalScopes()->where('application_no', trim($data['application_no']))->whereDate('dob', $data['dob'])->first();
        if (! $app) {
            return back()->withInput()->withErrors(['application_no' => 'No application found with this application number and date of birth.']);
        }
        session(['applicant_app_id' => $app->id]);

        return redirect()->route('apply.status');
    }

    public function reupload(Request $request)
    {
        $app = AdmissionApplication::withoutGlobalScopes()->findOrFail(session('applicant_app_id') ?? 0);
        $request->validate([
            'document_type' => ['required', Rule::in(array_keys(AdmissionApplication::DOCUMENT_TYPES))],
            'file' => FileUploadService::docRule(),
        ]);
        abort_unless(in_array($app->status, ['submitted', 'documents_rejected'], true), 422, 'Documents can no longer be changed for this application.');
        $this->service->uploadDocument($app, $request->document_type, $request->file('file'));

        return back()->with('success', 'Document uploaded successfully. It will be verified again.');
    }
}
