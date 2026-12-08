@extends('layouts.app')
@section('title', 'Issue Certificate')
@section('content')
<x-page-header title="Issue Certificate" icon="patch-plus"><a href="{{ route('certificates.index') }}" class="btn btn-light">Back</a></x-page-header>
<form class="card mb-3"><div class="card-body row g-2 align-items-end">
    <div class="col-md-6"><label class="form-label">Student Admission No / Student ID</label><input name="admission_no" value="{{ request('admission_no', $student?->admission_no) }}" class="form-control" required autofocus></div>
    <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-search"></i> Find</button></div>
</div></form>
@if ($student)
<div class="row g-3">
<div class="col-lg-7"><div class="card"><div class="card-header">{{ $student->full_name }} · {{ $student->admission_no }} · {{ $student->course?->name }} {{ $student->schoolClass?->name }} {!! status_badge($student->status) !!}</div><div class="card-body">
    @if ($types->isEmpty())<div class="alert alert-warning">No certificate templates. Add them under <a href="{{ route('masters.index', 'certificate-types') }}">Masters › Certificate Types</a>.</div>@endif
    <form method="POST" action="{{ route('certificates.preview') }}" class="row g-3" target="_self">@csrf
        <input type="hidden" name="student_id" value="{{ $student->id }}">
        <div class="col-md-6"><label class="form-label required">Certificate Type</label><select name="certificate_type_id" class="form-select" required id="ctype">@foreach ($types as $t)<option value="{{ $t->id }}" data-code="{{ $t->code }}">{{ $t->name }}</option>@endforeach</select></div>
        <x-input name="purpose" label="Purpose" col="col-md-6" placeholder="e.g. Bank loan, Passport, Scholarship" />
        <x-select name="conduct" label="Conduct" :options="['Good' => 'Good', 'Very Good' => 'Very Good', 'Excellent' => 'Excellent', 'Satisfactory' => 'Satisfactory']" value="Good" :placeholder="false" col="col-md-4" />
        <x-input name="leaving_date" label="Leaving Date (LC)" type="date" col="col-md-4" />
        <x-input name="reason" label="Reason for Leaving (LC)" col="col-md-4" />
        <x-input name="remarks" label="Remarks" col="col-12" />
        <div class="col-12"><button class="btn btn-primary"><i class="bi bi-eye me-1"></i>Preview</button></div>
    </form></div></div></div>
<div class="col-lg-5"><div class="card"><div class="card-header">Previously issued</div><table class="table mb-0">
    @forelse ($previous as $p)<tr><td>{{ $p->type?->name }}<div class="small text-muted">{{ $p->certificate_no }} · {{ $p->issue_date?->format('d-m-Y') }}</div></td><td>{!! status_badge($p->status) !!}</td><td><a href="{{ route('certificates.pdf', $p) }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-printer"></i></a></td></tr>
    @empty <tr><td class="text-muted">None.</td></tr> @endforelse</table></div></div>
</div>
@endif
@endsection
