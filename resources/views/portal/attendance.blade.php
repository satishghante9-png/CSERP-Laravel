@extends('layouts.app')
@section('title', 'My Attendance')
@section('content')
<x-page-header title="My Attendance" icon="calendar-check" :subtitle="'Overall: '.($overall !== null ? $overall.'%' : 'N/A').' · Minimum required: 75%'" />
@if ($overall !== null && $overall < 75)<div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>Your attendance is below 75%. Please attend classes regularly.</div>@endif
<div class="row g-3">
<div class="col-lg-4"><div class="card"><div class="card-header">Month-wise</div><table class="table mb-0">
    <thead><tr><th>Month</th><th>Present</th><th>%</th></tr></thead>
    @forelse ($monthly as $m => $x)<tr><td>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $m.'-01')->format('M Y') }}</td><td>{{ $x['present'] }} / {{ $x['total'] }}</td>
        <td class="{{ $x['percent'] !== null && $x['percent'] < 75 ? 'text-danger fw-bold' : 'text-success' }}">{{ $x['percent'] }}%</td></tr>
    @empty <tr><td colspan="3" class="text-muted">No attendance recorded.</td></tr> @endforelse</table></div></div>
<div class="col-lg-8"><div class="card"><div class="card-header">Recent sessions</div><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>Date</th><th>Subject</th><th>Status</th></tr></thead>
    <tbody>@forelse ($records as $r)<tr><td>{{ $r->attendance?->attendance_date?->format('d-m-Y (D)') }}</td><td>{{ $r->attendance?->subject?->name ?? 'Daily' }}</td>
        <td>{!! status_badge($r->status, ['present' => 'success', 'late' => 'warning', 'absent' => 'danger', 'leave' => 'info'][$r->status] ?? 'secondary') !!}</td></tr>
    @empty <x-empty colspan="3" /> @endforelse</tbody></table></div></div></div>
</div>
@endsection
