@extends('layouts.app')
@section('title', 'Scholarships')
@section('content')
<x-page-header title="Scholarships" icon="award">
    @if (can_access('fees.manage'))<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newScholarship"><i class="bi bi-plus-lg me-1"></i>Record Scholarship</button>@endif
</x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">Status</label><select name="status" class="form-select" data-autosubmit><option value="">All</option>@foreach (['applied', 'sanctioned', 'received', 'rejected'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Student</th><th>Scheme</th><th>Provider</th><th>Reference</th><th class="text-end">Amount</th><th>Invoice</th><th>Status</th><th class="text-end">Update</th></tr></thead>
    <tbody>@forelse ($scholarships as $s)
        <tr><td>{{ $s->student?->full_name }}<div class="small text-muted">{{ $s->student?->admission_no }}</div></td><td>{{ $s->scheme_name }}</td><td>{{ $s->provider }}</td><td>{{ $s->reference_no }}</td>
            <td class="text-end">{{ money($s->amount) }}</td><td>{{ $s->invoice?->invoice_no ?? '-' }}</td><td>{!! status_badge($s->status) !!}</td>
            <td class="text-end">@if (can_access('fees.manage') && $s->status !== 'received' && $s->status !== 'rejected')
                <form method="POST" action="{{ route('fees.scholarships.status', $s) }}" class="d-inline-flex gap-1" data-confirm="Update scholarship status? 'Received' credits the amount to the invoice and ledger." data-confirm-color="primary">@csrf
                    <select name="status" class="form-select form-select-sm">@if ($s->status === 'applied')<option value="sanctioned">Sanctioned</option>@endif<option value="received">Received</option><option value="rejected">Rejected</option></select>
                    <select name="bank_account_id" class="form-select form-select-sm"><option value="">Bank…</option>@foreach ($banks as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select>
                    <button class="btn btn-sm btn-primary">Save</button></form>
            @endif</td></tr>
    @empty <x-empty colspan="8" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $scholarships->links() }}</div></div>

@if (can_access('fees.manage'))
<div class="modal fade" id="newScholarship" tabindex="-1"><div class="modal-dialog modal-lg"><form method="POST" action="{{ route('fees.scholarships.store') }}" class="modal-content">@csrf
    <div class="modal-header"><h5 class="modal-title">Record Scholarship</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="row g-3">
        <x-input name="admission_no" label="Admission No" required col="col-md-6" />
        <x-input name="invoice_no" label="Adjust against Invoice No (optional)" col="col-md-6" />
        <x-input name="scheme_name" label="Scheme Name" required col="col-md-6" placeholder="e.g. Post-Matric Scholarship" />
        <x-select name="provider" label="Provider" :options="['Government' => 'Government', 'Private' => 'Private', 'Institute' => 'Institute']" :placeholder="false" required col="col-md-3" />
        <x-input name="amount" label="Amount" type="number" step="0.01" required col="col-md-3" />
        <x-input name="reference_no" label="Reference / Application No" col="col-md-6" />
        <x-input name="sanctioned_date" label="Sanctioned Date" type="date" col="col-md-6" />
        <x-input name="remarks" label="Remarks" col="col-12" />
    </div></div>
    <div class="modal-footer"><button class="btn btn-primary">Save</button></div></form></div></div>
@endif
@endsection
