@props([
    'name',
    'label',
    'id' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'error' => null,
    'icon' => null,
    'reveal' => false,
    'required' => false,
])

@php
    $inputId = $id ?? $name;
    $fieldError = $error ?? $errors->first($name);
    $inputClasses = 'form-control';
    if ($icon) {
        $inputClasses .= ' has-icon';
    }
    if ($reveal) {
        $inputClasses .= ' has-toggle';
    }
    if ($fieldError) {
        $inputClasses .= ' is-invalid';
    }
    $describedBy = collect([
        $hint ? "{$inputId}-hint" : null,
        $fieldError ? "{$inputId}-error" : null,
    ])->filter()->implode(' ');
@endphp

<div class="mb-3">
    <label for="{{ $inputId }}" class="form-label fw-medium">
        {{ $label }}
        @if ($required)
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>

    <div class="repara-input-wrap">
        @if ($icon)
            <i class="bi {{ $icon }} repara-input-icon" aria-hidden="true"></i>
        @endif

        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            @if ($required) required @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($fieldError) aria-invalid="true" @endif
            {{ $attributes->merge(['class' => $inputClasses]) }}
        >

        @if ($reveal)
            <button
                type="button"
                class="repara-toggle-btn"
                data-reveal-password
                aria-label="Tampilkan kata sandi"
                aria-pressed="false"
            >
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        @endif
    </div>

    @if ($hint)
        <div id="{{ $inputId }}-hint" class="form-text text-secondary-repara">{{ $hint }}</div>
    @endif

    @if ($fieldError)
        <div id="{{ $inputId }}-error" class="invalid-feedback d-block" role="alert">{{ $fieldError }}</div>
    @endif
</div>
