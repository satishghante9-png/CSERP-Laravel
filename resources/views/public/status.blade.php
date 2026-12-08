@extends('layouts.public')
@section('title', 'Application Status')
@section('body')
@include('public._header')
<div class="container py-4" style="max-width:860px">
    <h3 class="fw-bold text-navy">Application Status</h3>
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="card mb-3"><div class="card-body">
        <form method="POST" action="{{ route('apply.status.lookup') }}" class="row g-2 align-items-end">@csrf
            <x-input name="application_no" label="Application Number" :value="$app?->application_no" required col="col-md-5" />
            <x-input name="dob" label="Date of Birth" type="date" required col="col-md-4" />
            <div class="col-md-3"><button class="btn btn-primary w-100">Check Status</button></div></form>
    </div></div>
    @if ($app)
        <div class="card"><div class="card-header d-flex justify-content-between"><span>{{ $app->application_no }} – {{ $app->full_name }}</span>
            <span class="badge bg-{{ $app->statusColor() }}">{{ $app->statusLabel() }}</span></div><div class="card-body">
            <p class="mb-2">Course: <strong>{{ $app->course?->name }}</strong></p>
            <table class="table table-sm"><thead><tr><th>Document</th><th>Status</th><th>Remarks</th></tr></thead><tbody>
                @foreach ($app->currentDocuments() as $d)
                    <tr><td>{{ \App\Models\AdmissionApplication::DOCUMENT_TYPES[$d->document_type] ?? $d->document_type }}</td><td>{!! status_badge($d->status) !!}</td><td class="small">{{ $d->remarks }}</td></tr>
                @endforeach</tbody></table>
            @if (in_array($app->status, ['submitted', 'documents_rejected']))
                <div class="section-title">Upload / Re-upload Document</div>
                <form method="POST" action="{{ route('apply.status.upload') }}" enctype="multipart/form-data" class="row g-2 align-items-end">@csrf
                    <div class="col-md-5"><label class="form-label">Document</label><select name="document_type" class="form-select" required>
                        @foreach (\App\Models\AdmissionApplication::DOCUMENT_TYPES as $k => $l)<option value="{{ $k }}" @selected($app->currentDocuments()->firstWhere('status', 'rejected')?->document_type === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label">File</label><input type="file" name="file" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required></div>
                    <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-upload"></i> Upload</button></div></form>
            @endif
        </div></div>
    @endif
</div>
@include('public._footer')
@endsection
