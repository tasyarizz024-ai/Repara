@props([
    'icon' => 'bi-inbox',
    'title' => 'Belum ada data',
    'description' => 'Data yang Anda cari belum tersedia.',
])

<div class="text-center py-5 px-3">
    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-dark border border-glass-strong p-3 mb-3">
        <i class="bi {{ $icon }} fs-3 text-accent" aria-hidden="true"></i>
    </div>
    <h3 class="h5 mb-2">{{ $title }}</h3>
    <p class="text-secondary-repara mb-3 mx-auto">{{ $description }}</p>
    @if (isset($action))
        <div>{{ $action }}</div>
    @endif
</div>
