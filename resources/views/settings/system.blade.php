@extends('layouts.app')
@section('title', 'System Information')
@section('content')
<x-page-header title="System Information" icon="info-circle"><a href="{{ route('settings.edit') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Settings</a></x-page-header>
<div class="row g-3">
    <div class="col-lg-7"><div class="card"><div class="card-header">Environment</div><table class="table mb-0">
        @foreach ($info as $k => $v)<tr><th class="w-50">{{ $k }}</th><td>{{ $v }}</td></tr>@endforeach</table></div></div>
    <div class="col-lg-5"><div class="card"><div class="card-header">PHP Extensions</div><div class="card-body">
        @foreach ($extensions as $e => $ok)<span class="badge {{ $ok ? 'bg-success' : 'bg-danger' }} me-1 mb-1">{{ $e }} {!! $ok ? '&#10003;' : '&#10007;' !!}</span>@endforeach
    </div></div>
    <div class="card mt-3"><div class="card-body small">CampusSetuERP v{{ config('campussetu.version') }}<br>Developed by <strong>SAISCOM – AI SaaS LAB</strong> · <a href="https://saiscom.in" target="_blank" rel="noopener">saiscom.in</a></div></div></div>
</div>
@endsection
