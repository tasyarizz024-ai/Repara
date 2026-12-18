export function initOtpInputs() {
    document.querySelectorAll('[data-otp-group]').forEach((group) => {
        const inputs = Array.from(group.querySelectorAll('[data-otp-digit]'));
        const hidden = group.querySelector('[data-otp-value]');

        const syncHidden = () => {
            if (hidden) {
                hidden.value = inputs.map((el) => el.value.trim()).join('');
            }
        };

        inputs.forEach((input, idx) => {
            input.addEventListener('input', (e) => {
                const digits = e.target.value.replace(/\D/g, '');
                e.target.value = digits.slice(-1);
                syncHidden();
                if (e.target.value && idx < inputs.length - 1) {
                    inputs[idx + 1].focus();
                }
            });

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !input.value && idx > 0) {
                    inputs[idx - 1].focus();
                }
            });

            input.addEventListener('paste', (e) => {
                const pasted = (e.clipboardData?.getData('text') || '').replace(/\D/g, '');
                if (!pasted) {
                    return;
                }
                e.preventDefault();
                inputs.forEach((box, boxIdx) => {
                    box.value = pasted[boxIdx] || '';
                });
                syncHidden();
                const nextEmpty = inputs.findIndex((box) => !box.value);
                const focusIdx = nextEmpty === -1 ? inputs.length - 1 : nextEmpty;
                inputs[focusIdx].focus();
            });
        });
    });

    document.querySelectorAll('[data-otp-resend]').forEach((btn) => {
        const labelEl = btn.querySelector('[data-countdown-label]');
        let remaining = Number(btn.getAttribute('data-seconds') || 45);
        if (!labelEl) {
            return;
        }

        const tick = () => {
            if (remaining <= 0) {
                btn.disabled = false;
                labelEl.textContent = 'Kirim ulang kode';
                return;
            }
            btn.disabled = true;
            labelEl.textContent = `Kirim ulang (${remaining}d)`;
            remaining -= 1;
            window.setTimeout(tick, 1000);
        };

        tick();

        btn.addEventListener('click', () => {
            remaining = Number(btn.getAttribute('data-seconds') || 45);
            tick();
        });
    });
}
