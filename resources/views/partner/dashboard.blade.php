@extends('layouts.app', ['roleKey' => $roleKey, 'activeRoute' => 'partner.dashboard', 'userName' => auth()->user()?->name ?? 'Mitra', 'initials' => strtoupper(substr((string) (auth()->user()?->name ?? 'MT'), 0, 2))])

@section('title', 'Dashboard Mitra - REPARA')

@section('content')
<x-ui.page-header
    :title="'Operasional ' . ($organization?->name ?? 'Mitra')"
    subtitle="Antrean pesanan masuk, stok suku cadang menipis, dan estimasi menunggu persetujuan."
    :breadcrumbs="[['label' => 'Beranda', 'url' => route('home')], ['label' => 'Dashboard Mitra']]"
>
    <x-slot:actions>
        <x-ui.button variant="secondary" :href="route('partner.inventory.index')">Kelola Stok</x-ui.button>
        <x-ui.button variant="primary" :href="route('partner.orders.index')">Semua Pesanan</x-ui.button>
    </x-slot:actions>
</x-ui.page-header>

@if ($lowStockParts->isNotEmpty())
    <x-ui.alert variant="warning" title="Peringatan stok menipis" class="mb-4">
        @foreach ($lowStockParts as $part)
            <span class="me-3">{{ $part->name }} (sisa {{ $part->stock_qty }})</span>
        @endforeach
    </x-ui.alert>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Antrean Pesanan Organisasi</h2>
            <x-ui.data-table
                :headers="['No. Dokumen', 'Pelanggan', 'Perangkat', 'Total', 'Status', 'Aksi']"
                :empty="$orders->isEmpty()"
                empty-title="Belum ada pesanan masuk"
                empty-description="Pesanan baru dari pelanggan akan muncul di sini."
            >
                @foreach ($orders as $order)
                    <tr>
                        <td class="font-mono small">{{ $order->doc_no }}</td>
                        <td>{{ $order->customer?->name }}</td>
                        <td class="text-secondary-repara">{{ $order->device?->deviceModel?->brand?->name }} {{ $order->device?->deviceModel?->name }}</td>
                        <td class="font-mono">Rp{{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                        <td><x-ui.status-badge :status="$order->status" /></td>
                        <td>
                            <x-ui.button variant="secondary" size="sm" :href="route('partner.orders.show', $order)">Kelola</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.data-table>
        </x-ui.glass-card>
    </div>

    <div class="col-lg-4">
        <x-ui.glass-card variant="highlight">
            <h2 class="h5 mb-3">Estimasi Menunggu Persetujuan Pemilik</h2>
            @forelse ($pendingOwnerApprovals as $item)
                <div class="p-3 rounded-3 border border-glass mb-2">
                    <div class="font-mono small text-accent">{{ $item->doc_no }}</div>
                    <div class="fw-semibold">Rp{{ number_format((float) $item->total_amount, 0, ',', '.') }}</div>
                    <div class="mt-2">
                        <x-ui.button variant="primary" size="sm" :href="route('partner.orders.show', $item->service_request_id)">Tinjau Estimasi</x-ui.button>
                    </div>
                </div>
            @empty
                <p class="small text-secondary-repara mb-0">Tidak ada estimasi di atas ambang yang menunggu persetujuan.</p>
            @endforelse
        </x-ui.glass-card>
    </div>
</div>
@endsection
