@extends('layouts.app')
@section('title', 'Roles & Permissions')
@section('content')
<x-page-header title="Roles & Permissions" icon="shield-lock" subtitle="Control which modules each role can access." />
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Role</th><th>Description</th><th>Users</th><th>Permissions</th><th class="text-end">Actions</th></tr></thead>
    <tbody>@foreach ($roles as $r)
        <tr><td class="fw-semibold">{{ $r->name }}</td><td class="text-muted">{{ $r->description }}</td><td>{{ $r->users_count }}</td>
            <td>{{ $r->slug === 'super-admin' ? 'All' : $r->permissions_count }}</td>
            <td class="table-actions">@if ($r->slug !== 'super-admin')<a href="{{ route('roles.edit', $r) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-sliders"></i> Permissions</a>@endif</td></tr>
    @endforeach</tbody></table></div></div>
@endsection
