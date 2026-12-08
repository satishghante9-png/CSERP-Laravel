@extends('layouts.public')
@section('title', 'Reset Password')
@section('body')
<div class="container py-5" style="max-width:480px">
    <div class="card"><div class="card-body p-4">
        <h4 class="fw-bold text-navy mb-3">Set a New Password</h4>
        <form method="POST" action="{{ route('password.update') }}">@csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="row g-3">
                <x-input name="email" label="Email" type="email" :value="$email" col="col-12" required />
                <x-input name="password" label="New Password" type="password" col="col-12" required help="Minimum 8 characters with letters and numbers." />
                <x-input name="password_confirmation" label="Confirm Password" type="password" col="col-12" required />
            </div>
            <button class="btn btn-primary w-100 mt-3">Reset Password</button>
        </form>
    </div></div>
</div>
@endsection
