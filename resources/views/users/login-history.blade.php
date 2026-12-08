@extends('layouts.app')
@section('title', 'Login History')
@section('content')
<x-page-header title="Login History" icon="clock-history" />
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label">Login</label><input type="search" name="q" value="{{ request('q') }}" class="form-control"></div>
    <div class="col-md-3"><label class="form-label">Status</label><select name="status" class="form-select" data-autosubmit><option value="">All</option>
        @foreach (['success', 'failed', 'locked', 'logout'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
    <div class="col-auto"><button class="btn btn-navy">Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-sm table-hover">
    <thead><tr><th>Date / Time</th><th>User</th><th>Login used</th><th>Status</th><th>IP Address</th><th>Browser</th></tr></thead>
    <tbody>@forelse ($rows as $r)
        <tr><td>{{ $r->created_at?->format('d-m-Y H:i:s') }}</td><td>{{ $r->user?->name ?? '-' }}</td><td>{{ $r->login }}</td>
            <td>{!! status_badge($r->status, ['success' => 'success', 'failed' => 'danger', 'locked' => 'warning', 'logout' => 'secondary'][$r->status] ?? 'secondary') !!}</td>
            <td>{{ $r->ip_address }}</td><td class="small text-muted text-truncate" style="max-width:280px">{{ $r->user_agent }}</td></tr>
    @empty <x-empty colspan="6" /> @endforelse</tbody></table></div>
    <div class="card-footer bg-white">{{ $rows->links() }}</div></div>
@endsection
