@extends('layouts.app')
@section('title', 'System Settings')
@section('content')
@php($tab = request('tab', $college ? 'college' : 'admission'))
<x-page-header title="System Settings" icon="gear" :subtitle="$college ? 'Settings for '.$college->name : ($subtitle ?? 'Global default settings (select a college in the top bar to edit college-specific settings)')">
    @if ($canBulk ?? false)<a href="{{ route('settings.bulk', ['section' => in_array($tab, ['college', 'trust', 'academic_year'], true) ? 'admission' : $tab]) }}" class="btn btn-outline-primary"><i class="bi bi-files me-1"></i>Apply to several colleges</a>@endif
    <a href="{{ route('settings.system') }}" class="btn btn-light"><i class="bi bi-info-circle me-1"></i>System Information</a>
</x-page-header>
<ul class="nav nav-tabs mb-3">
    @php($tabs = array_filter(['college' => $college ? 'College Profile' : null, 'trust' => $college ? 'Trust Profile' : null, 'academic_year' => $college ? 'Academic Year' : null,
        'admission' => 'Admission', 'receipt' => 'Receipts', 'library' => 'Library', 'exam' => 'Examinations', 'certificate' => 'Certificates', 'general' => 'General']))
    @foreach ($tabs as $k => $label)<li class="nav-item"><a class="nav-link {{ $tab === $k ? 'active' : '' }}" href="?tab={{ $k }}">{{ $label }}</a></li>@endforeach
</ul>
<div class="card"><div class="card-body">
@if ($tab === 'college' && $college)
    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">@csrf @method('PUT')<input type="hidden" name="section" value="college">
        <div class="row g-3">
            <div class="col-12 d-flex align-items-center gap-3"><img id="clogo" src="{{ $college->logo ? asset($college->logo) : 'data:image/gif;base64,R0lGODlhAQABAAAAACw=' }}" style="height:80px;width:80px;object-fit:contain;border:1px solid #e2e8f0;border-radius:10px">
                <div><label class="form-label">College Logo</label><input type="file" name="logo" accept=".png,.jpg,.jpeg" class="form-control" data-preview="#clogo"><div class="form-text">Shown on sidebar, receipts, ID cards, certificates and reports.</div></div></div>
            <x-input name="name" label="College Name" :value="$college->name" required />
            <x-input name="short_name" label="Short Name" :value="$college->short_name" />
            <x-input name="university" label="Affiliated University" :value="$college->university" />
            <x-input name="affiliation" label="Affiliation / Accreditation" :value="$college->affiliation" />
            <x-input name="principal_name" label="Principal Name" :value="$college->principal_name" />
            <x-input name="phone" label="Phone" :value="$college->phone" />
            <x-input name="email" label="Email" type="email" :value="$college->email" />
            <x-input name="website" label="Website" :value="$college->website" />
            <x-textarea name="address" label="Address" :value="$college->address" col="col-md-6" />
            <x-input name="city" label="City" :value="$college->city" col="col-md-2" />
            <x-input name="state" label="State" :value="$college->state" col="col-md-2" />
            <x-input name="pincode" label="PIN" :value="$college->pincode" col="col-md-2" />
        </div><button class="btn btn-primary mt-3">Save College Profile</button></form>
@elseif ($tab === 'trust' && $college)
    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">@csrf @method('PUT')<input type="hidden" name="section" value="trust">
        <div class="row g-3">
            <div class="col-12 d-flex align-items-center gap-3"><img id="tlogo" src="{{ $trust?->logo ? asset($trust->logo) : 'data:image/gif;base64,R0lGODlhAQABAAAAACw=' }}" style="height:80px;width:80px;object-fit:contain;border:1px solid #e2e8f0;border-radius:10px">
                <div><label class="form-label">Trust Logo</label><input type="file" name="trust_logo" accept=".png,.jpg,.jpeg" class="form-control" data-preview="#tlogo"></div></div>
            <x-input name="trust_name" label="Trust Name" :value="$trust?->name" required />
            <x-input name="registration_no" label="Registration No" :value="$trust?->registration_no" />
            <x-input name="chairman_name" label="Chairman" :value="$trust?->chairman_name" />
            <x-input name="trust_phone" label="Phone" :value="$trust?->phone" />
            <x-input name="trust_email" label="Email" type="email" :value="$trust?->email" />
            <x-textarea name="trust_address" label="Address" :value="$trust?->address" />
        </div><button class="btn btn-primary mt-3">Save Trust Profile</button></form>
@elseif ($tab === 'academic_year' && $college)
    <form method="POST" action="{{ route('settings.update') }}">@csrf @method('PUT')<input type="hidden" name="section" value="academic_year">
        <div class="row g-3"><x-select name="academic_year_id" label="Current Academic Year" :options="$years->pluck('name', 'id')" :value="$years->firstWhere('is_current', true)?->id" required /></div>
        <p class="small text-muted mt-2">Add new academic years under <a href="{{ route('masters.index', 'academic-years') }}">Academics → Academic Years</a>.</p>
        <button class="btn btn-primary">Set Current Year</button></form>
@else
    <form method="POST" action="{{ route('settings.update') }}">@csrf @method('PUT')<input type="hidden" name="section" value="{{ $tab }}">
        <fieldset @disabled(! ($canSave ?? true))><div class="row g-3">
        @foreach ($groups[$tab] ?? [] as $key => $default)
            @if ($key === 'online_admission_open')
                <div class="col-md-6"><div class="form-check form-switch mt-4"><input type="hidden" name="{{ $key }}" value="0"><input class="form-check-input" type="checkbox" name="{{ $key }}" value="1" id="{{ $key }}" @checked($values[$key] == '1')><label class="form-check-label" for="{{ $key }}">Online admission form open</label></div></div>
            @elseif (in_array($key, ['admission_instructions', 'receipt_footer']))
                <x-textarea :name="$key" :label="ucwords(str_replace('_', ' ', $key))" :value="$values[$key]" />
            @else
                <x-input :name="$key" :label="ucwords(str_replace('_', ' ', $key))" :value="$values[$key]" :help="str_contains($key, 'format') ? 'Placeholders: {CODE} college code, {YEAR} {YY} year, {SEQ:5} running number' : null" />
            @endif
        @endforeach
        </div></fieldset>
        @if ($canSave ?? true)<button class="btn btn-primary mt-3">{{ $college ? 'Save Settings for this College' : 'Save Installation Defaults' }}</button>
        @else<div class="alert alert-info small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Showing installation defaults. To change a college's settings, select the college in the top bar. To change chosen fields in several colleges, use <strong>Apply to several colleges</strong>.</div>@endif
        </form>
@endif
</div></div>
@endsection
