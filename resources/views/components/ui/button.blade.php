@props([
    'variant' => 'primary', // primary, secondary, ghost, danger
    'size' => 'md', // sm, md, lg
    'type' => 'button',
    'href' => null,
    'loading' => false,
    'disabled' => false,
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'btn-repara-secondary',
        'ghost' => 'btn-repara-ghost',
        'danger' => 'btn-repara-danger',
        default => 'btn-repara-primary',
    };
    $sizeClass = match ($size) {
        'sm' => 'btn-sm',
        'lg' => 'btn-lg',
        default => '',
    };
    $classes = trim("btn {$variantClass} {$sizeClass}");
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }} @if ($disabled) aria-disabled="true" tabindex="-1" @endif>
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        {{ $attributes->merge(['class' => $classes]) }}
        @disabled($disabled || $loading)
    >
        @if ($loading)
            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
            <span>Memproses...</span>
        @else
            {{ $slot }}
        @endif
    </button>
@endif
