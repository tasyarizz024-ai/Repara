@props([
    'variant' => 'info', // info, success, warning, danger
    'title' => null,
])

@php
    $iconMap = [
        'success' => 'bi-check-circle',
        'warning' => 'bi-exclamation-triangle',
        'danger' => 'bi-exclamation-octagon',
        'info' => 'bi-info-circle',
    ];
    $icon = $iconMap[$variant] ?? $iconMap['info'];
@endphp

<div
    role="alert"
    aria-live="polite"
    {{ $attributes->merge(['class' => 'glass-surface radius-sm p-3 d-flex align-items-start gap-3 border-glass-strong']) }}
>
    <i class="bi {{ $icon }} text-{{ $variant }} fs-5 flex-shrink-0" aria-hidden="true"></i>
    <div class="flex-grow-1">
        @if ($title)
            <div class="fw-semibold mb-1">{{ $title }}</div>
        @endif
        <div class="small text-secondary-repara">{{ $slot }}</div>
    </div>
</div>
