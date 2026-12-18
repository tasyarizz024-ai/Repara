@props([
    'name',
    'label',
    'id' => null,
    'checked' => false,
    'switch' => false,
    'hint' => null,
    'required' => false,
])

@php
    $boxId = $id ?? $name;
@endphp

<div class="form-check {{ $switch ? 'form-switch' : '' }} mb-3">
    <input
        id="{{ $boxId }}"
        name="{{ $name }}"
        type="checkbox"
        value="1"
        @checked(old($name, $checked))
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'form-check-input']) }}
    >
    <label class="form-check-label" for="{{ $boxId }}">{{ $label }}</label>
    @if ($hint)
        <div class="form-text text-secondary-repara">{{ $hint }}</div>
    @endif
</div>
