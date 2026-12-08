@extends('layouts.app')
@section('title', 'Merit Lists')
@section('content')
<x-page-header title="Merit Lists" icon="list-ol" />
@if (can_access('admissions.manage'))
<div class="card mb-3"><div class="card-header">Generate Merit List</div><div class="card-body">
    @if (! active_college_id())<x-require-college />@endif
    <form method="POST" action="{{ route('admissions.merit.generate') }}" class="row g-2 align-items-end">@csrf
        <x-select name="course_id" label="Course" :options="$courses->mapWithKeys(fn ($c) => [$c->id => $c->code.' – '.$c->name])" required col="col-md-4" />
        <x-select name="academic_year_id" label="Academic Year" :options="$years->pluck('name', 'id')" :value="$years->firstWhere('is_current', true)?->id" required col="col-md-3" />
        <x-input name="name" label="Merit List Name" value="Merit List – Round 1" required col="col-md-3" />
        <div class="col-md-2"><button class="btn btn-primary w-100">Generate</button></div>
    </form>
    <div class="form-text">Includes applications whose documents are verified (eligible, approved and admitted), ranked by merit score, then percentage, then age.</div>
</div></div>
@endif
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Name</th><th>Course</th><th>Year</th><th>Applicants</th><th>Generated</th><th></th></tr></thead>
    <tbody>@forelse ($lists as $l)
        <tr><td class="fw-semibold">{{ $l->name }}</td><td>{{ $l->course?->name }}</td><td>{{ $l->academicYear?->name }}</td><td>{{ $l->entries_count }}</td><td>{{ $l->created_at->format('d-m-Y H:i') }}</td>
            <td class="table-actions"><a href="{{ route('admissions.merit.show', $l) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                <a href="{{ route('admissions.merit.show', [$l, 'format' => 'pdf']) }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-pdf"></i></a></td></tr>
    @empty <x-empty colspan="6" /> @endforelse</tbody></table></div>
    <div class="card-footer bg-white">{{ $lists->links() }}</div></div>
@endsection
