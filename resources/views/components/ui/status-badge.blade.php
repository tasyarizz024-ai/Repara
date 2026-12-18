@props([
    'status',
])

@php
    $map = config('statuses', []);
    $meta = $map[$status] ?? [
        'label' => ucfirst(str_replace('_', ' ', (string) $status)),
        'variant' => 'neutral',
        'icon' => 'bi-circle',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'status-badge status-badge--' . $meta['variant']]) }}>
    <i class="bi {{ $meta['icon'] }}" aria-hidden="true"></i>
    <span>{{ $meta['label'] }}</span>
</span>
