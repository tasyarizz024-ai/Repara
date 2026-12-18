export function showToast(message, variant = 'info') {
    const stack = document.querySelector('[data-toast-stack]');
    if (!stack || !message) {
        return;
    }

    const iconMap = {
        success: 'bi-check-circle',
        warning: 'bi-exclamation-triangle',
        danger: 'bi-x-octagon',
        info: 'bi-info-circle',
    };

    const toast = document.createElement('div');
    toast.className = 'glass-panel-elevated p-3 d-flex align-items-start gap-2';
    toast.setAttribute('role', 'status');

    const icon = document.createElement('i');
    icon.className = `bi ${iconMap[variant] || iconMap.info} text-accent fs-5`;
    icon.setAttribute('aria-hidden', 'true');

    const body = document.createElement('div');
    body.className = 'flex-grow-1 small';
    body.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'btn btn-sm btn-repara-ghost p-1';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    const closeIcon = document.createElement('i');
    closeIcon.className = 'bi bi-x-lg';
    closeIcon.setAttribute('aria-hidden', 'true');
    closeBtn.appendChild(closeIcon);

    closeBtn.addEventListener('click', () => toast.remove());

    toast.append(icon, body, closeBtn);
    stack.appendChild(toast);

    window.setTimeout(() => {
        if (toast.isConnected) {
            toast.remove();
        }
    }, 4500);
}

export function initToasts() {
    document.querySelectorAll('[data-toast-trigger]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const msg = btn.getAttribute('data-toast-message') || 'Notifikasi contoh ditampilkan.';
            const variant = btn.getAttribute('data-toast-variant') || 'info';
            showToast(msg, variant);
        });
    });
}
