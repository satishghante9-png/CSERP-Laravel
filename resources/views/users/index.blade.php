@extends('layouts.app')
@section('title', 'Users')
@section('content')
<x-page-header title="Users" icon="people" :subtitle="$users->total().' user account(s)'">
    <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Add User</a>
</x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label">Search</label><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, email or username"></div>
    <div class="col-md-3"><label class="form-label">Role</label><select name="role" class="form-select" data-autosubmit><option value="">All roles</option>
        @foreach ($roles as $r)<option value="{{ $r->id }}" @selected(request('role') == $r->id)>{{ $r->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select" data-autosubmit><option value="">All</option>
        <option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select></div>
    <div class="col-auto"><button class="btn btn-navy"><i class="bi bi-search"></i> Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Name</th><th>Email / Username</th><th>Role(s)</th><th>College</th><th>Last Login</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    @forelse ($users as $u)
        <tr>
            <td class="fw-semibold">{{ $u->name }}</td>
            <td>{{ $u->email }}<div class="small text-muted">{{ $u->username }}</div></td>
            <td>@foreach ($u->roles as $r)<span class="badge bg-navy me-1">{{ $r->name }}</span>@endforeach</td>
            <td>{{ $u->college?->code ?? 'All' }}</td>
            <td class="small">{{ $u->last_login_at?->format('d-m-Y H:i') ?? 'Never' }}</td>
            <td>{!! status_badge($u->is_active ? 'active' : 'inactive', $u->is_active ? 'success' : 'secondary') !!}</td>
            <td class="table-actions">
                <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                @if ($u->id !== auth()->id())
                <form method="POST" action="{{ route('users.resetPassword', $u) }}" class="d-inline" data-confirm="Reset the password of {{ $u->name }}? A temporary password will be shown." data-confirm-color="warning">@csrf
                    <button class="btn btn-sm btn-outline-warning" title="Reset password"><i class="bi bi-key"></i></button></form>
                <form method="POST" action="{{ route('users.toggle', $u) }}" class="d-inline" data-confirm="{{ $u->is_active ? 'Deactivate' : 'Activate' }} {{ $u->name }}?" data-confirm-color="secondary">@csrf
                    <button class="btn btn-sm btn-outline-secondary" title="{{ $u->is_active ? 'Deactivate' : 'Activate' }}"><i class="bi bi-{{ $u->is_active ? 'pause-circle' : 'play-circle' }}"></i></button></form>
                <x-delete-button :action="route('users.destroy', $u)" />
                @endif
            </td>
        </tr>
    @empty <x-empty colspan="7" /> @endforelse
    </tbody></table></div>
    @if ($users->hasPages())<div class="card-footer bg-white">{{ $users->links() }}</div>@endif
</div>
@endsection
