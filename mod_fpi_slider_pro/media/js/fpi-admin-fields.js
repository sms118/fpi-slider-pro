(function () {
    'use strict';
    if (window.FpiSliderAdminFieldsBound) return;
    window.FpiSliderAdminFieldsBound = true;

    const parse = function (value) {
        try {
            const result = JSON.parse(value || '{}');
            return result && typeof result === 'object' && !Array.isArray(result) ? result : {};
        } catch (error) {
            return {};
        }
    };

    const engineInput = function () {
        return document.querySelector('.fpi-engine-picker input[type="radio"]:checked')
            || document.getElementById('jform_params_visual_engine');
    };

    const renderEngineSettings = function (root) {
        const hidden = root.querySelector('input[type="hidden"]');
        const host = root.querySelector('[data-engine-settings-controls]');
        const schemas = parse(root.dataset.schemas);
        const engineField = engineInput();
        const engine = engineField ? engineField.value : 'cinematic_hero';
        const schema = schemas[engine] || {};
        const values = parse(hidden.value);
        if (!values[engine] || typeof values[engine] !== 'object' || Array.isArray(values[engine])) values[engine] = {};
        const current = values[engine];

        host.replaceChildren();
        const grid = document.createElement('div');
        grid.className = 'fpi-engine-settings-grid';

        Object.keys(schema).forEach(function (key) {
            const definition = schema[key];
            const wrap = document.createElement('label');
            wrap.className = 'fpi-engine-setting';
            const title = document.createElement('span');
            title.className = 'fpi-engine-setting-label';
            title.textContent = key.replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
            let control;

            if (definition.type === 'boolean') {
                control = document.createElement('input');
                control.type = 'checkbox';
                control.checked = Object.prototype.hasOwnProperty.call(current, key) ? !!current[key] : !!definition.default;
            } else if (definition.type === 'select') {
                control = document.createElement('select');
                (definition.options || []).forEach(function (optionValue) {
                    const option = document.createElement('option');
                    option.value = optionValue;
                    option.textContent = optionValue;
                    control.appendChild(option);
                });
                control.value = Object.prototype.hasOwnProperty.call(current, key) ? current[key] : definition.default;
            } else {
                control = document.createElement('input');
                control.type = definition.type === 'color' ? 'color' : 'number';
                if (control.type === 'number') {
                    control.min = definition.min;
                    control.max = definition.max;
                    control.step = 1;
                }
                control.value = Object.prototype.hasOwnProperty.call(current, key) ? current[key] : definition.default;
            }

            control.dataset.settingKey = key;
            control.addEventListener('change', function () {
                current[key] = control.type === 'checkbox' ? control.checked
                    : (control.type === 'number' ? Number(control.value) : control.value);
                values[engine] = current;
                hidden.value = JSON.stringify(values);
                hidden.dispatchEvent(new Event('input', { bubbles: true }));
                hidden.dispatchEvent(new Event('change', { bubbles: true }));
            });
            wrap.appendChild(title);
            wrap.appendChild(control);
            grid.appendChild(wrap);
        });

        if (!Object.keys(schema).length) {
            const note = document.createElement('p');
            note.className = 'form-text';
            note.textContent = 'برای موتور انتخاب‌شده تنظیم اختصاصی تعریف نشده است.';
            host.appendChild(note);
        } else {
            host.appendChild(grid);
        }
    };

    document.addEventListener('click', function (event) {
        const button = event.target && event.target.closest
            ? event.target.closest('.fpi-admin-presets [data-value], .fpi-admin-layouts [data-value], .fpi-visual-picker [data-value]')
            : null;
        if (!button) return;
        const container = button.closest('.fpi-admin-presets, .fpi-admin-layouts, .fpi-visual-picker');
        const input = container && container.querySelector('input[type="hidden"]');
        if (!container || !input || button.disabled) return;
        input.value = button.dataset.value || '';
        container.querySelectorAll('.is-active').forEach(function (item) { item.classList.remove('is-active'); });
        button.classList.add('is-active');
        container.querySelectorAll('[data-value]').forEach(function (item) {
            item.setAttribute('aria-pressed', item === button ? 'true' : 'false');
        });
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    document.addEventListener('change', function (event) {
        if (event.target && ((event.target.matches && event.target.matches('.fpi-engine-picker input[type="radio"]')) || event.target.id === 'jform_params_visual_engine')) {
            document.querySelectorAll('[data-fpi-engine-settings]').forEach(renderEngineSettings);
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-fpi-engine-settings]').forEach(renderEngineSettings);
    });
    if (document.readyState !== 'loading') {
        document.querySelectorAll('[data-fpi-engine-settings]').forEach(renderEngineSettings);
    }
})();
