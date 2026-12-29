<?php

declare(strict_types=1);

$activeTechs = (int) ($userStats['active_technicians'] ?? 0);
$openCount = (int) ($ticketStats['open_count'] ?? 0);
$criticalCount = (int) ($ticketStats['critical_count'] ?? 0);
$technicians = is_array($technicians ?? null) ? $technicians : [];
$activeTechnicianFilter = $activeTechnicianFilter ?? null;
$mapData = is_array($mapData ?? null) ? $mapData : ['tickets' => [], 'technicians' => []];
$mapJson = json_encode(
    $mapData,
    JSON_UNESCAPED_UNICODE
    | JSON_HEX_TAG
    | JSON_HEX_AMP
    | JSON_HEX_APOS
    | JSON_HEX_QUOT
    | JSON_THROW_ON_ERROR
);
?>
        <header class="card-block mb-lg">
            <div class="flex-between flex-wrap gap-md">
                <div class="flex-row gap-sm">
                    <span class="meta-pill green">
                        <span class="status-dot"></span> Mapa operacyjna zleceń i techników
                    </span>
                </div>
                <div class="flex-row flex-wrap gap-md">
                    <div class="meta-pill">
                        <span><strong><?= $activeTechs ?> Techników aktywnych</strong></span>
                    </div>
                    <div class="meta-pill">
                        <span>Otwarte zgłoszenia: <strong><?= $openCount ?></strong> (Krytyczne: <strong class="text-red"><?= $criticalCount ?></strong>)</span>
                    </div>
                </div>
                <div class="flex-row">
                    <a href="/tickets/add" class="btn-primary btn-sm">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Nowe zlecenie #WO
                    </a>
                </div>
            </div>

            <form id="map-filter-form" method="get" action="/map" class="map-filter-form" aria-label="Filtr mapy operacyjnej">
                <label for="technician">Technik:</label>
                <select id="technician" name="technician" class="form-select">
                    <option value="">Wszyscy technicy</option>
                    <?php foreach ($technicians as $technician): ?>
                        <option value="<?= (int) $technician['id'] ?>" <?= ((int) $technician['id'] === $activeTechnicianFilter) ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string) $technician['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-secondary btn-sm">Filtruj</button>
                <button type="button" id="map-filter-clear" class="btn-secondary btn-sm"<?= $activeTechnicianFilter === null ? ' hidden' : '' ?>>Wyczyść filtr</button>
            </form>
        </header>

        <section class="map-panel" aria-label="Mapa operacyjna zleceń i lokalizacji techników">
            <p id="map-status" class="map-status" role="status" aria-live="polite">Ładowanie mapy…</p>
            <div id="operational-map" class="operational-map" role="region" aria-label="Mapa zleceń i lokalizacji techników"></div>

            <div class="map-legend" aria-label="Legenda mapy">
                <div class="map-legend__group">
                    <span class="map-legend__title">Priorytet zlecenia (kolor):</span>
                    <span class="map-legend__item"><span class="map-legend-pin map-job-pin--priority-critical"></span> Krytyczny</span>
                    <span class="map-legend__item"><span class="map-legend-pin map-job-pin--priority-high"></span> Wysoki</span>
                    <span class="map-legend__item"><span class="map-legend-pin map-job-pin--priority-medium"></span> Średni</span>
                    <span class="map-legend__item"><span class="map-legend-pin map-job-pin--priority-low"></span> Niski</span>
                </div>
                <div class="map-legend__group">
                    <span class="map-legend__title">Status zlecenia (obwódka):</span>
                    <span class="map-legend__item"><span class="map-legend-pin map-job-pin--status-open"></span> Otwarte</span>
                    <span class="map-legend__item"><span class="map-legend-pin map-job-pin--status-in-progress"></span> W trakcie</span>
                </div>
                <div class="map-legend__group">
                    <span class="map-legend__title">Technicy:</span>
                    <span class="map-legend__item"><span class="map-legend-pin map-legend-pin--tech"><i class="fa-solid fa-user-gear" aria-hidden="true"></i></span> Ostatnia lokalizacja</span>
                </div>
            </div>
        </section>

        <script type="application/json" id="map-data"><?= $mapJson ?></script>
