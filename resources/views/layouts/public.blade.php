<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'REPARA - Tahu dulu kerusakannya')</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten</a>

    @include('partials.navbar-public')

    <main id="main-content">
        @yield('content')
    </main>

    @include('partials.footer')
    <x-ui.toast-stack />
</body>
</html>
