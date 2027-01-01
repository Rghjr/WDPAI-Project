<?php

declare(strict_types=1);

$activeCount = (int) ($stats['active_count'] ?? 0);
$totalCount = (int) ($stats['total'] ?? 0);
$openCount = (int) ($stats['open_count'] ?? 0);
$inProgressCount = (int) ($stats['in_progress_count'] ?? 0);
$resolvedCount = (int) ($stats['resolved_count'] ?? 0);
$isReporter = ($_SESSION['role'] ?? '') === 'REPORTER';
?>
        <header class="dashboard-header mb-lg">
            <div>
                <h1 class="text-xl font-extrabold flex-row">
                    <i class="fa-solid fa-clipboard-list text-blue" aria-hidden="true"></i>
                    <?= htmlspecialchars(t('tickets.title'), ENT_QUOTES, 'UTF-8') ?>
                </h1>
                <p class="greeting-subtitle">
                    <?= htmlspecialchars(t('tickets.subtitle'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <div class="flex-row flex-wrap gap-sm">
                <span class="meta-pill">
                    <?= htmlspecialchars(t('tickets.active_count_label'), ENT_QUOTES, 'UTF-8') ?> <strong class="text-blue"><?= $activeCount ?></strong>
                </span>
                <a href="/tickets/add" class="btn-primary">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> <?= htmlspecialchars(t('tickets.add'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        </header>

        <div class="data-table-container">
            <div class="table-toolbar">
                <form class="table-search" method="GET" action="/tickets">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="text" name="q" value="<?= htmlspecialchars((string) $searchQuery) ?>" placeholder="<?= htmlspecialchars(t('tickets.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(t('tickets.search_aria'), ENT_QUOTES, 'UTF-8') ?>">
                </form>
                <div class="table-filters" role="group" aria-label="<?= htmlspecialchars(t('tickets.filters_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <a href="/tickets" class="filter-btn <?= $activeStatus === null && $activeFilter === null ? 'active' : '' ?>"><?= htmlspecialchars(t('tickets.filter_all', ['count' => $totalCount]), ENT_QUOTES, 'UTF-8') ?></a>
                    <a href="/tickets?filter=active" class="filter-btn <?= $activeFilter === 'active' ? 'active' : '' ?>"><?= htmlspecialchars(t('tickets.filter_active', ['count' => $activeCount]), ENT_QUOTES, 'UTF-8') ?></a>
                    <a href="/tickets?status=OPEN" class="filter-btn <?= $activeStatus === 'OPEN' ? 'active' : '' ?>"><?= htmlspecialchars(t('tickets.filter_open', ['count' => $openCount]), ENT_QUOTES, 'UTF-8') ?></a>
                    <a href="/tickets?status=IN_PROGRESS" class="filter-btn <?= $activeStatus === 'IN_PROGRESS' ? 'active' : '' ?>"><?= htmlspecialchars(t('tickets.filter_in_progress', ['count' => $inProgressCount]), ENT_QUOTES, 'UTF-8') ?></a>
                    <a href="/tickets?status=RESOLVED" class="filter-btn <?= $activeStatus === 'RESOLVED' ? 'active' : '' ?>"><?= htmlspecialchars(t('tickets.filter_resolved', ['count' => $resolvedCount]), ENT_QUOTES, 'UTF-8') ?></a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table data-table--stack" aria-label="<?= htmlspecialchars(t('tickets.table_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars(t('tickets.col_code'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('tickets.col_device'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('tickets.col_title'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('tickets.col_priority'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('tickets.col_status'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('tickets.col_assigned'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col" class="text-right"><?= htmlspecialchars(t('tickets.col_action'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tickets)): ?>
                            <tr>
                                <td colspan="7" class="text-muted"><?= htmlspecialchars(t('tickets.empty'), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tickets as $ticket): ?>
                                <tr>
                                    <td data-label="<?= htmlspecialchars(t('tickets.cell_code'), ENT_QUOTES, 'UTF-8') ?>">
                                        <a href="/tickets/<?= $ticket->id ?>" class="ticket-code">
                                            #WO-<?= $ticket->id ?>
                                        </a>
                                    </td>
                                    <td data-label="<?= htmlspecialchars(t('tickets.cell_device'), ENT_QUOTES, 'UTF-8') ?>">
                                        <div>
                                            <div class="font-semibold"><?= htmlspecialchars($ticket->assetName) ?></div>
                                            <span class="badge-serial"><?= htmlspecialchars($ticket->assetSerialNumber) ?></span>
                                        </div>
                                    </td>
                                    <td data-label="<?= htmlspecialchars(t('tickets.cell_title'), ENT_QUOTES, 'UTF-8') ?>">
                                        <div>
                                            <div class="font-semibold"><?= htmlspecialchars($ticket->title) ?></div>
                                            <?php if (!$isReporter && $ticket->aiSuggestion !== null && $ticket->aiSuggestion !== ''): ?>
                                                <span class="text-muted text-xs"><i class="fa-solid fa-wand-magic-sparkles text-ai"></i> <?= htmlspecialchars(t('tickets.ai_available'), ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php else: ?>
                                                <span class="text-muted text-xs"><?= htmlspecialchars($ticket->clientName) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="<?= htmlspecialchars(t('tickets.cell_priority'), ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="<?= $ticket->priority->badgeClass() ?>"><i class="fa-solid <?= $ticket->priority->iconClass() ?>" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_priority.' . strtolower($ticket->priority->value)), ENT_QUOTES, 'UTF-8') ?></span>
                                    </td>
                                    <td data-label="<?= htmlspecialchars(t('tickets.cell_status'), ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="<?= $ticket->status->badgeClass() ?>"><i class="fa-solid <?= $ticket->status->iconClass() ?>" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_status.' . strtolower($ticket->status->value)), ENT_QUOTES, 'UTF-8') ?></span>
                                    </td>
                                    <td data-label="<?= htmlspecialchars(t('tickets.cell_assigned'), ENT_QUOTES, 'UTF-8') ?>">
                                        <div class="flex-row gap-xs">
                                            <span class="user-pill__avatar"><i class="fa-solid fa-user"></i></span>
                                            <span><?= htmlspecialchars($ticket->technicianName) ?></span>
                                        </div>
                                    </td>
                                    <td class="text-right" data-label="<?= htmlspecialchars(t('tickets.cell_action'), ENT_QUOTES, 'UTF-8') ?>">
                                        <a href="/tickets/<?= $ticket->id ?>" class="btn-secondary btn-sm">
                                            <?= htmlspecialchars(t('tickets.details'), ENT_QUOTES, 'UTF-8') ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
