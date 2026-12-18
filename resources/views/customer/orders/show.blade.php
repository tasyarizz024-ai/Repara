@extends('layouts.app', ['roleKey' => 'pelanggan', 'activeRoute' => 'customer.orders.index', 'userName' => auth()->user()?->name ?? 'Pelanggan', 'initials' => strtoupper(substr((string) (auth()->user()?->name ?? 'PG'), 0, 2))])

@section('title', 'Detail Pesanan ' . $order->doc_no . ' - REPARA')

@section('content')
<x-ui.page-header
    :title="'Pesanan ' . $order->doc_no"
    :subtitle="$order->organization?->name . ' - ' . ($order->device?->deviceModel?->brand?->name . ' ' . $order->device?->deviceModel?->name)"
    :breadcrumbs="[['label' => 'Pesanan', 'url' => route('customer.orders.index')], ['label' => $order->doc_no]]"
>
    <x-slot:actions>
        <x-ui.button variant="secondary" :href="route('service-requests.print', $order)">Cetak Bukti</x-ui.button>
    </x-slot:actions>
</x-ui.page-header>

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
                @if ($order->status === 'menunggu_persetujuan_pelanggan')
                    <form method="POST" action="{{ route('customer.orders.approve', $order) }}">
                        @csrf
                        <x-ui.button type="submit" variant="primary">Setujui Estimasi</x-ui.button>
                    </form>
                @endif

                @if (in_array($order->status, ['menunggu_dp', 'menunggu_pelunasan'], true))
                    <form method="POST" action="{{ route('customer.orders.pay', $order) }}">
                        @csrf
                        <x-ui.button type="submit" variant="primary">
                            {{ $order->status === 'menunggu_dp' ? 'Bayar DP 30% (Simulasi)' : 'Lunasi Sekarang (Simulasi)' }}
                        </x-ui.button>
                    </form>
                @endif

                @if (! in_array($order->status, ['dikerjakan', 'selesai', 'menunggu_pelunasan', 'lunas_diserahkan', 'batal', 'ditolak_mitra', 'ditolak_pelanggan'], true))
                    <form method="POST" action="{{ route('customer.orders.cancel', $order) }}">
                        @csrf
                        <x-ui.button type="submit" variant="danger">Batalkan Pesanan</x-ui.button>
                    </form>
                @endif
            </div>
        </x-ui.glass-card>

        <x-ui.glass-card>
            <h2 class="h5 mb-3">Rincian Layanan & Suku Cadang</h2>
            <x-ui.data-table
                :headers="['Rincian', 'Jenis', 'Qty', 'Harga', 'Subtotal']"
                :empty="$order->items->isEmpty()"
                empty-title="Belum ada rincian biaya"
                empty-description="Teknisi mitra akan mengisi rincian setelah pemeriksaan fisik."
            >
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
        </x-ui.glass-card>
    </div>

    <div class="col-lg-4 d-grid gap-4 align-content-start">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Riwayat Status</h2>
            @if ($timeline->isNotEmpty())
                <x-ui.timeline :events="$timeline->map(fn ($t) => [
                    'title' => config('statuses.' . $t->to_status . '.label', $t->to_status),
                    'time' => \Illuminate\Support\Carbon::parse($t->changed_at)->format('d M H:i'),
                    'note' => $t->note,
                ])->all()" />
            @else
                <p class="small text-secondary-repara mb-0">Belum ada riwayat status.</p>
            @endif
        </x-ui.glass-card>

        <x-ui.glass-card>
            <h2 class="h5 mb-3">Catatan Pembayaran</h2>
            @forelse ($payments as $pay)
                <div class="py-2 border-top border-glass small d-flex justify-content-between">
                    <span>{{ strtoupper($pay->payment_type) }} ({{ $pay->status }})</span>
                    <span class="font-mono">Rp{{ number_format((float) $pay->amount, 0, ',', '.') }}</span>
                </div>
            @empty
                <p class="small text-secondary-repara mb-0">Belum ada transaksi pembayaran.</p>
            @endforelse
        </x-ui.glass-card>
    </div>
</div>
@endsection
