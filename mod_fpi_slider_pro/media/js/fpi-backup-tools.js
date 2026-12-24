(function () {
    'use strict';

    const selector = '[data-fpi-backup-tools]';

    const request = async function (container, task, backup) {
        const payload = {
            task,
            id: Number.parseInt(container.dataset.moduleId || '0', 10)
        };


        if (backup && typeof backup === 'object') {
            payload.backup = backup;
        }

        const endpoint = new URL(container.dataset.endpoint, window.location.href);
        if (endpoint.origin !== window.location.origin) {
            throw new Error('Invalid backup endpoint.');
        }

        const response = await fetch(endpoint.toString(), {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-Token': container.dataset.tokenName
            },
            body: JSON.stringify(payload)
        });

        const raw = await response.text();
        let envelope;
        try {
            envelope = JSON.parse(raw);
        } catch (error) {
            throw new Error('Invalid server response (HTTP ' + response.status + ').');
        }

        if (!response.ok || !envelope || envelope.success !== true) {
            throw new Error((envelope && envelope.message) || ('HTTP ' + response.status));
        }

        let result = envelope.data;
        if (Array.isArray(result)) {
            result = result.length ? result[0] : null;
        }

        if (!result || result.success !== true) {
            throw new Error((result && result.message) || 'FPI Slider operation failed.');
        }

        return result;
    };

    const showError = function (key, error) {
        console.error('FPI Slider backup operation failed:', error);
        Joomla.renderMessages({
            error: [Joomla.Text._(key)]
        });
    };

    const init = function (container) {
        if (!container || container.dataset.fpiBound === '1') {
            return;
        }
        container.dataset.fpiBound = '1';

        const exportButton = container.querySelector('[data-fpi-export]');
        const importButton = container.querySelector('[data-fpi-import]');
        const fileInput = container.querySelector('[data-fpi-file]');

        if (exportButton) {
            exportButton.addEventListener('click', async function (event) {
                event.preventDefault();
                if (exportButton.disabled || exportButton.dataset.busy === '1') {
                    return;
                }

                exportButton.dataset.busy = '1';
                exportButton.disabled = true;
                try {
                    const result = await request(container, 'export');
                    if (!result.backup || result.backup.format !== 'fpi-slider-pro-backup') {
                        throw new Error('The export payload does not match the FPI Slider backup format.');
                    }

                    const blob = new Blob([JSON.stringify(result.backup, null, 2)], {
                        type: 'application/json;charset=utf-8'
                    });
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = 'fpi_slider_backup_' + new Date().toISOString().slice(0, 10) + '.json';
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    window.setTimeout(function () {
                        URL.revokeObjectURL(url);
                    }, 1500);
                } catch (error) {
                    showError('MOD_FPI_SLIDER_PRO_EXPORT_ERROR', error);
                } finally {
                    exportButton.disabled = false;
                    exportButton.dataset.busy = '0';
                }
            });
        }

        if (!importButton || !fileInput) {
            return;
        }

        importButton.addEventListener('click', function () {
            if (!importButton.disabled) {
                fileInput.click();
            }
        });

        fileInput.addEventListener('change', async function () {
            const file = fileInput.files && fileInput.files[0];
            if (!file) {
                return;
            }

            try {
                if (file.size > 2 * 1024 * 1024) {
                    throw new Error(Joomla.Text._('MOD_FPI_SLIDER_PRO_FILE_TOO_LARGE'));
                }
                if (!window.confirm(Joomla.Text._('MOD_FPI_SLIDER_PRO_IMPORT_CONFIRM'))) {
                    return;
                }

                const backup = JSON.parse(await file.text());
                const legacy = backup && (
                    backup.extension === 'mod_fpi_slider_pro'
                    || Array.isArray(backup.slides)
                    || (backup.settings && typeof backup.settings === 'object')
                );
                if (!backup || (backup.format !== 'fpi-slider-pro-backup' && !legacy)) {
                    throw new Error(Joomla.Text._('MOD_FPI_SLIDER_PRO_INVALID_JSON'));
                }

                importButton.disabled = true;
                const result = await request(container, 'import', backup);
                Joomla.renderMessages({
                    success: [result.message || Joomla.Text._('MOD_FPI_SLIDER_PRO_IMPORT_SUCCESS')]
                });
                window.setTimeout(function () {
                    window.location.reload();
                }, 1200);
            } catch (error) {
                showError('MOD_FPI_SLIDER_PRO_IMPORT_ERROR', error);
            } finally {
                importButton.disabled = false;
                fileInput.value = '';
            }
        });
    };

    const initAll = function () {
        document.querySelectorAll(selector).forEach(init);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll, { once: true });
    } else {
        initAll();
    }
})();
