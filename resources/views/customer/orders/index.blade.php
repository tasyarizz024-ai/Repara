@extends('layouts.app', ['roleKey' => 'pelanggan', 'activeRoute' => 'customer.orders.index', 'userName' => auth()->user()?->name ?? 'Pelanggan', 'initials' => strtoupper(substr((string) (auth()->user()?->name ?? 'PG'), 0, 2))])

@section('title', 'Pesanan Servis Saya - REPARA')

@section('content')
<x-ui.page-header
    title="Pesanan Servis Saya"
    subtitle="Pantau seluruh pengajuan, estimasi biaya, pembayaran, dan bukti servis."
    :breadcrumbs="[['label' => 'Dashboard', 'url' => route('customer.dashboard')], ['label' => 'Pesanan']]"
>
    <x-slot:actions>
        <x-ui.button variant="primary" :href="route('customer.orders.create')">Ajukan Servis Baru</x-ui.button>
    </x-slot:actions>
</x-ui.page-header>

<x-ui.glass-card>
    <x-ui.data-table
        :headers="['No. Dokumen', 'Perangkat', 'Mitra', 'Total', 'Status', 'Aksi']"
        :empty="$orders->isEmpty()"
        empty-title="Belum ada pesanan"
        empty-description="Ajukan servis pertama Anda ke mitra terverifikasi."
    >
        @foreach ($orders as $order)
            <tr>
                <td class="font-mono small">{{ $order->doc_no }}</td>
                <td>{{ $order->device?->deviceModel?->brand?->name }} {{ $order->device?->deviceModel?->name }}</td>
                <td class="text-secondary-repara">{{ $order->organization?->name }}</td>
                <td class="font-mono">Rp{{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                <td><x-ui.status-badge :status="$order->status" /></td>
                <td class="d-flex flex-wrap gap-2">
                    <x-ui.button variant="secondary" size="sm" :href="route('customer.orders.show', $order)">Detail</x-ui.button>
                    <x-ui.button variant="ghost" size="sm" :href="route('service-requests.print', $order)">Cetak</x-ui.button>
                </td>
            </tr>
        @endforeach
    </x-ui.data-table>

    @if ($orders->hasPages())
        <div class="mt-3">{{ $orders->links() }}</div>
    @endif
</x-ui.glass-card>
@endsection
