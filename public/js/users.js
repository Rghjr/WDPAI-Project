(function () {
    const app = document.getElementById('users-app');
    const tableBody = document.getElementById('users-table-body');
    if (!app || !tableBody) {
        return;
    }

    const csrfToken = app.dataset.csrfToken || '';
    const actionMessage = document.getElementById('users-action-message');
    const reassignDialog = document.getElementById('reassign-dialog');
    const reassignForm = document.getElementById('reassign-form');
    const reassignText = document.getElementById('reassign-dialog-text');
    const reassignTarget = document.getElementById('reassign-target');
    const reassignError = document.getElementById('reassign-error');
    const reassignCancel = document.getElementById('reassign-cancel');
    const reassignSubmit = document.getElementById('reassign-submit');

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

    const COLUMN_COUNT = 5;
    let users = [];
    let pendingDeleteUser = null;

    function showMessage(message, type) {
        if (!actionMessage) {
            return;
        }

        actionMessage.textContent = message;
        actionMessage.className = type === 'error' ? 'form-error' : 'form-success';
        actionMessage.hidden = false;
    }

    function findRow(userId) {
        return tableBody.querySelector('tr[data-user-id="' + userId + '"]');
    }

    function showRowError(userId, message) {
        const row = findRow(userId);
        if (!row) {
            return;
        }

        const error = row.querySelector('.user-row-error');
        if (error) {
            error.textContent = message;
            error.hidden = false;
        }
    }

    function clearRowError(userId) {
        const row = findRow(userId);
        if (!row) {
            return;
        }

        const error = row.querySelector('.user-row-error');
        if (error) {
            error.textContent = '';
            error.hidden = true;
        }
    }

    function setRowBusy(userId, busy) {
        const row = findRow(userId);
        if (!row) {
            return;
        }

        row.querySelectorAll('button').forEach(function (button) {
            button.disabled = busy;
        });
    }

    function renderMessage(message, className) {
        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = COLUMN_COUNT;
        cell.textContent = message;
        if (className) {
            cell.className = className;
        }
        row.appendChild(cell);
        tableBody.replaceChildren(row);
    }

    function renderStatusBadge(isBlocked) {
        const badge = document.createElement('span');
        badge.className = isBlocked ? 'badge-red font-bold' : 'badge-green font-bold';
        badge.textContent = isBlocked
            ? translate('statusBlocked', 'Zablokowany')
            : translate('statusActive', 'Aktywny');
        return badge;
    }

    function createCell(label, value) {
        const cell = document.createElement('td');
        cell.dataset.label = label;
        cell.textContent = value;
        return cell;
    }

    function createIconButton(className, iconClass, label, ariaLabel, onClick) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = className;

        const icon = document.createElement('i');
        icon.className = 'fa-solid ' + iconClass;
        icon.setAttribute('aria-hidden', 'true');
        button.appendChild(icon);
        button.appendChild(document.createTextNode(' ' + label));

        const accessibleLabel = ariaLabel || label;
        if (accessibleLabel) {
            button.setAttribute('aria-label', accessibleLabel);
        }

        button.addEventListener('click', onClick);
        return button;
    }

    function renderUsers(list) {
        if (list.length === 0) {
            renderMessage(translate('empty', 'Brak użytkowników.'), 'text-muted');
            return;
        }

        const fragment = document.createDocumentFragment();

        list.forEach(function (user) {
            const row = document.createElement('tr');
            row.dataset.userId = String(user.id);
            row.dataset.userName = typeof user.name === 'string' ? user.name : '';

            const nameCell = createCell(translate('colName', 'Imię i nazwisko'), typeof user.name === 'string' ? user.name : '');
            nameCell.className = 'font-bold';
            row.appendChild(nameCell);

            const emailCell = createCell(translate('colEmail', 'E-mail'), typeof user.email === 'string' ? user.email : '');
            emailCell.className = 'font-mono text-xs';
            row.appendChild(emailCell);

            const roleCell = createCell(translate('colRole', 'Rola systemowa'), '');
            const roleBadge = document.createElement('span');
            const role = typeof user.role === 'string' ? user.role : '';
            roleBadge.className = role === 'ADMIN' ? 'badge-red font-bold' : 'badge-blue font-bold';
            roleBadge.textContent = role;
            roleCell.appendChild(roleBadge);
            row.appendChild(roleCell);

            const statusCell = createCell(translate('colStatus', 'Status konta'), '');
            statusCell.appendChild(renderStatusBadge(user.isBlocked === true));
            row.appendChild(statusCell);

            const actionsCell = createCell(translate('colActions', 'Akcje'), '');
            actionsCell.className = 'text-right';

            const actions = document.createElement('div');
            actions.className = 'table-actions user-actions';

            const blockLabel = user.isBlocked === true
                ? translate('unblock', 'Odblokuj')
                : translate('block', 'Zablokuj');
            const blockIcon = user.isBlocked === true ? 'fa-unlock' : 'fa-lock';
            const blockAriaLabel = user.isBlocked === true
                ? translate('unblockAccountAria', 'Odblokuj konto :name', { name: row.dataset.userName })
                : translate('blockAccountAria', 'Zablokuj konto :name', { name: row.dataset.userName });
            const blockButton = createIconButton(
                'btn-secondary btn-sm',
                blockIcon,
                blockLabel,
                blockAriaLabel,
                function () {
                    toggleBlock(user, blockButton);
                },
            );
            blockButton.classList.add('user-block-btn');
            actions.appendChild(blockButton);

            const deleteButton = createIconButton(
                'btn-danger btn-sm',
                'fa-trash',
                translate('delete', 'Usuń'),
                translate('deleteAccountAria', 'Usuń konto :name', { name: row.dataset.userName }),
                function () {
                    requestDeleteWithConfirmation(user);
                },
            );
            deleteButton.classList.add('user-delete-btn');
            actions.appendChild(deleteButton);

            actionsCell.appendChild(actions);

            const rowError = document.createElement('span');
            rowError.className = 'form-error user-row-error';
            rowError.setAttribute('role', 'alert');
            rowError.hidden = true;
            actionsCell.appendChild(rowError);

            row.appendChild(actionsCell);
            fragment.appendChild(row);
        });

        tableBody.replaceChildren(fragment);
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

    function openReassignDialog(user) {
        if (!reassignDialog || !reassignTarget || typeof reassignDialog.showModal !== 'function') {
            const message = translate('dialogOpenFailed', 'Nie udało się otworzyć okna wyboru konta docelowego.');
            showMessage(message, 'error');
            showRowError(user.id, message);
            return;
        }

        const candidates = users.filter(function (candidate) {
            return candidate.id !== user.id;
        });

        if (candidates.length === 0) {
            const message = translate('noCandidates', 'Brak innego konta, na które można przepiąć zgłoszenia.');
            showMessage(message, 'error');
            showRowError(user.id, message);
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

        reassignText.textContent = translate(
            'dialogText',
            'Konto :name (:email) ma zgłoszenia. Wskaż konto, na które zostaną przepięte przed usunięciem.',
            { name: user.name, email: user.email },
        );
        if (reassignSubmit) {
            reassignSubmit.disabled = false;
        }
        pendingDeleteUser = user;
        reassignDialog.showModal();
        reassignTarget.focus();
    }

    function closeReassignDialog() {
        if (reassignDialog && reassignDialog.open) {
            reassignDialog.close();
        }
        pendingDeleteUser = null;
        clearDialogError();
    }

    async function toggleBlock(user, button) {
        button.disabled = true;
        clearRowError(user.id);

        try {
            const response = await fetch('/api/users/' + user.id + '/block', {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ blocked: user.isBlocked !== true }),
            });

            if (!response.ok) {
                const message = response.status === 400
                    ? translate('cannotBlockSelf', 'Nie można zablokować własnego konta.')
                    : translate('blockFailed', 'Nie udało się zablokować konta.');
                showMessage(message, 'error');
                showRowError(user.id, message);
                button.disabled = false;
                return;
            }

            const updated = await response.json();
            const index = users.findIndex(function (item) {
                return item.id === user.id;
            });

            if (index !== -1) {
                users[index] = updated;
            }

            renderUsers(users);
            showMessage(
                updated.isBlocked === true
                    ? translate('blockedSuccess', 'Konto zostało zablokowane.')
                    : translate('unblockedSuccess', 'Konto zostało odblokowane.'),
                'success',
            );
        } catch (error) {
            const message = translate('blockFailed', 'Nie udało się zablokować konta.');
            showMessage(message, 'error');
            showRowError(user.id, message);
            button.disabled = false;
        }
    }

    async function deleteUser(user, reassignToUserId) {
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

        clearRowError(user.id);
        setRowBusy(user.id, true);

        try {
            const response = await fetch('/api/users/' + user.id, options);

            if (response.status === 204) {
                users = users.filter(function (item) {
                    return item.id !== user.id;
                });
                closeReassignDialog();
                renderUsers(users);
                showMessage(translate('deletedSuccess', 'Konto zostało usunięte.'), 'success');
                return;
            }

            if (response.status === 409 && reassignToUserId === null) {
                setRowBusy(user.id, false);
                openReassignDialog(user);
                return;
            }

            const message = translate('deleteFailed', 'Nie udało się usunąć konta.');
            setRowBusy(user.id, false);
            showMessage(message, 'error');
            if (reassignDialog && reassignDialog.open) {
                showDialogError(message);
                if (reassignSubmit) {
                    reassignSubmit.disabled = false;
                }
            } else {
                showRowError(user.id, message);
            }
        } catch (error) {
            const message = translate('deleteFailed', 'Nie udało się usunąć konta.');
            setRowBusy(user.id, false);
            showMessage(message, 'error');
            if (reassignDialog && reassignDialog.open) {
                showDialogError(message);
                if (reassignSubmit) {
                    reassignSubmit.disabled = false;
                }
            } else {
                showRowError(user.id, message);
            }
        }
    }

    function requestDeleteWithConfirmation(user) {
        const confirmed = window.confirm(translate('confirmDelete', 'Usunąć konto :name (:email)?', { name: user.name, email: user.email }));
        if (!confirmed) {
            return;
        }

        deleteUser(user, null);
    }

    if (reassignForm) {
        reassignForm.addEventListener('submit', function (event) {
            event.preventDefault();

            if (!pendingDeleteUser || !reassignTarget) {
                return;
            }

            const targetId = Number.parseInt(reassignTarget.value, 10);
            if (!Number.isInteger(targetId) || targetId <= 0 || targetId === pendingDeleteUser.id) {
                showDialogError(translate('invalidTarget', 'Wybierz poprawne konto docelowe.'));
                return;
            }

            if (reassignSubmit) {
                reassignSubmit.disabled = true;
            }
            deleteUser(pendingDeleteUser, targetId);
        });
    }

    if (reassignCancel) {
        reassignCancel.addEventListener('click', function () {
            closeReassignDialog();
        });
    }

    if (reassignDialog) {
        reassignDialog.addEventListener('cancel', function () {
            pendingDeleteUser = null;
            clearDialogError();
        });
    }

    renderMessage(translate('loading', 'Ładowanie użytkowników…'), 'text-muted');

    fetch('/api/users', {
        headers: {
            Accept: 'application/json',
        },
        credentials: 'same-origin',
    })
        .then(function (response) {
            if (!response.ok) {
                throw new Error('Request failed with status ' + response.status);
            }

            return response.json();
        })
        .then(function (loadedUsers) {
            if (!Array.isArray(loadedUsers)) {
                throw new Error('Invalid response');
            }

            users = loadedUsers;
            renderUsers(users);
        })
        .catch(function () {
            renderMessage(translate('loadFailed', 'Nie udało się pobrać listy użytkowników.'), 'form-error');
        });
})();
