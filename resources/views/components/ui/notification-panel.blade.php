@props([
    'items' => [],
])

<div class="dropdown">
    <button
        class="btn btn-repara-ghost position-relative min-tap"
        type="button"
        data-bs-toggle="dropdown"
        aria-expanded="false"
        aria-label="Buka notifikasi ({{ count($items) }} belum dibaca)"
    >
        <i class="bi bi-bell fs-5" aria-hidden="true"></i>
        @if (count($items) > 0)
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-info">
                {{ count($items) }}
            </span>
        @endif
    </button>
    <div class="dropdown-menu dropdown-menu-end p-3 notification-dropdown-menu">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-semibold small">Notifikasi</span>
            <span class="badge rounded-pill text-bg-dark border border-glass">Contoh</span>
        </div>
        @forelse ($items as $item)
            <div class="py-2 border-top border-glass">
                <div class="small fw-medium">{{ $item['title'] }}</div>
                <div class="small text-secondary-repara">{{ $item['detail'] }}</div>
                <div class="small text-accent mt-1">{{ $item['time'] }}</div>
            </div>
        @empty
            <div class="small text-secondary-repara py-2">Belum ada notifikasi baru.</div>
        @endforelse
    </div>
</div>
