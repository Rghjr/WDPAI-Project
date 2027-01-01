<?php

declare(strict_types=1);

$isReporter = ($_SESSION['role'] ?? '') === 'REPORTER';
?>
        <!-- Powitanie i status operacyjny -->
        <header class="dashboard-header">
            <div class="greeting-info">
                <h1><?= htmlspecialchars(t('dashboard.greeting', ['name' => $currentUser?->firstName ?? t('dashboard.default_user')]), ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="greeting-subtitle">
                    <i class="fa-solid fa-wrench" aria-hidden="true"></i>
                    <?= htmlspecialchars($currentUser?->employeeCode ?? t('dashboard.default_employee_code'), ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars($currentUser?->baseLocation ?? t('dashboard.default_location'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <div class="greeting-meta">
                <span class="meta-pill green">
                    <span class="status-dot"></span> <?= htmlspecialchars(t('dashboard.status_available'), ENT_QUOTES, 'UTF-8') ?>
                </span>
                <span class="meta-pill">
                    <i class="fa-solid fa-database" aria-hidden="true"></i> <?= htmlspecialchars(t('dashboard.db_connected'), ENT_QUOTES, 'UTF-8') ?>
                </span>
                <a href="/tickets/add" class="btn-primary">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> <?= htmlspecialchars(t('dashboard.new_ticket'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        </header>

        <?php
        $totalAssets = max(1, (int) ($assetStats['total'] ?? 0));
        $operationalAssets = (int) ($assetStats['operational_count'] ?? 0);
        $fleetHealth = number_format(($operationalAssets / $totalAssets) * 100, 1);
        $inServiceAssets = (int) ($assetStats['in_repair_count'] ?? 0) + (int) ($assetStats['out_of_service_count'] ?? 0);
        ?>

        <!-- Statystyki KPI -->
        <section class="stats-grid" aria-label="<?= htmlspecialchars(t('dashboard.kpi_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <a href="/tickets?filter=active" class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('dashboard.active_tickets_title'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></span>
                </div>
                <div class="stat-card__value"><?= (int) ($ticketStats['active_count'] ?? 0) ?></div>
                <div class="stat-card__desc">
                    <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> <?= htmlspecialchars(t('dashboard.active_tickets_desc', ['open' => (int) ($ticketStats['open_count'] ?? 0), 'in_progress' => (int) ($ticketStats['in_progress_count'] ?? 0)]), ENT_QUOTES, 'UTF-8') ?>
                </div>
            </a>

            <a href="/tickets?filter=urgent" class="stat-card critical">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('dashboard.urgent_title'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
                </div>
                <div class="stat-card__value"><?= (int) ($ticketStats['critical_count'] ?? 0) ?> <span class="text-sm font-semibold"><?= htmlspecialchars(t('dashboard.critical_badge'), ENT_QUOTES, 'UTF-8') ?></span></div>
                <div class="stat-card__desc">
                    <i class="fa-solid fa-stopwatch" aria-hidden="true"></i> <?= htmlspecialchars(t('dashboard.urgent_desc', ['count' => (int) ($ticketStats['urgent_count'] ?? 0)]), ENT_QUOTES, 'UTF-8') ?>
                </div>
            </a>

            <a href="/assets" class="stat-card success">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('dashboard.fleet_health_title'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-chart-line" aria-hidden="true"></i></span>
                </div>
                <div class="stat-card__value"><?= htmlspecialchars($fleetHealth) ?>%</div>
                <div class="stat-card__desc">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i> <?= htmlspecialchars(t('dashboard.fleet_health_desc', ['operational' => $operationalAssets, 'total' => (int) ($assetStats['total'] ?? 0)]), ENT_QUOTES, 'UTF-8') ?>
                </div>
            </a>

            <a href="/assets" class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('dashboard.asset_park_title'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-server" aria-hidden="true"></i></span>
                </div>
                <div class="stat-card__value"><?= (int) ($assetStats['total'] ?? 0) ?></div>
                <div class="stat-card__desc">
                    <i class="fa-solid fa-circle text-green text-xs"></i> <?= htmlspecialchars(t('dashboard.asset_park_desc', ['online' => $operationalAssets, 'in_service' => $inServiceAssets]), ENT_QUOTES, 'UTF-8') ?>
                </div>
            </a>
        </section>

        <!-- Szybkie operacje -->
        <section class="quick-actions-section" aria-label="<?= htmlspecialchars(t('dashboard.quick_actions_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fa-solid fa-bolt" aria-hidden="true"></i> <?= htmlspecialchars(t('dashboard.quick_actions_title'), ENT_QUOTES, 'UTF-8') ?>
                </h2>
                <span class="section-subtitle"><?= htmlspecialchars(t('dashboard.quick_actions_subtitle'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="actions-grid">
                <a href="/assets" class="action-btn blue" onclick="event.preventDefault(); alert('<?= htmlspecialchars(t('dashboard.qr_alert'), ENT_QUOTES, 'UTF-8') ?>');">
                    <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                    <div>
                        <strong><?= htmlspecialchars(t('dashboard.qr_title'), ENT_QUOTES, 'UTF-8') ?></strong>
                        <div class="text-xs text-muted"><?= htmlspecialchars(t('dashboard.qr_subtitle'), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </a>
                <a href="/tickets/add" class="action-btn red">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <div>
                        <strong><?= htmlspecialchars(t('dashboard.report_failure_title'), ENT_QUOTES, 'UTF-8') ?></strong>
                        <div class="text-xs text-muted"><?= htmlspecialchars(t('dashboard.report_failure_subtitle'), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </a>
                <?php if (!$isReporter): ?>
                <a href="/map" class="action-btn dark">
                    <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                    <div>
                        <strong><?= htmlspecialchars(t('dashboard.map_title'), ENT_QUOTES, 'UTF-8') ?></strong>
                        <div class="text-xs text-muted"><?= htmlspecialchars(t('dashboard.map_subtitle'), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </a>
                <a href="/diagnostics" class="action-btn purple">
                    <i class="fa-solid fa-brain" aria-hidden="true"></i>
                    <div>
                        <strong><?= htmlspecialchars(t('dashboard.ai_title'), ENT_QUOTES, 'UTF-8') ?></strong>
                        <div class="text-xs text-muted"><?= htmlspecialchars(t('dashboard.ai_subtitle'), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </a>
                <?php endif; ?>
            </div>
        </section>

        <!-- Główny układ: Zlecenia na dziś + Panel Smart Diagnosis AI -->
        <div class="dashboard-main-grid">
            
            <!-- Lista Zleceń na dziś -->
            <section class="tasks" aria-labelledby="today-tasks-title">
                <div class="section-header">
                    <h2 id="today-tasks-title" class="section-title">
                        <i class="fa-solid fa-list-check" aria-hidden="true"></i> <?= htmlspecialchars(t('dashboard.top_active_title'), ENT_QUOTES, 'UTF-8') ?>
                    </h2>
                    <span class="badge-blue"><?= htmlspecialchars(t('dashboard.top_active_count', ['count' => (int) ($ticketStats['active_count'] ?? 0)]), ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <div class="tasks-list">
                    <?php if (empty($activeTickets)): ?>
                        <p class="text-muted"><?= htmlspecialchars(t('dashboard.no_active_tickets'), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php else: ?>
                        <?php foreach ($activeTickets as $item): ?>
                            <article class="task-card <?= $item->priority->borderClass() ?>">
                                <div class="task-header">
                                    <span class="task-id">#WO-<?= $item->id ?></span>
                                    <span class="<?= $item->priority->badgeClass() ?>"><i class="fa-solid fa-circle text-xs"></i> <?= htmlspecialchars(t('ticket_priority.' . strtolower($item->priority->value)), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <h3 class="task-title"><?= htmlspecialchars($item->title) ?></h3>
                                <p class="task-location">
                                    <i class="fa-solid fa-building" aria-hidden="true"></i>
                                    <?= htmlspecialchars($item->assetName) ?> — <?= htmlspecialchars($item->clientName) ?>, <?= htmlspecialchars($item->clientCity) ?>
                                </p>
                                <div class="task-tags">
                                    <span class="tag gray-light"><i class="fa-solid fa-barcode" aria-hidden="true"></i> <?= htmlspecialchars($item->assetSerialNumber) ?></span>
                                    <?php if (!$isReporter && $item->aiSuggestion !== null && $item->aiSuggestion !== ''): ?>
                                        <span class="tag blue-light"><i class="fa-solid fa-robot" aria-hidden="true"></i> <?= htmlspecialchars(t('dashboard.ai_ready'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="task-footer">
                                    <span class="task-time">
                                        <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                        <?= htmlspecialchars(substr($item->createdAt, 0, 16)) ?>
                                    </span>
                                    <div class="flex-row gap-sm">
                                        <a href="/tickets/<?= $item->id ?>" class="btn-primary">
                                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i> <?= htmlspecialchars(t('dashboard.open_ticket'), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Panel boczny: Smart Diagnosis AI & Telemetria -->
            <?php if (!$isReporter): ?>
            <aside class="ai-diagnosis-widget" aria-label="<?= htmlspecialchars(t('dashboard.ai_panel_aria'), ENT_QUOTES, 'UTF-8') ?>">
                <div class="ai-widget-header">
                    <div class="ai-widget-brand">
                        <span class="ai-widget-icon"><i class="fa-solid fa-brain" aria-hidden="true"></i></span>
                        <div>
                            <div class="ai-widget-title"><?= htmlspecialchars(t('dashboard.ai_title'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="ai-widget-subtitle"><?= htmlspecialchars(t('dashboard.ai_subtitle_long'), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                    </div>
                    <span class="ai-badge"><?= htmlspecialchars(t('dashboard.ai_active'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <?php if ($criticalIncident !== null): ?>
                    <div class="ai-telemetry-box">
                        <div class="text-xs font-bold text-muted mb-sm">
                            <?= htmlspecialchars(t('dashboard.incident_title', ['name' => $criticalIncident->assetName]), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <div class="telemetry-row">
                            <span class="telemetry-label"><?= htmlspecialchars(t('dashboard.serial_label'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="telemetry-value font-mono"><?= htmlspecialchars($criticalIncident->assetSerialNumber) ?></span>
                        </div>
                        <div class="telemetry-row">
                            <span class="telemetry-label"><?= htmlspecialchars(t('dashboard.client_location_label'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="telemetry-value"><?= htmlspecialchars($criticalIncident->clientCity) ?></span>
                        </div>
                        <div class="telemetry-row">
                            <span class="telemetry-label"><?= htmlspecialchars(t('dashboard.ticket_status_label'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="telemetry-value text-red"><?= htmlspecialchars(t('ticket_status.' . strtolower($criticalIncident->status->value)), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <div class="ai-suggestion-box">
                        <strong><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> <?= htmlspecialchars(t('dashboard.suggested_action'), ENT_QUOTES, 'UTF-8') ?></strong>
                        <?= htmlspecialchars($criticalIncident->aiSuggestion ?? $criticalIncident->description) ?>
                    </div>

                    <a href="/tickets/<?= $criticalIncident->id ?>" class="btn-ai btn-full">
                        <i class="fa-solid fa-microchip" aria-hidden="true"></i> <?= htmlspecialchars(t('dashboard.view_ai_analysis'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php else: ?>
                    <div class="ai-suggestion-box">
                        <?= htmlspecialchars(t('dashboard.no_critical_incident'), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
            </aside>
            <?php endif; ?>

        </div>