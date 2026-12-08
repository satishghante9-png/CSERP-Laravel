@extends('layouts.app')
@section('title', $book === 'cash' ? 'Cash Book' : 'Bank Book')
@section('content')
<x-page-header :title="$book === 'cash' ? 'Cash Book' : 'Bank Book'" :icon="$book === 'cash' ? 'wallet2' : 'bank'" :subtitle="$title">
    <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-pdf"></i> PDF</a>
    <a href="{{ request()->fullUrlWithQuery(['format' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-excel"></i> Excel</a>
</x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
    <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
    @if ($book === 'bank')<div class="col-md-3"><label class="form-label">Bank Account</label><select name="bank_account_id" class="form-select"><option value="">All accounts</option>@foreach ($banks as $id => $n)<option value="{{ $id }}" @selected(request('bank_account_id') == $id)>{{ $n }}</option>@endforeach</select></div>@endif
    <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Show</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead><tr><th>Date</th><th>Head</th><th>Description</th>@if ($book === 'bank')<th>Bank</th>@endif<th class="text-end">Receipt (Cr)</th><th class="text-end">Payment (Dr)</th><th class="text-end">Balance</th></tr></thead>
    <tbody>
        <tr class="table-light fw-semibold"><td></td><td colspan="{{ $book === 'bank' ? 5 : 4 }}">Opening balance</td><td class="text-end">{{ money($opening) }}</td></tr>
        @foreach ($rows as $t)
        <tr><td>{{ $t->txn_date->format('d-m-Y') }}</td><td>{{ $t->head }}</td><td class="small">{{ $t->description }}</td>@if ($book === 'bank')<td class="small">{{ $t->bankAccount?->name }}</td>@endif
            <td class="text-end text-success">{{ $t->direction === 'credit' ? money($t->amount) : '' }}</td><td class="text-end text-danger">{{ $t->direction === 'debit' ? money($t->amount) : '' }}</td><td class="text-end">{{ money($t->running) }}</td></tr>
        @endforeach
        <tr class="table-light fw-bold"><td></td><td colspan="{{ $book === 'bank' ? 3 : 2 }}">Totals / Closing balance</td><td class="text-end">{{ money($rows->where('direction', 'credit')->sum('amount')) }}</td><td class="text-end">{{ money($rows->where('direction', 'debit')->sum('amount')) }}</td><td class="text-end">{{ money($closing) }}</td></tr>
    </tbody></table></div></div>
@endsection
