(function () {
    const app = document.getElementById('users-app');
    const tableBody = document.getElementById('users-table-body');
    if (!app || !tableBody) {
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

    function translate(key, fallback) {
        return typeof translations[key] === 'string' ? translations[key] : fallback;
    }

    const COLUMN_COUNT = 5;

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

            const cardLink = document.createElement('a');
            cardLink.href = '/admin/users/' + encodeURIComponent(String(user.id));
            cardLink.className = 'btn-secondary btn-sm';

            const icon = document.createElement('i');
            icon.className = 'fa-solid fa-id-card';
            icon.setAttribute('aria-hidden', 'true');
            cardLink.appendChild(icon);
            cardLink.appendChild(document.createTextNode(' ' + translate('accountCard', 'Karta konta')));
            actions.appendChild(cardLink);

            actionsCell.appendChild(actions);
            row.appendChild(actionsCell);
            fragment.appendChild(row);
        });

        tableBody.replaceChildren(fragment);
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

            renderUsers(loadedUsers);
        })
        .catch(function () {
            renderMessage(translate('loadFailed', 'Nie udało się pobrać listy użytkowników.'), 'form-error');
        });
})();
