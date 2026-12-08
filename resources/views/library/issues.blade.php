@extends('layouts.app')
@section('title', 'Library – Issue / Return')
@section('content')
<x-page-header title="Issue and Return" icon="arrow-left-right" :subtitle="'Late fine: '.money($finePerDay).' per day'"><a href="{{ route('library.books') }}" class="btn btn-light"><i class="bi bi-book"></i> Catalogue</a></x-page-header>
@if (can_access(['library.issue', 'library.manage']))
<div class="card mb-3"><div class="card-header">Issue a Book</div><div class="card-body">
    <form method="POST" action="{{ route('library.issue') }}" class="row g-2 align-items-end">@csrf
        <x-input name="accession_no" label="Book Accession No" required col="col-md-3" />
        <x-select name="borrower_type" label="Borrower" :options="['student' => 'Student', 'employee' => 'Staff']" value="student" :placeholder="false" required col="col-md-2" />
        <x-input name="borrower_code" label="Admission No / Employee Code" required col="col-md-3" />
        <x-input name="due_date" label="Due Date (optional)" type="date" col="col-md-2" />
        <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-box-arrow-right me-1"></i>Issue</button></div>
    </form></div></div>
@endif
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label">Search</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Book, accession no, borrower"></div>
    <div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select" data-autosubmit>@foreach (['issued' => 'Issued', 'returned' => 'Returned', 'all' => 'All'] as $k => $v)<option value="{{ $k }}" @selected(request('status', 'issued') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-md-2"><div class="form-check mt-4"><input type="checkbox" class="form-check-input" name="overdue" value="1" id="ov" @checked(request('overdue')) data-autosubmit><label for="ov" class="form-check-label">Overdue only</label></div></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Search</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Book</th><th>Borrower</th><th>Issued</th><th>Due</th><th>Status</th><th class="text-end">Return</th></tr></thead>
    <tbody>@forelse ($issues as $i)
        @php($overdue = $i->status === 'issued' && $i->due_date->isPast() && ! $i->due_date->isToday())
        <tr class="{{ $overdue ? 'table-danger' : '' }}"><td>{{ $i->book?->title }}<div class="small text-muted">{{ $i->book?->accession_no }}</div></td>
            <td>{{ $i->borrowerName() }}<div class="small text-muted">{{ $i->borrower_type === 'student' ? $i->student?->admission_no : $i->employee?->employee_code }}</div></td>
            <td>{{ $i->issue_date->format('d-m-Y') }}</td><td>{{ $i->due_date->format('d-m-Y') }} @if ($overdue)<div class="small text-danger">{{ (int) $i->due_date->diffInDays(now()) }} days late</div>@endif</td>
            <td>{!! status_badge($i->status) !!} @if ($i->bookReturn)<div class="small text-muted">{{ $i->bookReturn->return_date?->format('d-m-Y') }} {{ $i->bookReturn->fine_amount > 0 ? '· fine '.money($i->bookReturn->fine_amount) : '' }}</div>@endif</td>
            <td class="text-end">@if ($i->status === 'issued' && can_access(['library.issue', 'library.manage']))
                <form method="POST" action="{{ route('library.return', $i) }}" class="d-inline-flex gap-1" data-confirm="Receive this book back? Late fine is calculated automatically." data-confirm-color="primary">@csrf
                    <select name="condition" class="form-select form-select-sm" style="width:auto"><option value="good">Good</option><option value="damaged">Damaged</option><option value="lost">Lost</option></select>
                    <button class="btn btn-sm btn-success"><i class="bi bi-box-arrow-in-left"></i> Return</button></form>
            @endif</td></tr>
    @empty <x-empty colspan="6" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $issues->links() }}</div></div>
@endsection
