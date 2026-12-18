@props([
    'headers' => [],
    'empty' => false,
    'loading' => false,
    'emptyTitle' => 'Belum ada data',
    'emptyDescription' => 'Data akan tampil di sini setelah tersedia.',
])

<div class="table-scroll-wrap">
    @if ($loading)
        <div class="p-3 d-grid gap-2" aria-busy="true" aria-label="Memuat tabel">
            <x-ui.skeleton variant="line" />
            <x-ui.skeleton variant="line" />
            <x-ui.skeleton variant="line" />
        </div>
    @elseif ($empty)
        <x-ui.empty-state :title="$emptyTitle" :description="$emptyDescription" />
    @else
        <table class="table table-hover repara-table">
            @if (count($headers) > 0)
                <thead>
                    <tr>
                        @foreach ($headers as $header)
                            <th scope="col">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    @endif
</div>
