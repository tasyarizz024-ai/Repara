@props([
    'title',
    'value',
    'note' => null,
    'icon' => 'bi-activity',
    'badge' => null,
])

<x-ui.glass-card variant="interactive" {{ $attributes->merge(['class' => 'h-100']) }}>
    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
        <span class="small text-secondary-repara fw-medium">{{ $title }}</span>
        <i class="bi {{ $icon }} text-accent fs-5" aria-hidden="true"></i>
    </div>
    <div class="font-display fs-3 fw-bold mb-1">{{ $value }}</div>
    <div class="d-flex align-items-center justify-content-between gap-2">
        @if ($note)
            <span class="small text-secondary-repara">{{ $note }}</span>
        @endif
        @if ($badge)
            <span class="badge rounded-pill text-bg-dark border border-glass-strong">{{ $badge }}</span>
        @endif
    </div>
</x-ui.glass-card>
