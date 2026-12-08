@extends('layouts.app')
@section('title', 'Mark Student Attendance')
@section('content')
<x-page-header title="Student Attendance" icon="calendar-check" subtitle="Select class, date and (optionally) subject / period, then mark each student." />
<form class="filter-bar row g-2 align-items-end" method="GET">
    <div class="col-md-3"><label class="form-label">Class</label><select name="class_id" class="form-select" data-autosubmit required><option value="">-- Select --</option>
        @foreach ($classes as $c)<option value="{{ $c->id }}" @selected(request('class_id') == $c->id)>{{ $c->name }} ({{ $c->academicYear?->name }})</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Division</label><select name="division_id" class="form-select" data-autosubmit><option value="">All</option>
        @foreach ($divisions as $d)<option value="{{ $d->id }}" @selected(request('division_id') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label">Subject (optional)</label><select name="subject_id" class="form-select" data-autosubmit><option value="">Whole day</option>
        @foreach ($subjects as $s)<option value="{{ $s->id }}" @selected(request('subject_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Date</label><input type="date" name="date" value="{{ $date }}" max="{{ now()->toDateString() }}" class="form-control" data-autosubmit></div>
    <div class="col-md-1"><label class="form-label">Period</label><input type="number" name="period_no" value="{{ request('period_no', 0) }}" min="0" max="12" class="form-control"></div>
    <div class="col-auto"><button class="btn btn-navy">Load</button></div>
</form>
@if ($class)
<form method="POST" action="{{ route('attendance.students.save') }}">@csrf
    @foreach (['class_id', 'division_id', 'subject_id', 'period_no'] as $f)<input type="hidden" name="{{ $f }}" value="{{ request($f) }}">@endforeach
    <input type="hidden" name="date" value="{{ $date }}">
    <div class="card"><div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>{{ $class->name }} · {{ \Carbon\Carbon::parse($date)->format('l, d M Y') }} · {{ $students->count() }} students {!! $existing->isNotEmpty() ? '<span class="badge bg-info">Already marked – editing</span>' : '' !!}</span>
        <span class="d-flex gap-1"><button type="button" class="btn btn-sm btn-outline-success" data-mark-all="present">All Present</button><button type="button" class="btn btn-sm btn-outline-danger" data-mark-all="absent">All Absent</button></span></div>
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>Roll</th><th>Student</th><th>Admission No</th><th class="text-center">Present</th><th class="text-center">Absent</th><th class="text-center">Late</th><th class="text-center">Leave</th></tr></thead>
        <tbody>@forelse ($students as $s)
            @php($cur = $existing[$s->id]->status ?? 'present')
            <tr><td>{{ $s->roll_no }}</td><td>{{ $s->full_name }}</td><td class="small">{{ $s->admission_no }}</td>
                @foreach (['present' => 'success', 'absent' => 'danger', 'late' => 'warning', 'leave' => 'info'] as $st => $col)
                    <td class="text-center"><input class="form-check-input border-{{ $col }}" type="radio" name="status[{{ $s->id }}]" value="{{ $st }}" @checked($cur === $st)></td>
                @endforeach</tr>
        @empty <x-empty colspan="7" message="No active students in this class / division." /> @endforelse</tbody></table></div></div>
    @if ($students->count())<button class="btn btn-primary mt-3"><i class="bi bi-check2-all me-1"></i>Save Attendance</button>@endif
</form>
@endif
@endsection
