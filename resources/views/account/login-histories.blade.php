@extends('layouts.app', ['roleKey' => 'pelanggan', 'activeRoute' => 'account.login-histories', 'userName' => auth()->user()?->name ?? 'Pengguna', 'initials' => 'PG'])

@section('title', 'Riwayat Masuk & Keamanan Akun - REPARA')

@section('content')
<x-ui.page-header
    title="Riwayat Masuk & Keamanan Akun"
    subtitle="Pantau percobaan masuk dan perbarui kata sandi akun Anda."
    :breadcrumbs="[['label' => 'Beranda', 'url' => route('home')], ['label' => 'Keamanan Akun']]"
/>

@if ($errors->any())
    <x-ui.alert variant="danger" title="Gagal memperbarui kata sandi" class="mb-4">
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
            <h2 class="h5 mb-3">Ganti Kata Sandi</h2>
            <form method="POST" action="{{ route('account.password.update') }}">
                @csrf
                <x-ui.form-field name="current_password" type="password" label="Kata sandi lama" :reveal="true" required />
                <x-ui.form-field name="password" type="password" label="Kata sandi baru" :reveal="true" required />
                <x-ui.form-field name="password_confirmation" type="password" label="Konfirmasi kata sandi baru" :reveal="true" required />
                <x-ui.button type="submit" variant="primary" class="w-100">Perbarui Kata Sandi</x-ui.button>
            </form>
        </x-ui.glass-card>
    </div>

    <div class="col-lg-8">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Riwayat Masuk Akun</h2>
            <x-ui.data-table
                :headers="['Waktu', 'Identitas', 'Alamat IP', 'Perangkat', 'Hasil']"
                :empty="$histories->isEmpty()"
                empty-title="Belum ada riwayat masuk"
                empty-description="Setiap percobaan masuk akan dicatat di sini."
            >
                @foreach ($histories as $item)
                    <tr>
                        <td class="font-mono small">{{ $item->created_at?->format('d M Y H:i:s') }}</td>
                        <td class="small">{{ $item->login_identifier }}</td>
                        <td class="font-mono small text-secondary-repara">{{ $item->ip_address }}</td>
                        <td class="small text-secondary-repara">{{ \Illuminate\Support\Str::limit($item->user_agent ?? '-', 40) }}</td>
                        <td>
                            <span class="badge rounded-pill text-bg-{{ $item->result === 'success' ? 'success' : 'warning' }}">
                                {{ $item->result }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </x-ui.data-table>

            @if ($histories->hasPages())
                <div class="mt-3">{{ $histories->links() }}</div>
            @endif
        </x-ui.glass-card>
    </div>
</div>
@endsection
