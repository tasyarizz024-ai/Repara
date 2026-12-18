@extends('layouts.auth')

@section('title', 'Masuk - REPARA')

@section('content')
<h2 class="h3 mb-1">Masuk ke REPARA</h2>
<p class="text-secondary-repara small mb-4">Gunakan email atau nama pengguna Anda.</p>

@if ($errors->any())
    <x-ui.alert variant="danger" class="mb-3">Email atau kata sandi salah.</x-ui.alert>
@endif

<form method="POST" action="{{ route('login.attempt') }}">
    @csrf

    <x-ui.form-field
        name="login"
        label="Email atau nama pengguna"
        icon="bi-person"
        autocomplete="username"
        required
    />

    <x-ui.form-field
        name="password"
        type="password"
        label="Kata sandi"
        icon="bi-lock"
        autocomplete="current-password"
        :reveal="true"
        required
    />

    <div class="d-flex justify-content-between align-items-center mb-4">
        <x-ui.checkbox name="remember" label="Ingat sesi ini" />
        <a href="{{ route('password.request') }}" class="small text-decoration-none">Lupa kata sandi?</a>
    </div>

    <div class="d-grid gap-2">
        <x-ui.button type="submit" variant="primary" class="w-100">Masuk</x-ui.button>
        <x-ui.button type="button" variant="secondary" class="w-100" data-toast-trigger data-toast-message="Login Google disiapkan pada BACKLOG #83." data-toast-variant="info">
            <i class="bi bi-google" aria-hidden="true"></i>
            <span>Masuk dengan Google</span>
        </x-ui.button>
    </div>
</form>

<p class="small text-secondary-repara text-center mt-4 mb-0">
    Belum punya akun?
    <a href="{{ route('register') }}" class="text-decoration-none fw-medium">Daftar sekarang</a>
</p>
@endsection
