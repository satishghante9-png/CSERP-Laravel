@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<x-page-header title="Notifications" icon="bell">
    <form method="POST" action="{{ route('notifications.readAll') }}">@csrf<button class="btn btn-light"><i class="bi bi-check2-all me-1"></i>Mark all read</button></form>
    @if (can_access('notifications.manage'))<a href="{{ route('notifications.create') }}" class="btn btn-primary"><i class="bi bi-send me-1"></i>New Notification</a>@endif
</x-page-header>
<div class="card"><div class="list-group list-group-flush">
@forelse ($notifications as $n)
    <div class="list-group-item d-flex gap-3 {{ $n->is_read ? '' : 'bg-light' }}">
        <div class="pt-1"><i class="bi bi-{{ ['success' => 'check-circle', 'warning' => 'exclamation-triangle', 'danger' => 'x-octagon'][$n->type] ?? 'info-circle' }} fs-4 text-{{ $n->type }}"></i></div>
        <div class="flex-grow-1">
            <div class="d-flex justify-content-between"><strong>{{ $n->title }}</strong><span class="small text-muted">{{ $n->created_at->diffForHumans() }}</span></div>
            <div class="text-body" style="white-space: pre-line">{{ $n->message }}</div>
            <div class="small text-muted">{{ $n->creator?->name }}</div>
        </div>
        @unless ($n->is_read)<form method="POST" action="{{ route('notifications.read', $n) }}">@csrf<button class="btn btn-sm btn-outline-secondary" title="Mark read"><i class="bi bi-check2"></i></button></form>@endunless
    </div>
@empty <x-empty message="No notifications." icon="bell-slash" /> @endforelse
</div><div class="card-footer bg-white">{{ $notifications->links() }}</div></div>
@endsection
