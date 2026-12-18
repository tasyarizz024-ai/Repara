@extends('layouts.app', ['roleKey' => 'pelanggan', 'activeRoute' => 'demo.customer', 'userName' => 'Budi Santoso', 'initials' => 'BS'])

@section('title', 'Dashboard Pelanggan (Demo) - REPARA')

@section('content')
@php
    $orders = \App\Support\DemoData::customerOrders();
@endphp

<x-ui.page-header
    title="Ringkasan Pelanggan"
    subtitle="Memantau pengajuan servis, persetujuan estimasi, dan masa garansi perangkat Anda."
    :breadcrumbs="[['label' => 'Beranda', 'url' => route('home')], ['label' => 'Demo Pelanggan']]"
>
    <x-slot:actions>
        <x-ui.button variant="secondary" data-toast-trigger data-toast-message="Ajukan servis akan aktif pada BACKLOG #34." data-toast-variant="info">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Ajukan Servis</span>
        </x-ui.button>
    </x-slot:actions>
</x-ui.page-header>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <x-ui.stat-card title="Pesanan Aktif" value="2" note="1 menunggu persetujuan" icon="bi-receipt" badge="Data contoh" />
    </div>
    <div class="col-md-4">
        <x-ui.stat-card title="Perangkat Terdaftar" value="3" note="Laptop, HP, Printer" icon="bi-laptop" badge="Data contoh" />
    </div>
    <div class="col-md-4">
        <x-ui.stat-card title="Garansi Aktif" value="1" note="Berlaku sampai 12 Mar 2027" icon="bi-shield-check" badge="Data contoh" />
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <x-ui.glass-card>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Daftar Pesanan</h2>
                <span class="badge rounded-pill text-bg-dark border border-glass-strong">Data contoh</span>
            </div>
            <x-ui.data-table :headers="['No. Dokumen', 'Perangkat', 'Mitra', 'Estimasi', 'Status']">
                @foreach ($orders as $order)
                    <tr>
                        <td class="font-mono small">{{ $order['doc_no'] }}</td>
                        <td>{{ $order['device'] }}</td>
                        <td class="text-secondary-repara">{{ $order['partner'] }}</td>
                        <td class="font-mono">{{ $order['estimate'] }}</td>
                        <td><x-ui.status-badge :status="$order['status']" /></td>
                    </tr>
                @endforeach
            </x-ui.data-table>
        </x-ui.glass-card>
    </div>

    <div class="col-lg-4 d-grid gap-4 align-content-start">
        <x-ui.glass-card>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Riwayat RPR-202612-0001</h2>
                <span class="badge rounded-pill text-bg-dark border border-glass">Data contoh</span>
            </div>
            <x-ui.timeline :events="[
                ['title' => 'Estimasi dikirim teknisi', 'time' => '18 Des, 08:30', 'note' => 'Menunggu persetujuan pelanggan sebesar Rp1.350.000.'],
                ['title' => 'Perangkat selesai diperiksa', 'time' => '17 Des, 17:10', 'note' => 'IC power perlu penggantian.'],
                ['title' => 'Pesanan diajukan', 'time' => '17 Des, 14:05', 'note' => 'Dikirim ke Sari Service.'],
            ]" />
        </x-ui.glass-card>

        <x-ui.glass-card variant="highlight">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 mb-0">Kartu Garansi Aktif</h2>
                <span class="badge rounded-pill text-bg-dark border border-glass">Data contoh</span>
            </div>
            <div class="font-mono small text-accent mb-1">RPR-202612-0003</div>
            <p class="small text-secondary-repara mb-0">Epson L3210 - Mitra Printer 24. Berlaku 90 hari untuk pembersihan head.</p>
        </x-ui.glass-card>
    </div>
</div>

<x-ui.ai-floating-widget />
@endsection
