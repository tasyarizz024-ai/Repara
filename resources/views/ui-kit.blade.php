@extends('layouts.app', ['roleKey' => 'admin', 'activeRoute' => 'ui-kit', 'userName' => 'Desainer UI', 'initials' => 'UI'])

@section('title', 'Galeri UI Kit - REPARA')

@section('content')
<x-ui.page-header
    title="Sistem Desain & Galeri Komponen REPARA"
    subtitle="Seluruh token warna, tipografi, 13 status pesanan, dan komponen antarmuka."
    :breadcrumbs="[['label' => 'Beranda', 'url' => route('home')], ['label' => 'UI Kit']]"
>
    <x-slot:actions>
        <x-ui.button variant="primary" data-toast-trigger data-toast-message="Toast berhasil dipicu dari UI Kit." data-toast-variant="success">
            Uji Toast
        </x-ui.button>
        <x-ui.button variant="secondary" data-bs-toggle="modal" data-bs-target="#uiKitModal">
            Uji Modal
        </x-ui.button>
    </x-slot:actions>
</x-ui.page-header>

<div class="d-grid gap-4">
    <x-ui.glass-card>
        <h2 class="h5 mb-3">Tipografi & Token Warna</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="font-display fs-3 fw-bold">Sora Variable — Judul</div>
                <p class="mb-1">Plus Jakarta Sans Variable — Teks isi yang nyaman dibaca pada latar gelap.</p>
                <div class="font-mono text-accent">JetBrains Mono — RPR-202612-0001 / OTP 482910</div>
            </div>
            <div class="col-md-6 d-flex flex-wrap gap-2 align-items-center">
                <span class="badge p-2 text-bg-info">Aksen Cyan #22D3EE</span>
                <span class="badge p-2 text-bg-primary">Biru #3B82F6</span>
                <span class="badge p-2 text-bg-success">Sukses #34D399</span>
                <span class="badge p-2 text-bg-warning">Peringatan #FBBF24</span>
                <span class="badge p-2 text-bg-danger">Bahaya #FB7185</span>
            </div>
        </div>
    </x-ui.glass-card>

    <x-ui.glass-card>
        <h2 class="h5 mb-3">13 Status Pesanan (config/statuses.php)</h2>
        <div class="d-flex flex-wrap gap-2">
            @foreach (array_keys(config('statuses')) as $statusKey)
                <x-ui.status-badge :status="$statusKey" />
            @endforeach
        </div>
    </x-ui.glass-card>

    <div class="row g-4">
        <div class="col-lg-6">
            <x-ui.glass-card>
                <h2 class="h5 mb-3">Varian Kartu & Tombol</h2>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-ui.button variant="primary">Primary</x-ui.button>
                    <x-ui.button variant="secondary">Secondary</x-ui.button>
                    <x-ui.button variant="ghost">Ghost</x-ui.button>
                    <x-ui.button variant="danger">Danger</x-ui.button>
                    <x-ui.button variant="primary" :loading="true">Loading</x-ui.button>
                    <x-ui.button variant="secondary" :disabled="true">Disabled</x-ui.button>
                </div>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <x-ui.glass-card variant="interactive">Kartu Interaktif</x-ui.glass-card>
                    </div>
                    <div class="col-sm-6">
                        <x-ui.glass-card variant="highlight">Kartu Sorot</x-ui.glass-card>
                    </div>
                </div>
            </x-ui.glass-card>
        </div>

        <div class="col-lg-6">
            <x-ui.glass-card>
                <h2 class="h5 mb-3">Formulir, OTP, & Tooltip</h2>
                <x-ui.form-field name="demo_input" label="Input dengan ikon" icon="bi-laptop" hint="Contoh teks bantuan." />
                <x-ui.select name="demo_select" label="Kategori perangkat" :options="['laptop' => 'Laptop', 'hp' => 'HP', 'printer' => 'Printer']" />
                <x-ui.textarea name="demo_notes" label="Keluhan singkat" rows="2" />
                <x-ui.checkbox name="demo_switch" label="Aktifkan notifikasi email" :switch="true" :checked="true" />
                <x-ui.otp-input name="demo_otp" />
                <x-ui.tooltip text="Tooltip aksesibel Bootstrap">
                    <span class="small text-accent">Arahkan atau fokus ke teks ini</span>
                    <i class="bi bi-question-circle" aria-hidden="true"></i>
                </x-ui.tooltip>
            </x-ui.glass-card>
        </div>
    </div>

    <x-ui.glass-card>
        <h2 class="h5 mb-3">Stepper, Tabs, & Chat Bubble AI</h2>
        <x-ui.tabs :items="[
            ['label' => 'Ringkasan', 'active' => true],
            ['label' => 'Riwayat', 'active' => false],
            ['label' => 'Lampiran', 'active' => false],
        ]" />
        <x-ui.stepper class="mb-4" :steps="[
            ['label' => 'Diajukan', 'state' => 'done'],
            ['label' => 'Diperiksa', 'state' => 'done'],
            ['label' => 'Persetujuan', 'state' => 'current'],
            ['label' => 'Dikerjakan', 'state' => 'pending'],
        ]" />
        <div class="row g-3 mt-2">
            <div class="col-md-6">
                <x-ui.chat-bubble sender="ai" title="Asisten REPARA">
                    Periksa kabel adaptor dan port pengisian daya terlebih dahulu.
                </x-ui.chat-bubble>
            </div>
            <div class="col-md-6">
                <x-ui.skeleton variant="card" />
            </div>
        </div>
    </x-ui.glass-card>

    <x-ui.glass-card>
        <h2 class="h5 mb-3">Keadaan Tabel Kosong & Memuat</h2>
        <div class="row g-4">
            <div class="col-md-6">
                <x-ui.data-table :empty="true" empty-title="Belum ada pesanan" empty-description="Contoh tampilan tabel saat data masih kosong." />
            </div>
            <div class="col-md-6">
                <x-ui.data-table :loading="true" />
            </div>
        </div>
    </x-ui.glass-card>
</div>

<x-ui.modal-confirm id="uiKitModal" title="Konfirmasi Contoh" confirm-label="Mengerti">
    Ini adalah komponen modal konfirmasi dengan gaya kaca gelap.
</x-ui.modal-confirm>
@endsection
