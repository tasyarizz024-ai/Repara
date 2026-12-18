@extends('layouts.app', ['roleKey' => 'admin', 'activeRoute' => 'admin.brands.index', 'userName' => auth()->user()?->name ?? 'Admin', 'initials' => 'AD'])

@section('title', 'Kelola Merek Perangkat - REPARA')

@section('content')
<x-ui.page-header
    title="Data Induk: Merek Perangkat"
    subtitle="Daftar, cari, tambah, ubah, dan hapus data merek perangkat."
    :breadcrumbs="[['label' => 'Beranda', 'url' => route('home')], ['label' => 'Merek Perangkat']]"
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
            <h2 class="h5 mb-3">Tambah Merek Baru</h2>
            <form method="POST" action="{{ route('admin.brands.store') }}">
                @csrf
                <x-ui.form-field name="name" label="Nama merek" placeholder="Mis. Samsung" required />
                <x-ui.form-field name="slug" label="Slug (opsional)" placeholder="Otomatis dari nama" />
                <x-ui.button type="submit" variant="primary" class="w-100">Simpan Merek</x-ui.button>
            </form>
        </x-ui.glass-card>
    </div>

    <div class="col-lg-8">
        <x-ui.glass-card>
            <form method="GET" action="{{ route('admin.brands.index') }}" class="d-flex flex-wrap gap-2 mb-3">
                <label for="brand-search" class="visually-hidden">Cari merek</label>
                <input
                    id="brand-search"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    class="form-control flex-grow-1"
                    placeholder="Cari nama atau slug merek..."
                >
                <x-ui.button type="submit" variant="secondary">Cari</x-ui.button>
                @if ($search !== '')
                    <x-ui.button variant="ghost" :href="route('admin.brands.index')">Reset</x-ui.button>
                @endif
            </form>

            <x-ui.data-table
                :headers="['Nama Merek', 'Slug', 'Aksi']"
                :empty="$brands->isEmpty()"
                empty-title="Merek tidak ditemukan"
                empty-description="Tambahkan merek baru atau ubah kata kunci pencarian."
            >
                @foreach ($brands as $brand)
                    <tr>
                        <td class="fw-medium">{{ $brand->name }}</td>
                        <td class="font-mono small text-secondary-repara">{{ $brand->slug }}</td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('admin.brands.update', $brand) }}" class="d-flex gap-1 align-items-center">
                                    @csrf
                                    @method('PUT')
                                    <label for="edit-brand-{{ $brand->id }}" class="visually-hidden">Ubah nama {{ $brand->name }}</label>
                                    <input
                                        id="edit-brand-{{ $brand->id }}"
                                        type="text"
                                        name="name"
                                        value="{{ $brand->name }}"
                                        class="form-control form-control-sm"
                                        required
                                    >
                                    <x-ui.button type="submit" variant="secondary" size="sm">Ubah</x-ui.button>
                                </form>
                                <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.data-table>

            @if ($brands->hasPages())
                <div class="mt-3">
                    {{ $brands->links() }}
                </div>
            @endif
        </x-ui.glass-card>
    </div>
</div>
@endsection
