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
                        <span class="status-dot"></span> <?= htmlspecialchars(t('map.title'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
                <div class="flex-row flex-wrap gap-md">
                    <div class="meta-pill">
                        <span><strong><?= htmlspecialchars(t('map.active_technicians', ['count' => $activeTechs]), ENT_QUOTES, 'UTF-8') ?></strong></span>
                    </div>
                    <div class="meta-pill">
                        <span><?= htmlspecialchars(t('map.open_tickets'), ENT_QUOTES, 'UTF-8') ?> <strong><?= $openCount ?></strong> (<?= htmlspecialchars(t('map.critical'), ENT_QUOTES, 'UTF-8') ?> <strong class="text-red"><?= $criticalCount ?></strong>)</span>
                    </div>
                </div>
                <div class="flex-row">
                    <a href="/tickets/add" class="btn-primary btn-sm">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> <?= htmlspecialchars(t('map.new_ticket'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </div>
            </div>

            <form id="map-filter-form" method="get" action="/map" class="map-filter-form" aria-label="<?= htmlspecialchars(t('map.filter_aria'), ENT_QUOTES, 'UTF-8') ?>">
                <label for="technician"><?= htmlspecialchars(t('map.technician_label'), ENT_QUOTES, 'UTF-8') ?></label>
                <select id="technician" name="technician" class="form-select">
                    <option value=""><?= htmlspecialchars(t('map.all_technicians'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach ($technicians as $technician): ?>
                        <option value="<?= (int) $technician['id'] ?>" <?= ((int) $technician['id'] === $activeTechnicianFilter) ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string) $technician['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-secondary btn-sm"><?= htmlspecialchars(t('map.filter_submit'), ENT_QUOTES, 'UTF-8') ?></button>
                <button type="button" id="map-filter-clear" class="btn-secondary btn-sm"<?= $activeTechnicianFilter === null ? ' hidden' : '' ?>><?= htmlspecialchars(t('map.filter_clear'), ENT_QUOTES, 'UTF-8') ?></button>
            </form>
        </header>

        <section class="map-panel" aria-label="<?= htmlspecialchars(t('map.panel_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <p id="map-status" class="map-status" role="status" aria-live="polite"><?= htmlspecialchars(t('map.loading'), ENT_QUOTES, 'UTF-8') ?></p>
            <div
                id="operational-map"
                class="operational-map"
                role="region"
                aria-label="<?= htmlspecialchars(t('map.canvas_aria'), ENT_QUOTES, 'UTF-8') ?>"
                data-i18n="<?= jsTranslations([
                    'noData' => 'map_js.no_data',
                    'client' => 'map_js.client',
                    'priority' => 'map_js.priority',
                    'status' => 'map_js.status',
                    'technician' => 'map_js.technician',
                    'openTicket' => 'map_js.open_ticket',
                    'code' => 'map_js.code',
                    'base' => 'map_js.base',
                    'lastLocation' => 'map_js.last_location',
                    'libraryFailed' => 'map_js.library_failed',
                    'dataReadFailed' => 'map_js.data_read_failed',
                    'summary' => 'map_js.summary',
                    'loading' => 'map_js.loading',
                    'loadFailed' => 'map_js.load_failed',
                    'selectionTicket' => 'map_js.selection_ticket',
                    'selectionTechnician' => 'map_js.selection_technician',
                ]) ?>"
            ></div>

            <aside
                id="map-selection"
                class="map-selection"
                aria-live="polite"
                aria-label="<?= htmlspecialchars(t('map.selection_aria'), ENT_QUOTES, 'UTF-8') ?>"
                data-empty="<?= htmlspecialchars(t('map.selection_empty'), ENT_QUOTES, 'UTF-8') ?>"
            >
                <p class="map-selection__empty"><?= htmlspecialchars(t('map.selection_empty'), ENT_QUOTES, 'UTF-8') ?></p>
            </aside>

            <div class="map-legend" aria-label="<?= htmlspecialchars(t('map.legend_aria'), ENT_QUOTES, 'UTF-8') ?>">
                <div class="map-legend__group">
                    <span class="map-legend__title"><?= htmlspecialchars(t('map.legend_priority'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="map-legend__item"><span class="map-legend-pin map-job-pin--priority-critical"></span> <?= htmlspecialchars(t('ticket_priority.critical'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="map-legend__item"><span class="map-legend-pin map-job-pin--priority-high"></span> <?= htmlspecialchars(t('ticket_priority.high'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="map-legend__item"><span class="map-legend-pin map-job-pin--priority-medium"></span> <?= htmlspecialchars(t('ticket_priority.medium'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="map-legend__item"><span class="map-legend-pin map-job-pin--priority-low"></span> <?= htmlspecialchars(t('ticket_priority.low'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="map-legend__group">
                    <span class="map-legend__title"><?= htmlspecialchars(t('map.legend_status'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="map-legend__item"><span class="map-legend-pin map-job-pin--status-open"></span> <?= htmlspecialchars(t('ticket_status.open'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="map-legend__item"><span class="map-legend-pin map-job-pin--status-in-progress"></span> <?= htmlspecialchars(t('ticket_status.in_progress'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="map-legend__group">
                    <span class="map-legend__title"><?= htmlspecialchars(t('map.legend_technicians'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="map-legend__item"><span class="map-legend-pin map-legend-pin--tech"><i class="fa-solid fa-user-gear" aria-hidden="true"></i></span> <?= htmlspecialchars(t('map.legend_last_location'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
        </section>

        <script type="application/json" id="map-data"><?= $mapJson ?></script>
