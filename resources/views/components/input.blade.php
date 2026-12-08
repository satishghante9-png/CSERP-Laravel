@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'required' => false, 'col' => 'col-md-6', 'help' => null])
@php($id = $attributes->get('id', str_replace(['[', ']'], ['_', ''], $name)))
<div class="{{ $col }}">
    @if ($label)<label for="{{ $id }}" class="form-label {{ $required ? 'required' : '' }}">{{ $label }}</label>@endif
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" @if ($type !== 'file' && $type !== 'password') value="{{ old(str_replace(['[', ']'], ['.', ''], $name), $value) }}" @endif
        {{ $attributes->merge(['class' => 'form-control'.($errors->has($name) ? ' is-invalid' : '')]) }} @required($required)>
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
    @if ($help)<div class="form-text">{{ $help }}</div>@endif
</div>
