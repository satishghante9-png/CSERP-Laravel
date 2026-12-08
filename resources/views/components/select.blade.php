@props(['name', 'label' => null, 'options' => [], 'value' => null, 'required' => false, 'col' => 'col-md-6', 'placeholder' => '-- Select --', 'help' => null])
@php($id = $attributes->get('id', $name))
@php($current = old($name, $value))
<div class="{{ $col }}">
    @if ($label)<label for="{{ $id }}" class="form-label {{ $required ? 'required' : '' }}">{{ $label }}</label>@endif
    <select name="{{ $name }}" id="{{ $id }}" {{ $attributes->merge(['class' => 'form-select'.($errors->has($name) ? ' is-invalid' : '')]) }} @required($required) data-selected="{{ is_array($current) ? '' : $current }}">
        @if ($placeholder !== false)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $k => $v)
            <option value="{{ $k }}" @selected((string) $current === (string) $k)>{{ $v }}</option>
        @endforeach
    </select>
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
    @if ($help)<div class="form-text">{{ $help }}</div>@endif
</div>
