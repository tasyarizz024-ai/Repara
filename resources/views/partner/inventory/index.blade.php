@extends('layouts.app', ['roleKey' => $roleKey, 'activeRoute' => 'partner.inventory.index', 'userName' => auth()->user()?->name ?? 'Mitra', 'initials' => strtoupper(substr((string) (auth()->user()?->name ?? 'MT'), 0, 2))])

@section('title', 'Inventaris Suku Cadang - REPARA')

@section('content')
<x-ui.page-header
    title="Inventaris Suku Cadang"
    subtitle="Setiap perubahan stok dicatat ke mutasi stok dan dijaga trigger database."
    :breadcrumbs="[['label' => 'Dashboard Mitra', 'url' => route('partner.dashboard')], ['label' => 'Stok Suku Cadang']]"
/>

@if ($errors->any())
    <x-ui.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>
@endif

<div class="row g-4">
    <div class="col-lg-4">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Tambah Suku Cadang</h2>
            <form method="POST" action="{{ route('partner.inventory.store') }}">
                @csrf
                <x-ui.form-field name="sku" label="Kode SKU" placeholder="BAT-ASUS-01" required />
                <x-ui.form-field name="name" label="Nama suku cadang" required />
                <x-ui.form-field name="unit" label="Satuan" value="pcs" required />
                <x-ui.form-field name="stock_qty" type="number" label="Stok awal" value="5" required />
                <x-ui.form-field name="min_stock" type="number" label="Batas stok minimum" value="2" required />
                <x-ui.form-field name="unit_price" type="number" label="Harga satuan (Rp)" value="250000" required />
                <x-ui.button type="submit" variant="primary" class="w-100">Simpan Suku Cadang</x-ui.button>
            </form>
        </x-ui.glass-card>
    </div>

    <div class="col-lg-8">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Daftar Suku Cadang</h2>
            <x-ui.data-table :headers="['SKU', 'Nama', 'Stok', 'Ditahan', 'Harga', 'Mutasi']" :empty="$parts->isEmpty()">
                @foreach ($parts as $part)
                    <tr>
                        <td class="font-mono small">{{ $part->sku }}</td>
                        <td>{{ $part->name }}</td>
                        <td class="font-mono">{{ $part->stock_qty }} {{ $part->unit }}</td>
                        <td class="font-mono text-secondary-repara">{{ $part->reserved_qty }}</td>
                        <td class="font-mono">Rp{{ number_format((float) $part->unit_price, 0, ',', '.') }}</td>
                        <td>
                            <form method="POST" action="{{ route('partner.inventory.adjust', $part) }}" class="d-flex gap-1">
                                @csrf
                                <label for="qty-{{ $part->id }}" class="visually-hidden">Perubahan stok</label>
                                <input id="qty-{{ $part->id }}" type="number" name="qty_change" value="1" class="form-control form-control-sm" required>
                                <x-ui.button type="submit" variant="secondary" size="sm">Sesuaikan</x-ui.button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-ui.data-table>

            @if ($parts->hasPages())
                <div class="mt-3">{{ $parts->links() }}</div>
            @endif
        </x-ui.glass-card>
    </div>
</div>
@endsection
