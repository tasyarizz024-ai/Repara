<header class="sticky-top glass-navbar">
    <nav class="navbar navbar-expand-lg navbar-dark container py-2" aria-label="Navigasi utama">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold font-display" href="{{ route('home') }}">
            <svg width="28" height="28" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                <rect x="1.5" y="1.5" width="25" height="25" rx="8" stroke="#22D3EE" stroke-width="2" />
                <path d="M9 19V9h5.5a3.5 3.5 0 0 1 0 7H9m5.5 0L19 19" stroke="#E8EEF8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span>REPARA</span>
        </a>

        <button
            class="navbar-toggler min-tap"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#publicNavbar"
            aria-controls="publicNavbar"
            aria-expanded="false"
            aria-label="Buka navigasi"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="publicNavbar">
            <ul class="navbar-nav mx-auto gap-lg-2 my-2 my-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('home') }}#layanan">Layanan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('home') }}#mitra">Mitra</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('home') }}#cara-kerja">Cara Kerja</a>
                </li>
            </ul>
            <div class="d-flex flex-wrap gap-2">
                <x-ui.button variant="ghost" :href="route('login')">Masuk</x-ui.button>
                <x-ui.button variant="primary" :href="route('register')">Daftar</x-ui.button>
            </div>
        </div>
    </nav>
</header>
