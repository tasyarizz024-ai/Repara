@extends('layouts.auth')

@section('title', 'Verifikasi Dua Langkah - REPARA')

@section('content')
<h2 class="h3 mb-1">Verifikasi dua langkah</h2>
<p class="text-secondary-repara small mb-4">Masukkan kode 6 digit yang dikirim ke email Anda.</p>

<form method="POST" action="{{ route('two-factor.verify') }}">
    @csrf

    <x-ui.otp-input name="otp_code" />

    <div class="d-grid gap-2 mt-4">
        <x-ui.button type="submit" variant="primary" class="w-100">Verifikasi Kode</x-ui.button>
        <button type="button" class="btn btn-repara-ghost w-100" data-otp-resend data-seconds="45">
            <span data-countdown-label>Kirim ulang (45d)</span>
        </button>
    </div>
</form>

<p class="small text-secondary-repara text-center mt-4 mb-0">
    <a href="{{ route('login') }}" class="text-decoration-none">Kembali ke halaman masuk</a>
</p>
@endsection
