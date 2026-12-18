@props([
    'name' => 'Budi Santoso',
    'role' => 'Pelanggan',
    'initials' => 'BS',
])

<div class="dropdown">
    <button
        class="btn btn-repara-ghost d-flex align-items-center gap-2 px-2"
        type="button"
        data-bs-toggle="dropdown"
        aria-expanded="false"
        aria-label="Menu pengguna {{ $name }}"
    >
        <x-ui.avatar :initials="$initials" />
        <span class="d-none d-md-flex flex-column text-start lh-sm">
            <span class="fw-semibold small text-light">{{ $name }}</span>
            <span class="small text-secondary-repara">{{ $role }}</span>
        </span>
        <i class="bi bi-chevron-down small text-secondary-repara" aria-hidden="true"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        <li class="px-3 py-2 border-bottom border-glass">
            <div class="fw-semibold small">{{ $name }}</div>
            <div class="small text-secondary-repara">{{ $role }}</div>
        </li>
        @if (Route::has('demo.customer'))
            <li><a class="dropdown-item" href="{{ route('demo.customer') }}">Demo Pelanggan</a></li>
            <li><a class="dropdown-item" href="{{ route('demo.partner') }}">Demo Mitra</a></li>
            <li><a class="dropdown-item" href="{{ route('demo.admin') }}">Demo Admin</a></li>
            <li><hr class="dropdown-divider"></li>
        @endif
        <li><a class="dropdown-item" href="{{ route('home') }}">Kembali ke Beranda</a></li>
    </ul>
</div>
