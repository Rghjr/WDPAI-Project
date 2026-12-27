(function () {
    const tableBody = document.getElementById('users-table-body');
    if (!tableBody) {
        return;
    }

    function renderMessage(message, className) {
        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = 4;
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
        badge.textContent = isBlocked ? 'Zablokowany' : 'Aktywny';
        return badge;
    }

    function createCell(label, value) {
        const cell = document.createElement('td');
        cell.dataset.label = label;
        cell.textContent = value;
        return cell;
    }

    function renderUsers(users) {
        if (users.length === 0) {
            renderMessage('Brak użytkowników.', 'text-muted');
            return;
        }

        const fragment = document.createDocumentFragment();

        users.forEach(function (user) {
            const row = document.createElement('tr');

            const nameCell = createCell('Imię i nazwisko', typeof user.name === 'string' ? user.name : '');
            nameCell.className = 'font-bold';
            row.appendChild(nameCell);

            const emailCell = createCell('E-mail', typeof user.email === 'string' ? user.email : '');
            emailCell.className = 'font-mono text-xs';
            row.appendChild(emailCell);

            const roleCell = createCell('Rola systemowa', '');
            const roleBadge = document.createElement('span');
            const role = typeof user.role === 'string' ? user.role : '';
            roleBadge.className = role === 'ADMIN' ? 'badge-red font-bold' : 'badge-blue font-bold';
            roleBadge.textContent = role;
            roleCell.appendChild(roleBadge);
            row.appendChild(roleCell);

            const statusCell = createCell('Status konta', '');
            statusCell.appendChild(renderStatusBadge(user.isBlocked === true));
            row.appendChild(statusCell);

            fragment.appendChild(row);
        });

        tableBody.replaceChildren(fragment);
    }

    renderMessage('Ładowanie użytkowników…', 'text-muted');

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
        .then(function (users) {
            if (!Array.isArray(users)) {
                throw new Error('Invalid response');
            }

            renderUsers(users);
        })
        .catch(function () {
            renderMessage('Nie udało się pobrać listy użytkowników.', 'form-error');
        });
})();
