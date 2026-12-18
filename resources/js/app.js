import Collapse from 'bootstrap/js/dist/collapse';
import Dropdown from 'bootstrap/js/dist/dropdown';
import Modal from 'bootstrap/js/dist/modal';
import Offcanvas from 'bootstrap/js/dist/offcanvas';
import Tooltip from 'bootstrap/js/dist/tooltip';

import { initSidebar } from './modules/sidebar';
import { initToasts } from './modules/toast';
import { initOtpInputs } from './modules/otp';
import { initPasswordRules } from './modules/password-rules';
import { initRevealPassword } from './modules/reveal-password';
import { initAiWidget } from './modules/ai-widget';

function initServiceFilterChips() {
    const group = document.querySelector('[data-filter-chips]');
    const list = document.querySelector('[data-filter-items]');
    if (!group || !list) {
        return;
    }

    const chips = Array.from(group.querySelectorAll('[data-filter-value]'));
    const cards = Array.from(list.querySelectorAll('[data-filter-category]'));

    chips.forEach((chip) => {
        chip.addEventListener('click', () => {
            const value = chip.getAttribute('data-filter-value');
            chips.forEach((c) => {
                const active = c === chip;
                c.classList.toggle('is-selected', active);
                c.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            cards.forEach((card) => {
                const cats = (card.getAttribute('data-filter-category') || '').split(',');
                const visible = value === 'semua' || cats.includes(value);
                card.classList.toggle('d-none', !visible);
            });
        });
    });
}

async function initCharts() {
    const chartNodes = Array.from(document.querySelectorAll('[data-repara-chart]'));
    if (chartNodes.length === 0) {
        return;
    }

    const { default: Chart } = await import('chart.js/auto');
    const styles = window.getComputedStyle(document.documentElement);
    const textSecondary = styles.getPropertyValue('--text-secondary').trim() || '#9AA9C2';
    const accent1 = styles.getPropertyValue('--accent-1').trim() || '#22D3EE';
    const accent2 = styles.getPropertyValue('--accent-2').trim() || '#3B82F6';

    chartNodes.forEach((canvas) => {
        const labels = JSON.parse(canvas.getAttribute('data-labels') || '[]');
        const values = JSON.parse(canvas.getAttribute('data-values') || '[]');
        const label = canvas.getAttribute('data-series-label') || 'Data';

        new Chart(canvas, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label,
                    data: values,
                    borderColor: accent1,
                    backgroundColor: 'rgba(34, 211, 238, 0.14)',
                    pointBackgroundColor: accent2,
                    borderWidth: 2,
                    tension: 0.35,
                    fill: true,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: { color: textSecondary },
                    },
                },
                scales: {
                    x: {
                        ticks: { color: textSecondary },
                        grid: { color: 'rgba(255,255,255,0.06)' },
                    },
                    y: {
                        ticks: { color: textSecondary },
                        grid: { color: 'rgba(255,255,255,0.06)' },
                    },
                },
            },
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
        new Tooltip(el);
    });

    // Pastikan komponen Bootstrap ter-registrasi untuk tree-shaking
    void Collapse;
    void Dropdown;
    void Modal;
    void Offcanvas;

    initSidebar();
    initToasts();
    initOtpInputs();
    initPasswordRules();
    initRevealPassword();
    initServiceFilterChips();
    initCharts();
    initAiWidget();
});
