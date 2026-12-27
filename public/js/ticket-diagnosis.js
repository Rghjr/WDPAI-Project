(function () {
    const widget = document.getElementById('ai-diagnosis-widget');
    if (!widget) {
        return;
    }

    const button = document.getElementById('ai-diagnose-button');
    const label = document.getElementById('ai-diagnose-label');
    const cause = document.getElementById('ai-diagnosis-cause');
    const checks = document.getElementById('ai-diagnosis-checks');
    const parts = document.getElementById('ai-diagnosis-parts');
    const meta = document.getElementById('ai-diagnosis-meta');
    const errorBox = document.getElementById('ai-diagnosis-error');
    const status = document.getElementById('ai-diagnosis-status');

    if (!button || !label || !cause || !checks || !parts) {
        return;
    }

    const endpoint = widget.dataset.diagnoseUrl || '';
    const csrfToken = widget.dataset.csrfToken || '';
    const defaultLabel = label.textContent || 'Uruchom diagnozę AI';

    function showError(message) {
        if (!errorBox) {
            return;
        }

        errorBox.textContent = message;
        errorBox.hidden = message === '';
    }

    function setStatus(message) {
        if (status) {
            status.textContent = message;
        }
    }

    function updateMeta(data) {
        if (!meta) {
            return;
        }

        let text = 'Zapisano diagnozę #' + data.id + '.';
        if (Array.isArray(data.similarTicketIds) && data.similarTicketIds.length > 0) {
            const ids = data.similarTicketIds
                .filter(function (id) {
                    return Number.isInteger(id) && id > 0;
                })
                .map(function (id) {
                    return '#' + id;
                });

            if (ids.length > 0) {
                text += ' Podobne zgłoszenia: ' + ids.join(', ') + '.';
            }
        } else {
            text += ' Brak podobnych zgłoszeń.';
        }

        meta.textContent = text;
    }

    button.addEventListener('click', async function () {
        if (button.disabled || endpoint === '') {
            return;
        }

        showError('');
        setStatus('Analizuję dane zgłoszenia...');
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        label.textContent = 'Analizuję...';

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                credentials: 'same-origin',
            });

            let payload = null;
            try {
                payload = await response.json();
            } catch (error) {
                payload = null;
            }

            if (
                !response.ok
                || !payload
                || typeof payload.cause !== 'string'
                || typeof payload.checks !== 'string'
                || typeof payload.parts !== 'string'
            ) {
                throw new Error('Invalid diagnosis response');
            }

            cause.textContent = payload.cause;
            checks.textContent = payload.checks;
            parts.textContent = payload.parts;
            updateMeta(payload);
            setStatus('Diagnoza została zapisana.');
        } catch (error) {
            setStatus('');
            showError('Nie udało się uzyskać diagnozy AI. Spróbuj ponownie.');
        } finally {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            label.textContent = defaultLabel;
        }
    });
})();
