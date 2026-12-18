@extends('layouts.public')

@section('title', 'REPARA - Tahu dulu kerusakannya, baru pilih tempat servis')

@section('content')
@php
    $chips = \App\Support\DemoData::problemChips();
    $partners = \App\Support\DemoData::partnerCatalog();
@endphp

<section class="py-5">
    <div class="container py-lg-3">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-6">
                <h1 class="display-5 fw-bold mb-3">Tahu dulu kerusakannya, baru pilih tempat servis.</h1>
                <p class="lead text-secondary-repara mb-4">
                    Konsultasikan gejala perangkat Anda, bandingkan estimasi mitra terdekat, dan pantau perbaikan sampai tuntas.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <x-ui.button variant="primary" size="lg" :href="Route::has('demo.customer') ? route('demo.customer') : '#cara-kerja'">
                        <i class="bi bi-chat-dots" aria-hidden="true"></i>
                        <span>Tanya AI soal kerusakan</span>
                    </x-ui.button>
                    <x-ui.button variant="secondary" size="lg" href="#mitra">
                        <i class="bi bi-shop" aria-hidden="true"></i>
                        <span>Cari mitra servis</span>
                    </x-ui.button>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="home-hero-visual">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <span class="home-floating-chip">
                            <span class="font-mono text-accent">RPR-202612-0001</span>
                            <x-ui.status-badge status="menunggu_persetujuan_pelanggan" />
                        </span>
                    </div>

                    <div class="d-grid gap-3">
                        <x-ui.chat-bubble sender="user" title="Pelanggan">
                            Laptop mati, lampu charger menyala.
                        </x-ui.chat-bubble>

                        <x-ui.chat-bubble sender="ai" title="Asisten REPARA">
                            Dua kemungkinan paling sering:
                            <ul class="mb-0 mt-1 ps-3">
                                <li>Jalur daya pada motherboard atau IC power bermasalah.</li>
                                <li>Baterai drop atau arus pendek sehingga sistem menahan daya.</li>
                            </ul>
                        </x-ui.chat-bubble>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="cara-kerja" class="py-5 border-top border-glass">
    <div class="container">
        <div class="row g-4 align-items-start">
            <div class="col-lg-4">
                <h2 class="h3 mb-2">Cara kerja yang jelas sejak awal</h2>
                <p class="text-secondary-repara mb-0">
                    Setiap tahap tercatat di sistem, dari konsultasi gejala hingga perangkat kembali ke tangan Anda.
                </p>
            </div>
            <div class="col-lg-8">
                <div class="row g-4">
                    <div class="col-sm-6">
                        <div class="step-strip-item">
                            <div class="font-mono small text-accent mb-1">01</div>
                            <h3 class="h6 mb-1">Ceritakan kerusakan</h3>
                            <p class="small text-secondary-repara mb-0">Tulis gejala perangkat untuk memperoleh perkiraan awal dan daftar periksa mandiri.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="step-strip-item">
                            <div class="font-mono small text-accent mb-1">02</div>
                            <h3 class="h6 mb-1">Pilih mitra</h3>
                            <p class="small text-secondary-repara mb-0">Bandingkan spesialisasi, kisaran harga, lokasi, dan catatan ulasan mitra.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="step-strip-item">
                            <div class="font-mono small text-accent mb-1">03</div>
                            <h3 class="h6 mb-1">Setujui estimasi</h3>
                            <p class="small text-secondary-repara mb-0">Teknisi memeriksa perangkat dan mengirim rincian biaya. Pengerjaan dimulai setelah Anda setuju.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="step-strip-item">
                            <div class="font-mono small text-accent mb-1">04</div>
                            <h3 class="h6 mb-1">Pantau sampai selesai</h3>
                            <p class="small text-secondary-repara mb-0">Ikuti perubahan status pesanan secara berurutan sampai lunas dan garansi terbit.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="layanan" class="py-5 border-top border-glass">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div>
                <h2 class="h3 mb-1">Katalog kerusakan umum</h2>
                <p class="text-secondary-repara mb-0">Pilih jenis keluhan untuk menyaring contoh mitra di bawah.</p>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4" data-filter-chips role="group" aria-label="Filter jenis kerusakan">
            @foreach ($chips as $chip)
                <button
                    type="button"
                    class="filter-chip {{ $loop->first ? 'is-selected' : '' }}"
                    data-filter-value="{{ $chip['slug'] }}"
                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                >
                    {{ $chip['label'] }}
                </button>
            @endforeach
        </div>

        <div id="mitra" class="row g-4" data-filter-items>
            @foreach ($partners as $partner)
                <div class="col-md-6 col-lg-4" data-filter-category="{{ implode(',', $partner['categories']) }}">
                    <x-ui.partner-card
                        :name="$partner['name']"
                        :specialty="$partner['specialty']"
                        :rating="$partner['rating']"
                        :price-range="$partner['price_range']"
                        :distance="$partner['distance']"
                        sample-label="Contoh data"
                    />
                </div>
            @endforeach
        </div>
    </div>
</section>

<section id="transparansi" class="py-5 border-top border-glass">
    <div class="container">
        <x-ui.glass-card variant="highlight" class="p-4 p-lg-5">
            <div class="row g-4 align-items-center">
                <div class="col-lg-8">
                    <h2 class="h3 mb-2">Batas peran AI dan keputusan biaya</h2>
                    <p class="text-secondary-repara mb-0">
                        AI hanya memberi saran awal berdasarkan gejala yang Anda tulis. Pemeriksaan fisik, diagnosis akhir, dan rincian biaya ditetapkan oleh mitra servis, dan persetujuan estimasi sepenuhnya ada di tangan Anda.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <x-ui.button variant="secondary" :href="route('register')">Gabung sebagai Mitra Servis</x-ui.button>
                </div>
            </div>
        </x-ui.glass-card>
    </div>
</section>
@endsection
