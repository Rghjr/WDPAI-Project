<?php

declare(strict_types=1);

$activeCount = (int) ($ticketStats['active_count'] ?? 0);
$criticalCount = (int) ($ticketStats['critical_count'] ?? 0);
$totalAssets = (int) ($assetStats['total'] ?? 0);
?>
        <?php if ($criticalIncident !== null): ?>
            <section class="ai-p1-banner mb-lg">
                <div class="ai-p1-accent-stripe"></div>
                <div class="ai-p1-content">
                    <div class="flex-row gap-md">
                        <div class="ai-p1-icon-badge">
                            <i class="fa-solid fa-triangle-exclamation text-red text-xl"></i>
                        </div>
                        <div>
                            <div class="flex-row flex-wrap gap-xs mb-xs">
                                <span class="badge-red text-xs font-bold uppercase tracking-wider"><?= htmlspecialchars(t('diagnostics.priority_incident', ['id' => $criticalIncident->id]), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="font-mono text-xs font-semibold"><?= htmlspecialchars($criticalIncident->assetSerialNumber) ?></span>
                                <span class="text-muted">•</span>
                                <span class="text-xs text-muted"><?= htmlspecialchars($criticalIncident->clientName) ?> (<?= htmlspecialchars($criticalIncident->clientCity) ?>)</span>
                            </div>
                            <h1 class="text-lg font-extrabold text-main leading-tight">
                                <?= htmlspecialchars($criticalIncident->title) ?>
                            </h1>
                        </div>
                    </div>

                    <div class="ai-p1-actions">
                        <a href="/tickets/<?= $criticalIncident->id ?>" class="btn-primary btn-sm">
                            <i class="fa-solid fa-wrench"></i> <?= htmlspecialchars(t('diagnostics.open_ticket'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <section class="stats-grid mb-lg" aria-label="<?= htmlspecialchars(t('diagnostics.stats_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('diagnostics.ai_diagnosed'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-brain"></i></span>
                </div>
                <div class="stat-card__value text-blue"><?= count($aiDiagnosedTickets) ?></div>
                <div class="stat-card__desc text-muted"><?= htmlspecialchars(t('diagnostics.stored_postgres'), ENT_QUOTES, 'UTF-8') ?></div>
            </div>

            <div class="stat-card critical">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('diagnostics.critical_incidents'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-bug"></i></span>
                </div>
                <div class="stat-card__value text-red"><?= $criticalCount ?></div>
                <div class="stat-card__desc text-red"><?= htmlspecialchars(t('diagnostics.urgent_required'), ENT_QUOTES, 'UTF-8') ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('diagnostics.monitored_machines'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-server"></i></span>
                </div>
                <div class="stat-card__value text-green"><?= $totalAssets ?></div>
                <div class="stat-card__desc text-muted"><?= htmlspecialchars(t('diagnostics.active_tickets', ['count' => $activeCount]), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        </section>

        <section class="data-table-container">
            <div class="table-responsive">
                <table class="data-table" aria-label="<?= htmlspecialchars(t('diagnostics.table_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars(t('diagnostics.col_ticket'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('diagnostics.col_machine'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('diagnostics.col_ai'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('diagnostics.col_status'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col" class="text-right"><?= htmlspecialchars(t('diagnostics.col_action'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($aiDiagnosedTickets as $item): ?>
                            <tr>
                                <td><a href="/tickets/<?= $item->id ?>" class="ticket-code">#WO-<?= $item->id ?></a></td>
                                <td>
                                    <div class="font-semibold"><?= htmlspecialchars($item->assetName) ?></div>
                                    <div class="text-xs font-mono text-muted"><?= htmlspecialchars($item->assetSerialNumber) ?></div>
                                </td>
                                <td class="text-sm"><?= htmlspecialchars($item->aiSuggestion ?? '') ?></td>
                                <td><span class="<?= $item->status->badgeClass() ?>"><?= htmlspecialchars(t('ticket_status.' . strtolower($item->status->value)), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="text-right">
                                    <a href="/tickets/<?= $item->id ?>" class="btn-secondary btn-sm"><?= htmlspecialchars(t('tickets.details'), ENT_QUOTES, 'UTF-8') ?></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
