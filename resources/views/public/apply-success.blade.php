@extends('layouts.public')
@section('title', 'Application Submitted')
@section('body')
@include('public._header')
<div class="container py-5" style="max-width:640px"><div class="card text-center"><div class="card-body p-5">
    <i class="bi bi-check-circle-fill text-success" style="font-size:4rem"></i>
    <h3 class="fw-bold mt-3">Application Submitted Successfully</h3>
    <p class="text-muted">Thank you, {{ $app->full_name }}. Please note your application number.</p>
    <div class="display-6 fw-bold text-navy my-3">{{ $app->application_no }}</div>
    <p class="small">Course: {{ $app->course?->name }}</p>
    <p class="small text-muted">Use your application number and date of birth to check the status and re-upload any rejected document.</p>
    <a href="{{ route('apply.status') }}" class="btn btn-primary">Check Application Status</a>
</div></div></div>
@include('public._footer')
@endsection
