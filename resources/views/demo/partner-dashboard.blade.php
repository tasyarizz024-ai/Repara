@extends('layouts.app', ['roleKey' => 'mitra_pemilik', 'activeRoute' => 'demo.partner', 'userName' => 'Bu Sari', 'initials' => 'BS'])

@section('title', 'Dashboard Mitra (Demo) - REPARA')

@section('content')
<x-ui.page-header
    title="Operasional Sari Service"
    subtitle="Antrean pesanan, stok suku cadang menipis, persetujuan estimasi, dan tren pendapatan."
    :breadcrumbs="[['label' => 'Beranda', 'url' => route('home')], ['label' => 'Demo Mitra']]"
/>

<x-ui.alert variant="warning" title="Peringatan stok menipis (Data contoh)" class="mb-4">
    Baterai ASUS Vivobook 14 tersisa 2 unit dan Pasta Termal MX-4 tersisa 1 unit.
</x-ui.alert>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <x-ui.glass-card class="h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Pendapatan Mingguan (Juta Rupiah)</h2>
                <span class="badge rounded-pill text-bg-dark border border-glass-strong">Data contoh</span>
            </div>
            <div class="chart-canvas-wrap">
                <canvas
                    data-repara-chart
                    data-series-label="Pendapatan (Rp Juta)"
                    data-labels='["Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Min"]'
                    data-values="[2.4, 3.1, 2.8, 4.2, 3.9, 5.1, 3.6]"
                    aria-label="Grafik pendapatan mingguan contoh"
                ></canvas>
            </div>
        </x-ui.glass-card>
    </div>

    <div class="col-lg-4">
        <x-ui.glass-card variant="highlight" class="h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Menunggu Persetujuan Pemilik</h2>
                <span class="badge rounded-pill text-bg-dark border border-glass">Data contoh</span>
            </div>
            <div class="p-3 rounded-3 border border-glass bg-dark bg-opacity-25 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="font-mono small text-accent">RPR-202612-0001</span>
                    <x-ui.status-badge status="menunggu_approval_pemilik" />
                </div>
                <div class="fw-semibold">Rp1.350.000</div>
                <div class="small text-secondary-repara mb-3">Teknisi: Dani (melewati ambang Rp1.000.000).</div>
                <div class="d-flex gap-2">
                    <x-ui.button variant="primary" size="sm" data-toast-trigger data-toast-message="Persetujuan estimasi aktif pada BACKLOG #38." data-toast-variant="success">Setujui</x-ui.button>
                    <x-ui.button variant="secondary" size="sm" data-bs-toggle="modal" data-bs-target="#rejectEstimateModal">Tolak</x-ui.button>
                </div>
            </div>
        </x-ui.glass-card>
    </div>
</div>

<x-ui.glass-card>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0">Antrean Pesanan Masuk</h2>
        <span class="badge rounded-pill text-bg-dark border border-glass-strong">Data contoh</span>
    </div>
    <x-ui.data-table :headers="['No. Dokumen', 'Pelanggan', 'Perangkat', 'Teknisi', 'Status']">
        <tr>
            <td class="font-mono small">RPR-202612-0001</td>
            <td>Budi Santoso</td>
            <td>ASUS Vivobook 14</td>
            <td>Dani</td>
            <td><x-ui.status-badge status="menunggu_approval_pemilik" /></td>
        </tr>
        <tr>
            <td class="font-mono small">RPR-202612-0004</td>
            <td>Sinta Dewi</td>
            <td>Lenovo IdeaPad 3</td>
            <td>Belum ditugaskan</td>
            <td><x-ui.status-badge status="diajukan" /></td>
        </tr>
    </x-ui.data-table>
</x-ui.glass-card>

<x-ui.modal-confirm id="rejectEstimateModal" title="Tolak Estimasi?" confirm-label="Ya, Tolak" :danger="true">
    Ini hanya pratinjau dialog konfirmasi pada mode demo.
</x-ui.modal-confirm>
@endsection
