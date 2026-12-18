<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Workspace - REPARA')</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten</a>

    @php
        $roleKey = $roleKey ?? 'pelanggan';
        $activeRoute = $activeRoute ?? null;
        $roleLabel = config("navigation.roles.{$roleKey}.label", 'Pelanggan');
        $userName = $userName ?? 'Budi Santoso';
        $initials = $initials ?? 'BS';
    @endphp

    <div class="repara-app-shell" data-repara-shell>
        <aside class="repara-sidebar d-none d-lg-block">
            @include('partials.sidebar', ['roleKey' => $roleKey, 'activeRoute' => $activeRoute])
        </aside>

        <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
            <div class="offcanvas-header border-bottom border-glass">
                <span class="offcanvas-title fw-bold font-display" id="mobileSidebarLabel">Navigasi REPARA</span>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
            </div>
            <div class="offcanvas-body">
                @include('partials.sidebar', ['roleKey' => $roleKey, 'activeRoute' => $activeRoute])
            </div>
        </div>

        <div class="repara-app-main">
            @include('partials.topbar', [
                'roleLabel' => $roleLabel,
                'userName' => $userName,
                'initials' => $initials,
            ])

            <main id="main-content" class="container-fluid py-4 px-3 px-lg-4 flex-grow-1">
                @if (session('status'))
                    <x-ui.alert variant="info" class="mb-4">{{ session('status') }}</x-ui.alert>
                @endif

                @yield('content')
            </main>

            @include('partials.footer')
        </div>
    </div>

    <x-ui.toast-stack />
</body>
</html>
