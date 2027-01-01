(function () {
    const mapElement = document.getElementById('operational-map');
    const dataElement = document.getElementById('map-data');
    const selectionElement = document.getElementById('map-selection');

    if (!mapElement || !dataElement) {
        return;
    }

    const statusElement = document.getElementById('map-status');
    const emptySelectionText = selectionElement ? (selectionElement.dataset.empty || '') : '';
    const locale = document.documentElement.lang === 'en' ? 'en-GB' : 'pl-PL';
    const priorityClasses = ['low', 'medium', 'high', 'critical'];
    const statusClasses = ['open', 'in-progress', 'resolved', 'closed'];

    function readTranslations() {
        try {
            const parsed = JSON.parse(mapElement.dataset.i18n || '{}');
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

    function setStatus(message) {
        if (statusElement) {
            statusElement.textContent = message;
        }
    }

    function isValidCoordinate(latitude, longitude) {
        return Number.isFinite(latitude)
            && Number.isFinite(longitude)
            && latitude >= -90
            && latitude <= 90
            && longitude >= -180
            && longitude <= 180;
    }

    function normalizeClass(value, allowed, fallback) {
        const normalized = String(value || '')
            .toLowerCase()
            .replace(/_/g, '-');

        return allowed.includes(normalized) ? normalized : fallback;
    }

    function formatLastSeen(value) {
        if (!value) {
            return translate('noData', 'brak danych');
        }

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return String(value);
        }

        return new Intl.DateTimeFormat(locale, {
            dateStyle: 'short',
            timeStyle: 'short',
        }).format(date);
    }

    function createLine(label, value) {
        const line = document.createElement('p');
        line.className = 'map-popup__line';

        const labelElement = document.createElement('strong');
        labelElement.textContent = label + ': ';
        line.appendChild(labelElement);
        line.appendChild(document.createTextNode(value));

        return line;
    }

    function createKicker(text) {
        const kicker = document.createElement('p');
        kicker.className = 'map-popup__kicker';
        kicker.textContent = text;
        return kicker;
    }

    function renderEmptySelection() {
        if (!selectionElement) {
            return;
        }

        const empty = document.createElement('p');
        empty.className = 'map-selection__empty';
        empty.textContent = emptySelectionText;
        selectionElement.replaceChildren(empty);
    }

    function renderSelection(content) {
        if (!selectionElement) {
            return;
        }

        selectionElement.replaceChildren(content);
    }

    function spreadOverlapping(latitude, longitude, occupancy) {
        const key = latitude.toFixed(5) + ',' + longitude.toFixed(5);
        const indexAtPoint = occupancy[key] || 0;
        occupancy[key] = indexAtPoint + 1;

        if (indexAtPoint === 0) {
            return [latitude, longitude];
        }

        const angle = indexAtPoint * (Math.PI / 3);
        const step = 0.0018 * Math.ceil(indexAtPoint / 6);

        return [
            latitude + (Math.sin(angle) * step),
            longitude + (Math.cos(angle) * step),
        ];
    }

    function createJobPopup(ticket) {
        const container = document.createElement('div');
        container.className = 'map-popup';
        container.appendChild(createKicker(translate('selectionTicket', 'Wybrane zlecenie')));

        const heading = document.createElement('strong');
        heading.className = 'map-popup__title';
        heading.textContent = '#WO-' + ticket.id + ' · ' + ticket.title;
        container.appendChild(heading);

        container.appendChild(createLine(translate('client', 'Klient'), ticket.clientName + ', ' + ticket.clientCity));
        container.appendChild(createLine(translate('priority', 'Priorytet'), ticket.priorityLabel));
        container.appendChild(createLine(translate('status', 'Status'), ticket.statusLabel));
        container.appendChild(createLine(translate('technician', 'Technik'), ticket.technicianName));

        const link = document.createElement('a');
        link.href = ticket.url;
        link.className = 'btn-secondary btn-sm map-popup__link';
        link.textContent = translate('openTicket', 'Otwórz zgłoszenie');
        container.appendChild(link);

        return container;
    }

    function createTechnicianPopup(technician) {
        const container = document.createElement('div');
        container.className = 'map-popup';
        container.appendChild(createKicker(translate('selectionTechnician', 'Wybrany technik')));

        const heading = document.createElement('strong');
        heading.className = 'map-popup__title';
        heading.textContent = technician.name || translate('technician', 'Technik');
        container.appendChild(heading);

        if (technician.employeeCode) {
            container.appendChild(createLine(translate('code', 'Kod'), technician.employeeCode));
        }

        if (technician.baseLocation) {
            container.appendChild(createLine(translate('base', 'Baza'), technician.baseLocation));
        }

        container.appendChild(createLine(translate('lastLocation', 'Ostatnia lokalizacja'), formatLastSeen(technician.lastSeenAt)));

        return container;
    }

    function createJobIcon(ticket) {
        const priority = normalizeClass(ticket.priority, priorityClasses, 'medium');
        const status = normalizeClass(ticket.status, statusClasses, 'open');

        return window.L.divIcon({
            className: 'map-job-marker',
            html: '<span class="map-job-pin map-job-pin--priority-' + priority
                + ' map-job-pin--status-' + status + '" aria-hidden="true"></span>',
            iconSize: [30, 30],
            iconAnchor: [15, 15],
            popupAnchor: [0, -16],
        });
    }

    function createTechnicianIcon() {
        return window.L.divIcon({
            className: 'map-technician-marker',
            html: '<span class="map-tech-pin" aria-hidden="true"><i class="fa-solid fa-user-gear"></i></span>',
            iconSize: [34, 34],
            iconAnchor: [17, 17],
            popupAnchor: [0, -18],
        });
    }

    if (typeof window.L === 'undefined') {
        mapElement.classList.add('operational-map--unavailable');
        setStatus(translate('libraryFailed', 'Nie udało się załadować biblioteki mapy. Sprawdź połączenie z internetem.'));
        return;
    }

    let payload;
    try {
        payload = JSON.parse(dataElement.textContent || '{}');
    } catch (error) {
        mapElement.classList.add('operational-map--unavailable');
        setStatus(translate('dataReadFailed', 'Nie udało się odczytać danych mapy.'));
        return;
    }

    const map = window.L.map(mapElement, {
        scrollWheelZoom: false,
    }).setView([50.06, 19.94], 9);

    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    const markerLayer = window.L.layerGroup().addTo(map);

    function renderMarkers(data) {
        const tickets = Array.isArray(data.tickets) ? data.tickets : [];
        const technicians = Array.isArray(data.technicians) ? data.technicians : [];

        markerLayer.clearLayers();
        renderEmptySelection();

        const bounds = window.L.latLngBounds();
        const occupancy = {};
        let jobCount = 0;
        let technicianCount = 0;

        tickets.forEach(function (ticket) {
            const latitude = Number(ticket.latitude);
            const longitude = Number(ticket.longitude);

            if (!isValidCoordinate(latitude, longitude)) {
                return;
            }

            const placed = spreadOverlapping(latitude, longitude, occupancy);
            const priority = normalizeClass(ticket.priority, priorityClasses, 'medium');
            const marker = window.L.marker(placed, {
                icon: createJobIcon(ticket),
                title: '#WO-' + ticket.id + ' · ' + ticket.title,
                zIndexOffset: priority === 'critical' ? 500 : (priority === 'high' ? 400 : 300),
            });

            marker.bindPopup(createJobPopup(ticket), {
                className: 'map-leaflet-popup',
            });
            marker.on('click', function () {
                renderSelection(createJobPopup(ticket));
            });
            marker.addTo(markerLayer);
            bounds.extend(placed);
            jobCount += 1;
        });

        technicians.forEach(function (technician) {
            const latitude = Number(technician.latitude);
            const longitude = Number(technician.longitude);

            if (!isValidCoordinate(latitude, longitude)) {
                return;
            }

            const placed = spreadOverlapping(latitude, longitude, occupancy);
            const marker = window.L.marker(placed, {
                icon: createTechnicianIcon(),
                title: technician.name,
                zIndexOffset: 200,
            });

            marker.bindTooltip(technician.name, {
                direction: 'top',
                offset: [0, -16],
                className: 'map-pin-tooltip',
            });
            marker.bindPopup(createTechnicianPopup(technician), {
                className: 'map-leaflet-popup',
            });
            marker.on('click', function () {
                renderSelection(createTechnicianPopup(technician));
            });
            marker.addTo(markerLayer);
            bounds.extend(placed);
            technicianCount += 1;
        });

        if (bounds.isValid()) {
            map.fitBounds(bounds, {
                padding: [40, 40],
                maxZoom: 11,
            });
        }

        setStatus(translate(
            'summary',
            'Na mapie: zlecenia :jobs · technicy :techs.',
            { jobs: jobCount, techs: technicianCount },
        ));
    }

    let requestId = 0;

    async function loadMarkers(technicianId) {
        requestId += 1;
        const currentRequest = requestId;
        const query = technicianId === '' ? '' : '?technician=' + encodeURIComponent(technicianId);

        setStatus(translate('loading', 'Ładowanie danych mapy…'));
        mapElement.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch('/api/map/markers' + query, {
                headers: {
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
            });

            let data = null;
            try {
                data = await response.json();
            } catch (error) {
                data = null;
            }

            if (
                !response.ok
                || !data
                || typeof data !== 'object'
                || Array.isArray(data)
            ) {
                throw new Error('Invalid map markers response');
            }

            if (currentRequest !== requestId) {
                return;
            }

            renderMarkers(data);
        } catch (error) {
            if (currentRequest !== requestId) {
                return;
            }

            setStatus(translate('loadFailed', 'Nie udało się załadować danych mapy. Spróbuj ponownie.'));
        } finally {
            if (currentRequest === requestId) {
                mapElement.removeAttribute('aria-busy');
            }
        }
    }

    renderMarkers(payload);

    const filterForm = document.getElementById('map-filter-form');
    if (filterForm) {
        const filterSelect = document.getElementById('technician');
        const filterClear = document.getElementById('map-filter-clear');

        function syncClearButton() {
            if (filterClear && filterSelect) {
                filterClear.hidden = filterSelect.value === '';
            }
        }

        filterForm.addEventListener('submit', function (event) {
            event.preventDefault();
            syncClearButton();
            loadMarkers(filterSelect ? filterSelect.value : '');
        });

        if (filterSelect) {
            filterSelect.addEventListener('change', syncClearButton);
        }

        if (filterClear && filterSelect) {
            filterClear.addEventListener('click', function () {
                filterSelect.value = '';
                syncClearButton();
                loadMarkers('');
            });
        }

        syncClearButton();
    }
})();
