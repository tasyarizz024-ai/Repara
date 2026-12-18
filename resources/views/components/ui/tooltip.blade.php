@props([
    'text',
    'placement' => 'top',
])

<span
    tabindex="0"
    data-bs-toggle="tooltip"
    data-bs-placement="{{ $placement }}"
    title="{{ $text }}"
    {{ $attributes->merge(['class' => 'd-inline-flex align-items-center gap-1']) }}
>
    {{ $slot }}
</span>
