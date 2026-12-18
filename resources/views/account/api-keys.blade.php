@extends('layouts.app', ['roleKey' => 'pelanggan', 'activeRoute' => 'account.api-keys.index', 'userName' => auth()->user()?->name ?? 'Pengguna', 'initials' => 'PG'])

@section('title', 'Kunci API - REPARA')

@section('content')
<x-ui.page-header
    title="Kunci API"
    subtitle="Buat dan cabut kunci API pribadi. Kunci hanya ditampilkan sekali saat dibuat."
    :breadcrumbs="[['label' => 'Beranda', 'url' => route('home')], ['label' => 'Kunci API']]"
/>

@if ($newPlainKey)
    <x-ui.alert variant="warning" title="Salin kunci API Anda sekarang" class="mb-4">
        <div class="font-mono text-light">{{ $newPlainKey }}</div>
    </x-ui.alert>
@endif

<div class="row g-4">
    <div class="col-lg-4">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Buat Kunci Baru</h2>
            <form method="POST" action="{{ route('account.api-keys.store') }}">
                @csrf
                <x-ui.form-field name="name" label="Nama kunci" placeholder="Mis. Integrasi Kasir" required />
                <x-ui.button type="submit" variant="primary" class="w-100">Buat Kunci API</x-ui.button>
            </form>
        </x-ui.glass-card>
    </div>

    <div class="col-lg-8">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Daftar Kunci API</h2>
            <x-ui.data-table :headers="['Nama', 'Awalan', 'Status', 'Aksi']" :empty="$keys->isEmpty()">
                @foreach ($keys as $key)
                    <tr>
                        <td>{{ $key->name }}</td>
                        <td class="font-mono small">{{ $key->key_prefix }}...</td>
                        <td>
                            <span class="badge rounded-pill text-bg-{{ $key->revoked_at ? 'secondary' : 'success' }}">
                                {{ $key->revoked_at ? 'Dicabut' : 'Aktif' }}
                            </span>
                        </td>
                        <td>
                            @if (! $key->revoked_at)
                                <form method="POST" action="{{ route('account.api-keys.destroy', $key) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="danger" size="sm">Cabut</x-ui.button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.data-table>
        </x-ui.glass-card>
    </div>
</div>
@endsection
