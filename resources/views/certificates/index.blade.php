@extends('layouts.app')
@section('title', 'Certificates')
@section('content')
<x-page-header title="Certificates" icon="patch-check">
    @if (session('print_certificate'))<a href="{{ session('print_certificate') }}" target="_blank" class="btn btn-success"><i class="bi bi-printer me-1"></i>Print Certificate</a>@endif
    @if (can_access('certificates.issue'))<a href="{{ route('certificates.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Issue Certificate</a>@endif
</x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label">Search</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Certificate no, admission no, name"></div>
    <div class="col-md-3"><label class="form-label">Type</label><select name="certificate_type_id" class="form-select" data-autosubmit><option value="">All</option>@foreach ($types as $id => $n)<option value="{{ $id }}" @selected(request('certificate_type_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Search</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Certificate No</th><th>Type</th><th>Student</th><th>Date</th><th>Purpose</th><th>Issued by</th><th>Status</th><th class="text-end"></th></tr></thead>
    <tbody>@forelse ($certificates as $c)
        <tr><td class="fw-semibold">{{ $c->certificate_no }}</td><td>{{ $c->type?->name }}</td><td>{{ $c->student?->full_name }}<div class="small text-muted">{{ $c->student?->admission_no }}</div></td>
            <td>{{ $c->issue_date?->format('d-m-Y') }}</td><td>{{ $c->purpose }}</td><td class="small">{{ $c->issuer?->name }}</td>
            <td>{!! status_badge($c->status) !!} @if ($c->status === 'cancelled')<div class="small text-muted">{{ $c->extra['cancel_reason'] ?? '' }}</div>@endif</td>
            <td class="table-actions"><a href="{{ route('certificates.pdf', $c) }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-printer"></i></a>
                @if ($c->status === 'issued' && can_access('certificates.issue'))
                <form method="POST" action="{{ route('certificates.cancel', $c) }}" class="d-inline" data-confirm="Cancel certificate {{ $c->certificate_no }}?" data-confirm-prompt="Reason for cancellation">@csrf<input type="hidden" name="reason"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button></form>
                @endif</td></tr>
    @empty <x-empty colspan="8" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $certificates->links() }}</div></div>
@endsection
