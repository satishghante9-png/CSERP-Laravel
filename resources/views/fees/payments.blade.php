@extends('layouts.app')
@section('title', 'Fee Payments')
@section('content')
<x-page-header title="Fee Payments and Receipts" icon="cash-stack" :subtitle="'Total received (filtered): '.money($total)">
    <a href="{{ request()->fullUrlWithQuery(['format' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-excel"></i> Excel</a>
</x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">Search</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Receipt no, admission no, name"></div>
    <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
    <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
    <div class="col-md-2"><label class="form-label">Mode</label><select name="mode" class="form-select"><option value="">All</option>@foreach ($modes as $k => $v)<option value="{{ $k }}" @selected(request('mode') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-md-1"><label class="form-label">Status</label><select name="status" class="form-select"><option value="">All</option><option value="success" @selected(request('status') === 'success')>Success</option><option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option></select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Date</th><th>Receipt</th><th>Student</th><th>Invoice</th><th>Mode</th><th class="text-end">Amount</th><th>Received by</th><th>Status</th><th></th></tr></thead>
    <tbody>@forelse ($payments as $p)
        <tr class="{{ $p->status === 'cancelled' ? 'text-decoration-line-through text-muted' : '' }}"><td>{{ $p->payment_date?->format('d-m-Y') }}</td><td class="fw-semibold">{{ $p->receipt?->receipt_no }}</td>
            <td>{{ $p->student?->full_name }}<div class="small text-muted">{{ $p->student?->admission_no }}</div></td><td><a href="{{ route('fees.invoices.show', $p->student_invoice_id) }}">{{ $p->invoice?->invoice_no }}</a></td>
            <td>{{ $modes[$p->mode] ?? $p->mode }}<div class="small text-muted">{{ $p->reference_no }}</div></td><td class="text-end">{{ money($p->amount) }}</td><td class="small">{{ $p->receiver?->name }}</td><td>{!! status_badge($p->status) !!}</td>
            <td class="table-actions"><a href="{{ route('fees.receipt', $p) }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-printer"></i></a></td></tr>
    @empty <x-empty colspan="9" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $payments->links() }}</div></div>
@endsection
