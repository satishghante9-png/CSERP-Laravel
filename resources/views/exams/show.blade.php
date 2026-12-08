@extends('layouts.app')
@section('title', $exam->name)
@section('content')
@php($locked = $exam->status === 'published')
<x-page-header :title="$exam->name" icon="journal-text" :subtitle="$exam->course?->name.' · '.$exam->academicYear?->name.' · '.$studentCount.' students'">
    {!! status_badge($exam->status) !!}
    @if ($resultCount)<a href="{{ route('exams.results', $exam) }}" class="btn btn-outline-primary"><i class="bi bi-trophy me-1"></i>Results</a>@endif
    @if (can_access('exams.manage') && ! $locked)
        <form method="POST" action="{{ route('exams.compute', $exam) }}" data-confirm="Compute results from the entered marks?" data-confirm-color="primary">@csrf<button class="btn btn-primary"><i class="bi bi-calculator me-1"></i>Compute Results</button></form>
        <a href="{{ route('exams.edit', $exam) }}" class="btn btn-light"><i class="bi bi-pencil"></i></a>
    @endif
    @if (can_access('results.publish') && ! $locked && $resultCount)
        <form method="POST" action="{{ route('exams.publish', $exam) }}" data-confirm="Publish results? Marks will be locked and students can see results." data-confirm-color="success">@csrf<button class="btn btn-success"><i class="bi bi-megaphone me-1"></i>Publish</button></form>
    @endif
</x-page-header>
<div class="card mb-3"><div class="card-header">Exam Timetable &amp; Subjects</div><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Subject</th><th>Date</th><th>Time</th><th>Theory</th><th>Internal</th><th>Practical</th><th>Pass %</th><th>Marks entered</th><th class="text-end">Actions</th></tr></thead>
    <tbody>@forelse ($exam->examSubjects->sortBy('exam_date') as $es)
        <tr><td>{{ $es->subject?->code }} – {{ $es->subject?->name }}</td><td>{{ $es->exam_date?->format('d-m-Y') }}</td><td class="small">{{ substr($es->start_time ?? '', 0, 5) }} – {{ substr($es->end_time ?? '', 0, 5) }}</td>
            <td>{{ $es->max_theory + 0 }}</td><td>{{ $es->max_internal + 0 }}</td><td>{{ $es->max_practical + 0 }}</td><td>{{ $es->passing_percent + 0 }}</td>
            <td>{{ $entered[$es->id] ?? 0 }} / {{ $studentCount }}</td>
            <td class="table-actions">@if (can_access(['marks.enter', 'exams.manage']))<a href="{{ route('exams.marks', $es) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square"></i> Marks</a>@endif
                @if (can_access('exams.manage') && ! $locked && ! ($entered[$es->id] ?? 0))<x-delete-button :action="route('exams.subjects.destroy', $es)" />@endif</td></tr>
    @empty <x-empty colspan="9" message="No subjects added yet." /> @endforelse</tbody></table></div>
@if (can_access('exams.manage') && ! $locked && $subjects->count())
<div class="card-footer bg-white"><form method="POST" action="{{ route('exams.subjects.store', $exam) }}" class="row g-2 align-items-end">@csrf
    <div class="col-md-3"><label class="form-label small">Subject</label><select name="subject_id" class="form-select form-select-sm" required>@foreach ($subjects as $s)<option value="{{ $s->id }}">{{ $s->code }} – {{ $s->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label small">Date</label><input type="date" name="exam_date" class="form-control form-control-sm"></div>
    <div class="col-md-1"><label class="form-label small">From</label><input type="time" name="start_time" class="form-control form-control-sm"></div>
    <div class="col-md-1"><label class="form-label small">To</label><input type="time" name="end_time" class="form-control form-control-sm"></div>
    <div class="col-md-1"><label class="form-label small">Theory</label><input type="number" name="max_theory" value="60" class="form-control form-control-sm" step="0.5"></div>
    <div class="col-md-1"><label class="form-label small">Internal</label><input type="number" name="max_internal" value="20" class="form-control form-control-sm" step="0.5"></div>
    <div class="col-md-1"><label class="form-label small">Practical</label><input type="number" name="max_practical" value="20" class="form-control form-control-sm" step="0.5"></div>
    <div class="col-md-1"><label class="form-label small">Pass %</label><input type="number" name="passing_percent" value="40" class="form-control form-control-sm"></div>
    <div class="col-md-1"><button class="btn btn-sm btn-primary w-100">Add</button></div></form></div>
@endif
</div>
@endsection
