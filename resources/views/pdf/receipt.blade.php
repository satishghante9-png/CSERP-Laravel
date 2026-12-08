@extends('pdf.layout')
@section('title', 'Fee Receipt')
@push('pdf-styles')
<style>
    .stamp { position: absolute; top: 260px; left: 140px; font-size: 70px; color: rgba(220, 38, 38, .25); transform: rotate(-25deg); font-weight: bold; }
    .amount-box { border: 2px solid #164E63; padding: 6px 10px; font-size: 14px; font-weight: bold; display: inline-block; }
</style>
@endpush
@section('content')
@php($r = $p->receipt)
@if ($p->status === 'cancelled')<div class="stamp">CANCELLED</div>@endif
<div class="title">Fee Receipt</div>
<table class="kv" style="width:100%">
    <tr><td class="k">Receipt No</td><td class="bold">{{ $r->receipt_no }}</td><td class="k">Date</td><td>{{ $r->receipt_date?->format('d-m-Y') }}</td></tr>
    <tr><td class="k">Student Name</td><td class="bold">{{ $p->student?->full_name }}</td><td class="k">Admission No</td><td>{{ $p->student?->admission_no }}</td></tr>
    <tr><td class="k">Course</td><td>{{ $p->student?->course?->name }}</td><td class="k">Invoice No</td><td>{{ $p->invoice?->invoice_no }}</td></tr>
</table><br>
<table class="grid"><tr><th>#</th><th>Fee Head (invoice)</th><th class="right">Amount</th></tr>
    @foreach ($p->invoice?->items ?? [] as $i => $it)<tr><td>{{ $i + 1 }}</td><td>{{ $it->description }}</td><td class="right">{{ money($it->amount) }}</td></tr>@endforeach
    <tr><td></td><td class="bold">Invoice net payable (after concession / scholarship)</td><td class="right bold">{{ money($p->invoice?->net_amount) }}</td></tr>
</table><br>
<table style="width:100%"><tr>
    <td style="width:60%">
        <div>Amount received: <span class="amount-box">{{ money($p->amount) }}</span></div>
        <p><span class="muted">In words:</span> <span class="bold">{{ $r->amount_in_words }}</span></p>
        <p><span class="muted">Payment mode:</span> {{ \App\Models\Payment::MODES[$p->mode] ?? $p->mode }}
            @if ($p->reference_no) · Ref: {{ $p->reference_no }} @endif @if ($p->bankAccount) · {{ $p->bankAccount->bank_name }} @endif</p>
        @if ($p->remarks)<p class="small muted">Remarks: {{ $p->remarks }}</p>@endif
    </td>
    <td style="width:40%">
        <table class="grid"><tr><th colspan="2">Account Position (as of print)</th></tr>
            <tr><td>Total paid</td><td class="right">{{ money($p->invoice?->paid_amount) }}</td></tr>
            <tr><td>Balance due</td><td class="right bold">{{ money($p->invoice?->balance_amount) }}</td></tr></table>
    </td></tr></table>
@if ($p->status === 'cancelled')<p class="bold" style="color:#DC2626">This receipt was cancelled on {{ $p->cancelled_at?->format('d-m-Y') }}. Reason: {{ $p->cancel_reason }}</p>@endif
<table class="sign"><tr><td><span class="line">Student / Parent</span></td><td></td><td><span class="line">Received by: {{ $p->receiver?->name }}</span></td></tr></table>
<p class="small muted center">{{ setting('receipt_footer', 'This is a computer generated receipt. Fees once paid are not refundable except as per rules.', $p->college_id) }} · Print #{{ $r->print_count }}</p>
@endsection
