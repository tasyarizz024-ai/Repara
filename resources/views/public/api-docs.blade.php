@extends('layouts.public')

@section('title', 'Dokumentasi API - REPARA')

@section('content')
<section class="py-5">
    <div class="container">
        <h1 class="h2 mb-2">Dokumentasi REST API REPARA</h1>
        <p class="text-secondary-repara mb-4">Gunakan header <code class="font-mono">X-Api-Key</code> untuk autentikasi setiap permintaan ke <code class="font-mono">/api/v1</code>.</p>

        <div class="d-grid gap-4">
            <x-ui.glass-card>
                <h2 class="h5 mb-2">GET /api/v1/devices</h2>
                <p class="small text-secondary-repara mb-2">Mengambil daftar perangkat milik pengguna.</p>
                <pre class="font-mono small mb-0 text-accent">curl -H "X-Api-Key: rpr_xxx" -H "Accept: application/json" {{ url('/api/v1/devices') }}</pre>
            </x-ui.glass-card>

            <x-ui.glass-card>
                <h2 class="h5 mb-2">POST /api/v1/service-requests</h2>
                <p class="small text-secondary-repara mb-2">Mengajukan permintaan servis baru dengan idempotensi.</p>
                <pre class="font-mono small mb-0 text-accent">curl -X POST -H "X-Api-Key: rpr_xxx" -H "Content-Type: application/json" -H "Idempotency-Key: req-001" -d '{"organization_id":1,"device_id":1,"complaint":"Mati total","items":[{"item_type":"service","description":"Cek mesin","qty":1,"unit_price":50000}]}' {{ url('/api/v1/service-requests') }}</pre>
            </x-ui.glass-card>
        </div>
    </div>
</section>
@endsection
