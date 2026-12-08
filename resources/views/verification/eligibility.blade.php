@extends('layouts.app')
@section('title', 'Eligibility Verification')
@section('content')
<x-page-header title="Eligibility Verification" icon="clipboard-check" subtitle="Applications whose documents are verified." />
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Application</th><th>Applicant</th><th>Course</th><th>Qualification</th><th>Required %</th><th>Obtained %</th><th style="width:38%">Decision</th></tr></thead>
    <tbody>@forelse ($apps as $a)
        <tr><td><a href="{{ route('admissions.show', $a) }}">{{ $a->application_no }}</a></td><td>{{ $a->full_name }}<div class="small text-muted">{{ $a->category }}</div></td><td>{{ $a->course?->code }}</td>
            <td class="small">{{ $a->previous_qualification }}<br>{{ $a->board_university }}</td><td>{{ $a->course?->min_eligibility_percent }}</td>
            <td><span class="fw-bold {{ $a->percentage >= $a->course?->min_eligibility_percent ? 'text-success' : 'text-danger' }}">{{ $a->percentage }}</span></td>
            <td><form method="POST" action="{{ route('verification.eligibility.verify', $a) }}" class="d-flex gap-2">@csrf
                <input name="remarks" class="form-control form-control-sm" placeholder="Remarks" maxlength="500">
                <button name="decision" value="eligible" class="btn btn-sm btn-success">Eligible</button>
                <button name="decision" value="not_eligible" class="btn btn-sm btn-outline-danger text-nowrap">Not Eligible</button></form></td></tr>
    @empty <x-empty colspan="7" message="Nothing to verify." icon="check2-all" /> @endforelse</tbody></table></div>
    <div class="card-footer bg-white">{{ $apps->links() }}</div></div>
@endsection
