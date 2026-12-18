const demoReplies = [
    {
        match: /charger|mati|daya|power/i,
        reply: 'Dua kemungkinan awal: (1) jalur daya/IC power pada motherboard bermasalah, atau (2) baterai drop/arus pendek. Coba lepas adaptor dan tekan tombol daya 15 detik sebelum dibawa ke mitra.',
    },
    {
        match: /baterai|panas|boros/i,
        reply: 'Kemungkinan awal: kesehatan sel baterai menurun atau sistem pendingin berdebu sehingga kipas bekerja terus. Catat persentase baterai saat mati mendadak untuk diperiksa teknisi.',
    },
    {
        match: /printer|macet|kertas/i,
        reply: 'Kemungkinan awal: roller penarik kertas kotor/aus atau ada serpihan kertas di jalur sensor. Matikan printer sebelum memeriksa jalur kertas agar tidak merusak gear.',
    },
];

function appendMessage(container, sender, text) {
    const bubble = document.createElement('div');
    bubble.className = `chat-bubble ${sender === 'user' ? 'chat-bubble--user' : 'chat-bubble--ai'}`;

    const title = document.createElement('div');
    title.className = `small fw-semibold mb-1 ${sender === 'ai' ? 'text-accent' : ''}`;
    title.textContent = sender === 'user' ? 'Anda' : 'Asisten REPARA';

    const body = document.createElement('div');
    body.className = 'small';
    body.textContent = text;

    bubble.append(title, body);

    if (sender === 'ai') {
        const note = document.createElement('div');
        note.className = 'small text-secondary-repara mt-2 pt-2 border-top border-glass';
        note.textContent = 'Saran awal, bukan diagnosis final.';
        bubble.appendChild(note);
    }

    container.appendChild(bubble);
    container.scrollTop = container.scrollHeight;
}

export function initAiWidget() {
    document.querySelectorAll('[data-ai-widget]').forEach((root) => {
        const toggle = root.querySelector('[data-ai-toggle]');
        const panel = root.querySelector('[data-ai-panel]');
        const closeBtn = root.querySelector('[data-ai-close]');
        const form = root.querySelector('[data-ai-form]');
        const input = root.querySelector('[data-ai-input]');
        const messages = root.querySelector('[data-ai-messages]');
        const quickButtons = root.querySelectorAll('[data-ai-quick]');

        if (!toggle || !panel || !form || !input || !messages) {
            return;
        }

        const setOpen = (open) => {
            panel.classList.toggle('d-none', !open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                input.focus();
            }
        };

        toggle.addEventListener('click', () => {
            const isOpen = !panel.classList.contains('d-none');
            setOpen(!isOpen);
        });

        closeBtn?.addEventListener('click', () => {
            setOpen(false);
            toggle.focus();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !panel.classList.contains('d-none')) {
                setOpen(false);
                toggle.focus();
            }
        });

        const submitPrompt = async (text) => {
            const trimmed = text.trim();
            if (!trimmed) {
                return;
            }
            appendMessage(messages, 'user', trimmed);

            const endpoint = root.getAttribute('data-ai-endpoint');
            const csrfInput = form.querySelector('input[name="_token"]');

            if (endpoint && csrfInput) {
                try {
                    const res = await window.fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrfInput.value,
                        },
                        body: JSON.stringify({ prompt: trimmed }),
                    });
                    const data = await res.json();
                    appendMessage(messages, 'ai', data.reply || 'Tidak ada jawaban.');
                    return;
                } catch {
                    appendMessage(messages, 'ai', 'Gagal menghubungi layanan AI. Silakan coba lagi.');
                    return;
                }
            }

            const matched = demoReplies.find((item) => item.match.test(trimmed));
            const replyText = matched
                ? matched.reply
                : 'Terima kasih. Gejala sudah dicatat untuk saran awal: periksa kabel/daya terlebih dahulu dan bandingkan mitra sesuai kategori perangkat Anda.';

            window.setTimeout(() => {
                appendMessage(messages, 'ai', replyText);
            }, 220);
        };

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            submitPrompt(input.value);
            input.value = '';
        });

        quickButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const prompt = btn.getAttribute('data-ai-quick') || '';
                submitPrompt(prompt);
            });
        });
    });
}
