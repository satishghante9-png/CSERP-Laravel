@extends('layouts.app')
@section('title', ($record->exists ? 'Edit ' : 'Add ').$cfg['title'])
@section('content')
<x-page-header :title="($record->exists ? 'Edit – ' : 'Add – ').$cfg['title']" :icon="$cfg['icon']">
    <a href="{{ route('masters.index', $type) }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Back</a>
</x-page-header>
@if ($cfg['scoped'] && ! $record->exists && ! active_college_id())<x-require-college />@endif
<div class="card"><div class="card-body">
    <form method="POST" enctype="multipart/form-data" action="{{ $record->exists ? route('masters.update', [$type, $record->id]) : route('masters.store', $type) }}">
        @csrf
        @if ($record->exists) @method('PUT') @endif
        <div class="row g-3">
            @foreach ($cfg['fields'] as $name => $f)
                @php($ftype = $f['type'] ?? 'text')
                @php($value = $record->exists ? $record->{$name} : ($f['default'] ?? null))
                @php($value = $value instanceof \DateTimeInterface ? $value->format($ftype === 'date' ? 'Y-m-d' : 'H:i') : $value)
                @php($required = str_contains($f['rules'] ?? '', 'required'))
                @switch($ftype)
                    @case('select')
                        <x-select :name="$name" :label="$f['label']" :options="$options[$name]" :value="$value" :required="$required" :help="$f['help'] ?? null"
                            :data-depends="isset($f['depends']) ? '#'.$f['depends'] : null"
                            :data-source="isset($f['depends']) ? route('masters.options', $f['source']).'?parent=' : null" />
                        @break
                    @case('textarea')
                        <x-textarea :name="$name" :label="$f['label']" :value="$value" :required="$required" :rows="$f['rows'] ?? 3" />
                        @if (! empty($f['help']))<div class="col-12 form-text mt-0">{{ $f['help'] }}</div>@endif
                        @break
                    @case('checkbox')
                        <div class="col-md-6 d-flex align-items-end"><div class="form-check form-switch mb-2">
                            <input type="hidden" name="{{ $name }}" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" name="{{ $name }}" id="{{ $name }}" value="1" @checked(old($name, $value))>
                            <label class="form-check-label" for="{{ $name }}">{{ $f['label'] }}</label></div></div>
                        @break
                    @case('image')
                        <div class="col-md-6"><label class="form-label">{{ $f['label'] }}</label>
                            <div class="d-flex align-items-center gap-3">
                                <img id="prev_{{ $name }}" src="{{ $value ? asset($value) : 'data:image/gif;base64,R0lGODlhAQABAAAAACw=' }}" style="height:60px;width:60px;object-fit:contain;border:1px solid #e2e8f0;border-radius:8px">
                                <input type="file" name="{{ $name }}" accept=".jpg,.jpeg,.png" class="form-control @error($name) is-invalid @enderror" data-preview="#prev_{{ $name }}">
                            </div>
                            @error($name)<div class="text-danger small">{{ $message }}</div>@enderror
                            <div class="form-text">JPG or PNG, maximum 2 MB.</div></div>
                        @break
                    @default
                        <x-input :name="$name" :label="$f['label']" :type="$ftype" :value="$value" :required="$required" :step="$f['step'] ?? null" :help="$f['help'] ?? null" />
                @endswitch
            @endforeach
        </div>
        <div class="mt-4 d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save</button>
            <a href="{{ route('masters.index', $type) }}" class="btn btn-light">Cancel</a>
        </div>
    </form>
</div></div>
@endsection
