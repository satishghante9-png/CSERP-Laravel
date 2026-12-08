@extends('layouts.app')
@section('title', 'Enter Marks')
@section('content')
@php($locked = $exam->status === 'published')
<x-page-header :title="'Marks – '.$es->subject?->name" icon="pencil-square" :subtitle="$exam->name"><a href="{{ route('exams.show', $exam) }}" class="btn btn-light">Back</a></x-page-header>
@if ($locked)<div class="alert alert-warning">Results are published – marks are locked.</div>@endif
<form method="POST" action="{{ route('exams.marks.save', $es) }}">@csrf
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Roll</th><th>Student</th><th>Theory (/{{ $es->max_theory + 0 }})</th><th>Internal (/{{ $es->max_internal + 0 }})</th><th>Practical (/{{ $es->max_practical + 0 }})</th><th>Absent</th><th>Total</th><th>Grade</th></tr></thead>
    <tbody>@forelse ($students as $s)
        @php($m = $marks[$s->id] ?? null)
        <tr><td>{{ $s->roll_no }}</td><td>{{ $s->full_name }}<div class="small text-muted">{{ $s->admission_no }}</div></td>
            <td><input type="number" step="0.5" min="0" max="{{ $es->max_theory }}" name="marks[{{ $s->id }}][theory]" value="{{ $m ? $m->theory_marks + 0 : '' }}" class="form-control form-control-sm" style="width:90px" @disabled($locked || $es->max_theory == 0)></td>
            <td><input type="number" step="0.5" min="0" max="{{ $es->max_internal }}" name="marks[{{ $s->id }}][internal]" value="{{ $m ? $m->internal_marks + 0 : '' }}" class="form-control form-control-sm" style="width:90px" @disabled($locked || $es->max_internal == 0)></td>
            <td><input type="number" step="0.5" min="0" max="{{ $es->max_practical }}" name="marks[{{ $s->id }}][practical]" value="{{ $m ? $m->practical_marks + 0 : '' }}" class="form-control form-control-sm" style="width:90px" @disabled($locked || $es->max_practical == 0)></td>
            <td><input type="hidden" name="marks[{{ $s->id }}][absent]" value="0"><input type="checkbox" class="form-check-input" name="marks[{{ $s->id }}][absent]" value="1" @checked($m?->is_absent) @disabled($locked)></td>
            <td class="fw-semibold">{{ $m ? $m->total_marks + 0 : '-' }}</td><td>{{ $m?->grade }} @if ($m && ! $m->is_pass)<span class="badge bg-danger">F</span>@endif</td></tr>
    @empty <x-empty colspan="8" message="No students found for this exam's course / class." /> @endforelse</tbody></table></div></div>
@unless ($locked)<button class="btn btn-primary mt-3"><i class="bi bi-save me-1"></i>Save Marks</button>@endunless
</form>
@endsection
