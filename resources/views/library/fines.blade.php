@extends('layouts.app')
@section('title', 'Library Fines')
@section('content')
<x-page-header title="Library Fines" icon="cash" :subtitle="'Unpaid total: '.money($unpaidTotal)" />
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">Status</label><select name="status" class="form-select" data-autosubmit>@foreach (['unpaid' => 'Unpaid', 'paid' => 'Paid', 'waived' => 'Waived', 'all' => 'All'] as $k => $v)<option value="{{ $k }}" @selected(request('status', 'unpaid') === $k)>{{ $v }}</option>@endforeach</select></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Date</th><th>Borrower</th><th>Book</th><th>Reason</th><th class="text-end">Amount</th><th>Status</th><th class="text-end">Action</th></tr></thead>
    <tbody>@forelse ($fines as $f)
        <tr><td>{{ $f->created_at->format('d-m-Y') }}</td><td>{{ $f->student?->full_name ?? $f->employee?->full_name }}<div class="small text-muted">{{ $f->student?->admission_no ?? $f->employee?->employee_code }}</div></td>
            <td>{{ $f->issue?->book?->title }}</td><td>{{ $f->reason }}</td><td class="text-end">{{ money($f->amount) }}</td><td>{!! status_badge($f->status) !!} @if ($f->paid_on)<div class="small text-muted">{{ $f->paid_on->format('d-m-Y') }}</div>@endif</td>
            <td class="table-actions">@if ($f->status === 'unpaid')
                <form method="POST" action="{{ route('library.fines.pay', $f) }}" class="d-inline" data-confirm="Collect fine of {{ money($f->amount) }} in cash?" data-confirm-color="success">@csrf<button class="btn btn-sm btn-success"><i class="bi bi-cash"></i> Collect</button></form>
                @if (can_access('library.manage'))<form method="POST" action="{{ route('library.fines.waive', $f) }}" class="d-inline" data-confirm="Waive this fine?">@csrf<button class="btn btn-sm btn-outline-secondary">Waive</button></form>@endif
            @endif</td></tr>
    @empty <x-empty colspan="7" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $fines->links() }}</div></div>
@endsection
