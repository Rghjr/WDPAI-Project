(function () {
    const app = document.getElementById('user-card-app');
    if (!app) {
        return;
    }

    const csrfToken = app.dataset.csrfToken || '';
    const userId = Number.parseInt(app.dataset.userId || '', 10);
    const userName = app.dataset.userName || '';
    const userEmail = app.dataset.userEmail || '';
    const isSelf = app.dataset.isSelf === '1';
    const actionMessage = document.getElementById('user-card-action-message');
    const blockButton = document.getElementById('user-card-block');
    const deleteButton = document.getElementById('user-card-delete');
    const reassignDialog = document.getElementById('reassign-dialog');
    const reassignForm = document.getElementById('reassign-form');
    const reassignText = document.getElementById('reassign-dialog-text');
    const reassignTarget = document.getElementById('reassign-target');
    const reassignError = document.getElementById('reassign-error');
    const reassignCancel = document.getElementById('reassign-cancel');
    const reassignSubmit = document.getElementById('reassign-submit');

    if (!Number.isInteger(userId) || userId <= 0 || isSelf) {
        return;
    }

    function readTranslations() {
        try {
            const parsed = JSON.parse(app.dataset.i18n || '{}');
            return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
        } catch (error) {
            return {};
        }
    }

    const translations = readTranslations();

    function translate(key, fallback, replacements) {
        const template = typeof translations[key] === 'string' ? translations[key] : fallback;
        if (!replacements) {
            return template;
        }

        return template.replace(/:([a-zA-Z_]+)/g, function (match, name) {
            return Object.prototype.hasOwnProperty.call(replacements, name) ? String(replacements[name]) : match;
        });
    }

    function showMessage(message, type) {
        if (!actionMessage) {
            return;
        }

        actionMessage.textContent = message;
        actionMessage.className = type === 'error' ? 'form-error' : 'form-success';
        actionMessage.hidden = false;
    }

    function showDialogError(message) {
        if (!reassignError) {
            return;
        }

        reassignError.textContent = message;
        reassignError.hidden = false;
    }

    function clearDialogError() {
        if (!reassignError) {
            return;
        }

        reassignError.textContent = '';
        reassignError.hidden = true;
    }

    function setBusy(busy) {
        if (blockButton) {
            blockButton.disabled = busy;
        }
        if (deleteButton) {
            deleteButton.disabled = busy;
        }
        if (reassignSubmit) {
            reassignSubmit.disabled = busy;
        }
    }

    function updateBlockButton(isBlocked) {
        if (!blockButton) {
            return;
        }

        app.dataset.isBlocked = isBlocked ? '1' : '0';
        const icon = blockButton.querySelector('i');
        if (icon) {
            icon.className = 'fa-solid ' + (isBlocked ? 'fa-unlock' : 'fa-lock');
        }
        const label = blockButton.querySelector('.user-card-block-label');
        if (label) {
            label.textContent = isBlocked
                ? translate('unblock', 'Odblokuj')
                : translate('block', 'Zablokuj');
        }
        blockButton.setAttribute(
            'aria-label',
            isBlocked
                ? translate('unblockAccountAria', 'Odblokuj konto :name', { name: userName })
                : translate('blockAccountAria', 'Zablokuj konto :name', { name: userName }),
        );
    }

    async function toggleBlock() {
        if (!blockButton) {
            return;
        }

        const currentlyBlocked = app.dataset.isBlocked === '1';
        setBusy(true);

        try {
            const response = await fetch('/api/users/' + userId + '/block', {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ blocked: !currentlyBlocked }),
            });

            if (!response.ok) {
                const message = response.status === 400
                    ? translate('cannotBlockSelf', 'Nie można zablokować własnego konta.')
                    : translate('blockFailed', 'Nie udało się zablokować konta.');
                showMessage(message, 'error');
                setBusy(false);
                return;
            }

            const updated = await response.json();
            updateBlockButton(updated.isBlocked === true);
            showMessage(
                updated.isBlocked === true
                    ? translate('blockedSuccess', 'Konto zostało zablokowane.')
                    : translate('unblockedSuccess', 'Konto zostało odblokowane.'),
                'success',
            );
            window.setTimeout(function () {
                window.location.reload();
            }, 600);
        } catch (error) {
            showMessage(translate('blockFailed', 'Nie udało się zablokować konta.'), 'error');
            setBusy(false);
        }
    }

    async function loadCandidates() {
        const response = await fetch('/api/users', {
            headers: {
                Accept: 'application/json',
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error('Request failed with status ' + response.status);
        }

        const loadedUsers = await response.json();
        if (!Array.isArray(loadedUsers)) {
            throw new Error('Invalid response');
        }

        return loadedUsers.filter(function (candidate) {
            return candidate.id !== userId;
        });
    }

    async function openReassignDialog() {
        if (!reassignDialog || !reassignTarget || typeof reassignDialog.showModal !== 'function') {
            showMessage(translate('dialogOpenFailed', 'Nie udało się otworzyć okna wyboru konta docelowego.'), 'error');
            return;
        }

        try {
            const candidates = await loadCandidates();
            if (candidates.length === 0) {
                showMessage(translate('noCandidates', 'Brak innego konta, na które można przepiąć zgłoszenia.'), 'error');
                return;
            }

            clearDialogError();
            reassignTarget.replaceChildren();
            candidates.forEach(function (candidate) {
                const option = document.createElement('option');
                option.value = String(candidate.id);
                option.textContent = candidate.name + ' (' + candidate.email + ') — ' + candidate.role;
                reassignTarget.appendChild(option);
            });

            if (reassignText) {
                reassignText.textContent = translate(
                    'dialogText',
                    'Konto :name (:email) ma zgłoszenia. Wskaż konto, na które zostaną przepięte przed usunięciem.',
                    { name: userName, email: userEmail },
                );
            }
            if (reassignSubmit) {
                reassignSubmit.disabled = false;
            }
            reassignDialog.showModal();
            reassignTarget.focus();
        } catch (error) {
            showMessage(translate('loadFailed', 'Nie udało się pobrać listy użytkowników.'), 'error');
        }
    }

    function closeReassignDialog() {
        if (reassignDialog && reassignDialog.open) {
            reassignDialog.close();
        }
        clearDialogError();
    }

    async function deleteUser(reassignToUserId) {
        const headers = {
            Accept: 'application/json',
            'X-CSRF-Token': csrfToken,
        };
        const options = {
            method: 'DELETE',
            headers: headers,
            credentials: 'same-origin',
        };

        if (reassignToUserId !== null) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify({ reassignToUserId: reassignToUserId });
        }

        setBusy(true);

        try {
            const response = await fetch('/api/users/' + userId, options);

            if (response.status === 204) {
                window.location.href = '/admin/users';
                return;
            }

            if (response.status === 409 && reassignToUserId === null) {
                setBusy(false);
                await openReassignDialog();
                return;
            }

            const message = response.status === 400
                ? translate('cannotDeleteSelf', 'Nie można usunąć własnego konta.')
                : translate('deleteFailed', 'Nie udało się usunąć konta.');
            setBusy(false);
            showMessage(message, 'error');
            if (reassignDialog && reassignDialog.open) {
                showDialogError(message);
            }
        } catch (error) {
            const message = translate('deleteFailed', 'Nie udało się usunąć konta.');
            setBusy(false);
            showMessage(message, 'error');
            if (reassignDialog && reassignDialog.open) {
                showDialogError(message);
            }
        }
    }

    if (blockButton) {
        blockButton.addEventListener('click', function () {
            toggleBlock();
        });
    }

    if (deleteButton) {
        deleteButton.addEventListener('click', function () {
            const confirmed = window.confirm(translate(
                'confirmDelete',
                'Usunąć konto :name (:email)?',
                { name: userName, email: userEmail },
            ));
            if (!confirmed) {
                return;
            }

            deleteUser(null);
        });
    }

    if (reassignForm) {
        reassignForm.addEventListener('submit', function (event) {
            event.preventDefault();

            if (!reassignTarget) {
                return;
            }

            const targetId = Number.parseInt(reassignTarget.value, 10);
            if (!Number.isInteger(targetId) || targetId <= 0 || targetId === userId) {
                showDialogError(translate('invalidTarget', 'Wybierz poprawne konto docelowe.'));
                return;
            }

            deleteUser(targetId);
        });
    }

    if (reassignCancel) {
        reassignCancel.addEventListener('click', function () {
            closeReassignDialog();
        });
    }

    if (reassignDialog) {
        reassignDialog.addEventListener('cancel', function () {
            clearDialogError();
        });
    }
})();
