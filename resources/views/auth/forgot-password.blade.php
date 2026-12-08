@extends('layouts.public')
@section('title', 'Forgot Password')
@section('body')
<div class="container py-5" style="max-width:480px">
    <div class="card"><div class="card-body p-4">
        <h4 class="fw-bold text-navy">Forgot Password</h4>
        <p class="text-muted small">Enter your registered email address. A reset link will be emailed to you. If email is not configured, ask your administrator to reset your password from <em>Users</em>.</p>
        @if (session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
        <form method="POST" action="{{ route('password.email') }}">@csrf
            <div class="row g-3"><x-input name="email" label="Email" type="email" col="col-12" required /></div>
            <button class="btn btn-primary w-100 mt-3">Send Reset Link</button>
        </form>
        <a href="{{ route('login') }}" class="d-block text-center mt-3 small"><i class="bi bi-arrow-left"></i> Back to login</a>
    </div></div>
</div>
@endsection
