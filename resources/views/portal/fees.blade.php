@extends('layouts.app')
@section('title', 'My Fees')
@section('content')
<x-page-header title="My Fees" icon="cash-coin" :subtitle="'Total due: '.money($invoices->sum('balance_amount'))" />
<div class="card mb-3"><div class="card-header">Fee Invoices</div><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Invoice</th><th>Date</th><th>Fee Heads</th><th class="text-end">Net</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Due Date</th><th>Status</th></tr></thead>
    <tbody>@forelse ($invoices as $i)
        <tr><td>{{ $i->invoice_no }}</td><td>{{ $i->invoice_date?->format('d-m-Y') }}</td><td class="small">{{ $i->items->pluck('description')->implode(', ') }}</td>
            <td class="text-end">{{ money($i->net_amount) }}</td><td class="text-end">{{ money($i->paid_amount) }}</td><td class="text-end fw-bold">{{ money($i->balance_amount) }}</td>
            <td class="{{ $i->balance_amount > 0 && $i->due_date?->isPast() ? 'text-danger fw-semibold' : '' }}">{{ $i->due_date?->format('d-m-Y') }}</td><td>{!! status_badge($i->status, $i->statusColor()) !!}</td></tr>
    @empty <x-empty colspan="8" message="No fee invoices." /> @endforelse</tbody></table></div>
    <div class="card-footer bg-white small text-muted">Please pay fees at the college accounts office. Your receipt will appear below.</div></div>
<div class="card"><div class="card-header">Payments &amp; Receipts</div><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Date</th><th>Receipt</th><th>Mode</th><th class="text-end">Amount</th><th>Status</th><th></th></tr></thead>
    <tbody>@forelse ($payments as $p)
        <tr><td>{{ $p->payment_date?->format('d-m-Y') }}</td><td>{{ $p->receipt?->receipt_no }}</td><td>{{ \App\Models\Payment::MODES[$p->mode] ?? $p->mode }}</td><td class="text-end">{{ money($p->amount) }}</td>
            <td>{!! status_badge($p->status) !!}</td><td>@if ($p->receipt)<a href="{{ route('portal.receipt', $p) }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-pdf"></i> Receipt</a>@endif</td></tr>
    @empty <x-empty colspan="6" message="No payments yet." /> @endforelse</tbody></table></div></div>
@endsection
