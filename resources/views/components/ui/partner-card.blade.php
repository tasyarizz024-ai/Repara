@props([
    'name',
    'specialty',
    'rating',
    'priceRange',
    'distance',
    'sampleLabel' => 'Contoh data',
])

<x-ui.glass-card variant="interactive" {{ $attributes->merge(['class' => 'h-100 d-flex flex-column justify-content-between']) }}>
    <div>
        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h3 class="h5 mb-1">{{ $name }}</h3>
                <p class="small text-secondary-repara mb-0">{{ $specialty }}</p>
            </div>
            @if ($sampleLabel)
                <span class="badge rounded-pill text-bg-dark border border-glass-strong">{{ $sampleLabel }}</span>
            @endif
        </div>
        <div class="d-flex flex-wrap gap-3 small text-secondary-repara mb-3">
            <span><i class="bi bi-star-fill text-warning me-1" aria-hidden="true"></i>{{ $rating }}</span>
            <span><i class="bi bi-geo-alt text-accent me-1" aria-hidden="true"></i>{{ $distance }}</span>
        </div>
    </div>
    <div class="pt-3 border-top border-glass d-flex justify-content-between align-items-center gap-2">
        <span class="font-mono small">{{ $priceRange }}</span>
        <x-ui.button variant="secondary" size="sm" :href="Route::has('demo.customer') ? route('demo.customer') : '#mitra'">Lihat profil</x-ui.button>
    </div>
</x-ui.glass-card>
