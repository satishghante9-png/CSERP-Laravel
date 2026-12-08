@extends('layouts.app')
@section('title', 'Apply Settings to Several Colleges')
@section('content')
@php($labels = ['admission' => 'Admission', 'receipt' => 'Receipts', 'library' => 'Library', 'exam' => 'Examinations', 'certificate' => 'Certificates', 'general' => 'General'])
<x-page-header title="Apply Settings to Several Colleges" icon="files" subtitle="Step 1 of 2: tick the fields and the colleges. Nothing is changed until you confirm the preview.">
    <a href="{{ route('settings.edit', ['tab' => $section]) }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Back to Settings</a>
</x-page-header>
<ul class="nav nav-tabs mb-3">
    @foreach ($sections as $k)<li class="nav-item"><a class="nav-link {{ $section === $k ? 'active' : '' }}" href="{{ route('settings.bulk', ['section' => $k]) }}">{{ $labels[$k] ?? ucfirst($k) }}</a></li>@endforeach
</ul>
<form method="POST" action="{{ route('settings.bulk.preview') }}">@csrf<input type="hidden" name="section" value="{{ $section }}">
<div class="row g-3">
    <div class="col-lg-7"><div class="card"><div class="card-header fw-semibold">1. Fields to apply <span class="text-muted small fw-normal">(only ticked fields are changed)</span></div><div class="card-body">
        @foreach ($fields as $key => $default)
            @php($old = old('values.'.$key, $defaults[$key]))
            <div class="border rounded p-2 mb-2">
                <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="fields[]" value="{{ $key }}" id="f_{{ $key }}" @checked(in_array($key, old('fields', []), true))>
                    <label class="form-check-label fw-semibold" for="f_{{ $key }}">{{ ucwords(str_replace('_', ' ', $key)) }}</label></div>
                @if ($key === 'online_admission_open')
                    <select name="values[{{ $key }}]" class="form-select form-select-sm"><option value="1" @selected($old == '1')>Open</option><option value="0" @selected($old == '0')>Closed</option></select>
                @elseif (in_array($key, ['admission_instructions', 'receipt_footer']))
                    <textarea name="values[{{ $key }}]" rows="2" class="form-control form-control-sm">{{ $old }}</textarea>
                @else
                    <input type="text" name="values[{{ $key }}]" value="{{ $old }}" class="form-control form-control-sm">
                @endif
                @error('values.'.$key)<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
        @endforeach
        @error('fields')<div class="text-danger small">{{ $message }}</div>@enderror
    </div></div></div>
    <div class="col-lg-5"><div class="card"><div class="card-header fw-semibold">2. Colleges</div><div class="card-body">
        @foreach ($colleges as $c)
            <div class="form-check"><input class="form-check-input" type="checkbox" name="colleges[]" value="{{ $c->id }}" id="c_{{ $c->id }}" @checked(in_array((string) $c->id, array_map('strval', old('colleges', [])), true))>
                <label class="form-check-label" for="c_{{ $c->id }}">{{ $c->code }} – {{ $c->name }}</label></div>
        @endforeach
        @error('colleges')<div class="text-danger small">{{ $message }}</div>@enderror
        @error('colleges.*')<div class="text-danger small">{{ $message }}</div>@enderror
        <p class="small text-muted mt-2 mb-0">Only colleges you are authorised for are listed.</p>
    </div></div>
    <button class="btn btn-primary mt-3 w-100"><i class="bi bi-eye me-1"></i>Preview changes</button></div>
</div>
</form>
@endsection
