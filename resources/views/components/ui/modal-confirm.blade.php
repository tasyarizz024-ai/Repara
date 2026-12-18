@props([
    'id',
    'title',
    'confirmLabel' => 'Lanjutkan',
    'cancelLabel' => 'Batal',
    'danger' => false,
])

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-panel-elevated">
            <div class="modal-header">
                <h2 class="modal-title h5" id="{{ $id }}-title">{{ $title }}</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
            </div>
            <div class="modal-body text-secondary-repara">
                {{ $slot }}
            </div>
            <div class="modal-footer">
                <x-ui.button variant="secondary" data-bs-dismiss="modal">{{ $cancelLabel }}</x-ui.button>
                <x-ui.button :variant="$danger ? 'danger' : 'primary'" data-bs-dismiss="modal">{{ $confirmLabel }}</x-ui.button>
            </div>
        </div>
    </div>
</div>
