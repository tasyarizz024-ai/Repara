@props([
    'name',
    'label',
    'id' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
])

@php
    $selectId = $id ?? $name;
    $fieldError = $error ?? $errors->first($name);
    $currentValue = old($name, $selected);
@endphp

<div class="mb-3">
    <label for="{{ $selectId }}" class="form-label fw-medium">{{ $label }}</label>
    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @if ($required) required @endif
        @if ($fieldError) aria-invalid="true" @endif
        {{ $attributes->merge(['class' => 'form-select' . ($fieldError ? ' is-invalid' : '')]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected((string) $currentValue === (string) $optValue)>
                {{ $optLabel }}
            </option>
        @endforeach
    </select>
    @if ($hint)
        <div class="form-text text-secondary-repara">{{ $hint }}</div>
    @endif
    @if ($fieldError)
        <div class="invalid-feedback d-block" role="alert">{{ $fieldError }}</div>
    @endif
</div>
