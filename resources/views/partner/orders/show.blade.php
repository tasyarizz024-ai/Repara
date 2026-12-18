@extends('layouts.app', ['roleKey' => $roleKey, 'activeRoute' => 'partner.orders.index', 'userName' => auth()->user()?->name ?? 'Mitra', 'initials' => strtoupper(substr((string) (auth()->user()?->name ?? 'MT'), 0, 2))])

@section('title', 'Kelola Pesanan ' . $order->doc_no . ' - REPARA')

@section('content')
<x-ui.page-header
    :title="'Pesanan ' . $order->doc_no"
    :subtitle="'Pelanggan: ' . ($order->customer?->name ?? '-') . ' - ' . ($order->device?->deviceModel?->brand?->name . ' ' . $order->device?->deviceModel?->name)"
    :breadcrumbs="[['label' => 'Pesanan Mitra', 'url' => route('partner.orders.index')], ['label' => $order->doc_no]]"
/>

@if ($errors->any())
    <x-ui.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>
@endif

<div class="row g-4">
    <div class="col-lg-8 d-grid gap-4 align-content-start">
        <x-ui.glass-card>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <x-ui.status-badge :status="$order->status" />
                <div class="font-mono fs-5 fw-bold">Total: Rp{{ number_format((float) $order->total_amount, 0, ',', '.') }}</div>
            </div>
            <p class="small text-secondary-repara mb-3">{{ $order->complaint }}</p>

            <div class="d-flex flex-wrap gap-2">
                @if ($order->status === 'diajukan')
                    <form method="POST" action="{{ route('partner.orders.status', $order) }}">
                        @csrf
                        <input type="hidden" name="status" value="diterima">
                        <x-ui.button type="submit" variant="primary">Terima Pesanan</x-ui.button>
                    </form>
                    <form method="POST" action="{{ route('partner.orders.status', $order) }}">
                        @csrf
                        <input type="hidden" name="status" value="ditolak_mitra">
                        <x-ui.button type="submit" variant="danger">Tolak</x-ui.button>
                    </form>
                @endif

                @if ($order->status === 'diterima')
                    <form method="POST" action="{{ route('partner.orders.status', $order) }}">
                        @csrf
                        <input type="hidden" name="status" value="diperiksa">
                        <x-ui.button type="submit" variant="primary">Mulai Pemeriksaan</x-ui.button>
                    </form>
                @endif

                @if (in_array($order->status, ['diterima', 'diperiksa'], true) && $order->items->isNotEmpty())
                    <form method="POST" action="{{ route('partner.orders.estimate', $order) }}">
                        @csrf
                        <x-ui.button type="submit" variant="primary">Ajukan Estimasi (sp_buat_estimasi)</x-ui.button>
                    </form>
                @endif

                @if ($order->status === 'menunggu_approval_pemilik' && auth()->user()?->hasPermission('orders.approve_high_estimate'))
                    <form method="POST" action="{{ route('partner.orders.owner-approve', $order) }}">
                        @csrf
                        <x-ui.button type="submit" variant="primary">Setujui Estimasi (Pemilik)</x-ui.button>
                    </form>
                @endif

                @if ($order->status === 'dikerjakan')
                    <form method="POST" action="{{ route('partner.orders.status', $order) }}">
                        @csrf
                        <input type="hidden" name="status" value="selesai">
                        <x-ui.button type="submit" variant="primary">Tandai Selesai</x-ui.button>
                    </form>
                @endif

                @if ($order->status === 'selesai')
                    <form method="POST" action="{{ route('partner.orders.status', $order) }}">
                        @csrf
                        <input type="hidden" name="status" value="menunggu_pelunasan">
                        <x-ui.button type="submit" variant="primary">Minta Pelunasan</x-ui.button>
                    </form>
                @endif
            </div>
        </x-ui.glass-card>

        <x-ui.glass-card>
            <h2 class="h5 mb-3">Rincian Biaya & Suku Cadang</h2>
            <x-ui.data-table :headers="['Deskripsi', 'Jenis', 'Qty', 'Harga', 'Subtotal']" :empty="$order->items->isEmpty()">
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td class="text-secondary-repara">{{ $item->item_type }}</td>
                        <td class="font-mono">{{ $item->qty }}</td>
                        <td class="font-mono">Rp{{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                        <td class="font-mono">Rp{{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </x-ui.data-table>

            @if (in_array($order->status, ['diterima', 'diperiksa'], true))
                <form method="POST" action="{{ route('partner.orders.items.add', $order) }}" class="mt-4 pt-3 border-top border-glass">
                    @csrf
                    <h3 class="h6 mb-3">Tambah Rincian Estimasi</h3>
                    <div class="row g-2">
                        <div class="col-md-3">
                            <x-ui.select name="item_type" label="Jenis" :options="['service' => 'Jasa', 'part' => 'Suku Cadang']" required />
                        </div>
                        <div class="col-md-5">
                            <x-ui.form-field name="description" label="Deskripsi" placeholder="Mis. Ganti IC Power" required />
                        </div>
                        <div class="col-md-2">
                            <x-ui.form-field name="qty" type="number" label="Qty" value="1" required />
                        </div>
                        <div class="col-md-2">
                            <x-ui.form-field name="unit_price" type="number" label="Harga" value="150000" required />
                        </div>
                    </div>
                    <x-ui.button type="submit" variant="secondary" size="sm">Tambah Item</x-ui.button>
                </form>
            @endif
        </x-ui.glass-card>
    </div>

    <div class="col-lg-4">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Riwayat Status</h2>
            @if ($timeline->isNotEmpty())
                <x-ui.timeline :events="$timeline->map(fn ($t) => [
                    'title' => config('statuses.' . $t->to_status . '.label', $t->to_status),
                    'time' => \Illuminate\Support\Carbon::parse($t->changed_at)->format('d M H:i'),
                    'note' => $t->note,
                ])->all()" />
            @else
                <p class="small text-secondary-repara mb-0">Belum ada riwayat.</p>
            @endif
        </x-ui.glass-card>
    </div>
</div>
@endsection
