@extends('layouts.app')
@section('title', $structure->name)
@section('content')
<x-page-header :title="$structure->name" icon="diagram-3" :subtitle="$structure->course?->name.' · Year '.$structure->year_no.' · '.$structure->academicYear?->name.' · '.($structure->student_category ?? 'All categories')">
    @if (can_access('fees.manage'))
        @if ($structure->is_active)
        <form method="POST" action="{{ route('fees.structures.generate', $structure) }}" data-confirm="Raise invoices for all active students of this course / year who are not yet invoiced?" data-confirm-color="primary">@csrf<button class="btn btn-primary"><i class="bi bi-lightning me-1"></i>Generate Invoices</button></form>
        @endif
        <a href="{{ route('fees.structures.edit', $structure) }}" class="btn btn-light"><i class="bi bi-pencil"></i> Edit</a>
    @endif
    <a href="{{ route('fees.structures.index') }}" class="btn btn-light">Back</a>
</x-page-header>
<div class="row g-3 mb-3">
<div class="col-md-6"><div class="card h-100"><div class="card-header">Fee Heads</div><table class="table mb-0">
    @foreach ($structure->items as $it)<tr><td>{{ $it->feeCategory?->name }}</td><td class="text-end">{{ money($it->amount) }}</td></tr>@endforeach
    <tr class="table-light fw-bold"><td>Total</td><td class="text-end">{{ money($structure->total_amount) }}</td></tr></table></div></div>
<div class="col-md-6"><div class="card h-100"><div class="card-header">Installments</div><table class="table mb-0">
    @forelse ($structure->installments as $in)<tr><td>{{ $in->name }}</td><td>{{ $in->due_date?->format('d-m-Y') }}</td><td class="text-end">{{ money($in->amount) }}</td></tr>
    @empty <tr><td class="text-muted">Single payment – no installments.</td></tr> @endforelse</table></div></div>
</div>
<div class="card"><div class="card-header">Invoices raised ({{ $invoices->total() }})</div><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Invoice</th><th>Student</th><th class="text-end">Net</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Status</th></tr></thead>
    <tbody>@forelse ($invoices as $i)
        <tr><td><a href="{{ route('fees.invoices.show', $i) }}">{{ $i->invoice_no }}</a></td><td>{{ $i->student?->full_name }} <span class="text-muted small">{{ $i->student?->admission_no }}</span></td>
            <td class="text-end">{{ money($i->net_amount) }}</td><td class="text-end">{{ money($i->paid_amount) }}</td><td class="text-end">{{ money($i->balance_amount) }}</td><td>{!! status_badge($i->status, $i->statusColor()) !!}</td></tr>
    @empty <x-empty colspan="6" message="No invoices raised yet." /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $invoices->links() }}</div></div>
@endsection
