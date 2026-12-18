@props([
    'name',
    'label',
    'id' => null,
    'rows' => 3,
    'value' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
])

@php
    $areaId = $id ?? $name;
    $fieldError = $error ?? $errors->first($name);
@endphp

<div class="mb-3">
    <label for="{{ $areaId }}" class="form-label fw-medium">{{ $label }}</label>
    <textarea
        id="{{ $areaId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required @endif
        @if ($fieldError) aria-invalid="true" @endif
        {{ $attributes->merge(['class' => 'form-control' . ($fieldError ? ' is-invalid' : '')]) }}
    >{{ old($name, $value) }}</textarea>
    @if ($hint)
        <div class="form-text text-secondary-repara">{{ $hint }}</div>
    @endif
    @if ($fieldError)
        <div class="invalid-feedback d-block" role="alert">{{ $fieldError }}</div>
    @endif
</div>
