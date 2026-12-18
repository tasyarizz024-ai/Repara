@extends('layouts.app', ['roleKey' => 'pelanggan', 'activeRoute' => 'customer.devices.index', 'userName' => auth()->user()?->name ?? 'Pelanggan', 'initials' => strtoupper(substr((string) (auth()->user()?->name ?? 'PG'), 0, 2))])

@section('title', 'Perangkat Saya - REPARA')

@section('content')
<x-ui.page-header
    title="Perangkat Saya"
    subtitle="Daftarkan perangkat Anda agar pengajuan servis lebih cepat."
    :breadcrumbs="[['label' => 'Dashboard', 'url' => route('customer.dashboard')], ['label' => 'Perangkat Saya']]"
/>

@if ($errors->any())
    <x-ui.alert variant="danger" title="Periksa masukan Anda" class="mb-4">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </x-ui.alert>
@endif

<div class="row g-4">
    <div class="col-lg-4">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Tambah Perangkat</h2>
            <form method="POST" action="{{ route('customer.devices.store') }}">
                @csrf
                @php
                    $modelOptions = $models->mapWithKeys(fn ($m) => [$m->id => "{$m->brand?->name} {$m->name} ({$m->category?->name})"])->all();
                @endphp
                <x-ui.select name="model_id" label="Model perangkat" :options="$modelOptions" placeholder="Pilih model..." required />
                <x-ui.form-field name="nickname" label="Nama panggilan" placeholder="Mis. Laptop Kuliah" />
                <x-ui.form-field name="serial_number" label="Nomor seri (opsional)" />
                <x-ui.form-field name="imei" label="IMEI 15 digit (opsional, dienkripsi)" />
                <x-ui.textarea name="notes" label="Catatan kondisi" rows="2" />
                <x-ui.button type="submit" variant="primary" class="w-100">Simpan Perangkat</x-ui.button>
            </form>
        </x-ui.glass-card>
    </div>

    <div class="col-lg-8">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Daftar Perangkat Terdaftar</h2>
            <x-ui.data-table
                :headers="['Nama / Model', 'Kategori', 'No. Seri', 'Aksi']"
                :empty="$devices->isEmpty()"
                empty-title="Belum ada perangkat"
                empty-description="Tambahkan HP, laptop, PC, atau printer Anda di sebelah kiri."
            >
                @foreach ($devices as $device)
                    <tr>
                        <td>
                            <div class="fw-medium">{{ $device->nickname ?: $device->deviceModel?->name }}</div>
                            <div class="small text-secondary-repara">{{ $device->deviceModel?->brand?->name }} {{ $device->deviceModel?->name }}</div>
                        </td>
                        <td class="text-secondary-repara">{{ $device->deviceModel?->category?->name }}</td>
                        <td class="font-mono small">{{ $device->serial_number ?: '-' }}</td>
                        <td>
                            <form method="POST" action="{{ route('customer.devices.destroy', $device) }}">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-ui.data-table>

            @if ($devices->hasPages())
                <div class="mt-3">{{ $devices->links() }}</div>
            @endif
        </x-ui.glass-card>
    </div>
</div>
@endsection
