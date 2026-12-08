<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ $activeCollege?->short_name ?: config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/campussetu.css') }}?v={{ config('campussetu.version') }}">
    @stack('styles')
</head>
<body>
@php($user = auth()->user())
<aside class="cs-sidebar">
    <a href="{{ route('dashboard') }}" class="cs-brand">
        @if ($activeCollege?->logo)
            <img src="{{ asset($activeCollege->logo) }}" alt="logo">
        @else
            <span class="logo-mark">CS</span>
        @endif
        <span class="brand-text">
            <div class="title">CampusSetuERP</div>
            <div class="subtitle text-truncate" style="max-width:170px">{{ $activeCollege?->short_name ?: ($activeCollege?->name ?? 'College Management ERP') }}</div>
        </span>
    </a>
    @include('layouts.partials.menu')
    <div class="cs-sidebar-footer">
        Developed by <a href="https://saiscom.in" target="_blank" rel="noopener">SAISCOM – AI SaaS LAB</a><br>v{{ config('campussetu.version') }}
    </div>
</aside>
<div class="cs-backdrop"></div>

<div class="cs-main">
    <header class="cs-topbar">
        <button class="btn-icon" data-cs-toggle="sidebar" type="button" aria-label="Toggle menu"><i class="bi bi-list fs-5"></i></button>

        @if ($switchableColleges->count())
            <form method="POST" action="{{ route('college.switch') }}" class="d-none d-md-block" data-no-loader>
                @csrf
                <select name="college_id" class="form-select form-select-sm" style="min-width:240px" onchange="this.form.submit()" aria-label="Active college">
                    <option value="">All Colleges</option>
                    @foreach ($switchableColleges as $c)
                        <option value="{{ $c->id }}" @selected($activeCollege?->id === $c->id)>{{ $c->code }} – {{ $c->name }}</option>
                    @endforeach
                </select>
            </form>
        @else
            <div class="d-none d-md-block fw-semibold text-navy text-truncate">{{ $activeCollege?->name }}</div>
        @endif

        <div class="ms-auto d-flex align-items-center gap-2">
            <a href="{{ route('notifications.index') }}" class="btn-icon" title="Notifications">
                <i class="bi bi-bell"></i>
                @if ($unreadNotifications)
                    <span class="badge rounded-pill bg-danger badge-dot">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                @endif
            </a>
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center gap-2 text-dark" data-bs-toggle="dropdown">
                    <span class="avatar">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <span class="d-none d-sm-block lh-sm">
                        <span class="fw-semibold d-block small">{{ $user->name }}</span>
                        <span class="text-muted" style="font-size:.72rem">{{ $user->primaryRoleName() }}</span>
                    </span>
                    <i class="bi bi-chevron-down small text-muted"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li><h6 class="dropdown-header">{{ $user->email }}</h6></li>
                    <li><a class="dropdown-item" href="{{ route('password.change') }}"><i class="bi bi-key me-2"></i>Change Password</a></li>
                    <li><a class="dropdown-item" href="{{ route('notifications.index') }}"><i class="bi bi-bell me-2"></i>Notifications</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <main class="cs-content">
        @include('licence.banner')
        @yield('content')
    </main>

    <footer class="cs-footer d-flex flex-wrap justify-content-between gap-2">
        <span>&copy; {{ date('Y') }} {{ $activeCollege?->name ?? 'CampusSetuERP' }}</span>
        <span>CampusSetuERP v{{ config('campussetu.version') }} &middot; Developed by <a href="https://saiscom.in" target="_blank" rel="noopener">SAISCOM – AI SaaS LAB</a></span>
    </footer>
</div>

{{-- Notifications (toasts) --}}
<div class="toast-container position-fixed top-0 end-0 p-3">
    @foreach (['success' => 'check-circle-fill', 'error' => 'x-circle-fill', 'warning' => 'exclamation-triangle-fill', 'info' => 'info-circle-fill'] as $type => $icon)
        @if (session($type))
            <div class="toast align-items-center text-bg-{{ $type === 'error' ? 'danger' : $type }} border-0" role="alert">
                <div class="d-flex"><div class="toast-body"><i class="bi bi-{{ $icon }} me-2"></i>{{ session($type) }}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>
            </div>
        @endif
    @endforeach
    @if ($errors->any())
        <div class="toast align-items-center text-bg-danger border-0" role="alert">
            <div class="d-flex"><div class="toast-body"><i class="bi bi-x-circle-fill me-2"></i>{{ $errors->first() }}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>
        </div>
    @endif
</div>

{{-- Confirmation dialog --}}
<div class="modal fade" id="cs-confirm" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="bi bi-question-circle text-warning me-2"></i>Please confirm</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><p class="confirm-message mb-0"></p><div class="confirm-prompt mt-3 d-none"><label class="form-label required confirm-prompt-label"></label><textarea class="form-control confirm-prompt-input" rows="2" maxlength="500"></textarea><div class="invalid-feedback">Please enter a reason (at least 5 characters).</div></div></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger confirm-ok">Yes, continue</button>
            </div>
        </div>
    </div>
</div>

<div id="cs-loader"><div class="text-center"><div class="spinner-border" role="status"></div><div class="mt-2 small text-muted">Please wait…</div></div></div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/campussetu.js') }}?v={{ config('campussetu.version') }}"></script>
@stack('scripts')
</body>
</html>
