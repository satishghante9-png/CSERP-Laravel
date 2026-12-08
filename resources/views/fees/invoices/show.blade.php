@extends('layouts.app')
@section('title', 'Invoice '.$invoice->invoice_no)
@section('content')
@php($open = in_array($invoice->status, ['unpaid', 'partial']))
<x-page-header :title="'Invoice '.$invoice->invoice_no" icon="receipt" :subtitle="$invoice->student?->full_name.' · '.$invoice->student?->admission_no.' · '.$invoice->student?->course?->name">
    {!! status_badge($invoice->status, $invoice->statusColor()) !!}
    @if (session('print_receipt'))<a href="{{ session('print_receipt') }}" target="_blank" class="btn btn-success"><i class="bi bi-printer me-1"></i>Print Receipt</a>@endif
    @if (can_access('students.view'))<a href="{{ route('students.show', $invoice->student_id) }}" class="btn btn-light"><i class="bi bi-person"></i> Student</a>@endif
    @if (can_access('fees.manage') && $invoice->status === 'unpaid')
        <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelInvoice"><i class="bi bi-x-circle"></i> Cancel</button>
    @endif
</x-page-header>
<div class="row g-3 mb-3">
    <div class="col-md-3"><x-stat label="Net Payable" :value="money($invoice->net_amount)" icon="cash-stack" color="navy" /></div>
    <div class="col-md-3"><x-stat label="Paid" :value="money($invoice->paid_amount)" icon="check2-circle" color="green" /></div>
    <div class="col-md-3"><x-stat label="Concession + Scholarship" :value="money($invoice->concession_amount + $invoice->scholarship_amount)" icon="gift" color="cyan" /></div>
    <div class="col-md-3"><x-stat label="Balance" :value="money($invoice->balance_amount)" icon="hourglass-split" color="red" /></div>
</div>
<div class="row g-3">
<div class="col-lg-5">
    <div class="card mb-3"><div class="card-header">Fee Details</div><table class="table mb-0">
        <tr><td class="text-muted">Invoice date</td><td>{{ $invoice->invoice_date?->format('d-m-Y') }}</td></tr>
        <tr><td class="text-muted">Due date</td><td>{{ $invoice->due_date?->format('d-m-Y') }}</td></tr>
        <tr><td class="text-muted">Academic year</td><td>{{ $invoice->academicYear?->name }}</td></tr>
        @foreach ($invoice->items as $it)<tr><td>{{ $it->description }}</td><td class="text-end">{{ money($it->amount) }}</td></tr>@endforeach
        <tr class="fw-bold"><td>Gross</td><td class="text-end">{{ money($invoice->gross_amount) }}</td></tr>
        @if ($invoice->remarks)<tr><td colspan="2" class="small text-muted">{{ $invoice->remarks }}</td></tr>@endif
    </table></div>
    @if ($open && can_access('concessions.manage'))
    <div class="card mb-3"><div class="card-header">Apply Concession</div><div class="card-body">
        <form method="POST" action="{{ route('fees.concessions.store', $invoice) }}" class="row g-2" data-confirm="Apply this concession? It reduces the payable amount." data-confirm-color="primary">@csrf
            <div class="col-5"><select name="type" class="form-select form-select-sm"><option value="percentage">Percentage %</option><option value="fixed">Fixed ₹</option></select></div>
            <div class="col-7"><input type="number" step="0.01" name="value" class="form-control form-control-sm" placeholder="Value" required></div>
            <div class="col-12"><input name="reason" class="form-control form-control-sm" placeholder="Reason (e.g. sibling, merit, staff ward)" required></div>
            <div class="col-12"><button class="btn btn-sm btn-outline-primary">Apply</button></div></form></div></div>
    @endif
</div>
<div class="col-lg-7">
    @if ($open && can_access('fees.collect'))
    <div class="card mb-3 border-teal"><div class="card-header">Collect Payment</div><div class="card-body">
        <form method="POST" action="{{ route('fees.collect', $invoice) }}" class="row g-3" data-confirm="Confirm receipt of this payment?" data-confirm-color="success">@csrf
            <x-input name="amount" label="Amount (₹)" type="number" step="0.01" min="1" :max="$invoice->balance_amount" :value="$invoice->balance_amount + 0" required col="col-md-4" />
            <x-select name="mode" label="Mode" :options="$modes" value="cash" :placeholder="false" required col="col-md-4" id="pay_mode" />
            <x-input name="payment_date" label="Date" type="date" :value="now()->format('Y-m-d')" required col="col-md-4" />
            <x-select name="bank_account_id" label="Bank Account (non-cash)" :options="$banks" col="col-md-6" />
            <x-input name="reference_no" label="Cheque / DD / UTR / Txn No" col="col-md-6" />
            <x-input name="remarks" label="Remarks" col="col-12" />
            <div class="col-12"><button class="btn btn-success"><i class="bi bi-cash-coin me-1"></i>Receive &amp; Generate Receipt</button></div>
        </form></div></div>
    @endif
    <div class="card mb-3"><div class="card-header">Payments</div><div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Receipt</th><th>Date</th><th>Mode</th><th class="text-end">Amount</th><th>Status</th><th></th></tr></thead>
        <tbody>@forelse ($invoice->payments as $p)
            <tr><td>{{ $p->receipt?->receipt_no }}<div class="small text-muted">by {{ $p->receiver?->name }}</div></td><td>{{ $p->payment_date?->format('d-m-Y') }}</td><td>{{ $modes[$p->mode] ?? $p->mode }} <span class="small text-muted">{{ $p->reference_no }}</span></td>
                <td class="text-end">{{ money($p->amount) }}</td><td>{!! status_badge($p->status) !!} @if ($p->cancel_reason)<div class="small text-muted">{{ $p->cancel_reason }}</div>@endif</td>
                <td class="table-actions"><a href="{{ route('fees.receipt', $p) }}" target="_blank" class="btn btn-sm btn-outline-danger" title="Receipt PDF"><i class="bi bi-printer"></i></a>
                    @if ($p->status === 'success' && can_access('fees.cancel'))
                    <form method="POST" action="{{ route('fees.payments.cancel', $p) }}" class="d-inline" data-confirm="Cancel this payment? The receipt will be marked cancelled and the amount reversed." data-confirm-prompt="Reason for cancellation">@csrf<input type="hidden" name="reason"><button class="btn btn-sm btn-outline-danger" title="Cancel"><i class="bi bi-x-lg"></i></button></form>
                    @endif</td></tr>
        @empty <x-empty colspan="6" message="No payments yet." /> @endforelse</tbody></table></div></div>
    @if ($invoice->concessions->count() || $invoice->scholarships->count())
    <div class="card"><div class="card-header">Concessions &amp; Scholarships</div><table class="table mb-0">
        @foreach ($invoice->concessions as $c)<tr><td>Concession ({{ $c->type === 'percentage' ? ($c->value + 0).'%' : 'fixed' }}) – {{ $c->reason }}<div class="small text-muted">approved by {{ $c->approver?->name }} on {{ $c->created_at->format('d-m-Y') }}</div></td><td class="text-end">{{ money($c->amount) }}</td></tr>@endforeach
        @foreach ($invoice->scholarships as $s)<tr><td>Scholarship – {{ $s->scheme_name }} ({{ $s->provider }}) {!! status_badge($s->status) !!}</td><td class="text-end">{{ money($s->amount) }}</td></tr>@endforeach
    </table></div>
    @endif
</div>
</div>

@if (can_access('fees.manage') && $invoice->status === 'unpaid')
<div class="modal fade" id="cancelInvoice" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('fees.invoices.cancel', $invoice) }}" class="modal-content">@csrf
    <div class="modal-header"><h5 class="modal-title">Cancel Invoice</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><label class="form-label required">Reason</label><input name="reason" class="form-control" required></div>
    <div class="modal-footer"><button class="btn btn-danger">Cancel Invoice</button></div></form></div></div>
@endif
@endsection
