@props([
    'variant' => 'default', // default, interactive, highlight
])

@php
    $classes = 'glass-card';
    if ($variant === 'interactive') {
        $classes .= ' glass-card--interactive';
    } elseif ($variant === 'highlight') {
        $classes .= ' glass-card--highlight';
    }
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</div>
