@extends('layouts.app')
@section('title', 'Manage Notifications')
@section('content')
<x-page-header title="Manage Notifications" icon="megaphone">
    <a href="{{ route('notifications.messages') }}" class="btn btn-light"><i class="bi bi-envelope me-1"></i>Email / SMS Log</a>
    <a href="{{ route('notifications.create') }}" class="btn btn-primary"><i class="bi bi-send me-1"></i>New Notification</a>
</x-page-header>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Date</th><th>Title</th><th>College</th><th>Audience</th><th>Channels</th><th>Read by</th><th>By</th><th></th></tr></thead>
    <tbody>@forelse ($notifications as $n)
        <tr><td class="small">{{ $n->created_at->format('d-m-Y H:i') }}</td><td><span class="badge bg-{{ $n->type }} me-1">&nbsp;</span>{{ $n->title }}<div class="small text-muted">{{ Str::limit($n->message, 80) }}</div></td>
            <td>{{ $n->college?->code ?? 'All colleges' }}</td><td>{{ ucfirst($n->audience) }} {{ $n->role ? '('.$n->role->name.')' : '' }}</td>
            <td>{!! $n->send_email ? '<i class="bi bi-envelope" title="Email"></i>' : '' !!} {!! $n->send_sms ? '<i class="bi bi-phone" title="SMS"></i>' : '' !!} <i class="bi bi-bell" title="In-app"></i></td>
            <td>{{ $n->readers_count }}</td><td class="small">{{ $n->creator?->name }}</td>
            <td class="table-actions"><x-delete-button :action="route('notifications.destroy', $n)" /></td></tr>
    @empty <x-empty colspan="8" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $notifications->links() }}</div></div>
@endsection
