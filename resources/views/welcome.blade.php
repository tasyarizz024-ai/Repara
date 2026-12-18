<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>REPARA - Platform Servis Perangkat Berbasis AI</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="border-bottom bg-white">
        <nav class="navbar navbar-expand-md navbar-light container py-3" aria-label="Navigasi utama">
            <a class="navbar-brand fw-bold text-dark" href="{{ url('/') }}">REPARA</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto gap-2">
                    <li class="nav-item">
                        <a class="nav-link" href="#ringkasan">Ringkasan</a>
                    </li>
                </ul>
            </div>
        </nav>
    </header>

    <main id="ringkasan" class="container py-5">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <h1 class="display-5 fw-bold mb-3">REPARA</h1>
                <p class="lead text-secondary mb-4">
                    Tahu dulu kerusakannya, baru pilih tempat servis yang tepat. Fondasi Laravel 13, Blade, Bootstrap 5, dan Vite sudah aktif.
                </p>
                <a class="btn btn-dark px-4 py-2" href="#status-fondasi">Lihat Status Fondasi</a>
            </div>
        </div>

        <section id="status-fondasi" class="mt-5 pt-4 border-top">
            <h2 class="h4 fw-semibold mb-3">Status Fondasi Minggu 10</h2>
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="h6 fw-semibold">Framework</h3>
                            <p class="mb-0 text-secondary">Laravel 13 dengan Vite dan Bootstrap 5.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="h6 fw-semibold">Basis Data</h3>
                            <p class="mb-0 text-secondary">MariaDB dengan 3 koneksi: mysql, report, dan audit.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="h6 fw-semibold">Tahap Berikutnya</h3>
                            <p class="mb-0 text-secondary">Persetujuan ERD dan migrasi tabel Minggu 10.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-top py-4 mt-5 text-center text-secondary small">
        <div class="container">
            REPARA - Tugas Pemrograman Basis Data
        </div>
    </footer>
</body>
</html>
