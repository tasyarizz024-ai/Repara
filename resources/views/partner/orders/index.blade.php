@extends('layouts.app', ['roleKey' => $roleKey, 'activeRoute' => 'partner.orders.index', 'userName' => auth()->user()?->name ?? 'Mitra', 'initials' => strtoupper(substr((string) (auth()->user()?->name ?? 'MT'), 0, 2))])

@section('title', 'Pesanan Mitra - REPARA')

@section('content')
<x-ui.page-header
    title="Pesanan & Diagnosis"
    subtitle="Terima pesanan, catat rincian biaya, ajukan estimasi, dan selesaikan pengerjaan."
    :breadcrumbs="[['label' => 'Dashboard Mitra', 'url' => route('partner.dashboard')], ['label' => 'Pesanan']]"
/>

<x-ui.glass-card>
    <x-ui.data-table
        :headers="['No. Dokumen', 'Pelanggan', 'Perangkat', 'Total', 'Status', 'Aksi']"
        :empty="$orders->isEmpty()"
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

    @if ($orders->hasPages())
        <div class="mt-3">{{ $orders->links() }}</div>
    @endif
</x-ui.glass-card>
@endsection
