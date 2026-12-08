@extends('layouts.app')
@section('title', 'Payroll')
@section('content')
<x-page-header title="Payroll" icon="wallet" :subtitle="date('F', mktime(0, 0, 0, $month, 1)).' '.$year.' · '.$workingDays.' working days (Sundays excluded)'">
    @if ($records->count())<a href="{{ request()->fullUrlWithQuery(['format' => 'xlsx', 'year' => $year, 'month' => $month]) }}" class="btn btn-outline-success"><i class="bi bi-file-excel"></i> Bank Sheet / Excel</a>@endif
</x-page-header>
<div class="filter-bar row g-2 align-items-end">
    <form class="col-md-6 row g-2 align-items-end">
        <div class="col-5"><label class="form-label">Month</label><select name="month" class="form-select">@for ($m = 1; $m <= 12; $m++)<option value="{{ $m }}" @selected($m == $month)>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>@endfor</select></div>
        <div class="col-4"><label class="form-label">Year</label><input type="number" name="year" value="{{ $year }}" class="form-control"></div>
        <div class="col-3"><button class="btn btn-light w-100">Show</button></div>
    </form>
    <form method="POST" action="{{ route('payroll.generate') }}" class="col-md-6 text-md-end" data-confirm="Generate / re-calculate payroll for this month from salary structures, staff attendance and approved leaves? Already paid salaries are not changed." data-confirm-color="primary">@csrf
        <input type="hidden" name="year" value="{{ $year }}"><input type="hidden" name="month" value="{{ $month }}">
        <button class="btn btn-primary"><i class="bi bi-gear me-1"></i>Generate Payroll</button></form>
</div>
<div class="row g-3 mb-3">
    <div class="col-md-3"><x-stat label="Employees" :value="$records->count()" icon="people" color="navy" /></div>
    <div class="col-md-3"><x-stat label="Gross" :value="money($records->sum('gross_salary'))" icon="cash-stack" color="teal" /></div>
    <div class="col-md-3"><x-stat label="Net Payable" :value="money($records->sum('net_salary'))" icon="wallet2" color="green" /></div>
    <div class="col-md-3"><x-stat label="Pending" :value="money($records->where('status', '!=', 'paid')->sum('net_salary'))" icon="hourglass" color="amber" /></div>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Employee</th><th>Days</th><th class="text-end">Gross</th><th class="text-end">Deductions</th><th class="text-end">Net</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
    <tbody>@forelse ($records as $r)
        <tr><td>{{ $r->employee?->full_name }}<div class="small text-muted">{{ $r->employee?->employee_code }} · {{ $r->employee?->designation?->name }}</div></td><td>{{ $r->paid_days + 0 }} / {{ $r->working_days + 0 }}</td>
            <td class="text-end">{{ money($r->gross_salary) }}</td><td class="text-end">{{ money($r->total_deductions) }}</td><td class="text-end fw-semibold">{{ money($r->net_salary) }}</td>
            <td>{!! status_badge($r->status) !!} @if ($r->paid_on)<div class="small text-muted">{{ $r->paid_on->format('d-m-Y') }} · {{ $r->payment_mode }}</div>@endif</td>
            <td class="table-actions"><a href="{{ route('payroll.slip', $r) }}" target="_blank" class="btn btn-sm btn-outline-danger" title="Salary slip"><i class="bi bi-file-pdf"></i></a>
                @if ($r->status !== 'paid')
                <form method="POST" action="{{ route('payroll.pay', $r) }}" class="d-inline-flex gap-1" data-confirm="Mark salary as paid? It will be posted to the cash / bank book." data-confirm-color="success">@csrf
                    <select name="mode" class="form-select form-select-sm" style="width:auto"><option value="bank_transfer">Bank</option><option value="cash">Cash</option><option value="cheque">Cheque</option></select>
                    <select name="bank_account_id" class="form-select form-select-sm" style="width:auto">@foreach ($banks as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach<option value="">(cash)</option></select>
                    <button class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Paid</button></form>
                @endif</td></tr>
    @empty <x-empty colspan="7" message="Payroll not generated for this month. Click 'Generate Payroll'." /> @endforelse</tbody></table></div></div>
@endsection
