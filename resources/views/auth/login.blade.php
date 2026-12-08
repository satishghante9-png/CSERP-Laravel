@extends('layouts.public')
@section('title', 'Login')
@section('body')
<div class="auth-wrap">
    <div class="auth-side">
        <div class="d-flex align-items-center gap-2"><span class="logo-mark" style="width:42px;height:42px;border-radius:10px;background:#0D9488;display:grid;place-items:center;font-weight:800">CS</span>
            <span class="fs-5 fw-bold">CampusSetuERP</span></div>
        <div>
            <h1>Complete College<br>Management ERP</h1>
            <p class="text-white-50 mb-4">Admissions, students, academics, examinations, fees, accounts, HR, library and certificates — in one secure platform.</p>
            <div class="feature"><i class="bi bi-shield-check fs-5"></i> Role-based secure access for 14 user roles</div>
            <div class="feature"><i class="bi bi-buildings fs-5"></i> Multi-trust, multi-college, multi-campus</div>
            <div class="feature"><i class="bi bi-receipt fs-5"></i> Transaction-safe fee collection with PDF receipts</div>
            <div class="feature"><i class="bi bi-database-check fs-5"></i> Built-in backup &amp; restore</div>
        </div>
        <div class="small text-white-50">Developed by <a href="https://saiscom.in" class="text-white" target="_blank" rel="noopener">SAISCOM – AI SaaS LAB</a> &middot; saiscom.in</div>
    </div>
    <div class="auth-form">
        <div class="inner">
            <h3 class="fw-bold text-navy mb-1">Welcome back</h3>
            <p class="text-muted mb-4">Sign in to continue to your ERP dashboard.</p>
            @if (session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
            @if ($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('login.attempt') }}" autocomplete="off">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="login">Email or Username</label>
                    <div class="input-group"><span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="login" id="login" value="{{ old('login') }}" class="form-control" required autofocus></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group"><span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" id="password" class="form-control" required></div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label small" for="remember">Remember me</label></div>
                    <a href="{{ route('password.request') }}" class="small">Forgot password?</a>
                </div>
                <button class="btn btn-primary w-100 py-2 fw-semibold"><i class="bi bi-box-arrow-in-right me-1"></i> Sign In</button>
            </form>
            <hr class="my-4">
            <div class="d-grid gap-2">
                <a href="{{ route('apply.form') }}" class="btn btn-outline-primary"><i class="bi bi-pencil-square me-1"></i> Apply for Admission Online</a>
                <a href="{{ route('apply.status') }}" class="btn btn-light"><i class="bi bi-search me-1"></i> Check Application Status</a>
            </div>
        </div>
    </div>
</div>
@endsection
