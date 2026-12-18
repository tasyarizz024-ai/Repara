export function initSidebar() {
    const shell = document.querySelector('[data-repara-shell]');
    const toggleBtn = document.querySelector('[data-sidebar-toggle]');
    if (!shell || !toggleBtn) {
        return;
    }

    const storageKey = 'repara.ui.sidebarCollapsed';
    const saved = window.sessionStorage.getItem(storageKey);
    if (saved === '1') {
        shell.classList.add('is-sidebar-collapsed');
        toggleBtn.setAttribute('aria-expanded', 'false');
    }

    toggleBtn.addEventListener('click', () => {
        const collapsed = shell.classList.toggle('is-sidebar-collapsed');
        toggleBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        window.sessionStorage.setItem(storageKey, collapsed ? '1' : '0');
    });
}
