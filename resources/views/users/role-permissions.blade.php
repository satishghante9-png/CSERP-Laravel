@extends('layouts.app')
@section('title', 'Role Permissions')
@section('content')
<x-page-header :title="'Permissions – '.$role->name" icon="sliders"><a href="{{ route('roles.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a></x-page-header>
@php($has = $role->permissions->pluck('id')->all())
<form method="POST" action="{{ route('roles.update', $role) }}">@csrf @method('PUT')
    <div class="row g-3">
        @foreach ($modules as $module => $perms)
            <div class="col-md-6 col-xl-4"><div class="card h-100"><div class="card-header">{{ $module }}</div><div class="card-body">
                @foreach ($perms as $p)
                    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $p->id }}" id="p{{ $p->id }}" @checked(in_array($p->id, $has))>
                        <label class="form-check-label" for="p{{ $p->id }}">{{ $p->name }}<div class="small text-muted">{{ $p->slug }}</div></label></div>
                @endforeach
            </div></div></div>
        @endforeach
    </div>
    <button class="btn btn-primary mt-3"><i class="bi bi-check2 me-1"></i>Save Permissions</button>
</form>
@endsection
