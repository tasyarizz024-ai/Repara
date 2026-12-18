@props([
    'panelId' => 'reparaAiChatDrawer',
])

<div
    class="ai-floating-root"
    data-ai-widget
    @auth
        data-ai-endpoint="{{ route('ai.consult') }}"
    @endauth
>
    <div
        id="{{ $panelId }}"
        class="ai-chat-panel glass-panel-elevated d-none"
        role="dialog"
        aria-modal="false"
        aria-labelledby="{{ $panelId }}-title"
        data-ai-panel
    >
        <div class="ai-chat-panel__header d-flex align-items-center justify-content-between gap-2 pb-3 border-bottom border-glass">
            <div class="d-flex align-items-center gap-2">
                <img
                    src="{{ asset('images/repara ai.png') }}"
                    alt=""
                    width="32"
                    height="32"
                    class="rounded-circle object-fit-cover"
                >
                <div>
                    <h2 id="{{ $panelId }}-title" class="h6 mb-0">Asisten AI REPARA</h2>
                    <div class="small text-secondary-repara">Saran awal, bukan diagnosis final</div>
                </div>
            </div>
            <button
                type="button"
                class="btn btn-sm btn-repara-ghost min-tap"
                aria-label="Tutup chat AI"
                data-ai-close
            >
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>

        <div class="ai-chat-panel__messages d-grid gap-2 py-3" data-ai-messages aria-live="polite">
            <x-ui.chat-bubble sender="ai" title="Asisten REPARA">
                Ceritakan gejala perangkat Anda. Saya bantu perkirakan kemungkinan penyebab dan langkah periksa awal.
            </x-ui.chat-bubble>
        </div>

        <div class="d-flex flex-wrap gap-1 pb-2" aria-label="Contoh pertanyaan cepat">
            <button type="button" class="btn btn-sm btn-repara-secondary" data-ai-quick="Laptop mati, lampu charger menyala">
                Laptop mati total
            </button>
            <button type="button" class="btn btn-sm btn-repara-secondary" data-ai-quick="Baterai cepat habis dan panas">
                Baterai boros
            </button>
            <button type="button" class="btn btn-sm btn-repara-secondary" data-ai-quick="Printer kertas macet terus">
                Printer macet
            </button>
        </div>

        <form class="d-flex gap-2 pt-2 border-top border-glass" data-ai-form>
            @csrf
            <label for="{{ $panelId }}-input" class="visually-hidden">Tulis gejala perangkat</label>
            <input
                id="{{ $panelId }}-input"
                type="text"
                class="form-control"
                placeholder="Tulis gejala perangkat..."
                autocomplete="off"
                data-ai-input
                required
            >
            <button type="submit" class="btn btn-repara-primary min-tap" aria-label="Kirim pertanyaan ke AI">
                <i class="bi bi-send" aria-hidden="true"></i>
            </button>
        </form>
    </div>

    <button
        type="button"
        class="ai-floating-trigger"
        aria-label="Buka Asisten AI REPARA"
        aria-expanded="false"
        aria-controls="{{ $panelId }}"
        data-ai-toggle
    >
        <span class="ai-mascot-frames" aria-hidden="true">
            <img
                src="{{ asset('images/repara ai.png') }}"
                alt=""
                width="58"
                height="58"
                class="ai-mascot-img ai-mascot-img--primary"
            >
            <img
                src="{{ asset('images/repara ai2.png') }}"
                alt=""
                width="58"
                height="58"
                class="ai-mascot-img ai-mascot-img--blink"
            >
        </span>
        <span class="ai-floating-label d-none d-sm-inline">Tanya AI</span>
    </button>
</div>
