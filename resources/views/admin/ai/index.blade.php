@extends('layouts.app', ['roleKey' => 'admin', 'activeRoute' => 'admin.ai.page', 'userName' => auth()->user()?->name ?? 'Admin', 'initials' => strtoupper(substr((string) (auth()->user()?->name ?? 'AD'), 0, 2))])

@section('title', 'Pemantauan AI - REPARA')

@section('content')
<x-ui.page-header
    title="Pengaturan & Log Pemanggilan AI"
    subtitle="Setiap pemanggilan AI dicatat dengan prompt tersamarkan, status, dan perkiraan biaya."
    :breadcrumbs="[['label' => 'Dashboard Admin', 'url' => route('admin.dashboard')], ['label' => 'Pemantauan AI']]"
/>

<x-ui.glass-card>
    <h2 class="h5 mb-3">Riwayat Pemanggilan AI</h2>
    <x-ui.data-table :headers="['Waktu', 'Pengguna', 'Fitur', 'Model', 'Status', 'Prompt Tersamarkan']" :empty="$logs->isEmpty()">
        @foreach ($logs as $log)
            <tr>
                <td class="font-mono small">{{ $log->created_at?->format('d M H:i:s') }}</td>
                <td class="small">{{ $log->user?->email ?? 'System' }}</td>
                <td class="font-mono small">{{ $log->feature_code }}</td>
                <td class="font-mono small">{{ $log->model }}</td>
                <td><span class="badge rounded-pill text-bg-{{ $log->status === 'success' ? 'success' : 'warning' }}">{{ $log->status }}</span></td>
                <td class="small text-secondary-repara">{{ \Illuminate\Support\Str::limit($log->masked_prompt, 80) }}</td>
            </tr>
        @endforeach
    </x-ui.data-table>

    @if ($logs->hasPages())
        <div class="mt-3">{{ $logs->links() }}</div>
    @endif
</x-ui.glass-card>
@endsection
