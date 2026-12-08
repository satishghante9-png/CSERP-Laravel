@extends('layouts.app')
@section('title', $s->full_name)
@section('content')
@php($totalAtt = $attendance->sum())
@php($presentAtt = ($attendance['present'] ?? 0) + ($attendance['late'] ?? 0))
<x-page-header :title="$s->full_name" icon="person-vcard" :subtitle="$s->admission_no.' · '.$s->student_uid">
    <a href="{{ route('students.idCard', $s) }}" target="_blank" class="btn btn-light"><i class="bi bi-person-badge me-1"></i>ID Card</a>
    @if (can_access('fees.collect'))<a href="{{ route('fees.collect.search', ['student_id' => $s->id]) }}" class="btn btn-primary"><i class="bi bi-cash-coin me-1"></i>Collect Fee</a>@endif
    @if (can_access('certificates.issue'))<a href="{{ route('certificates.create', ['student_id' => $s->id]) }}" class="btn btn-light"><i class="bi bi-file-earmark-text me-1"></i>Certificate</a>@endif
    @if (can_access('students.manage'))<a href="{{ route('students.edit', $s) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>@endif
</x-page-header>

<div class="row g-3">
    <div class="col-lg-3">
        <div class="card text-center"><div class="card-body">
            @if ($s->photo)<img src="{{ route('files.studentPhoto', $s) }}" class="profile-photo mb-2" alt="">@else<div class="profile-photo mx-auto d-grid mb-2" style="place-items:center"><i class="bi bi-person fs-1 text-muted"></i></div>@endif
            <h5 class="mb-0 fw-bold text-navy">{{ $s->full_name }}</h5>
            <div class="small text-muted">{{ $s->course?->name }}</div>
            <div class="small">{{ $s->schoolClass?->name }} {{ $s->division ? '– Div '.$s->division->name : '' }} {{ $s->roll_no ? '· Roll '.$s->roll_no : '' }}</div>
            <div class="mt-2">{!! status_badge($s->status, $s->statusColor()) !!}</div>
        </div>
        <ul class="list-group list-group-flush small text-start">
            <li class="list-group-item d-flex justify-content-between"><span>Attendance</span><strong>{{ $totalAtt ? round($presentAtt * 100 / $totalAtt, 1).'%' : '-' }}</strong></li>
            <li class="list-group-item d-flex justify-content-between"><span>Fee balance</span><strong class="text-danger">{{ money($s->invoices->where('status', '!=', 'cancelled')->sum('balance_amount')) }}</strong></li>
            <li class="list-group-item d-flex justify-content-between"><span>Portal login</span><span>{{ $s->user ? $s->user->username : 'None' }}</span></li>
        </ul></div>
        @if (can_access('students.manage'))
        <div class="card mt-3"><div class="card-header">Actions</div><div class="card-body">
            <form method="POST" action="{{ route('students.status', $s) }}" class="mb-3">@csrf
                <label class="form-label small">Change status</label>
                <select name="status" class="form-select form-select-sm mb-1">@foreach (array_keys(\App\Models\Student::STATUSES) as $st)<option value="{{ $st }}" @selected($s->status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>@endforeach</select>
                <input name="remarks" class="form-control form-control-sm mb-1" placeholder="Reason" required><button class="btn btn-sm btn-outline-primary w-100">Update Status</button></form>
            @unless ($s->user)
                <form method="POST" action="{{ route('students.createLogin', $s) }}" data-confirm="Create a student portal login? A temporary password will be shown once." data-confirm-color="primary">@csrf
                    <button class="btn btn-sm btn-outline-secondary w-100"><i class="bi bi-key me-1"></i>Create Portal Login</button></form>
            @endunless
        </div></div>
        @endif
    </div>

    <div class="col-lg-9">
        <ul class="nav nav-tabs" role="tablist">
            @foreach (['profile' => 'Profile', 'documents' => 'Documents', 'fees' => 'Fees', 'academic' => 'Academic', 'history' => 'History'] as $k => $label)
                <li class="nav-item"><button class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-{{ $k }}" type="button">{{ $label }}</button></li>
            @endforeach
        </ul>
        <div class="tab-content card border-top-0" style="border-top-left-radius:0;border-top-right-radius:0"><div class="card-body">
            <div class="tab-pane fade show active" id="tab-profile">
                <div class="row">
                    <div class="col-md-6"><div class="section-title mt-0">Personal</div><dl class="row kv">
                        <dt class="col-5">Gender</dt><dd class="col-7">{{ ucfirst($s->gender) }}</dd>
                        <dt class="col-5">Date of birth</dt><dd class="col-7">{{ $s->dob?->format('d-m-Y') }}</dd>
                        <dt class="col-5">Category</dt><dd class="col-7">{{ $s->category }}</dd>
                        <dt class="col-5">Religion</dt><dd class="col-7">{{ $s->religion ?? '-' }}</dd>
                        <dt class="col-5">Blood group</dt><dd class="col-7">{{ $s->blood_group ?? '-' }}</dd>
                        <dt class="col-5">Aadhaar</dt><dd class="col-7">{{ $s->aadhaar_no ? 'XXXX XXXX '.substr($s->aadhaar_no, -4) : '-' }}</dd>
                        <dt class="col-5">Mobile</dt><dd class="col-7">{{ $s->phone ?? '-' }}</dd>
                        <dt class="col-5">Email</dt><dd class="col-7">{{ $s->email ?? '-' }}</dd></dl></div>
                    <div class="col-md-6"><div class="section-title mt-0">Academic</div><dl class="row kv">
                        <dt class="col-5">Admission No</dt><dd class="col-7 fw-semibold">{{ $s->admission_no }}</dd>
                        <dt class="col-5">Student ID</dt><dd class="col-7">{{ $s->student_uid }}</dd>
                        <dt class="col-5">Admission date</dt><dd class="col-7">{{ $s->admission_date?->format('d-m-Y') }}</dd>
                        <dt class="col-5">Academic year</dt><dd class="col-7">{{ $s->academicYear?->name }}</dd>
                        <dt class="col-5">Campus</dt><dd class="col-7">{{ $s->campus?->name ?? '-' }}</dd>
                        <dt class="col-5">Application</dt><dd class="col-7">@if ($s->application)<a href="{{ route('admissions.show', $s->application) }}">{{ $s->application->application_no }}</a>@else Direct registration @endif</dd></dl></div>
                    <div class="col-md-6"><div class="section-title">Parents / Guardian</div>
                        @forelse ($s->parents as $p)<p class="mb-2"><strong>{{ ucfirst($p->relation) }}:</strong> {{ $p->name }}<br><span class="small text-muted">{{ $p->phone }} {{ $p->occupation ? '· '.$p->occupation : '' }} {{ $p->annual_income ? '· Income '.money($p->annual_income) : '' }}</span></p>
                        @empty <p class="text-muted">Not recorded.</p> @endforelse</div>
                    <div class="col-md-6"><div class="section-title">Address</div>
                        @forelse ($s->addresses as $a)<p><strong>{{ ucfirst($a->type) }}:</strong> {{ $a->address_line }}, {{ $a->city }} {{ $a->district }}, {{ $a->state }} - {{ $a->pincode }}</p>
                        @empty <p class="text-muted">Not recorded.</p> @endforelse</div>
                </div>
            </div>

            <div class="tab-pane fade" id="tab-documents">
                <table class="table"><thead><tr><th>Document</th><th>Source</th><th>Verified</th><th>Uploaded</th><th class="text-end">Actions</th></tr></thead><tbody>
                @forelse ($s->documents as $d)
                    <tr><td>{{ $d->title }}<div class="small text-muted">{{ $d->original_name }} · {{ round($d->file_size / 1024) }} KB</div></td><td>{{ ucfirst($d->source) }}</td>
                        <td>{!! $d->is_verified ? '<i class="bi bi-patch-check-fill text-success"></i>' : '-' !!}</td><td class="small">{{ $d->created_at->format('d-m-Y') }}</td>
                        <td class="table-actions">
                            @if (can_access(['students.documents', 'students.manage']))
                            <a href="{{ route('files.studentDocument', $d) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('files.studentDocument', [$d, 'download' => 1]) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download"></i></a>
                            @if ($d->source !== 'admission')<x-delete-button :action="route('students.documents.delete', $d)" />@endif
                            @endif</td></tr>
                @empty <x-empty colspan="5" message="No documents." /> @endforelse</tbody></table>
                @if (can_access(['students.documents', 'students.manage']))
                <form method="POST" action="{{ route('students.documents.upload', $s) }}" enctype="multipart/form-data" class="row g-2 align-items-end border-top pt-3">@csrf
                    <div class="col-md-3"><label class="form-label small">Type</label><select name="document_type" class="form-select form-select-sm">@foreach (\App\Models\AdmissionApplication::DOCUMENT_TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-3"><label class="form-label small">Title</label><input name="title" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="form-label small">File (PDF/JPG/PNG)</label><input type="file" name="file" class="form-control form-control-sm" required accept=".pdf,.jpg,.jpeg,.png"></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Upload</button></div></form>
                @endif
            </div>

            <div class="tab-pane fade" id="tab-fees">
                <table class="table table-sm"><thead><tr><th>Invoice</th><th>Date</th><th class="text-end">Net</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Status</th><th></th></tr></thead><tbody>
                @forelse ($s->invoices as $i)
                    <tr><td>{{ $i->invoice_no }}</td><td>{{ $i->invoice_date->format('d-m-Y') }}</td><td class="text-end">{{ money($i->net_amount) }}</td><td class="text-end">{{ money($i->paid_amount) }}</td>
                        <td class="text-end fw-semibold">{{ money($i->balance_amount) }}</td><td>{!! status_badge($i->status, $i->statusColor()) !!}</td>
                        <td class="table-actions">@if (can_access(['fees.view', 'fees.collect']))<a href="{{ route('fees.invoices.show', $i) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>@endif</td></tr>
                @empty <x-empty colspan="7" message="No invoices." /> @endforelse</tbody></table>
                <div class="section-title">Payments</div>
                <table class="table table-sm"><thead><tr><th>Receipt</th><th>Date</th><th>Mode</th><th class="text-end">Amount</th><th>Status</th><th></th></tr></thead><tbody>
                @forelse ($s->payments as $p)
                    <tr><td>{{ $p->receipt?->receipt_no }}</td><td>{{ $p->payment_date->format('d-m-Y') }}</td><td>{{ \App\Models\Payment::MODES[$p->mode] ?? $p->mode }}</td><td class="text-end">{{ money($p->amount) }}</td>
                        <td>{!! status_badge($p->status) !!}</td><td class="table-actions">@if (can_access(['fees.view', 'fees.collect']))<a href="{{ route('fees.receipt', $p) }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-pdf"></i></a>@endif</td></tr>
                @empty <x-empty colspan="6" message="No payments." /> @endforelse</tbody></table>
            </div>

            <div class="tab-pane fade" id="tab-academic">
                <div class="section-title mt-0">Enrollment History</div>
                <table class="table table-sm"><thead><tr><th>Year</th><th>Class</th><th>Division</th><th>Roll</th><th>Status</th><th>Date</th></tr></thead><tbody>
                @foreach ($s->enrollments as $e)<tr><td>{{ $e->academicYear?->name }}</td><td>{{ $e->schoolClass?->name }}</td><td>{{ $e->division?->name }}</td><td>{{ $e->roll_no }}</td><td>{!! status_badge($e->status) !!}</td><td>{{ $e->enrolled_on?->format('d-m-Y') }}</td></tr>@endforeach</tbody></table>
                @if (can_access('students.manage'))
                <form method="POST" action="{{ route('students.enroll', $s) }}" class="row g-2 align-items-end mb-3">@csrf
                    <div class="col-md-3"><label class="form-label small">Academic Year</label><select name="academic_year_id" class="form-select form-select-sm">@foreach ($years as $y)<option value="{{ $y->id }}" @selected($y->is_current)>{{ $y->name }}</option>@endforeach</select></div>
                    <div class="col-md-3"><label class="form-label small">Class</label><select name="class_id" id="enroll_class" class="form-select form-select-sm" required><option value="">--</option>@foreach ($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-md-2"><label class="form-label small">Division</label><select name="division_id" class="form-select form-select-sm" data-depends="#enroll_class" data-source="{{ route('masters.options', 'divisions') }}?parent="></select></div>
                    <div class="col-md-2"><label class="form-label small">Roll No</label><input name="roll_no" class="form-control form-control-sm"></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Promote / Enroll</button></div></form>
                @endif
                <div class="section-title">Attendance Summary</div>
                <p>@foreach ($attendance as $st => $c){!! status_badge($st) !!} {{ $c }} &nbsp; @endforeach @if (! $totalAtt)<span class="text-muted">No attendance recorded.</span>@endif</p>
                <div class="section-title">Examination Results</div>
                <table class="table table-sm"><thead><tr><th>Examination</th><th>Marks</th><th>%</th><th>Grade</th><th>Result</th><th></th></tr></thead><tbody>
                @forelse ($s->results as $r)<tr><td>{{ $r->examination?->name }}</td><td>{{ $r->total_marks }} / {{ $r->max_marks }}</td><td>{{ $r->percentage }}</td><td>{{ $r->grade }}</td>
                    <td>{!! status_badge($r->result_status, $r->result_status === 'pass' ? 'success' : ($r->result_status === 'atkt' ? 'warning' : 'danger')) !!}</td>
                    <td class="table-actions">@if (can_access(['exams.view', 'exams.manage']))<a href="{{ route('exams.marksheet', [$r->examination_id, $s->id]) }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-pdf"></i></a>@endif</td></tr>
                @empty <x-empty colspan="6" message="No results." /> @endforelse</tbody></table>
                <div class="section-title">Certificates Issued</div>
                <ul>@forelse ($s->certificates as $c)<li>{{ $c->type?->name }} – {{ $c->certificate_no }} ({{ $c->issue_date->format('d-m-Y') }}) {!! status_badge($c->status) !!}</li>@empty <li class="text-muted">None</li> @endforelse</ul>
            </div>

            <div class="tab-pane fade" id="tab-history">
                <ul class="timeline">@forelse ($s->histories as $h)
                    <li><div class="fw-semibold">{{ ucfirst($h->event) }}</div><div class="small">{{ $h->description }}</div><div class="small text-muted">{{ $h->created_at->format('d-m-Y H:i') }} · {{ $h->creator?->name ?? 'System' }}</div></li>
                @empty <li>No history.</li> @endforelse</ul>
            </div>
        </div></div>
    </div>
</div>
@endsection
