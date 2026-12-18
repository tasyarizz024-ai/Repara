@extends('layouts.app', ['roleKey' => 'pelanggan', 'activeRoute' => 'customer.orders.create', 'userName' => auth()->user()?->name ?? 'Pelanggan', 'initials' => strtoupper(substr((string) (auth()->user()?->name ?? 'PG'), 0, 2))])

@section('title', 'Ajukan Servis - REPARA')

@section('content')
<x-ui.page-header
    title="Ajukan Permintaan Servis"
    subtitle="Pengajuan diproses melalui prosedur tersimpan sp_ajukan_servis dengan perlindungan idempotensi."
    :breadcrumbs="[['label' => 'Dashboard', 'url' => route('customer.dashboard')], ['label' => 'Ajukan Servis']]"
/>

@if ($errors->any())
    <x-ui.alert variant="danger" title="Gagal mengajukan servis" class="mb-4">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </x-ui.alert>
@endif

@if ($devices->isEmpty())
    <x-ui.alert variant="warning" title="Perangkat belum terdaftar" class="mb-4">
        Silakan daftarkan minimal satu perangkat di menu <a href="{{ route('customer.devices.index') }}">Perangkat Saya</a> terlebih dahulu.
    </x-ui.alert>
@else
    <div class="row g-4">
        <div class="col-lg-7">
            <x-ui.glass-card>
                <form method="POST" action="{{ route('customer.orders.store') }}">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

                    @php
                        $deviceOptions = $devices->mapWithKeys(fn ($d) => [$d->id => ($d->nickname ?: $d->deviceModel?->name) . ' - ' . $d->deviceModel?->brand?->name])->all();
                        $orgOptions = $organizations->mapWithKeys(fn ($o) => [$o->id => $o->name])->all();
                        $problemOptions = $problems->mapWithKeys(fn ($p) => [$p->id => $p->name])->all();
                    @endphp

                    <x-ui.select name="device_id" label="Pilih perangkat Anda" :options="$deviceOptions" required />
                    <x-ui.select name="organization_id" label="Pilih mitra servis" :options="$orgOptions" required />
                    <x-ui.select name="problem_type_id" label="Jenis kerusakan (opsional)" :options="$problemOptions" placeholder="Pilih jenis kerusakan..." />
                    <x-ui.textarea name="complaint" label="Keluhan & gejala perangkat" rows="4" required />

                    <x-ui.button type="submit" variant="primary">Kirim Pengajuan Servis</x-ui.button>
                </form>
            </x-ui.glass-card>
        </div>

        <div class="col-lg-5">
            <x-ui.glass-card>
                <h2 class="h5 mb-3">Layanan Mitra Tersedia</h2>
                <div class="d-grid gap-3">
                    @foreach ($services as $svc)
                        <div class="p-3 rounded-3 border border-glass">
                            <div class="fw-semibold">{{ $svc->name }}</div>
                            <div class="small text-secondary-repara">{{ $svc->organization?->name }}</div>
                            <div class="font-mono small text-accent mt-1">Mulai Rp{{ number_format((float) $svc->base_price, 0, ',', '.') }}</div>
                        </div>
                    @endforeach
                </div>
            </x-ui.glass-card>
        </div>
    </div>
@endif
@endsection
