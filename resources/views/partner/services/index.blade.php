@extends('layouts.app', ['roleKey' => $roleKey, 'activeRoute' => 'partner.services.index', 'userName' => auth()->user()?->name ?? 'Mitra', 'initials' => strtoupper(substr((string) (auth()->user()?->name ?? 'MT'), 0, 2))])

@section('title', 'Layanan & Harga Mitra - REPARA')

@section('content')
<x-ui.page-header
    title="Layanan & Harga"
    subtitle="Setiap perubahan harga otomatis disimpan ke riwayat versi oleh trigger database."
    :breadcrumbs="[['label' => 'Dashboard Mitra', 'url' => route('partner.dashboard')], ['label' => 'Layanan']]"
/>

<div class="row g-4">
    <div class="col-lg-4">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Tambah Layanan</h2>
            <form method="POST" action="{{ route('partner.services.store') }}">
                @csrf
                @php
                    $problemOptions = $problems->mapWithKeys(fn ($p) => [$p->id => $p->name])->all();
                @endphp
                <x-ui.select name="problem_type_id" label="Jenis kerusakan" :options="$problemOptions" required />
                <x-ui.form-field name="name" label="Nama layanan" required />
                <x-ui.form-field name="base_price" type="number" label="Harga dasar (Rp)" value="150000" required />
                <x-ui.form-field name="estimated_duration_hours" type="number" label="Estimasi jam" value="24" required />
                <x-ui.button type="submit" variant="primary" class="w-100">Simpan Layanan</x-ui.button>
            </form>
        </x-ui.glass-card>
    </div>

    <div class="col-lg-8">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Daftar Layanan</h2>
            <x-ui.data-table :headers="['Layanan', 'Kerusakan', 'Harga Dasar', 'Ubah Harga']" :empty="$services->isEmpty()">
                @foreach ($services as $svc)
                    <tr>
                        <td class="fw-medium">{{ $svc->name }}</td>
                        <td class="text-secondary-repara">{{ $svc->problemType?->name }}</td>
                        <td class="font-mono">Rp{{ number_format((float) $svc->base_price, 0, ',', '.') }}</td>
                        <td>
                            <form method="POST" action="{{ route('partner.services.update', $svc) }}" class="d-flex gap-1">
                                @csrf
                                @method('PUT')
                                <label for="price-{{ $svc->id }}" class="visually-hidden">Harga baru</label>
                                <input id="price-{{ $svc->id }}" type="number" name="base_price" value="{{ (int) $svc->base_price }}" class="form-control form-control-sm" required>
                                <x-ui.button type="submit" variant="secondary" size="sm">Simpan</x-ui.button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-ui.data-table>
        </x-ui.glass-card>
    </div>
</div>
@endsection
