@extends('layouts.app', ['roleKey' => 'pelanggan', 'activeRoute' => 'customer.dashboard', 'userName' => auth()->user()?->name ?? 'Pelanggan', 'initials' => strtoupper(substr((string) (auth()->user()?->name ?? 'PG'), 0, 2))])

@section('title', 'Dashboard Pelanggan - REPARA')

@section('content')
<x-ui.page-header
    title="Ringkasan Pelanggan"
    subtitle="Kelola perangkat Anda, ajukan servis ke mitra terverifikasi, dan pantau estimasi."
    :breadcrumbs="[['label' => 'Beranda', 'url' => route('home')], ['label' => 'Dashboard']]"
>
    <x-slot:actions>
        <x-ui.button variant="secondary" :href="route('customer.ai.index')">
            <i class="bi bi-chat-dots" aria-hidden="true"></i>
            <span>Konsultasi AI</span>
        </x-ui.button>
        <x-ui.button variant="primary" :href="route('customer.orders.create')">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Ajukan Servis</span>
        </x-ui.button>
    </x-slot:actions>
</x-ui.page-header>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <x-ui.stat-card title="Pesanan Aktif" :value="(string) $activeCount" note="Sedang diproses" icon="bi-receipt" />
    </div>
    <div class="col-md-4">
        <x-ui.stat-card title="Menunggu Persetujuan" :value="(string) $waitingApprovalCount" note="Estimasi perlu ditinjau" icon="bi-hourglass-split" />
    </div>
    <div class="col-md-4">
        <x-ui.stat-card title="Perangkat Terdaftar" :value="(string) $devicesCount" note="Siap diajukan servis" icon="bi-laptop" />
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <x-ui.glass-card>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Pesanan Terbaru</h2>
                <a href="{{ route('customer.orders.index') }}" class="small text-decoration-none">Lihat semua</a>
            </div>
            <x-ui.data-table
                :headers="['No. Dokumen', 'Perangkat', 'Mitra', 'Total', 'Status', 'Aksi']"
                :empty="$orders->isEmpty()"
                empty-title="Belum ada pesanan servis"
                empty-description="Tambahkan perangkat Anda lalu ajukan servis ke mitra terdekat."
            >
                @foreach ($orders as $order)
                    <tr>
                        <td class="font-mono small">{{ $order->doc_no }}</td>
                        <td>{{ $order->device?->deviceModel?->brand?->name }} {{ $order->device?->deviceModel?->name }}</td>
                        <td class="text-secondary-repara">{{ $order->organization?->name }}</td>
                        <td class="font-mono">Rp{{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                        <td><x-ui.status-badge :status="$order->status" /></td>
                        <td>
                            <x-ui.button variant="secondary" size="sm" :href="route('customer.orders.show', $order)">Detail</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.data-table>
        </x-ui.glass-card>
    </div>

    <div class="col-lg-4">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Riwayat Pesanan Terakhir</h2>
            @if ($latestOrder && $timeline->isNotEmpty())
                <div class="font-mono small text-accent mb-3">{{ $latestOrder->doc_no }}</div>
                <x-ui.timeline :events="$timeline->map(fn ($t) => [
                    'title' => config('statuses.' . $t->to_status . '.label', $t->to_status),
                    'time' => \Illuminate\Support\Carbon::parse($t->changed_at)->format('d M H:i'),
                    'note' => $t->note,
                ])->all()" />
            @else
                <p class="small text-secondary-repara mb-0">Riwayat status akan tampil setelah Anda mengajukan pesanan servis.</p>
            @endif
        </x-ui.glass-card>
    </div>
</div>

<x-ui.ai-floating-widget />
@endsection
