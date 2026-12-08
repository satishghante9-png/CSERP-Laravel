<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | CampusSetuERP</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/campussetu.css') }}?v={{ config('campussetu.version') }}">
</head>
<body>
@yield('body')
<div id="cs-loader"><div class="spinner-border" role="status"></div></div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/campussetu.js') }}?v={{ config('campussetu.version') }}"></script>
@stack('scripts')
</body>
</html>
