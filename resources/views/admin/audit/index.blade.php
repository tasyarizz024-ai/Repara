@extends('layouts.app', ['roleKey' => 'admin', 'activeRoute' => 'admin.audit.page', 'userName' => auth()->user()?->name ?? 'Admin', 'initials' => strtoupper(substr((string) (auth()->user()?->name ?? 'AD'), 0, 2))])

@section('title', 'Audit & Keamanan - REPARA')

@section('content')
<x-ui.page-header
    title="Audit & Keamanan"
    subtitle="Telusur jejak perubahan data dan verifikasi keutuhan rantai hash."
    :breadcrumbs="[['label' => 'Dashboard Admin', 'url' => route('admin.dashboard')], ['label' => 'Audit & Keamanan']]"
>
    <x-slot:actions>
        <form method="POST" action="{{ route('admin.audit.verify-chain-web') }}">
            @csrf
            <x-ui.button type="submit" variant="primary">Verifikasi Rantai Hash</x-ui.button>
        </form>
    </x-slot:actions>
</x-ui.page-header>

@if ($chainResult)
    <x-ui.alert :variant="$chainResult['valid'] ? 'success' : 'danger'" title="Hasil Verifikasi Rantai Hash" class="mb-4">
        Diperiksa {{ $chainResult['checked'] }} baris berantai. Status: {{ $chainResult['valid'] ? 'Utuh' : 'Terputus pada ID #' . $chainResult['broken_id'] }}.
    </x-ui.alert>
@endif

<x-ui.glass-card>
    <h2 class="h5 mb-3">Log Audit Terbaru</h2>
    <x-ui.data-table :headers="['ID', 'Waktu', 'Pelaku', 'Aksi', 'Tabel', 'Row ID']" :empty="$logs->isEmpty()">
        @foreach ($logs as $log)
            <tr>
                <td class="font-mono small">{{ $log->id }}</td>
                <td class="font-mono small">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                <td class="small">{{ $log->actor?->name ?? 'Database/System' }}</td>
                <td><span class="badge rounded-pill text-bg-dark border border-glass">{{ $log->action }}</span></td>
                <td class="font-mono small">{{ $log->table_name }}</td>
                <td class="font-mono small">{{ $log->row_id }}</td>
            </tr>
        @endforeach
    </x-ui.data-table>

    @if ($logs->hasPages())
        <div class="mt-3">{{ $logs->links() }}</div>
    @endif
</x-ui.glass-card>
@endsection
