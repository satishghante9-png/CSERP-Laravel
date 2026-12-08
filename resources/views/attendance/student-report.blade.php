@extends('layouts.app')
@section('title', 'Attendance Report')
@section('content')
<x-page-header title="Student Attendance – Monthly Summary" icon="bar-chart">
    @if ($rows->isNotEmpty() && can_access('reports.view'))
        <a href="{{ route('reports.show', ['attendance', 'format' => 'pdf'] + request()->query()) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-pdf"></i> PDF</a>
        <a href="{{ route('reports.show', ['attendance', 'format' => 'xlsx'] + request()->query()) }}" class="btn btn-outline-success"><i class="bi bi-file-excel"></i> Excel</a>
    @endif
</x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label">Class</label><select name="class_id" class="form-select" data-autosubmit><option value="">-- Select --</option>
        @foreach ($classes as $c)<option value="{{ $c->id }}" @selected(request('class_id') == $c->id)>{{ $c->name }} ({{ $c->academicYear?->name }})</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Division</label><select name="division_id" class="form-select" data-autosubmit><option value="">All</option>
        @foreach ($divisions as $d)<option value="{{ $d->id }}" @selected(request('division_id') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Month</label><input type="month" name="month" value="{{ $month }}" class="form-control" data-autosubmit></div>
    <div class="col-auto"><button class="btn btn-navy">Show</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Roll</th><th>Student</th><th class="text-center">Present</th><th class="text-center">Late</th><th class="text-center">Absent</th><th class="text-center">Leave</th><th class="text-center">Total</th><th class="text-center">%</th></tr></thead>
    <tbody>@forelse ($rows as $r)
        <tr><td>{{ $r->student->roll_no }}</td><td>{{ $r->student->full_name }}</td><td class="text-center">{{ $r->present }}</td><td class="text-center">{{ $r->late }}</td>
            <td class="text-center">{{ $r->absent }}</td><td class="text-center">{{ $r->leave }}</td><td class="text-center">{{ $r->total }}</td>
            <td class="text-center fw-bold {{ $r->percent !== null && $r->percent < 75 ? 'text-danger' : 'text-success' }}">{{ $r->percent !== null ? $r->percent.'%' : '-' }}</td></tr>
    @empty <x-empty colspan="8" message="Select a class to view the summary." /> @endforelse</tbody></table></div></div>
<p class="small text-muted mt-2">Students below 75% attendance are highlighted in red.</p>
@endsection
