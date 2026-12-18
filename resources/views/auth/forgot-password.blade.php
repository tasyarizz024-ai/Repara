@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi - REPARA')

@section('content')
<h2 class="h3 mb-1">Lupa kata sandi</h2>
<p class="text-secondary-repara small mb-4">Jika email terdaftar, tautan atur ulang sekali pakai akan dikirim ke kotak masuk Anda.</p>

<form method="POST" action="{{ route('password.email') }}">
    @csrf

    <x-ui.form-field
        name="email"
        type="email"
        label="Alamat email"
        icon="bi-envelope"
        autocomplete="email"
        required
    />

    <x-ui.button type="submit" variant="primary" class="w-100">Kirim Tautan Atur Ulang</x-ui.button>
</form>

<p class="small text-secondary-repara text-center mt-4 mb-0">
    <a href="{{ route('login') }}" class="text-decoration-none">Kembali ke halaman masuk</a>
</p>
@endsection
