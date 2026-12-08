@extends('layouts.app')
@section('title', $user->exists ? 'Edit User' : 'Add User')
@section('content')
<x-page-header :title="$user->exists ? 'Edit User' : 'Add User'" icon="person-gear"><a href="{{ route('users.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a></x-page-header>
<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card"><div class="card-body">
    @csrf @if ($user->exists) @method('PUT') @endif
    <div class="row g-3">
        <x-input name="name" label="Full Name" :value="$user->name" required />
        <x-input name="email" label="Email (login)" type="email" :value="$user->email" required />
        <x-input name="username" label="Username (optional login)" :value="$user->username" />
        <x-input name="phone" label="Mobile" :value="$user->phone" />
        <x-select name="college_id" label="College" :options="$colleges->mapWithKeys(fn ($c) => [$c->id => $c->code.' – '.$c->name])" :value="$user->college_id"
            :placeholder="auth()->user()->isSuperAdmin() ? 'All colleges (Super / Trust Admin)' : '-- Select --'" :required="! auth()->user()->isSuperAdmin()" />
        <x-select name="employee_id" label="Linked Employee (optional)" :options="$employees->mapWithKeys(fn ($e) => [$e->id => $e->full_name.' ('.$e->employee_code.')'])" :value="$user->employee_id" />
        <x-input name="password" :label="$user->exists ? 'New Password (leave blank to keep)' : 'Password'" type="password" :required="! $user->exists" help="Minimum 8 characters with letters and numbers." />
        <x-input name="password_confirmation" label="Confirm Password" type="password" :required="! $user->exists" />
        <div class="col-12"><label class="form-label required">Roles</label>
            <div class="row g-2">
                @foreach ($roles as $r)
                    <div class="col-md-4 col-lg-3"><div class="form-check border rounded p-2 ps-4">
                        <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $r->id }}" id="role{{ $r->id }}" @checked(in_array($r->id, old('roles', $user->roles?->pluck('id')->all() ?? [])))>
                        <label class="form-check-label" for="role{{ $r->id }}"><strong>{{ $r->name }}</strong><div class="small text-muted">{{ $r->description }}</div></label></div></div>
                @endforeach
            </div>
            @error('roles')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6"><div class="form-check form-switch"><input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $user->is_active))><label class="form-check-label" for="is_active">Account active</label></div></div>
        @unless ($user->exists)
        <div class="col-md-6"><div class="form-check form-switch"><input type="hidden" name="must_change_password" value="0">
            <input class="form-check-input" type="checkbox" name="must_change_password" value="1" id="mcp" checked><label class="form-check-label" for="mcp">Must change password at first login</label></div></div>
        @endunless
    </div>
    <button class="btn btn-primary mt-4"><i class="bi bi-check2 me-1"></i>Save User</button>
</div></form>
@endsection
