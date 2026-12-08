@extends('layouts.app')
@section('title', 'Staff Attendance')
@section('content')
<x-page-header title="Staff Attendance" icon="person-check" />
@if (! active_college_id())<x-require-college />@endif
<form class="filter-bar row g-2 align-items-end"><div class="col-md-3"><label class="form-label">Date</label><input type="date" name="date" value="{{ $date }}" max="{{ now()->toDateString() }}" class="form-control" data-autosubmit></div></form>
<form method="POST" action="{{ route('attendance.staff.save') }}">@csrf<input type="hidden" name="date" value="{{ $date }}">
<div class="card"><div class="card-header d-flex justify-content-between"><span>{{ \Carbon\Carbon::parse($date)->format('l, d M Y') }}</span>
    <span><button type="button" class="btn btn-sm btn-outline-success" data-mark-all="present">All Present</button></span></div>
<div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Code</th><th>Employee</th><th>Designation</th><th>Status</th><th>In</th><th>Out</th></tr></thead>
    <tbody>@forelse ($employees as $e)
        @php($cur = $existing[$e->id] ?? null)
        <tr><td class="small">{{ $e->employee_code }}</td><td>{{ $e->full_name }}</td><td class="small">{{ $e->designation?->name }}</td>
            <td class="text-nowrap">@foreach (['present' => 'P', 'absent' => 'A', 'half_day' => 'H', 'late' => 'L', 'leave' => 'LV'] as $st => $lbl)
                <label class="me-2"><input type="radio" class="form-check-input" name="status[{{ $e->id }}]" value="{{ $st }}" @checked(($cur->status ?? 'present') === $st)> {{ $lbl }}</label>@endforeach</td>
            <td><input type="time" name="check_in[{{ $e->id }}]" value="{{ $cur?->check_in ? substr($cur->check_in, 0, 5) : '' }}" class="form-control form-control-sm"></td>
            <td><input type="time" name="check_out[{{ $e->id }}]" value="{{ $cur?->check_out ? substr($cur->check_out, 0, 5) : '' }}" class="form-control form-control-sm"></td></tr>
    @empty <x-empty colspan="6" /> @endforelse</tbody></table></div></div>
<p class="small text-muted mt-2">P = Present, A = Absent, H = Half day, L = Late, LV = On leave</p>
<button class="btn btn-primary"><i class="bi bi-check2-all me-1"></i>Save Staff Attendance</button></form>
@endsection
