@extends('layouts.app')
@section('title', 'Examinations')
@section('content')
<x-page-header title="Examinations" icon="journal-text">@if (can_access('exams.manage'))<a href="{{ route('exams.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Examination</a>@endif</x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">Course</label><select name="course_id" class="form-select" data-autosubmit><option value="">All</option>@foreach ($courses as $c)<option value="{{ $c->id }}" @selected(request('course_id') == $c->id)>{{ $c->code }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label">Status</label><select name="status" class="form-select" data-autosubmit><option value="">All</option>@foreach (['scheduled', 'completed', 'published'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Examination</th><th>Type</th><th>Course / Class</th><th>Year</th><th>Dates</th><th>Subjects</th><th>Status</th><th></th></tr></thead>
    <tbody>@forelse ($exams as $e)
        <tr><td class="fw-semibold">{{ $e->name }}</td><td>{{ ucfirst($e->exam_type) }}</td><td>{{ $e->course?->code }} {{ $e->schoolClass ? '· '.$e->schoolClass->name : '' }}</td><td>{{ $e->academicYear?->name }}</td>
            <td class="small">{{ $e->start_date?->format('d-m-Y') }} – {{ $e->end_date?->format('d-m-Y') }}</td><td>{{ $e->exam_subjects_count }}</td><td>{!! status_badge($e->status) !!}</td>
            <td class="table-actions"><a href="{{ route('exams.show', $e) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td></tr>
    @empty <x-empty colspan="8" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $exams->links() }}</div></div>
@endsection
