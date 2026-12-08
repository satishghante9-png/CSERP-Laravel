@extends('layouts.app')
@section('title', 'Outstanding Fees')
@section('content')
<x-page-header title="Outstanding Fees" icon="hourglass-split" :subtitle="'Total outstanding: '.money($total)">
    <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-pdf"></i> PDF</a>
    <a href="{{ request()->fullUrlWithQuery(['format' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-excel"></i> Excel</a>
</x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">Course</label><select name="course_id" class="form-select" data-autosubmit><option value="">All</option>@foreach ($courses as $c)<option value="{{ $c->id }}" @selected(request('course_id') == $c->id)>{{ $c->code }}</option>@endforeach</select></div>
    <div class="col-md-3"><div class="form-check mt-4"><input type="checkbox" class="form-check-input" name="overdue" value="1" id="overdue" @checked(request('overdue')) data-autosubmit><label class="form-check-label" for="overdue">Only overdue</label></div></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Invoice</th><th>Student</th><th>Course / Class</th><th>Phone</th><th>Due</th><th class="text-end">Net</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th></th></tr></thead>
    <tbody>@forelse ($invoices as $i)
        <tr><td>{{ $i->invoice_no }}</td><td>{{ $i->student?->full_name }}<div class="small text-muted">{{ $i->student?->admission_no }}</div></td><td>{{ $i->student?->course?->code }} {{ $i->student?->schoolClass?->name }}</td><td>{{ $i->student?->phone }}</td>
            <td class="{{ $i->due_date?->isPast() ? 'text-danger fw-semibold' : '' }}">{{ $i->due_date?->format('d-m-Y') }}</td>
            <td class="text-end">{{ money($i->net_amount) }}</td><td class="text-end">{{ money($i->paid_amount) }}</td><td class="text-end fw-bold">{{ money($i->balance_amount) }}</td>
            <td class="table-actions"><a href="{{ route('fees.invoices.show', $i) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td></tr>
    @empty <x-empty colspan="9" message="No outstanding fees. 🎉" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $invoices->links() }}</div></div>
@endsection
