@extends('layouts.app')
@section('title', 'Accounts Summary')
@section('content')
<x-page-header title="Income and Expenditure Summary" icon="graph-up-arrow" :subtitle="\Illuminate\Support\Carbon::parse($from)->format('d-m-Y').' to '.\Illuminate\Support\Carbon::parse($to)->format('d-m-Y')" />
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
    <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Show</button></div>
</form>
@php($in = $credits->sum())
@php($out = $debits->sum())
<div class="row g-3 mb-3">
    <div class="col-md-3"><x-stat label="Receipts in period" :value="money($in)" icon="box-arrow-in-down" color="green" /></div>
    <div class="col-md-3"><x-stat label="Payments in period" :value="money($out)" icon="box-arrow-up" color="red" /></div>
    <div class="col-md-3"><x-stat label="Cash in hand (today)" :value="money($cash)" icon="wallet2" color="teal" /></div>
    <div class="col-md-3"><x-stat label="Bank balance (today)" :value="money($bank)" icon="bank" color="navy" /></div>
</div>
<div class="row g-3 mb-3">
    <div class="col-md-6"><div class="card h-100"><div class="card-header text-success">Receipts by head</div><table class="table mb-0">
        @forelse ($credits as $h => $v)<tr><td>{{ $h }}</td><td class="text-end">{{ money($v) }}</td></tr>@empty<tr><td class="text-muted">No receipts.</td></tr>@endforelse
        <tr class="fw-bold table-light"><td>Total</td><td class="text-end">{{ money($in) }}</td></tr></table></div></div>
    <div class="col-md-6"><div class="card h-100"><div class="card-header text-danger">Payments by head</div><table class="table mb-0">
        @forelse ($debits as $h => $v)<tr><td>{{ $h }}</td><td class="text-end">{{ money($v) }}</td></tr>@empty<tr><td class="text-muted">No payments.</td></tr>@endforelse
        <tr class="fw-bold table-light"><td>Total</td><td class="text-end">{{ money($out) }}</td></tr></table></div></div>
</div>
<div class="card"><div class="card-header">Last 12 months</div><div class="card-body"><canvas id="ieChart" height="90"></canvas></div></div>
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
new Chart(document.getElementById('ieChart'), { type: 'bar', data: { labels: @json($monthly->pluck('ym')), datasets: [
    { label: 'Receipts', data: @json($monthly->pluck('cr')->map(fn ($v) => (float) $v)), backgroundColor: '#16A34A', borderRadius: 4 },
    { label: 'Payments', data: @json($monthly->pluck('dr')->map(fn ($v) => (float) $v)), backgroundColor: '#DC2626', borderRadius: 4 } ] },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } } });
</script>
@endpush
@endsection
