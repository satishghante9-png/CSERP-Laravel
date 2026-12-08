@extends('layouts.app')
@section('title', 'Daily Collection')
@section('content')
<x-page-header title="Daily Fee Collection" icon="calendar-check" :subtitle="\Illuminate\Support\Carbon::parse($date)->format('l, d M Y')">
    <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-pdf"></i> PDF</a>
</x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">Date</label><input type="date" name="date" value="{{ $date }}" class="form-control" data-autosubmit></div>
</form>
<div class="row g-3 mb-3">
    <div class="col-md-3"><x-stat label="Total Collected" :value="money($payments->sum('amount'))" icon="cash-stack" color="teal" :sub="$payments->count().' receipts'" /></div>
    @foreach ($byMode as $mode => $amt)<div class="col-md-3"><x-stat :label="\App\Models\Payment::MODES[$mode] ?? $mode" :value="money($amt)" icon="credit-card" color="navy" /></div>@endforeach
</div>
<div class="row g-3">
<div class="col-lg-8"><div class="card"><div class="card-header">Receipts</div><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Receipt</th><th>Student</th><th>Mode</th><th class="text-end">Amount</th><th>By</th></tr></thead>
    <tbody>@forelse ($payments as $p)
        <tr><td><a href="{{ route('fees.receipt', $p) }}" target="_blank">{{ $p->receipt?->receipt_no }}</a></td><td>{{ $p->student?->full_name }} <span class="small text-muted">{{ $p->student?->admission_no }}</span></td>
            <td>{{ \App\Models\Payment::MODES[$p->mode] ?? $p->mode }}</td><td class="text-end">{{ money($p->amount) }}</td><td class="small">{{ $p->receiver?->name }}</td></tr>
    @empty <x-empty colspan="5" message="No collection on this date." /> @endforelse</tbody></table></div></div></div>
<div class="col-lg-4"><div class="card"><div class="card-header">Cashier-wise</div><table class="table mb-0">
    @forelse ($byUser as $u => $amt)<tr><td>{{ $u }}</td><td class="text-end">{{ money($amt) }}</td></tr>@empty<tr><td class="text-muted">-</td></tr>@endforelse</table></div></div>
</div>
@endsection
