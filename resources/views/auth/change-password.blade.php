@extends('layouts.app')
@section('title', 'Change Password')
@section('content')
<x-page-header title="Change Password" icon="key" />
<div class="card" style="max-width:520px"><div class="card-body">
    @if (session('warning'))<div class="alert alert-warning py-2">{{ session('warning') }}</div>@endif
    <form method="POST" action="{{ route('password.change.update') }}">@csrf
        <div class="row g-3">
            <x-input name="current_password" label="Current Password" type="password" col="col-12" required />
            <x-input name="password" label="New Password" type="password" col="col-12" required help="Minimum 8 characters with letters and numbers." />
            <x-input name="password_confirmation" label="Confirm New Password" type="password" col="col-12" required />
        </div>
        <button class="btn btn-primary mt-3"><i class="bi bi-check2 me-1"></i>Update Password</button>
    </form>
</div></div>
@endsection
