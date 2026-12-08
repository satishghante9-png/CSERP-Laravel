@extends('layouts.app')
@section('title', 'Fee Invoices')
@section('content')
<x-page-header title="Fee Invoices" icon="receipt">
    @if (can_access('fees.collect'))<a href="{{ route('fees.collect.search') }}" class="btn btn-primary"><i class="bi bi-cash-coin me-1"></i>Collect Fee</a>@endif
    @if (can_access('fees.manage'))<button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newInvoice"><i class="bi bi-plus-lg me-1"></i>Single Invoice</button>@endif
</x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label">Search</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Invoice no, admission no, name, phone"></div>
    <div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select" data-autosubmit><option value="">All</option>@foreach (\App\Models\StudentInvoice::STATUS_COLORS as $s => $c)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-search"></i> Search</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Invoice</th><th>Date</th><th>Student</th><th>Year</th><th class="text-end">Net</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Due</th><th>Status</th><th></th></tr></thead>
    <tbody>@forelse ($invoices as $i)
        <tr><td class="fw-semibold">{{ $i->invoice_no }}</td><td>{{ $i->invoice_date?->format('d-m-Y') }}</td><td>{{ $i->student?->full_name }}<div class="small text-muted">{{ $i->student?->admission_no }}</div></td><td>{{ $i->academicYear?->name }}</td>
            <td class="text-end">{{ money($i->net_amount) }}</td><td class="text-end">{{ money($i->paid_amount) }}</td><td class="text-end fw-semibold">{{ money($i->balance_amount) }}</td>
            <td class="{{ $i->due_date?->isPast() && $i->balance_amount > 0 && $i->status !== 'cancelled' ? 'text-danger' : '' }}">{{ $i->due_date?->format('d-m-Y') }}</td><td>{!! status_badge($i->status, $i->statusColor()) !!}</td>
            <td class="table-actions"><a href="{{ route('fees.invoices.show', $i) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td></tr>
    @empty <x-empty colspan="10" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $invoices->links() }}</div></div>

@if (can_access('fees.manage'))
<div class="modal fade" id="newInvoice" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('fees.invoices.store') }}" class="modal-content">@csrf
    <div class="modal-header"><h5 class="modal-title">Raise Single Invoice</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="row g-3">
        <div class="col-12"><label class="form-label required">Admission No</label><input name="admission_no" class="form-control" required placeholder="e.g. SCACS/2026/0001"></div>
        <div class="col-12"><label class="form-label required">Fee Structure</label><select name="fee_structure_id" class="form-select" required>@foreach ($structures as $s)<option value="{{ $s->id }}">{{ $s->name }} ({{ money($s->total_amount) }})</option>@endforeach</select></div>
        <div class="col-12"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control"></div>
    </div></div>
    <div class="modal-footer"><button class="btn btn-primary">Raise Invoice</button></div></form></div></div>
@endif
@endsection
