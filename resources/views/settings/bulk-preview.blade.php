@extends('layouts.app')
@section('title', 'Preview: Apply Settings')
@section('content')
<x-page-header title="Preview: Apply Settings to Several Colleges" icon="eye" :subtitle="'Step 2 of 2: '.count($fields).' field(s) in '.count($rows).' college(s). Nothing has been changed yet.'">
    <a href="{{ route('settings.bulk', ['section' => $section]) }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Change selection</a>
</x-page-header>
<div class="alert alert-warning small"><i class="bi bi-exclamation-triangle me-1"></i>Only the fields and colleges listed below will be changed. All other settings and colleges stay as they are.</div>
@foreach ($rows as $row)
    <div class="card mb-3"><div class="card-header fw-semibold">{{ $row['college']->code }} – {{ $row['college']->name }}</div>
    <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Field</th><th>Current value</th><th>New value</th><th></th></tr></thead>
        <tbody>
        @foreach ($row['fields'] as $key => $f)
            <tr>
                <td>{{ ucwords(str_replace('_', ' ', $key)) }}</td>
                <td>{{ $f['current'] }} @unless ($f['own'])<span class="badge text-bg-light">default</span>@endunless</td>
                <td class="fw-semibold">{{ $f['new'] }}</td>
                <td>@if ((string) $f['current'] === (string) $f['new'])<span class="text-muted small">no change</span>@else<span class="badge text-bg-warning">will change</span>@endif</td>
            </tr>
        @endforeach
        </tbody>
    </table></div></div>
@endforeach
<form method="POST" action="{{ route('settings.bulk.apply') }}" class="card"><div class="card-body">@csrf
    <input type="hidden" name="section" value="{{ $section }}"><input type="hidden" name="token" value="{{ $token }}">
    @foreach ($fields as $key)<input type="hidden" name="fields[]" value="{{ $key }}"><input type="hidden" name="values[{{ $key }}]" value="{{ $values[$key] }}">@endforeach
    @foreach ($collegeIds as $id)<input type="hidden" name="colleges[]" value="{{ $id }}">@endforeach
    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="confirm" value="1" id="confirm" required>
        <label class="form-check-label" for="confirm">I have checked the preview and want to apply these {{ count($fields) }} field(s) to these {{ count($rows) }} college(s).</label></div>
    @error('confirm')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
    <button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Apply changes</button>
    <a href="{{ route('settings.edit', ['tab' => $section]) }}" class="btn btn-light">Cancel</a>
</div></form>
@endsection
