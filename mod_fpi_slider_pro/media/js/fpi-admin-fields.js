(function () {
    'use strict';

    if (window.FpiSliderAdminFieldsBound) {
        return;
    }
    window.FpiSliderAdminFieldsBound = true;

    document.addEventListener('click', function (event) {
        const button = event.target && event.target.closest
            ? event.target.closest('.fpi-admin-presets [data-value], .fpi-admin-layouts [data-value], .fpi-visual-picker [data-value]')
            : null;
        if (!button) {
            return;
        }

        const container = button.closest('.fpi-admin-presets, .fpi-admin-layouts, .fpi-visual-picker');
        const input = container && container.querySelector('input[type="hidden"]');
        if (!container || !input || button.disabled) {
            return;
        }

        input.value = button.dataset.value || '';
        container.querySelectorAll('.is-active').forEach(function (item) {
            item.classList.remove('is-active');
        });
        button.classList.add('is-active');
        container.querySelectorAll('[data-value]').forEach(function (item) { item.setAttribute('aria-pressed', item === button ? 'true' : 'false'); });
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });
})();
