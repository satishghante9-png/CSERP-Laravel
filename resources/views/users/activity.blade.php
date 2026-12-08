@extends('layouts.app')
@section('title', 'Audit Logs')
@section('content')
<x-page-header title="Audit / Activity Logs" icon="journal-check" subtitle="Every important action is recorded with user, time and IP address." />
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">Search</label><input type="search" name="q" value="{{ request('q') }}" class="form-control"></div>
    <div class="col-md-2"><label class="form-label">Module</label><select name="module" class="form-select" data-autosubmit><option value="">All</option>
        @foreach ($modules as $m)<option value="{{ $m }}" @selected(request('module') === $m)>{{ ucfirst($m) }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
    <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
    <div class="col-auto"><button class="btn btn-navy">Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-sm table-hover">
    <thead><tr><th>Date / Time</th><th>User</th><th>Module</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
    <tbody>@forelse ($logs as $l)
        <tr><td class="text-nowrap">{{ $l->created_at?->format('d-m-Y H:i:s') }}</td><td>{{ $l->user?->name ?? 'System' }}</td>
            <td><span class="badge bg-light text-dark border">{{ $l->module }}</span></td><td>{{ $l->action }}</td><td>{{ $l->description }}</td><td class="small">{{ $l->ip_address }}</td></tr>
    @empty <x-empty colspan="6" /> @endforelse</tbody></table></div>
    <div class="card-footer bg-white">{{ $logs->links() }}</div></div>
@endsection
