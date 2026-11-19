@props(['name', 'label', 'type' => 'text', 'value' => null, 'col' => 'col-md-6'])
<div class="{{ $col }}">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <input type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : old($name, $value) }}"
           {{ $attributes->merge(['class' => 'form-control'.($errors->has($name) ? ' is-invalid' : '')]) }}>
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
