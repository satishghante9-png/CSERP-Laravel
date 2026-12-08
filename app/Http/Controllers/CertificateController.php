<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\CertificateType;
use App\Models\Student;
use App\Models\StudentHistory;
use App\Services\ActivityLogger;
use App\Services\ExportService;
use App\Services\SequenceService;
use App\Support\CertificateTemplates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CertificateController extends Controller
{
    public function index(Request $request)
    {
        $certificates = Certificate::with(['type', 'student', 'issuer'])
            ->when($request->filled('certificate_type_id'), fn ($q) => $q->where('certificate_type_id', $request->certificate_type_id))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('certificate_no', 'like', "%{$request->q}%")
                ->orWhereHas('student', fn ($s) => $s->where('admission_no', 'like', "%{$request->q}%")->orWhereRaw("CONCAT_WS(' ', first_name, last_name) LIKE ?", ["%{$request->q}%"]))))
            ->latest('issue_date')->latest('id')->paginate($this->perPage())->withQueryString();

        return view('certificates.index', ['certificates' => $certificates, 'types' => CertificateType::orderBy('name')->pluck('name', 'id')]);
    }

    public function create(Request $request)
    {
        $student = null;
        if ($request->filled('admission_no')) {
            $student = Student::with(['course', 'schoolClass'])->where('admission_no', trim($request->admission_no))->orWhere('student_uid', trim($request->admission_no))->first();
            if (! $student) {
                return redirect()->route('certificates.create')->with('error', 'Student not found.');
            }
        } elseif ($request->filled('student_id')) {
            $student = Student::with(['course', 'schoolClass'])->find($request->student_id);
        }

        return view('certificates.create', [
            'student' => $student,
            'types' => CertificateType::where('is_active', true)->when($student, fn ($q) => $q->where('college_id', $student->college_id))->orderBy('name')->get(),
            'previous' => $student ? Certificate::with('type')->where('student_id', $student->id)->latest()->get() : collect(),
        ]);
    }

    public function preview(Request $request)
    {
        [$student, $type, $extra] = $this->resolve($request);

        return view('certificates.preview', [
            'student' => $student, 'type' => $type, 'extra' => $extra,
            'content' => CertificateTemplates::render($type->template, $student, $extra),
        ]);
    }

    public function store(Request $request, SequenceService $seq)
    {
        [$student, $type, $extra] = $this->resolve($request);
        $content = $request->filled('content') ? mb_substr(strip_tags($request->input('content')), 0, 20000) : CertificateTemplates::render($type->template, $student, $extra);
        if ($type->code === 'leaving' && Certificate::where('student_id', $student->id)->where('certificate_type_id', $type->id)->where('status', 'issued')->exists()) {
            throw ValidationException::withMessages(['certificate_type_id' => 'A leaving certificate has already been issued to this student. Cancel it first to issue a duplicate.']);
        }
        $cert = DB::transaction(function () use ($student, $type, $extra, $content, $seq, $request) {
            $c = Certificate::create([
                'college_id' => $student->college_id, 'certificate_type_id' => $type->id, 'student_id' => $student->id,
                'certificate_no' => $seq->generate($student->college_id, 'certificate_'.$type->code, strtoupper($type->code).'/{CODE}/{YEAR}/{SEQ:4}'),
                'issue_date' => now()->toDateString(), 'purpose' => $extra['purpose'] ?? null, 'content' => $content, 'extra' => $extra,
                'status' => 'issued', 'issued_by' => auth()->id(),
            ]);
            StudentHistory::create(['student_id' => $student->id, 'event' => 'certificate', 'description' => "{$type->name} {$c->certificate_no} issued", 'created_by' => auth()->id()]);
            if ($type->code === 'leaving' && $request->boolean('mark_left')) {
                $student->update(['status' => 'left']);
                $student->user?->update(['is_active' => false]);
                StudentHistory::create(['student_id' => $student->id, 'event' => 'status', 'description' => 'Status changed to LEFT on issue of leaving certificate', 'created_by' => auth()->id()]);
            }

            return $c;
        });
        ActivityLogger::log('certificates', 'issue', "{$type->name} {$cert->certificate_no} issued to {$student->admission_no}", $cert);

        return redirect()->route('certificates.index')->with('success', "Certificate {$cert->certificate_no} issued.")->with('print_certificate', route('certificates.pdf', $cert));
    }

    public function pdf(Certificate $certificate, ExportService $export)
    {
        $certificate->load(['type', 'student.course', 'issuer']);

        return $export->pdf('pdf.certificate', ['c' => $certificate, 'college' => $certificate->college], str_replace('/', '-', $certificate->certificate_no).'.pdf');
    }

    public function cancel(Request $request, Certificate $certificate)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);
        if ($certificate->status === 'cancelled') {
            return back()->with('error', 'Already cancelled.');
        }
        $certificate->update(['status' => 'cancelled', 'extra' => array_merge($certificate->extra ?? [], ['cancel_reason' => $data['reason'], 'cancelled_by' => auth()->user()->name, 'cancelled_at' => now()->toDateTimeString()])]);
        ActivityLogger::log('certificates', 'cancel', "Certificate {$certificate->certificate_no} cancelled: {$data['reason']}", $certificate);

        return back()->with('success', 'Certificate cancelled.');
    }

    /** @return array{0: Student, 1: CertificateType, 2: array} */
    protected function resolve(Request $request): array
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'certificate_type_id' => ['required', 'integer'],
            'purpose' => ['nullable', 'string', 'max:191'],
            'conduct' => ['nullable', 'string', 'max:50'],
            'reason' => ['nullable', 'string', 'max:191'],
            'leaving_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);
        $student = Student::findOrFail($data['student_id']);
        $type = CertificateType::where('college_id', $student->college_id)->where('is_active', true)->findOrFail($data['certificate_type_id']);
        $extra = collect($data)->only(['purpose', 'conduct', 'reason', 'remarks'])->filter()->all();
        if (! empty($data['leaving_date'])) {
            $extra['leaving_date'] = \Illuminate\Support\Carbon::parse($data['leaving_date'])->format('d-m-Y');
        }

        return [$student, $type, $extra];
    }
}
