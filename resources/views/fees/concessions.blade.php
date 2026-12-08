@extends('layouts.app')
@section('title', 'Concessions')
@section('content')
<x-page-header title="Fee Concessions" icon="gift" subtitle="Concessions are applied from the invoice page" />
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Date</th><th>Student</th><th>Invoice</th><th>Type</th><th class="text-end">Amount</th><th>Reason</th><th>Approved by</th></tr></thead>
    <tbody>@forelse ($concessions as $c)
        <tr><td>{{ $c->created_at->format('d-m-Y') }}</td><td>{{ $c->student?->full_name }}<div class="small text-muted">{{ $c->student?->admission_no }}</div></td>
            <td>@if ($c->invoice)<a href="{{ route('fees.invoices.show', $c->invoice) }}">{{ $c->invoice->invoice_no }}</a>@endif</td>
            <td>{{ $c->type === 'percentage' ? ($c->value + 0).'%' : 'Fixed' }}</td><td class="text-end">{{ money($c->amount) }}</td><td>{{ $c->reason }}</td><td>{{ $c->approver?->name }}</td></tr>
    @empty <x-empty colspan="7" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $concessions->links() }}</div></div>
@endsection
