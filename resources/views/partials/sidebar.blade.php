@props([
    'roleKey' => 'pelanggan',
    'activeRoute' => null,
])

@php
    $roleConfig = config("navigation.roles.{$roleKey}", config('navigation.roles.pelanggan'));
@endphp

<div class="d-flex flex-column h-100">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <a class="d-flex align-items-center gap-2 text-decoration-none text-light fw-bold font-display" href="{{ route('home') }}">
            <svg width="26" height="26" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                <rect x="1.5" y="1.5" width="25" height="25" rx="8" stroke="#22D3EE" stroke-width="2" />
                <path d="M9 19V9h5.5a3.5 3.5 0 0 1 0 7H9m5.5 0L19 19" stroke="#E8EEF8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span class="repara-sidebar-label">REPARA</span>
        </a>
        <span class="badge rounded-pill text-bg-dark border border-glass-strong repara-sidebar-badge">{{ $roleConfig['label'] }}</span>
    </div>

    <nav aria-label="Menu samping" class="flex-grow-1 d-grid gap-3 align-content-start">
        @foreach ($roleConfig['sections'] as $section)
            <div>
                <div class="small text-secondary-repara text-uppercase fw-semibold px-2 mb-2 repara-sidebar-section">
                    {{ $section['title'] }}
                </div>
                <ul class="list-unstyled d-grid gap-1 mb-0">
                    @foreach ($section['items'] as $item)
                        @php
                            $hasRoute = !empty($item['route']) && Route::has($item['route']);
                            $isActive = $hasRoute && $activeRoute === $item['route'];
                        @endphp
                        <li>
                            @if ($hasRoute)
                                <a
                                    href="{{ route($item['route']) }}"
                                    class="repara-nav-link {{ $isActive ? 'is-active' : '' }}"
                                    @if ($isActive) aria-current="page" @endif
                                >
                                    <span class="d-flex align-items-center gap-2">
                                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                                        <span class="repara-sidebar-label">{{ $item['label'] }}</span>
                                    </span>
                                </a>
                            @else
                                <span
                                    class="repara-nav-link"
                                    aria-disabled="true"
                                    title="{{ $item['label'] }} (Segera hadir)"
                                >
                                    <span class="d-flex align-items-center gap-2">
                                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                                        <span class="repara-sidebar-label">{{ $item['label'] }}</span>
                                    </span>
                                    @if (!empty($item['soon']))
                                        <span class="badge rounded-pill text-bg-dark border border-glass repara-sidebar-badge">Segera</span>
                                    @endif
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>
</div>
