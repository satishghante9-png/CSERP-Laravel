@extends('layouts.app')
@section('title', $e->full_name)
@section('content')
<x-page-header :title="$e->full_name" icon="person-badge" :subtitle="$e->employee_code.' · '.($e->designation?->name ?? 'No designation').' · '.($e->department?->name ?? 'No department')">
    {!! status_badge($e->status) !!}
    @if (can_access('hr.manage'))<a href="{{ route('employees.edit', $e) }}" class="btn btn-light"><i class="bi bi-pencil"></i> Edit</a>
        @unless ($payrolls->count())<x-delete-button :action="route('employees.destroy', $e)" label="Delete" />@endunless @endif
    <a href="{{ route('employees.index') }}" class="btn btn-light">Back</a>
</x-page-header>
<div class="row g-3">
<div class="col-lg-4">
    <div class="card mb-3"><div class="card-body text-center">
        @if ($e->photo)<img src="{{ route('files.employeePhoto', $e) }}" class="rounded-circle mb-2" style="width:110px;height:110px;object-fit:cover" alt="">@else<div class="avatar-lg mb-2 mx-auto"><i class="bi bi-person fs-1"></i></div>@endif
        <h5 class="mb-0">{{ $e->full_name }}</h5><div class="text-muted small">{{ ucfirst($e->staff_type) }} · {{ ucfirst($e->employment_type) }}</div>
    </div><table class="table table-sm mb-0">
        <tr><td class="text-muted">Phone</td><td>{{ $e->phone }}</td></tr><tr><td class="text-muted">Email</td><td>{{ $e->email }}</td></tr>
        <tr><td class="text-muted">Gender / DOB</td><td>{{ ucfirst($e->gender ?? '-') }} / {{ $e->dob?->format('d-m-Y') }}</td></tr>
        <tr><td class="text-muted">Joined</td><td>{{ $e->joining_date?->format('d-m-Y') }}</td></tr><tr><td class="text-muted">Qualification</td><td>{{ $e->qualification }}</td></tr>
        <tr><td class="text-muted">Experience</td><td>{{ $e->experience_years + 0 }} yrs</td></tr><tr><td class="text-muted">Campus</td><td>{{ $e->campus?->name }}</td></tr>
        @if (can_access('hr.manage'))<tr><td class="text-muted">PAN</td><td>{{ $e->pan_no }}</td></tr><tr><td class="text-muted">Bank</td><td>{{ $e->bank_name }} {{ $e->bank_account_no }} {{ $e->ifsc_code }}</td></tr>@endif
    </table></div>
    <div class="card mb-3"><div class="card-header">System Login</div><div class="card-body">
        @if ($e->user)
            <div><i class="bi bi-person-check text-success me-1"></i>{{ $e->user->email }}</div><div class="small text-muted">Role: {{ $e->user->roles->pluck('name')->implode(', ') }} · {{ $e->user->is_active ? 'Active' : 'Disabled' }}</div>
        @elseif (can_access(['hr.manage', 'users.manage']))
            <form method="POST" action="{{ route('employees.createLogin', $e) }}" class="row g-2">@csrf
                <div class="col-12"><input type="email" name="email" value="{{ old('email', $e->email) }}" class="form-control form-control-sm" placeholder="Login email" required></div>
                <div class="col-12"><input name="username" class="form-control form-control-sm" placeholder="Username (optional)"></div>
                <div class="col-12"><select name="role_id" class="form-select form-select-sm" required><option value="">-- Role --</option>@foreach ($roles->where('slug', '!=', 'student') as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
                <div class="col-12"><button class="btn btn-sm btn-primary"><i class="bi bi-key me-1"></i>Create Login</button></div>
            </form>
        @else <span class="text-muted">No login.</span> @endif
    </div></div>
    <div class="card"><div class="card-header">Attendance {{ now()->year }}</div><div class="card-body d-flex flex-wrap gap-2">
        @forelse ($attendance as $st => $n)<span class="badge bg-light text-dark border">{{ ucfirst(str_replace('_', ' ', $st)) }}: {{ $n }}</span>@empty<span class="text-muted small">No records.</span>@endforelse
    </div></div>
</div>
<div class="col-lg-8">
    @php($ss = $e->salaryStructure)
    <div class="card mb-3"><div class="card-header d-flex justify-content-between"><span>Salary Structure (monthly)</span>@if ($ss)<span class="small">Gross {{ money($ss->grossMonthly()) }} · Net {{ money($ss->grossMonthly() - $ss->totalDeductions()) }}</span>@endif</div><div class="card-body">
        @if (can_access('hr.manage'))
        <form method="POST" action="{{ route('employees.salary', $e) }}" class="row g-2">@csrf @method('PUT')
            @foreach (['basic' => 'Basic', 'da' => 'DA', 'hra' => 'HRA', 'ta' => 'TA', 'other_allowances' => 'Other Allow.', 'pf' => 'PF', 'professional_tax' => 'Prof. Tax', 'tds' => 'TDS', 'other_deductions' => 'Other Ded.'] as $k => $l)
                <div class="col-md-2 col-4"><label class="form-label small {{ $k === 'basic' ? 'required' : '' }}">{{ $l }}</label><input type="number" step="0.01" min="0" name="{{ $k }}" value="{{ old($k, $ss ? $ss->$k + 0 : '') }}" class="form-control form-control-sm" @required($k === 'basic')></div>
            @endforeach
            <div class="col-md-2 col-4"><label class="form-label small">Effective</label><input type="date" name="effective_from" value="{{ $ss?->effective_from?->format('Y-m-d') }}" class="form-control form-control-sm"></div>
            <div class="col-12"><button class="btn btn-sm btn-primary">Save Salary</button></div>
        </form>
        @elseif ($ss) Basic {{ money($ss->basic) }} · Gross {{ money($ss->grossMonthly()) }} @else <span class="text-muted">Not set.</span> @endif
    </div></div>
    <div class="card mb-3"><div class="card-header">Recent Payroll</div><div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Month</th><th>Paid days</th><th class="text-end">Gross</th><th class="text-end">Deductions</th><th class="text-end">Net</th><th>Status</th><th></th></tr></thead>
        <tbody>@forelse ($payrolls as $p)
            <tr><td>{{ $p->period_label }}</td><td>{{ $p->paid_days + 0 }}/{{ $p->working_days + 0 }}</td><td class="text-end">{{ money($p->gross_salary) }}</td><td class="text-end">{{ money($p->total_deductions) }}</td><td class="text-end fw-semibold">{{ money($p->net_salary) }}</td>
                <td>{!! status_badge($p->status) !!}</td><td><a href="{{ route('payroll.slip', $p) }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-pdf"></i></a></td></tr>
        @empty <x-empty colspan="7" /> @endforelse</tbody></table></div></div>
    <div class="card"><div class="card-header">Leaves</div><div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Status</th></tr></thead>
        <tbody>@forelse ($leaves as $l)<tr><td>{{ $l->leaveType?->name }}</td><td>{{ $l->from_date?->format('d-m-Y') }}</td><td>{{ $l->to_date?->format('d-m-Y') }}</td><td>{{ $l->days + 0 }}</td><td>{!! status_badge($l->status) !!}</td></tr>
        @empty <x-empty colspan="5" /> @endforelse</tbody></table></div></div>
</div>
</div>
@endsection
