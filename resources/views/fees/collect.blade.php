@extends('layouts.app')
@section('title', 'Collect Fee')
@section('content')
<x-page-header title="Collect Fee" icon="cash-coin" subtitle="Search the student, then open the pending invoice to receive payment" />
<form class="card mb-3"><div class="card-body row g-2 align-items-end">
    <div class="col-md-8"><label class="form-label">Student</label><input name="q" value="{{ request('q') }}" class="form-control form-control-lg" placeholder="Admission no, student ID, name or mobile" autofocus></div>
    <div class="col-md-2"><button class="btn btn-primary btn-lg w-100"><i class="bi bi-search"></i> Find</button></div>
</div></form>
@if (request()->filled('q'))
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Student</th><th>Course</th><th>Pending Invoices</th></tr></thead>
    <tbody>@forelse ($students as $s)
        <tr><td class="fw-semibold">{{ $s->full_name }}<div class="small text-muted">{{ $s->admission_no }} · {{ $s->phone }}</div></td><td>{{ $s->course?->code }}</td>
            <td>@forelse ($s->invoices as $inv)
                <a href="{{ route('fees.invoices.show', $inv) }}" class="btn btn-sm btn-outline-success me-1 mb-1"><i class="bi bi-cash-coin"></i> {{ $inv->invoice_no }} – balance {{ money($inv->balance_amount) }}</a>
            @empty <span class="text-muted small">No pending dues</span> @endforelse</td></tr>
    @empty <x-empty colspan="3" message="No student matches your search." /> @endforelse</tbody></table></div></div>
@endif
@endsection
