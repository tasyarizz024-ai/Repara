@props([
    'roleLabel' => 'Pelanggan',
    'userName' => 'Budi Santoso',
    'initials' => 'BS',
])

@php
    $notifications = auth()->check()
        ? \App\Models\AppNotification::query()
            ->where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn ($n) => [
                'title' => $n->title,
                'detail' => $n->body,
                'time' => $n->created_at?->diffForHumans() ?? '-',
            ])->all()
        : \App\Support\DemoData::notifications();
@endphp

<header class="repara-topbar d-flex align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-2">
        <button
            type="button"
            class="btn btn-repara-ghost min-tap d-lg-none"
            data-bs-toggle="offcanvas"
            data-bs-target="#mobileSidebar"
            aria-controls="mobileSidebar"
            aria-label="Buka menu samping"
        >
            <i class="bi bi-list fs-4" aria-hidden="true"></i>
        </button>

        <button
            type="button"
            class="btn btn-repara-ghost min-tap d-none d-lg-inline-flex"
            data-sidebar-toggle
            aria-expanded="true"
            aria-label="Lipat atau bentangkan menu samping"
        >
            <i class="bi bi-layout-sidebar-inset fs-5" aria-hidden="true"></i>
        </button>

        <form class="d-none d-md-flex align-items-center" role="search" action="{{ url()->current() }}" method="GET">
            <label for="topbar-search" class="visually-hidden">Cari pesanan atau layanan</label>
            <div class="repara-input-wrap">
                <i class="bi bi-search repara-input-icon" aria-hidden="true"></i>
                <input
                    id="topbar-search"
                    type="search"
                    name="q"
                    class="form-control form-control-sm has-icon"
                    placeholder="Cari nomor RPR atau layanan..."
                    aria-label="Cari pesanan atau layanan"
                >
            </div>
        </form>
    </div>

    <div class="d-flex align-items-center gap-2">
        <x-ui.notification-panel :items="$notifications" />
        <x-ui.user-dropdown :name="$userName" :role="$roleLabel" :initials="$initials" />
    </div>
</header>
