@props(['name', 'label' => null, 'value' => null, 'required' => false, 'col' => 'col-12', 'rows' => 3])
<div class="{{ $col }}">
    @if ($label)<label for="{{ $name }}" class="form-label {{ $required ? 'required' : '' }}">{{ $label }}</label>@endif
    <textarea name="{{ $name }}" id="{{ $name }}" rows="{{ $rows }}" {{ $attributes->merge(['class' => 'form-control'.($errors->has($name) ? ' is-invalid' : '')]) }} @required($required)>{{ old($name, $value) }}</textarea>
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
