@extends('layouts.app', ['roleKey' => 'admin', 'activeRoute' => 'demo.admin', 'userName' => 'Rina Admin', 'initials' => 'RA'])

@section('title', 'Dashboard Admin (Demo) - REPARA')

@section('content')
<x-ui.page-header
    title="Pengawasan Platform"
    subtitle="Verifikasi mitra baru, pemantauan keamanan, dan status layanan sistem."
    :breadcrumbs="[['label' => 'Beranda', 'url' => route('home')], ['label' => 'Demo Admin']]"
/>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <x-ui.stat-card title="Mitra Menunggu Verifikasi" value="2" note="Perlu tinjauan berkas" icon="bi-building-check" badge="Data contoh" />
    </div>
    <div class="col-md-4">
        <x-ui.stat-card title="Peringatan Keamanan" value="1" note="5 gagal login beruntun" icon="bi-shield-exclamation" badge="Data contoh" />
    </div>
    <div class="col-md-4">
        <x-ui.stat-card title="Status Layanan" value="Normal" note="DB, Antrean, AI Gateway" icon="bi-cpu" badge="Data contoh" />
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <x-ui.glass-card>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Mitra Menunggu Verifikasi</h2>
                <span class="badge rounded-pill text-bg-dark border border-glass-strong">Data contoh</span>
            </div>
            <x-ui.data-table :headers="['Nama Usaha', 'Wilayah', 'Tanggal Daftar', 'Aksi']">
                <tr>
                    <td class="fw-medium">Tanjung Karang Tech</td>
                    <td class="text-secondary-repara">Bandar Lampung</td>
                    <td class="font-mono small">18 Des 2026</td>
                    <td>
                        <x-ui.button variant="primary" size="sm" data-toast-trigger data-toast-message="Verifikasi mitra akan aktif pada minggu 11." data-toast-variant="success">Tinjau</x-ui.button>
                    </td>
                </tr>
                <tr>
                    <td class="fw-medium">Metro Repair Center</td>
                    <td class="text-secondary-repara">Metro</td>
                    <td class="font-mono small">17 Des 2026</td>
                    <td>
                        <x-ui.button variant="secondary" size="sm" data-toast-trigger data-toast-message="Pratinjau tinjauan mitra." data-toast-variant="info">Tinjau</x-ui.button>
                    </td>
                </tr>
            </x-ui.data-table>
        </x-ui.glass-card>
    </div>

    <div class="col-lg-5 d-grid gap-4 align-content-start">
        <x-ui.glass-card>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Peringatan Keamanan</h2>
                <span class="badge rounded-pill text-bg-dark border border-glass">Data contoh</span>
            </div>
            <x-ui.alert variant="danger" title="Penguncian akun otomatis">
                Terdeteksi 5 percobaan masuk gagal pada akun contoh; penguncian 15 menit disiapkan di BACKLOG #05.
            </x-ui.alert>
        </x-ui.glass-card>

        <x-ui.glass-card>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h5 mb-0">Status Sistem</h2>
                <span class="badge rounded-pill text-bg-dark border border-glass">Data contoh</span>
            </div>
            <ul class="list-unstyled d-grid gap-2 mb-0 small">
                <li class="d-flex justify-content-between"><span>Basis data utama</span><span class="text-success">Siap</span></li>
                <li class="d-flex justify-content-between"><span>Pekerja antrean</span><span class="text-secondary-repara">Mode dev</span></li>
                <li class="d-flex justify-content-between"><span>AI Gateway</span><span class="text-accent">FakeAiClient</span></li>
            </ul>
        </x-ui.glass-card>
    </div>
</div>
@endsection
