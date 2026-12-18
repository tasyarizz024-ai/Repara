@extends('layouts.app', ['roleKey' => 'pelanggan', 'activeRoute' => 'customer.ai.index', 'userName' => auth()->user()?->name ?? 'Pelanggan', 'initials' => strtoupper(substr((string) (auth()->user()?->name ?? 'PG'), 0, 2))])

@section('title', 'Konsultasi AI - REPARA')

@section('content')
<x-ui.page-header
    title="Konsultasi Gejala dengan AI"
    subtitle="Asisten memberi saran awal berdasarkan perangkat dan riwayat Anda, bukan diagnosis final."
    :breadcrumbs="[['label' => 'Dashboard', 'url' => route('customer.dashboard')], ['label' => 'Konsultasi AI']]"
/>

@if ($errors->any())
    <x-ui.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>
@endif

<div class="row g-4">
    <div class="col-lg-5">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Tanyakan Gejala Perangkat</h2>
            <form method="POST" action="{{ route('customer.ai.store') }}">
                @csrf
                <x-ui.textarea name="prompt" label="Ceritakan gejala yang dialami" rows="4" required />
                <x-ui.button type="submit" variant="primary" class="w-100">Kirim ke Asisten AI</x-ui.button>
            </form>
        </x-ui.glass-card>
    </div>

    <div class="col-lg-7">
        <x-ui.glass-card>
            <h2 class="h5 mb-3">Riwayat Konsultasi Anda</h2>
            <div class="d-grid gap-3">
                @forelse ($logs as $log)
                    <div class="d-grid gap-2 pb-3 border-bottom border-glass">
                        <x-ui.chat-bubble sender="user" title="Anda">
                            {{ $log->masked_prompt }}
                        </x-ui.chat-bubble>
                        @if ($log->response_text)
                            <x-ui.chat-bubble sender="ai" title="Asisten REPARA">
                                {{ $log->response_text }}
                            </x-ui.chat-bubble>
                        @endif
                    </div>
                @empty
                    <x-ui.empty-state title="Belum ada riwayat konsultasi" description="Tulis gejala perangkat Anda di formulir sebelah kiri." />
                @endforelse
            </div>
        </x-ui.glass-card>
    </div>
</div>

<x-ui.ai-floating-widget />
@endsection
