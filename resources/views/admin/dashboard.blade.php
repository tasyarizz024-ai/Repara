@extends('layouts.app', ['roleKey' => 'admin', 'activeRoute' => 'admin.dashboard', 'userName' => auth()->user()?->name ?? 'Admin', 'initials' => strtoupper(substr((string) (auth()->user()?->name ?? 'AD'), 0, 2))])

@section('title', 'Dashboard Admin - REPARA')

@section('content')
<x-ui.page-header
    title="Pengawasan Platform"
    subtitle="Verifikasi mitra usaha, pengelolaan status akun, dan pemantauan keamanan."
    :breadcrumbs="[['label' => 'Beranda', 'url' => route('home')], ['label' => 'Dashboard Admin']]"
>
    <x-slot:actions>
        <x-ui.button variant="secondary" :href="route('admin.brands.index')">Data Merek</x-ui.button>
        <x-ui.button variant="primary" :href="route('admin.audit.page')">Audit & Keamanan</x-ui.button>
    </x-slot:actions>
</x-ui.page-header>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <x-ui.stat-card title="Mitra Menunggu Verifikasi" :value="(string) $pendingOrgsCount" note="Perlu tinjauan admin" icon="bi-building-check" />
    </div>
    <div class="col-md-4">
        <x-ui.stat-card title="Peringatan Keamanan Aktif" :value="(string) $alertsCount" note="Brute force / anomali" icon="bi-shield-exclamation" />
    </div>
    <div class="col-md-4">
        <x-ui.stat-card title="Total Pesanan Servis" :value="(string) $totalOrdersCount" note="Tercatat di basis data" icon="bi-receipt" />
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Daftar Mitra Usaha</h2>
            <x-ui.data-table :headers="['Nama Usaha', 'Status', 'Aksi']" :empty="$organizations->isEmpty()">
                @foreach ($organizations as $org)
                    <tr>
                        <td class="fw-medium">{{ $org->name }}</td>
                        <td><span class="badge rounded-pill text-bg-dark border border-glass-strong">{{ $org->verification_status }}</span></td>
                        <td>
                            <form method="POST" action="{{ route('admin.organizations.verify', $org) }}" class="d-flex gap-1">
                                @csrf
                                <input type="hidden" name="verification_status" value="{{ $org->verification_status === 'verified' ? 'suspended' : 'verified' }}">
                                <x-ui.button type="submit" variant="secondary" size="sm">
                                    {{ $org->verification_status === 'verified' ? 'Tangguhkan' : 'Verifikasi' }}
                                </x-ui.button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-ui.data-table>
        </x-ui.glass-card>
    </div>

    <div class="col-lg-6">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Pengguna Terdaftar</h2>
            <x-ui.data-table :headers="['Nama / Email', 'Status', 'Aksi']" :empty="$users->isEmpty()">
                @foreach ($users as $usr)
                    <tr>
                        <td>
                            <div class="fw-medium">{{ $usr->name }}</div>
                            <div class="small text-secondary-repara">{{ $usr->email }}</div>
                        </td>
                        <td><span class="badge rounded-pill text-bg-{{ $usr->status === 'active' ? 'success' : 'danger' }}">{{ $usr->status }}</span></td>
                        <td>
                            <form method="POST" action="{{ route('admin.users.toggle-status', $usr) }}" class="d-flex gap-1">
                                @csrf
                                <input type="hidden" name="status" value="{{ $usr->status === 'active' ? 'inactive' : 'active' }}">
                                <input type="hidden" name="reason" value="Tindakan admin dari dashboard">
                                <x-ui.button type="submit" variant="secondary" size="sm">
                                    {{ $usr->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                                </x-ui.button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-ui.data-table>
        </x-ui.glass-card>
    </div>
</div>
@endsection
