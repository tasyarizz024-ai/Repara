<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti Servis {{ $order->doc_no }} - REPARA</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <main class="container py-4">
        <div class="glass-card">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-3 border-bottom border-glass">
                <div>
                    <h1 class="h4 mb-1">Bukti Transaksi Servis</h1>
                    <div class="font-mono text-accent">{{ $order->doc_no }}</div>
                </div>
                <div class="text-md-end small text-secondary-repara">
                    <div class="fw-semibold text-light">{{ $order->organization?->name }}</div>
                    <div>Tanggal: {{ $order->created_at?->format('d M Y H:i') }}</div>
                </div>
            </div>

            <div class="row g-3 py-3 border-bottom border-glass small">
                <div class="col-md-6">
                    <div class="text-secondary-repara">Pelanggan</div>
                    <div class="fw-semibold">{{ $order->customer?->name }}</div>
                </div>
                <div class="col-md-6">
                    <div class="text-secondary-repara">Perangkat</div>
                    <div class="fw-semibold">
                        {{ $order->device?->deviceModel?->brand?->name }} {{ $order->device?->deviceModel?->name }}
                    </div>
                </div>
                <div class="col-12">
                    <div class="text-secondary-repara">Keluhan</div>
                    <div>{{ $order->complaint }}</div>
                </div>
            </div>

            <div class="py-3">
                <x-ui.data-table :headers="['Rincian', 'Jenis', 'Qty', 'Harga Satuan', 'Subtotal']">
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
            </div>

            <div class="d-flex justify-content-between align-items-center pt-3 border-top border-glass">
                <x-ui.status-badge :status="$order->status" />
                <div class="text-end">
                    <div class="small text-secondary-repara">Total</div>
                    <div class="font-mono fs-5 fw-bold">Rp{{ number_format((float) $order->total_amount, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
