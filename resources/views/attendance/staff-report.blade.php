@extends('layouts.app')
@section('title', 'Staff Attendance Report')
@section('content')
<x-page-header title="Staff Attendance – Monthly Summary" icon="bar-chart">
    @if (can_access('reports.view'))<a href="{{ route('reports.show', ['staff-attendance', 'format' => 'xlsx', 'month' => $month]) }}" class="btn btn-outline-success"><i class="bi bi-file-excel"></i> Excel</a>@endif
</x-page-header>
<form class="filter-bar row g-2"><div class="col-md-3"><input type="month" name="month" value="{{ $month }}" class="form-control" data-autosubmit></div></form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Employee</th><th>Designation</th><th>Present</th><th>Late</th><th>Half Day</th><th>Leave</th><th>Absent</th><th>Marked days</th></tr></thead>
    <tbody>@foreach ($rows as $r)
        <tr><td>{{ $r->employee->full_name }} <span class="small text-muted">{{ $r->employee->employee_code }}</span></td><td>{{ $r->employee->designation?->name }}</td>
            @foreach (['present', 'late', 'half_day', 'leave', 'absent'] as $st)<td>{{ $r->counts[$st] ?? 0 }}</td>@endforeach<td>{{ $r->total }}</td></tr>
    @endforeach</tbody></table></div></div>
@endsection
