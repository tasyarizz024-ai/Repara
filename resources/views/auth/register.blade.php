@extends('layouts.auth')

@section('title', 'Daftar Akun - REPARA')

@section('content')
<h2 class="h3 mb-1">Buat akun pelanggan</h2>
<p class="text-secondary-repara small mb-4">Lengkapi data di bawah untuk mulai berkonsultasi dan mengajukan servis.</p>

<form method="POST" action="{{ route('register.store') }}">
    @csrf

    <x-ui.form-field
        name="name"
        label="Nama lengkap"
        icon="bi-person-badge"
        autocomplete="name"
        required
    />

    <x-ui.form-field
        name="email"
        type="email"
        label="Alamat email"
        icon="bi-envelope"
        autocomplete="email"
        required
    />

    <x-ui.form-field
        name="phone"
        type="tel"
        label="Nomor HP"
        icon="bi-phone"
        autocomplete="tel"
        hint="Dipakai untuk pemberitahuan status pesanan."
        required
    />

    <x-ui.form-field
        name="password"
        type="password"
        label="Kata sandi"
        icon="bi-lock"
        autocomplete="new-password"
        :reveal="true"
        data-password-rules-target="#register-password-rules"
        required
    />

    <ul id="register-password-rules" class="password-rules mb-3" aria-label="Aturan kata sandi">
        <li data-rule="min_length" data-param="8"><i class="bi bi-circle" aria-hidden="true"></i>Minimal 8 karakter</li>
        <li data-rule="uppercase"><i class="bi bi-circle" aria-hidden="true"></i>Memuat huruf besar (A-Z)</li>
        <li data-rule="lowercase"><i class="bi bi-circle" aria-hidden="true"></i>Memuat huruf kecil (a-z)</li>
        <li data-rule="number"><i class="bi bi-circle" aria-hidden="true"></i>Memuat angka (0-9)</li>
    </ul>

    <x-ui.checkbox
        name="privacy_consent"
        label="Saya menyetujui kebijakan privasi dan pemrosesan data perangkat."
        required
    />

    <x-ui.button type="submit" variant="primary" class="w-100">Daftar Akun</x-ui.button>
</form>

<p class="small text-secondary-repara text-center mt-4 mb-0">
    Sudah punya akun?
    <a href="{{ route('login') }}" class="text-decoration-none fw-medium">Masuk</a>
</p>
@endsection
