<?php

declare(strict_types=1);

$dueUdtInSevenDays = (int) ($assetStats['due_7_days'] ?? 0);
$dueUdtInThirtyDays = (int) ($assetStats['due_30_days'] ?? 0);
$activeTicketsCount = (int) ($ticketStats['active_count'] ?? 0);
$totalTicketsCount = (int) ($ticketStats['total'] ?? 0);
$technicians = is_array($technicians ?? null) ? $technicians : [];
$priorities = is_array($priorities ?? null) ? $priorities : [];
$activePriorityFilter = is_string($activePriorityFilter ?? null) ? $activePriorityFilter : null;
$activeTechnicianFilter = is_int($activeTechnicianFilter ?? null) ? $activeTechnicianFilter : null;
$hasScheduleFilters = $activePriorityFilter !== null || $activeTechnicianFilter !== null;
?>
        <header class="dashboard-header mb-lg">
            <div>
                <h1 class="text-xl font-extrabold flex-row">
                    <i class="fa-solid fa-calendar-days text-blue" aria-hidden="true"></i>
                    <?= htmlspecialchars(t('schedule.title'), ENT_QUOTES, 'UTF-8') ?>
                </h1>
                <p class="greeting-subtitle">
                    <?= htmlspecialchars(t('schedule.subtitle'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <div class="flex-row flex-wrap gap-sm">
                <div class="view-tab-pill-group">
                    <a href="/schedule?tab=dispatch" class="view-tab-btn <?= ($activeTab !== 'udt' ? 'active' : '') ?>">
                        <i class="fa-solid fa-users"></i> <?= htmlspecialchars(t('schedule.tab_dispatch', ['count' => count($scheduledTickets)]), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                    <a href="/schedule?tab=udt" class="view-tab-btn <?= ($activeTab === 'udt' ? 'active' : '') ?>">
                        <i class="fa-solid fa-shield-halved"></i> <?= htmlspecialchars(t('schedule.tab_udt', ['count' => $dueUdtInSevenDays]), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </div>
            </div>
        </header>

        <section class="stats-grid mb-lg" aria-label="<?= htmlspecialchars(t('schedule.stats_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('schedule.active_tickets'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-calendar-check"></i></span>
                </div>
                <div class="stat-card__value text-blue"><?= $activeTicketsCount ?> / <?= $totalTicketsCount ?></div>
                <div class="stat-card__desc text-muted"><?= htmlspecialchars(t('schedule.active_tickets_desc'), ENT_QUOTES, 'UTF-8') ?></div>
            </div>

            <div class="stat-card <?= ($dueUdtInSevenDays > 0 ? 'critical' : '') ?>">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('schedule.udt_7_days'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-bell"></i></span>
                </div>
                <div class="stat-card__value text-red"><?= $dueUdtInSevenDays ?></div>
                <div class="stat-card__desc text-red"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars(t('schedule.udt_cron_scope'), ENT_QUOTES, 'UTF-8') ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('schedule.udt_30_days'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-shield-halved"></i></span>
                </div>
                <div class="stat-card__value text-amber"><?= $dueUdtInThirtyDays ?></div>
                <div class="stat-card__desc text-muted"><?= htmlspecialchars(t('schedule.upcoming_inspections'), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        </section>

        <?php if ($activeTab === 'udt'): ?>
            <section class="data-table-container">
                <div class="table-responsive">
                    <table class="data-table data-table--stack" aria-label="<?= htmlspecialchars(t('schedule.udt_table_aria'), ENT_QUOTES, 'UTF-8') ?>">
                        <thead>
                            <tr>
                                <th scope="col"><?= htmlspecialchars(t('schedule.col_machine_serial'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('schedule.col_client'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('schedule.col_udt'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('schedule.col_inspection_due'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('schedule.col_days_left'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('schedule.col_owner'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col" class="text-right"><?= htmlspecialchars(t('schedule.col_action'), ENT_QUOTES, 'UTF-8') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcomingInspections as $insp): ?>
                                <?php $days = (int) $insp['days_until_inspection']; ?>
                                <tr>
                                    <td data-label="<?= htmlspecialchars(t('schedule.cell_machine_serial'), ENT_QUOTES, 'UTF-8') ?>">
                                        <div>
                                            <a href="/assets/<?= (int) $insp['asset_id'] ?>" class="font-bold text-blue"><?= htmlspecialchars((string) $insp['asset_name']) ?></a>
                                            <div class="text-xs font-mono text-muted"><?= htmlspecialchars((string) $insp['serial_number']) ?></div>
                                        </div>
                                    </td>
                                    <td data-label="<?= htmlspecialchars(t('schedule.col_client'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $insp['client_name']) ?> (<?= htmlspecialchars((string) $insp['client_city']) ?>)</td>
                                    <td class="font-mono text-xs" data-label="<?= htmlspecialchars(t('schedule.col_udt'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) ($insp['udt_number'] ?? '—')) ?></td>
                                    <td class="font-mono" data-label="<?= htmlspecialchars(t('schedule.col_inspection_due'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $insp['next_inspection_at']) ?></td>
                                    <td data-label="<?= htmlspecialchars(t('schedule.col_days_left'), ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="<?= $days <= 7 ? 'badge-red' : ($days <= 30 ? 'badge-amber' : 'badge-green') ?>">
                                            <?= htmlspecialchars($days < 0 ? t('schedule.overdue', ['days' => abs($days)]) : t('schedule.days', ['days' => $days]), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td data-label="<?= htmlspecialchars(t('schedule.col_owner'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(trim((string) ($insp['technician_name'] ?? '')) ?: t('schedule.unassigned'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-right" data-label="<?= htmlspecialchars(t('schedule.col_action'), ENT_QUOTES, 'UTF-8') ?>">
                                        <a href="/assets/<?= (int) $insp['asset_id'] ?>" class="btn-secondary btn-sm"><?= htmlspecialchars(t('assets.passport'), ENT_QUOTES, 'UTF-8') ?></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php else: ?>
            <section class="data-table-container">
                <div class="table-toolbar">
                    <form method="get" action="/schedule" class="schedule-filter-form" aria-label="<?= htmlspecialchars(t('schedule.filters_aria'), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="tab" value="dispatch">
                        <div class="schedule-filter-field">
                            <label for="schedule-priority"><?= htmlspecialchars(t('schedule.priority_filter_label'), ENT_QUOTES, 'UTF-8') ?></label>
                            <select id="schedule-priority" name="priority" class="form-select">
                                <option value=""><?= htmlspecialchars(t('schedule.all_priorities'), ENT_QUOTES, 'UTF-8') ?></option>
                                <?php foreach ($priorities as $priority): ?>
                                    <option value="<?= htmlspecialchars($priority->value) ?>" <?= $activePriorityFilter === $priority->value ? 'selected' : '' ?>>
                                        <?= htmlspecialchars(t('ticket_priority.' . strtolower($priority->value)), ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="schedule-filter-field">
                            <label for="schedule-technician"><?= htmlspecialchars(t('schedule.technician_filter_label'), ENT_QUOTES, 'UTF-8') ?></label>
                            <select id="schedule-technician" name="technician" class="form-select">
                                <option value=""><?= htmlspecialchars(t('schedule.all_technicians'), ENT_QUOTES, 'UTF-8') ?></option>
                                <?php foreach ($technicians as $technician): ?>
                                    <option value="<?= (int) $technician['id'] ?>" <?= (int) $technician['id'] === $activeTechnicianFilter ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string) ($technician['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn-secondary btn-sm"><?= htmlspecialchars(t('schedule.filter_submit'), ENT_QUOTES, 'UTF-8') ?></button>
                        <a href="/schedule?tab=dispatch" class="btn-secondary btn-sm"<?= $hasScheduleFilters ? '' : ' hidden' ?>><?= htmlspecialchars(t('schedule.filter_clear'), ENT_QUOTES, 'UTF-8') ?></a>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="data-table data-table--stack" aria-label="<?= htmlspecialchars(t('schedule.table_aria'), ENT_QUOTES, 'UTF-8') ?>">
                        <thead>
                            <tr>
                                <th scope="col"><?= htmlspecialchars(t('schedule.col_ticket'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('schedule.col_machine_client'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('schedule.col_priority'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('schedule.col_status'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('schedule.col_technician'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col" class="text-right"><?= htmlspecialchars(t('schedule.col_action'), ENT_QUOTES, 'UTF-8') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($scheduledTickets)): ?>
                                <tr>
                                    <td colspan="6" class="text-muted"><?= htmlspecialchars(t('schedule.empty'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($scheduledTickets as $item): ?>
                                <tr>
                                    <td data-label="<?= htmlspecialchars(t('schedule.col_ticket'), ENT_QUOTES, 'UTF-8') ?>"><a href="/tickets/<?= $item->id ?>" class="ticket-code">#WO-<?= $item->id ?></a></td>
                                    <td data-label="<?= htmlspecialchars(t('schedule.cell_machine_client'), ENT_QUOTES, 'UTF-8') ?>">
                                        <div>
                                            <div class="font-semibold"><?= htmlspecialchars($item->title) ?></div>
                                            <div class="text-xs text-muted"><?= htmlspecialchars($item->assetName) ?> • <?= htmlspecialchars($item->clientCity) ?></div>
                                        </div>
                                    </td>
                                    <td data-label="<?= htmlspecialchars(t('schedule.col_priority'), ENT_QUOTES, 'UTF-8') ?>"><span class="<?= $item->priority->badgeClass() ?>"><?= htmlspecialchars(t('ticket_priority.' . strtolower($item->priority->value)), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td data-label="<?= htmlspecialchars(t('schedule.col_status'), ENT_QUOTES, 'UTF-8') ?>"><span class="<?= $item->status->badgeClass() ?>"><?= htmlspecialchars(t('ticket_status.' . strtolower($item->status->value)), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td data-label="<?= htmlspecialchars(t('schedule.col_technician'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($item->technicianName) ?></td>
                                    <td class="text-right" data-label="<?= htmlspecialchars(t('schedule.col_action'), ENT_QUOTES, 'UTF-8') ?>">
                                        <a href="/tickets/<?= $item->id ?>" class="btn-secondary btn-sm"><?= htmlspecialchars(t('tickets.details'), ENT_QUOTES, 'UTF-8') ?></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
