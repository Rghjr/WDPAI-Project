<?php

declare(strict_types=1);

$totalUsers = (int) ($stats['total'] ?? 0);
$activeTechs = (int) ($stats['active_technicians'] ?? 0);
$activeAdmins = (int) ($stats['active_admins'] ?? 0);
$pendingAccounts = (int) ($stats['pending_accounts'] ?? 0);
$pendingUsers = $pendingUsers ?? [];
?>
        <header class="dashboard-header mb-lg">
            <div>
                <h1 class="text-xl font-extrabold flex-row">
                    <i class="fa-solid fa-users-gear text-blue" aria-hidden="true"></i>
                    <?= htmlspecialchars(t('users.title'), ENT_QUOTES, 'UTF-8') ?>
                </h1>
                <p class="greeting-subtitle">
                    <?= htmlspecialchars(t('users.subtitle'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <div class="flex-row flex-wrap gap-sm">
                <span class="meta-pill"><?= htmlspecialchars(t('users.total_accounts'), ENT_QUOTES, 'UTF-8') ?> <strong class="text-blue"><?= $totalUsers ?></strong></span>
                <span class="meta-pill"><?= htmlspecialchars(t('users.pending_accounts'), ENT_QUOTES, 'UTF-8') ?> <strong class="text-amber"><?= $pendingAccounts ?></strong></span>
            </div>
        </header>

        <?php if ($pendingUsers !== []): ?>
        <section class="data-table-container mb-lg" aria-labelledby="pending-accounts-heading">
            <div class="flex-between flex-wrap gap-sm mb-md">
                <h2 id="pending-accounts-heading" class="font-bold text-base">
                    <i class="fa-solid fa-user-clock text-amber" aria-hidden="true"></i>
                    <?= htmlspecialchars(t('users.pending_section'), ENT_QUOTES, 'UTF-8') ?>
                </h2>
                <span class="badge-amber"><i class="fa-solid fa-clock" aria-hidden="true"></i> <?= count($pendingUsers) ?></span>
            </div>
            <div class="table-responsive">
                <table class="data-table data-table--stack" aria-label="<?= htmlspecialchars(t('users.pending_table_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars(t('users.col_candidate'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('users.col_email'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('users.col_requested_role'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('users.col_system_role'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col" class="text-right"><?= htmlspecialchars(t('users.col_action'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingUsers as $pending): ?>
                            <tr>
                                <td class="font-bold" data-label="<?= htmlspecialchars(t('users.col_candidate'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($pending->fullName(), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="font-mono text-xs" data-label="<?= htmlspecialchars(t('users.col_email'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($pending->email, ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="<?= htmlspecialchars(t('users.col_requested_role'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($pending->requestedRole ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="<?= htmlspecialchars(t('users.col_system_role'), ENT_QUOTES, 'UTF-8') ?>"><span class="badge-blue font-bold"><?= htmlspecialchars($pending->roleName, ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="text-right" data-label="<?= htmlspecialchars(t('users.col_action'), ENT_QUOTES, 'UTF-8') ?>">
                                    <div class="table-actions">
                                        <a href="/admin/users/<?= $pending->id ?>" class="btn-secondary btn-sm">
                                            <i class="fa-solid fa-id-card" aria-hidden="true"></i> <?= htmlspecialchars(t('users.account_card'), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php endif; ?>

        <section class="stats-grid mb-lg" aria-label="<?= htmlspecialchars(t('users.stats_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('users.active_technicians'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-truck-fast"></i></span>
                </div>
                <div class="stat-card__value text-blue"><?= $activeTechs ?></div>
                <div class="stat-card__desc text-green"><i class="fa-solid fa-circle text-xs"></i> <?= htmlspecialchars(t('users.role_technician'), ENT_QUOTES, 'UTF-8') ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('users.managers'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-user-shield"></i></span>
                </div>
                <div class="stat-card__value text-green"><?= $activeAdmins ?></div>
                <div class="stat-card__desc text-muted"><i class="fa-solid fa-shield-check"></i> <?= htmlspecialchars(t('users.role_admin'), ENT_QUOTES, 'UTF-8') ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title"><?= htmlspecialchars(t('users.all_accounts'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="stat-card__icon"><i class="fa-solid fa-users"></i></span>
                </div>
                <div class="stat-card__value"><?= $totalUsers ?></div>
                <div class="stat-card__desc text-muted"><?= htmlspecialchars(t('users.from_postgres'), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        </section>

        <section
            class="data-table-container"
            id="users-app"
            data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            data-i18n="<?= jsTranslations([
                'loading' => 'users.loading',
                'empty' => 'users_js.empty',
                'statusBlocked' => 'users_js.status_blocked',
                'statusActive' => 'users_js.status_active',
                'colName' => 'users.col_name',
                'colEmail' => 'users.col_email',
                'colRole' => 'users.col_system_role',
                'colStatus' => 'users.col_status',
                'colActions' => 'users.col_actions',
                'accountCard' => 'users.account_card',
                'loadFailed' => 'users_js.load_failed',
            ]) ?>"
        >
            <div class="table-responsive">
                <table class="data-table data-table--stack" aria-label="<?= htmlspecialchars(t('users.table_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars(t('users.col_name'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('users.col_email'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('users.col_system_role'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('users.col_status'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col" class="text-right"><?= htmlspecialchars(t('users.col_actions'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody id="users-table-body" aria-live="polite">
                        <tr>
                            <td colspan="5" class="text-muted"><?= htmlspecialchars(t('users.loading'), ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <script src="/js/users.js" defer></script>
