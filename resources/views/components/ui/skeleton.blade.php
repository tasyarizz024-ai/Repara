@props([
    'variant' => 'line', // line, card, table
])

@if ($variant === 'card')
    <div class="glass-card d-grid gap-2" aria-hidden="true">
        <div class="skeleton-block h-skeleton-md w-50"></div>
        <div class="skeleton-block h-skeleton-sm w-100"></div>
        <div class="skeleton-block h-skeleton-sm w-75"></div>
    </div>
@elseif ($variant === 'table')
    <div class="d-grid gap-2" aria-hidden="true">
        <div class="skeleton-block h-skeleton-lg w-100"></div>
        <div class="skeleton-block h-skeleton-lg w-100"></div>
    </div>
@else
    <div class="skeleton-block h-skeleton-sm w-100" aria-hidden="true"></div>
@endif
