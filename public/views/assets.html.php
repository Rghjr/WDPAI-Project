<?php

declare(strict_types=1);

$totalAssets = (int) ($stats['total'] ?? 0);
$operationalCount = (int) ($stats['operational_count'] ?? 0);
$failureCount = (int) ($stats['in_repair_count'] ?? 0) + (int) ($stats['out_of_service_count'] ?? 0);
$due30Days = (int) ($stats['due_30_days'] ?? 0);
$isReporter = ($_SESSION['role'] ?? '') === 'REPORTER';
?>
        <header class="dashboard-header mb-lg">
            <div>
                <h1 class="text-xl font-extrabold flex-row">
                    <i class="fa-solid fa-industry text-blue" aria-hidden="true"></i>
                    <?= htmlspecialchars(t('assets.title'), ENT_QUOTES, 'UTF-8') ?>
                </h1>
                <p class="greeting-subtitle">
                    <?= htmlspecialchars(t('assets.subtitle'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <div class="flex-row flex-wrap gap-sm">
                <span class="meta-pill">
                    <?= htmlspecialchars(t('assets.total_label'), ENT_QUOTES, 'UTF-8') ?> <strong class="text-blue"><?= $totalAssets ?></strong>
                </span>
                <a href="/tickets/add" class="btn-secondary">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> <?= htmlspecialchars(t('assets.report_failure'), ENT_QUOTES, 'UTF-8') ?>
                </a>
                <a href="/assets/add" class="btn-primary">
                    <i class="fa-solid fa-circle-plus" aria-hidden="true"></i> <?= htmlspecialchars(t('assets.add'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        </header>

        <section class="stats-grid mb-lg" aria-label="<?= htmlspecialchars(t('assets.fleet_status_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <a href="/assets" class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('assets.active_devices'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-check-double" aria-hidden="true"></i></span>
                </div>
                <div class="stat-card__value"><?= $operationalCount ?></div>
                <div class="stat-card__desc text-green"><i class="fa-solid fa-circle text-xs" aria-hidden="true"></i> <?= htmlspecialchars(t('assets.operational_ok'), ENT_QUOTES, 'UTF-8') ?></div>
            </a>

            <div class="stat-card critical">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('assets.failures_in_repair'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
                </div>
                <div class="stat-card__value"><?= $failureCount ?></div>
                <div class="stat-card__desc"><i class="fa-solid fa-fire" aria-hidden="true"></i> <?= htmlspecialchars(t('assets.service_required'), ENT_QUOTES, 'UTF-8') ?></div>
            </div>

            <?php if ($isReporter): ?>
            <div class="stat-card">
            <?php else: ?>
            <a href="/schedule" class="stat-card">
            <?php endif; ?>
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('assets.inspections_30_days'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></span>
                </div>
                <div class="stat-card__value"><?= $due30Days ?></div>
                <div class="stat-card__desc"><i class="fa-solid fa-bell" aria-hidden="true"></i> <?= htmlspecialchars(t('assets.udt_cron'), ENT_QUOTES, 'UTF-8') ?></div>
            <?php if ($isReporter): ?>
            </div>
            <?php else: ?>
            </a>
            <?php endif; ?>
        </section>

        <div class="data-table-container">
            <div class="table-toolbar">
                <form class="table-search" method="GET" action="/assets">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="text" name="q" value="<?= htmlspecialchars((string) $searchQuery) ?>" placeholder="<?= htmlspecialchars(t('assets.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(t('assets.search_aria'), ENT_QUOTES, 'UTF-8') ?>">
                </form>
                <div class="table-filters" role="group" aria-label="<?= htmlspecialchars(t('assets.filters_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <a href="/assets" class="filter-btn <?= $activeCategory === '' ? 'active' : '' ?>"><?= htmlspecialchars(t('assets.filter_all'), ENT_QUOTES, 'UTF-8') ?></a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="/assets?category=<?= urlencode((string) $cat['name']) ?>" class="filter-btn <?= $activeCategory === $cat['name'] ? 'active' : '' ?>">
                            <?= htmlspecialchars((string) $cat['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table data-table--stack" aria-label="<?= htmlspecialchars(t('assets.table_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars(t('assets.col_id'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('assets.col_name'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('assets.col_serial'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('assets.col_category'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('assets.col_status'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('assets.col_next_inspection'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col" class="text-right"><?= htmlspecialchars(t('assets.col_action'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($assets)): ?>
                            <tr>
                                <td colspan="7" class="text-muted"><?= htmlspecialchars(t('assets.empty'), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($assets as $asset): ?>
                                <tr>
                                    <td class="font-mono" data-label="<?= htmlspecialchars(t('assets.cell_id'), ENT_QUOTES, 'UTF-8') ?>">#<?= $asset->id ?></td>
                                    <td data-label="<?= htmlspecialchars(t('assets.cell_name'), ENT_QUOTES, 'UTF-8') ?>">
                                        <div>
                                            <a href="/assets/<?= $asset->id ?>" class="font-bold text-blue"><?= htmlspecialchars($asset->name) ?></a>
                                            <div class="text-muted text-xs"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($asset->clientName) ?>, <?= htmlspecialchars($asset->clientCity) ?></div>
                                        </div>
                                    </td>
                                    <td data-label="<?= htmlspecialchars(t('assets.cell_serial'), ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="badge-serial"><?= htmlspecialchars($asset->serialNumber) ?></span>
                                    </td>
                                    <td data-label="<?= htmlspecialchars(t('assets.cell_category'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($asset->categoryName) ?></td>
                                    <td data-label="<?= htmlspecialchars(t('assets.cell_status'), ENT_QUOTES, 'UTF-8') ?>">
                                        <div>
                                            <span class="<?= $asset->status->badgeClass() ?>"><i class="fa-solid <?= $asset->status->iconClass() ?>"></i> <?= htmlspecialchars(t('asset_status.' . strtolower($asset->status->value)), ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php if ($asset->approvalStatus !== \App\Model\AssetApprovalStatus::APPROVED): ?>
                                                <div class="mt-xs">
                                                    <span class="<?= $asset->approvalStatus->badgeClass() ?>"><i class="fa-solid <?= $asset->approvalStatus->iconClass() ?>"></i> <?= htmlspecialchars(t('asset_approval.' . strtolower($asset->approvalStatus->value)), ENT_QUOTES, 'UTF-8') ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="<?= htmlspecialchars(t('assets.cell_next_inspection'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($asset->nextInspectionAt ?? t('assets.no_data'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-right" data-label="<?= htmlspecialchars(t('assets.cell_action'), ENT_QUOTES, 'UTF-8') ?>">
                                        <div class="table-actions">
                                            <a href="/assets/<?= $asset->id ?>" class="btn-secondary btn-sm">
                                                <i class="fa-solid fa-passport"></i> <?= htmlspecialchars(t('assets.passport'), ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                            <?php if (($_SESSION['role'] ?? '') === 'ADMIN' && $asset->approvalStatus === \App\Model\AssetApprovalStatus::PENDING): ?>
                                                <a href="/assets/<?= $asset->id ?>/review" class="btn-primary btn-sm">
                                                    <i class="fa-solid fa-clipboard-check"></i> <?= htmlspecialchars(t('assets.review'), ENT_QUOTES, 'UTF-8') ?>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($asset->activeTicketId !== null): ?>
                                                <a href="/tickets/<?= $asset->activeTicketId ?>" class="btn-primary btn-sm">
                                                    <i class="fa-solid fa-wrench"></i> <?= htmlspecialchars(t('assets.service'), ENT_QUOTES, 'UTF-8') ?>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
