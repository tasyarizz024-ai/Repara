<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk - REPARA')</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten</a>

    <main id="main-content" class="auth-shell">
        <div class="container">
            <div class="row g-4 align-items-stretch justify-content-center">
                <div class="col-lg-5 d-none d-lg-flex">
                    <div class="auth-brand-panel w-100 d-flex flex-column justify-content-between">
                        <div>
                            <a class="d-inline-flex align-items-center gap-2 text-decoration-none text-light fw-bold font-display fs-5 mb-4" href="{{ route('home') }}">
                                <svg width="28" height="28" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                                    <rect x="1.5" y="1.5" width="25" height="25" rx="8" stroke="#22D3EE" stroke-width="2" />
                                    <path d="M9 19V9h5.5a3.5 3.5 0 0 1 0 7H9m5.5 0L19 19" stroke="#E8EEF8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <span>REPARA</span>
                            </a>
                            <h1 class="h2 mb-3">Tahu dulu kerusakannya, baru pilih tempat servis.</h1>
                            <p class="text-secondary-repara mb-4">
                                Konsultasi gejala awal dengan AI, bandingkan estimasi mitra, dan pantau pengerjaan perangkat dalam satu tempat.
                            </p>
                        </div>

                        <div class="glass-card">
                            <div class="small text-accent fw-semibold mb-2">Alur transparan</div>
                            <x-ui.chat-bubble sender="ai" title="Asisten REPARA">
                                Lampu charger menyala tetapi laptop mati total biasanya mengarah ke rangkaian daya atau baterai bermasalah.
                            </x-ui.chat-bubble>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-9 col-lg-5">
                    <div class="glass-card auth-form-panel h-100">
                        <div class="d-lg-none mb-3">
                            <a class="d-inline-flex align-items-center gap-2 text-decoration-none text-light fw-bold font-display" href="{{ route('home') }}">
                                <span>REPARA</span>
                            </a>
                        </div>

                        @if (session('status'))
                            <x-ui.alert variant="info" class="mb-3">{{ session('status') }}</x-ui.alert>
                        @endif

                        @yield('content')
                    </div>
                </div>
            </div>
        </div>
    </main>

    <x-ui.toast-stack />
</body>
</html>
