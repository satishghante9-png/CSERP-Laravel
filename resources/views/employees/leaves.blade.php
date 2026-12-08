@extends('layouts.app')
@section('title', 'Leaves')
@section('content')
<x-page-header title="Leave Management" icon="calendar2-x" />
<div class="row g-3">
<div class="col-lg-4">
    @if (auth()->user()->employee_id || can_access('hr.manage'))
    <div class="card mb-3"><div class="card-header">Apply for Leave</div><div class="card-body">
        <form method="POST" action="{{ route('leaves.store') }}" class="row g-2">@csrf
            @if ($employees->count())<x-select name="employee_id" label="Employee (HR: on behalf of)" :options="$employees" placeholder="-- Myself --" col="col-12" />@endif
            <x-select name="leave_type_id" label="Leave Type" :options="$types" required col="col-12" />
            <x-input name="from_date" label="From" type="date" required col="col-6" />
            <x-input name="to_date" label="To" type="date" required col="col-6" />
            <div class="col-12"><div class="form-check"><input type="checkbox" class="form-check-input" name="half_day" value="1" id="half_day"><label for="half_day" class="form-check-label">Half day</label></div></div>
            <x-textarea name="reason" label="Reason" required col="col-12" rows="2" />
            <div class="col-12"><button class="btn btn-primary">Submit</button></div>
        </form></div></div>
    @endif
    @if ($balance->count())
    <div class="card"><div class="card-header">My Leave Balance {{ now()->year }}</div><table class="table table-sm mb-0">
        <thead><tr><th>Type</th><th>Allowed</th><th>Used</th><th>Left</th></tr></thead>
        @foreach ($balance as $b)<tr><td>{{ $b['name'] }}</td><td>{{ $b['allowed'] }}</td><td>{{ $b['used'] }}</td><td class="fw-semibold">{{ max(0, $b['allowed'] - $b['used']) }}</td></tr>@endforeach</table></div>
    @endif
</div>
<div class="col-lg-8">
    <form class="filter-bar row g-2 align-items-end"><div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select" data-autosubmit><option value="">All</option>@foreach (['pending', 'approved', 'rejected'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div></form>
    <div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Reason</th><th>Status</th>@if ($canApprove)<th class="text-end">Decision</th>@endif</tr></thead>
        <tbody>@forelse ($leaves as $l)
            <tr><td>{{ $l->employee?->full_name }}<div class="small text-muted">{{ $l->employee?->department?->name }}</div></td><td>{{ $l->leaveType?->name }}</td>
                <td class="small">{{ $l->from_date?->format('d-m-Y') }} – {{ $l->to_date?->format('d-m-Y') }}</td><td>{{ $l->days + 0 }}</td><td class="small">{{ Str::limit($l->reason, 60) }}</td>
                <td>{!! status_badge($l->status) !!} @if ($l->approver)<div class="small text-muted">{{ $l->approver->name }}{{ $l->approver_remarks ? ': '.$l->approver_remarks : '' }}</div>@endif</td>
                @if ($canApprove)<td class="text-end">@if ($l->status === 'pending' && can_access('leaves.approve') && $l->employee_id != auth()->user()->employee_id)
                    <form method="POST" action="{{ route('leaves.decide', $l) }}" class="d-inline-flex gap-1">@csrf
                        <input name="remarks" class="form-control form-control-sm" placeholder="Remarks" style="width:110px">
                        <button name="decision" value="approved" class="btn btn-sm btn-success" title="Approve"><i class="bi bi-check-lg"></i></button>
                        <button name="decision" value="rejected" class="btn btn-sm btn-danger" title="Reject"><i class="bi bi-x-lg"></i></button></form>
                @endif</td>@endif</tr>
        @empty <x-empty :colspan="$canApprove ? 7 : 6" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $leaves->links() }}</div></div>
</div>
</div>
@endsection
