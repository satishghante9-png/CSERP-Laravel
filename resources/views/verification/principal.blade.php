@extends('layouts.app')
@section('title', 'Principal Approval')
@section('content')
<x-page-header title="Principal Final Approval" icon="award" subtitle="Eligible applications awaiting final approval, ordered by merit." />
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Application</th><th>Applicant</th><th>Course</th><th>%</th><th>Eligibility</th><th style="width:38%">Decision</th></tr></thead>
    <tbody>@forelse ($apps as $a)
        <tr><td><a href="{{ route('admissions.show', $a) }}">{{ $a->application_no }}</a></td><td>{{ $a->full_name }}<div class="small text-muted">{{ $a->category }} · {{ ucfirst($a->gender) }}</div></td>
            <td>{{ $a->course?->code }}</td><td class="fw-bold">{{ $a->percentage }}</td>
            <td class="small">{{ $a->eligibility?->remarks }}<div class="text-muted">{{ $a->eligibility?->verifier?->name }}</div></td>
            <td><form method="POST" action="{{ route('verification.principal.decide', $a) }}" class="d-flex gap-2">@csrf
                <input name="remarks" class="form-control form-control-sm" placeholder="Remarks" maxlength="500">
                <button name="decision" value="approve" class="btn btn-sm btn-success">Approve</button>
                <button name="decision" value="reject" class="btn btn-sm btn-outline-danger">Reject</button></form></td></tr>
    @empty <x-empty colspan="6" message="No applications awaiting approval." icon="check2-all" /> @endforelse</tbody></table></div>
    <div class="card-footer bg-white">{{ $apps->links() }}</div></div>
@endsection
