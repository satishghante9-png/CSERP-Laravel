@extends('layouts.app')
@section('title', 'Email / SMS Log')
@section('content')
<x-page-header title="Email / SMS Log" icon="envelope-paper"><a href="{{ route('notifications.manage') }}" class="btn btn-light">Back</a></x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-2"><label class="form-label">Channel</label><select name="channel" class="form-select" data-autosubmit><option value="">All</option><option value="email" @selected(request('channel') === 'email')>Email</option><option value="sms" @selected(request('channel') === 'sms')>SMS</option></select></div>
    <div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select" data-autosubmit><option value="">All</option>@foreach (['queued', 'sent', 'failed'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-sm table-hover">
    <thead><tr><th>Time</th><th>Channel</th><th>Recipient</th><th>Subject / Message</th><th>Status</th><th>Gateway response</th></tr></thead>
    <tbody>@forelse ($logs as $l)
        <tr><td class="small">{{ $l->created_at->format('d-m-Y H:i') }}</td><td>{{ strtoupper($l->channel) }}</td><td>{{ $l->recipient }}</td>
            <td class="small"><strong>{{ $l->subject }}</strong> {{ Str::limit($l->body, 90) }}</td><td>{!! status_badge($l->status, ['sent' => 'success', 'failed' => 'danger'][$l->status] ?? 'secondary') !!}</td>
            <td class="small text-muted">{{ Str::limit($l->provider_response, 80) }}</td></tr>
    @empty <x-empty colspan="6" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $logs->links() }}</div></div>
@endsection
