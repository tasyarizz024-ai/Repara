@extends('layouts.auth')

@section('title', 'Atur Ulang Kata Sandi - REPARA')

@section('content')
<h2 class="h3 mb-1">Atur ulang kata sandi</h2>
<p class="text-secondary-repara small mb-4">Buat kata sandi baru yang memenuhi kebijakan keamanan akun.</p>

<form method="POST" action="{{ route('password.update') }}">
    @csrf

    <x-ui.form-field
        name="email"
        type="email"
        label="Alamat email"
        icon="bi-envelope"
        autocomplete="email"
        required
    />

    <x-ui.form-field
        name="password"
        type="password"
        label="Kata sandi baru"
        icon="bi-lock"
        autocomplete="new-password"
        :reveal="true"
        data-password-rules-target="#reset-password-rules"
        required
    />

    <ul id="reset-password-rules" class="password-rules mb-3" aria-label="Aturan kata sandi">
        <li data-rule="min_length" data-param="8"><i class="bi bi-circle" aria-hidden="true"></i>Minimal 8 karakter</li>
        <li data-rule="uppercase"><i class="bi bi-circle" aria-hidden="true"></i>Memuat huruf besar (A-Z)</li>
        <li data-rule="lowercase"><i class="bi bi-circle" aria-hidden="true"></i>Memuat huruf kecil (a-z)</li>
        <li data-rule="number"><i class="bi bi-circle" aria-hidden="true"></i>Memuat angka (0-9)</li>
    </ul>

    <x-ui.form-field
        name="password_confirmation"
        type="password"
        label="Konfirmasi kata sandi baru"
        icon="bi-lock-fill"
        autocomplete="new-password"
        :reveal="true"
        required
    />

    <x-ui.button type="submit" variant="primary" class="w-100">Simpan Kata Sandi Baru</x-ui.button>
</form>
@endsection
