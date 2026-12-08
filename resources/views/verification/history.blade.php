@extends('layouts.app')
@section('title', 'Verification History')
@section('content')
<x-page-header title="Verification History" icon="clock-history" />
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">Application No</label><input type="search" name="q" value="{{ request('q') }}" class="form-control"></div>
    <div class="col-md-3"><label class="form-label">Stage</label><select name="stage" class="form-select" data-autosubmit><option value="">All</option>
        @foreach (['document', 'eligibility', 'principal'] as $s)<option value="{{ $s }}" @selected(request('stage') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
    <div class="col-auto"><button class="btn btn-navy">Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-sm table-hover">
    <thead><tr><th>Date</th><th>Application</th><th>Stage</th><th>Document</th><th>Result</th><th>Remarks</th><th>By</th></tr></thead>
    <tbody>@forelse ($rows as $r)
        <tr><td class="text-nowrap">{{ $r->created_at->format('d-m-Y H:i') }}</td><td><a href="{{ route('admissions.show', $r->application_id) }}">{{ $r->application?->application_no }}</a></td>
            <td>{{ ucfirst($r->stage) }}</td><td>{{ $r->document ? (\App\Models\AdmissionApplication::DOCUMENT_TYPES[$r->document->document_type] ?? '') : '-' }}</td>
            <td>{!! status_badge($r->status) !!}</td><td>{{ $r->remarks }}</td><td>{{ $r->verifier?->name ?? 'Applicant' }}</td></tr>
    @empty <x-empty colspan="7" /> @endforelse</tbody></table></div>
    <div class="card-footer bg-white">{{ $rows->links() }}</div></div>
@endsection
