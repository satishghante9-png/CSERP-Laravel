@extends('layouts.app')
@section('title', 'Application '.$app->application_no)
@section('content')
@php
    $order = ['submitted' => 1, 'documents_rejected' => 1, 'documents_verified' => 2, 'eligible' => 3, 'not_eligible' => 3, 'approved' => 4, 'rejected' => 4, 'admitted' => 5, 'cancelled' => 0];
    $pos = $order[$app->status] ?? 0;
    $steps = [1 => 'Documents', 2 => 'Eligibility', 3 => 'Principal Approval', 4 => 'Admission', 5 => 'Admitted'];
    $failed = in_array($app->status, ['documents_rejected', 'not_eligible', 'rejected'], true);
    $docsEditable = in_array($app->status, ['submitted', 'documents_rejected', 'documents_verified'], true);
@endphp
<x-page-header :title="$app->full_name" icon="person-vcard" :subtitle="'Application '.$app->application_no.' · '.ucfirst($app->mode).' · '.$app->created_at->format('d-m-Y')">
    <a href="{{ route('admissions.print', $app) }}" target="_blank" class="btn btn-light"><i class="bi bi-printer me-1"></i>Print</a>
    @if (can_access('admissions.manage') && ! in_array($app->status, ['admitted', 'cancelled']))<a href="{{ route('admissions.edit', $app) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>@endif
    @if ($app->student)<a href="{{ route('students.show', $app->student) }}" class="btn btn-primary"><i class="bi bi-person me-1"></i>Student Profile</a>@endif
</x-page-header>

<div class="card mb-3"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="workflow">
        @foreach ($steps as $n => $label)
            <span class="step {{ $app->status === 'cancelled' ? '' : ($pos > $n || $app->status === 'admitted' ? 'done' : ($pos === $n ? ($failed ? 'failed' : 'current') : '')) }}">{{ $n }}. {{ $label }}</span>
        @endforeach
    </div>
    <span class="badge fs-6 bg-{{ $app->statusColor() }}">{{ $app->statusLabel() }}</span>
</div></div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-header">Applicant Details</div><div class="card-body">
            <div class="row">
                <div class="col-md-3 text-center mb-3">
                    @if ($app->photo)<img src="{{ route('files.applicationPhoto', $app) }}" class="profile-photo" alt="photo">@else<div class="profile-photo d-grid mx-auto" style="place-items:center"><i class="bi bi-person fs-1 text-muted"></i></div>@endif
                </div>
                <div class="col-md-9"><dl class="row kv mb-0">
                    <dt class="col-sm-4">Course</dt><dd class="col-sm-8">{{ $app->course?->name }} ({{ $app->academicYear?->name }})</dd>
                    <dt class="col-sm-4">Gender / DOB</dt><dd class="col-sm-8">{{ ucfirst($app->gender) }} · {{ $app->dob?->format('d-m-Y') }}</dd>
                    <dt class="col-sm-4">Category</dt><dd class="col-sm-8">{{ $app->category }}</dd>
                    <dt class="col-sm-4">Mobile / Email</dt><dd class="col-sm-8">{{ $app->phone }} · {{ $app->email ?? '-' }}</dd>
                    <dt class="col-sm-4">Aadhaar</dt><dd class="col-sm-8">{{ $app->aadhaar_no ? 'XXXX XXXX '.substr($app->aadhaar_no, -4) : '-' }}</dd>
                    <dt class="col-sm-4">Father / Mother</dt><dd class="col-sm-8">{{ $app->father_name }} / {{ $app->mother_name ?? '-' }}</dd>
                    <dt class="col-sm-4">Address</dt><dd class="col-sm-8">{{ $app->address }}, {{ $app->city }}, {{ $app->state }} - {{ $app->pincode }}</dd>
                    <dt class="col-sm-4">Qualification</dt><dd class="col-sm-8">{{ $app->previous_qualification }} – {{ $app->previous_institution }} ({{ $app->passing_year }})</dd>
                    <dt class="col-sm-4">Percentage / Merit</dt><dd class="col-sm-8"><strong>{{ $app->percentage }}%</strong> · Merit score {{ $app->merit_score }}</dd>
                </dl></div>
            </div>
        </div></div>

        <div class="card mb-3"><div class="card-header d-flex justify-content-between">Documents</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Document</th><th>Version</th><th>Uploaded</th><th>Status</th><th>Remarks</th><th class="text-end">Actions</th></tr></thead>
                <tbody>@forelse ($app->currentDocuments() as $d)
                    <tr><td>{{ \App\Models\AdmissionApplication::DOCUMENT_TYPES[$d->document_type] ?? $d->document_type }}<div class="small text-muted">{{ $d->original_name }}</div></td>
                        <td>v{{ $d->version }}</td><td class="small">{{ $d->created_at->format('d-m-Y') }}</td><td>{!! status_badge($d->status) !!}</td>
                        <td class="small">{{ $d->remarks }}@if ($d->verifier)<div class="text-muted">by {{ $d->verifier->name }}</div>@endif</td>
                        <td class="table-actions">
                            <a href="{{ route('files.admissionDocument', $d) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('files.admissionDocument', [$d, 'download' => 1]) }}" class="btn btn-sm btn-outline-secondary" title="Download"><i class="bi bi-download"></i></a>
                            @if (can_access('documents.verify') && $docsEditable && $d->status !== 'approved')
                                <form method="POST" action="{{ route('verification.documents.verify', $d) }}" class="d-inline">@csrf<input type="hidden" name="decision" value="approve">
                                    <button class="btn btn-sm btn-success" title="Approve"><i class="bi bi-check-lg"></i></button></form>
                                <button class="btn btn-sm btn-danger" data-bs-toggle="collapse" data-bs-target="#rej{{ $d->id }}" title="Reject"><i class="bi bi-x-lg"></i></button>
                            @endif
                        </td></tr>
                    @if (can_access('documents.verify') && $docsEditable)
                        <tr class="collapse" id="rej{{ $d->id }}"><td colspan="6"><form method="POST" action="{{ route('verification.documents.verify', $d) }}" class="d-flex gap-2">@csrf
                            <input type="hidden" name="decision" value="reject"><input name="remarks" class="form-control form-control-sm" placeholder="Rejection reason (shown to applicant)" required maxlength="500">
                            <button class="btn btn-sm btn-danger text-nowrap">Reject Document</button></form></td></tr>
                    @endif
                @empty <x-empty colspan="6" message="No documents uploaded." /> @endforelse</tbody></table></div>
            @if (can_access('admissions.manage') && $docsEditable)
                <div class="card-footer bg-white"><form method="POST" action="{{ route('admissions.documents.upload', $app) }}" enctype="multipart/form-data" class="row g-2 align-items-end">@csrf
                    <div class="col-md-4"><label class="form-label small">Document type</label><select name="document_type" class="form-select form-select-sm" required>
                        @foreach (\App\Models\AdmissionApplication::DOCUMENT_TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-5"><label class="form-label small">File (PDF/JPG/PNG)</label><input type="file" name="file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required></div>
                    <div class="col-md-3"><button class="btn btn-sm btn-primary w-100"><i class="bi bi-upload me-1"></i>Upload / Re-upload</button></div></form></div>
            @endif
        </div>

        <div class="card"><div class="card-header">Verification &amp; Approval History</div><div class="card-body">
            <ul class="timeline">
                <li><div class="fw-semibold">Application submitted ({{ $app->mode }})</div><div class="small text-muted">{{ $app->created_at->format('d-m-Y H:i') }} {{ $app->creator ? 'by '.$app->creator->name : '' }}</div></li>
                @foreach ($app->verifications->sortBy('id') as $v)
                    <li><div class="fw-semibold">{{ ucfirst($v->stage) }}: {{ ucwords(str_replace('_', ' ', $v->status)) }} {{ $v->document ? '– '.(\App\Models\AdmissionApplication::DOCUMENT_TYPES[$v->document->document_type] ?? '') : '' }}</div>
                        <div class="small">{{ $v->remarks }}</div><div class="small text-muted">{{ $v->created_at->format('d-m-Y H:i') }} · {{ $v->verifier?->name ?? 'Applicant' }}</div></li>
                @endforeach
                @foreach ($app->approvals->whereIn('stage', ['admission', 'cancellation'])->sortBy('id') as $ap)
                    <li><div class="fw-semibold">{{ ucfirst($ap->stage) }}: {{ ucfirst($ap->decision) }}</div><div class="small">{{ $ap->remarks }}</div>
                        <div class="small text-muted">{{ $ap->decided_at?->format('d-m-Y H:i') }} · {{ $ap->decider?->name }}</div></li>
                @endforeach
            </ul>
        </div></div>
    </div>

    <div class="col-lg-4">
        @if (can_access('eligibility.verify') && $app->status === 'documents_verified')
            <div class="card mb-3 border-info"><div class="card-header">Eligibility Verification</div><div class="card-body">
                <p class="small mb-2">Required: <strong>{{ $app->course?->min_eligibility_percent }}%</strong> · Obtained: <strong>{{ $app->percentage }}%</strong>
                    {!! $app->percentage >= $app->course?->min_eligibility_percent ? '<span class="badge bg-success">Meets criteria</span>' : '<span class="badge bg-danger">Below criteria</span>' !!}</p>
                <form method="POST" action="{{ route('verification.eligibility.verify', $app) }}">@csrf
                    <textarea name="remarks" class="form-control mb-2" rows="2" placeholder="Remarks (required if not eligible)"></textarea>
                    <div class="d-flex gap-2"><button name="decision" value="eligible" class="btn btn-success flex-fill">Eligible</button>
                        <button name="decision" value="not_eligible" class="btn btn-outline-danger flex-fill">Not Eligible</button></div></form>
            </div></div>
        @endif
        @if (can_access('admissions.approve') && $app->status === 'eligible')
            <div class="card mb-3 border-primary"><div class="card-header">Principal Final Approval</div><div class="card-body">
                <form method="POST" action="{{ route('verification.principal.decide', $app) }}">@csrf
                    <textarea name="remarks" class="form-control mb-2" rows="2" placeholder="Remarks (required for rejection)"></textarea>
                    <div class="d-flex gap-2"><button name="decision" value="approve" class="btn btn-success flex-fill">Approve</button>
                        <button name="decision" value="reject" class="btn btn-outline-danger flex-fill">Reject</button></div></form>
            </div></div>
        @endif
        @if (can_access('admissions.manage') && $app->status === 'approved')
            <div class="card mb-3 border-success"><div class="card-header">Confirm Admission</div><div class="card-body">
                <form method="POST" action="{{ route('admissions.admit', $app) }}" data-confirm="Confirm admission? A permanent admission number and Student ID will be generated." data-confirm-color="success">@csrf
                    <div class="mb-2"><label class="form-label">Class</label><select name="class_id" id="admit_class" class="form-select"><option value="">-- Select --</option>
                        @foreach ($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="mb-2"><label class="form-label">Division</label><select name="division_id" class="form-select" data-depends="#admit_class" data-source="{{ route('masters.options', 'divisions') }}?parent="></select></div>
                    <div class="mb-2"><label class="form-label">Roll No</label><input name="roll_no" class="form-control" maxlength="20"></div>
                    <div class="mb-3"><label class="form-label required">Admission Date</label><input type="date" name="admission_date" value="{{ now()->toDateString() }}" class="form-control" required></div>
                    <button class="btn btn-success w-100"><i class="bi bi-check2-circle me-1"></i>Confirm Admission</button></form>
            </div></div>
        @endif
        @if ($app->eligibility)
            <div class="card mb-3"><div class="card-header">Eligibility Record</div><div class="card-body small">
                {!! $app->eligibility->is_eligible ? '<span class="badge bg-success">Eligible</span>' : '<span class="badge bg-danger">Not eligible</span>' !!}
                <div class="mt-2">{{ $app->eligibility->criteria }}</div><div>{{ $app->eligibility->remarks }}</div>
                <div class="text-muted">{{ $app->eligibility->verifier?->name }} · {{ $app->eligibility->verified_at?->format('d-m-Y H:i') }}</div></div></div>
        @endif
        @if ($app->student)
            <div class="card mb-3 border-success"><div class="card-body"><div class="small text-muted">Admission No</div><div class="fs-5 fw-bold text-success">{{ $app->student->admission_no }}</div>
                <div class="small text-muted mt-1">Student ID: {{ $app->student->student_uid }}</div></div></div>
        @endif
        @if (can_access('admissions.cancel') && $app->status !== 'cancelled')
            <div class="card border-danger"><div class="card-header text-danger">Cancel Admission / Application</div><div class="card-body">
                <form method="POST" action="{{ route('admissions.cancel', $app) }}" data-confirm="Cancel this {{ $app->status === 'admitted' ? 'admission (student status will become cancelled)' : 'application' }}?">@csrf
                    <textarea name="reason" class="form-control mb-2" rows="2" placeholder="Reason for cancellation" required maxlength="500"></textarea>
                    <button class="btn btn-outline-danger w-100">Cancel</button></form></div></div>
        @endif
    </div>
</div>
@endsection
