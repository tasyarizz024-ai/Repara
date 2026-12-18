const ruleCheckers = {
    min_length: (val, param) => val.length >= Number(param || 8),
    uppercase: (val) => /[A-Z]/.test(val),
    lowercase: (val) => /[a-z]/.test(val),
    number: (val) => /[0-9]/.test(val),
    symbol: (val) => /[^A-Za-z0-9]/.test(val),
};

export function initPasswordRules() {
    document.querySelectorAll('[data-password-rules-target]').forEach((input) => {
        const targetSelector = input.getAttribute('data-password-rules-target');
        const list = targetSelector ? document.querySelector(targetSelector) : null;
        if (!list) {
            return;
        }

        const items = Array.from(list.querySelectorAll('[data-rule]'));
        const evaluate = () => {
            const val = input.value || '';
            items.forEach((item) => {
                const key = item.getAttribute('data-rule');
                const param = item.getAttribute('data-param');
                const checker = ruleCheckers[key];
                const met = checker ? checker(val, param) : false;
                item.classList.toggle('is-met', met);
                const icon = item.querySelector('i');
                if (icon) {
                    icon.className = met ? 'bi bi-check-circle-fill' : 'bi bi-circle';
                }
            });
        };

        input.addEventListener('input', evaluate);
        evaluate();
    });
}
