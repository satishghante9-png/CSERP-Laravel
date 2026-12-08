<?php

namespace App\Http\Controllers;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\DocumentVerification;
use App\Services\AdmissionService;
use Illuminate\Http\Request;

/** Document officer, eligibility officer and principal work queues. */
class VerificationController extends Controller
{
    public function __construct(protected AdmissionService $service) {}

    public function documents(Request $request)
    {
        $apps = AdmissionApplication::with(['course', 'documents'])
            ->whereIn('status', $request->query('show') === 'rejected' ? ['documents_rejected'] : ['submitted', 'documents_rejected'])
            ->whereHas('documents', fn ($q) => $q->where('status', $request->query('show') === 'rejected' ? 'rejected' : 'pending'))
            ->when($request->filled('q'), fn ($x) => $x->where(fn ($w) => $w->where('application_no', 'like', "%{$request->q}%")->orWhere('first_name', 'like', "%{$request->q}%")))
            ->oldest('submitted_at')->paginate(15)->withQueryString();

        return view('verification.documents', compact('apps'));
    }

    public function verifyDocument(Request $request, AdmissionDocument $document)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'remarks' => ['nullable', 'required_if:decision,reject', 'string', 'max:500'],
        ], ['remarks.required_if' => 'Please enter the rejection reason so the applicant knows what to re-upload.']);
        $app = $this->service->verifyDocument($document, $data['decision'] === 'approve', $data['remarks'] ?? null);

        return back()->with('success', 'Document '.($data['decision'] === 'approve' ? 'approved' : 'rejected').'. Application status: '.$app->statusLabel());
    }

    public function eligibility()
    {
        $apps = AdmissionApplication::with(['course', 'documents'])->where('status', 'documents_verified')->oldest('submitted_at')->paginate(15);

        return view('verification.eligibility', compact('apps'));
    }

    public function verifyEligibility(Request $request, AdmissionApplication $admission)
    {
        $data = $request->validate(['decision' => ['required', 'in:eligible,not_eligible'], 'remarks' => ['nullable', 'required_if:decision,not_eligible', 'string', 'max:500']]);
        $this->service->verifyEligibility($admission, $data['decision'] === 'eligible', $data['remarks'] ?? null);

        return back()->with('success', "Eligibility recorded for {$admission->application_no}.");
    }

    public function principal()
    {
        $apps = AdmissionApplication::with(['course', 'eligibility.verifier'])->where('status', 'eligible')->orderByDesc('merit_score')->paginate(20);

        return view('verification.principal', compact('apps'));
    }

    public function principalDecision(Request $request, AdmissionApplication $admission)
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'remarks' => ['nullable', 'required_if:decision,reject', 'string', 'max:500']]);
        $this->service->principalDecision($admission, $data['decision'] === 'approve', $data['remarks'] ?? null);

        return back()->with('success', "Decision recorded for {$admission->application_no}.");
    }

    public function history(Request $request)
    {
        $rows = DocumentVerification::with(['application', 'verifier', 'document'])
            ->when($request->filled('stage'), fn ($q) => $q->where('stage', $request->stage))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('application', fn ($a) => $a->where('application_no', 'like', "%{$request->q}%")))
            ->latest('id')->paginate(30)->withQueryString();

        return view('verification.history', compact('rows'));
    }
}
