@extends('layouts.app')
@php($isIncome = $type === 'income')
@section('title', $isIncome ? 'Income' : 'Expenses')
@section('content')
<x-page-header :title="$isIncome ? 'Other Income' : 'Expenses'" :icon="$isIncome ? 'box-arrow-in-down' : 'box-arrow-up'" :subtitle="'Total for period: '.money($total)">
    @if (can_access('accounts.manage'))<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#entryModal"><i class="bi bi-plus-lg me-1"></i>Add {{ $isIncome ? 'Income' : 'Expense' }}</button>@endif
</x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">Head</label><select name="account_head_id" class="form-select"><option value="">All</option>@foreach ($heads as $id => $n)<option value="{{ $id }}" @selected(request('account_head_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
    <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Date</th><th>Head</th><th>{{ $isIncome ? 'Received from' : 'Paid to' }}</th><th>Description</th><th>Mode</th><th class="text-end">Amount</th><th>By</th><th></th></tr></thead>
    <tbody>@forelse ($entries as $e)
        <tr><td>{{ ($isIncome ? $e->income_date : $e->expense_date)?->format('d-m-Y') }}</td><td>{{ $e->head?->name }}</td><td>{{ $isIncome ? $e->received_from : $e->paid_to }}</td><td class="small">{{ $e->description }}</td>
            <td>{{ \App\Models\Payment::MODES[$e->mode] ?? $e->mode }}<div class="small text-muted">{{ $e->bankAccount?->name }} {{ $e->reference_no }}</div></td>
            <td class="text-end fw-semibold">{{ money($e->amount) }}</td><td class="small">{{ $e->creator?->name }}</td>
            <td class="table-actions">@if (can_access('accounts.manage'))<x-delete-button :action="route($isIncome ? 'accounts.incomes.destroy' : 'accounts.expenses.destroy', $e)" message="Delete this entry? It will also be removed from the cash / bank book." />@endif</td></tr>
    @empty <x-empty colspan="8" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $entries->links() }}</div></div>

@if (can_access('accounts.manage'))
<div class="modal fade" id="entryModal" tabindex="-1"><div class="modal-dialog modal-lg"><form method="POST" action="{{ route($isIncome ? 'accounts.incomes.store' : 'accounts.expenses.store') }}" class="modal-content">@csrf
    <div class="modal-header"><h5 class="modal-title">Add {{ $isIncome ? 'Income' : 'Expense' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        @if ($heads->isEmpty())<div class="alert alert-warning">No {{ $type }} heads yet. Create them under <a href="{{ route('masters.index', 'account-heads') }}">Masters › Account Heads</a>.</div>@endif
        <div class="row g-3">
        <x-select name="account_head_id" label="Account Head" :options="$heads" required col="col-md-6" />
        <x-input name="date" label="Date" type="date" :value="now()->format('Y-m-d')" required col="col-md-3" />
        <x-input name="amount" label="Amount (₹)" type="number" step="0.01" min="0.01" required col="col-md-3" />
        <x-select name="mode" label="Mode" :options="\App\Models\Payment::MODES" value="cash" :placeholder="false" required col="col-md-4" />
        <x-select name="bank_account_id" label="Bank Account (non-cash)" :options="$banks" col="col-md-4" />
        <x-input name="reference_no" label="Voucher / Ref No" col="col-md-4" />
        <x-input name="party" :label="$isIncome ? 'Received From' : 'Paid To'" col="col-md-6" />
        <x-input name="description" label="Description" col="col-md-6" />
    </div></div>
    <div class="modal-footer"><button class="btn btn-primary">Save</button></div></form></div></div>
@endif
@endsection
