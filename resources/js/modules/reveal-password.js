export function initRevealPassword() {
    document.querySelectorAll('[data-reveal-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const wrapper = btn.closest('.repara-input-wrap');
            const input = wrapper?.querySelector('input');
            const icon = btn.querySelector('i');
            if (!input) {
                return;
            }

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
            btn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

            if (icon) {
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    });
}
