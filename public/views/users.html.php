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
                    Zespół Techniczny i Uprawnienia
                </h1>
                <p class="greeting-subtitle">
                    Ewidencja użytkowników systemu, ról (ADMIN / TECHNICIAN) oraz aktywnych zleceń z bazy PostgreSQL
                </p>
            </div>
            <div class="flex-row flex-wrap gap-sm">
                <span class="meta-pill">Łącznie kont: <strong class="text-blue"><?= $totalUsers ?></strong></span>
                <span class="meta-pill">Oczekujące konta: <strong class="text-amber"><?= $pendingAccounts ?></strong></span>
            </div>
        </header>

        <?php if ($pendingUsers !== []): ?>
        <section class="data-table-container mb-lg" aria-labelledby="pending-accounts-heading">
            <div class="flex-between mb-md">
                <h2 id="pending-accounts-heading" class="font-bold text-base">
                    <i class="fa-solid fa-user-clock text-amber" aria-hidden="true"></i>
                    Konta oczekujące na aktywację (PENDING)
                </h2>
                <span class="badge-amber"><i class="fa-solid fa-clock" aria-hidden="true"></i> <?= count($pendingUsers) ?></span>
            </div>
            <div class="table-responsive">
                <table class="data-table" aria-label="Konta oczekujące na aktywację">
                    <thead>
                        <tr>
                            <th scope="col">Kandydat</th>
                            <th scope="col">E-mail</th>
                            <th scope="col">Prośba o rolę</th>
                            <th scope="col">Rola systemowa</th>
                            <th scope="col" class="text-right">Akcja</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingUsers as $pending): ?>
                            <tr>
                                <td class="font-bold"><?= htmlspecialchars($pending->fullName(), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="font-mono text-xs"><?= htmlspecialchars($pending->email, ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($pending->requestedRole ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge-blue font-bold"><?= htmlspecialchars($pending->roleName, ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="text-right">
                                    <a href="/admin/users/<?= $pending->id ?>" class="btn-secondary btn-sm">
                                        <i class="fa-solid fa-id-card" aria-hidden="true"></i> Karta konta
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php endif; ?>

        <section class="stats-grid mb-lg" aria-label="Wskaźniki zespołu">
            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title">Aktywni technicy</span>
                    <span class="stat-card__icon"><i class="fa-solid fa-truck-fast"></i></span>
                </div>
                <div class="stat-card__value text-blue"><?= $activeTechs ?></div>
                <div class="stat-card__desc text-green"><i class="fa-solid fa-circle text-xs"></i> Rola TECHNICIAN</div>
            </div>

            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title">Menedżerowie / Dyspozytorzy</span>
                    <span class="stat-card__icon"><i class="fa-solid fa-user-shield"></i></span>
                </div>
                <div class="stat-card__value text-green"><?= $activeAdmins ?></div>
                <div class="stat-card__desc text-muted"><i class="fa-solid fa-shield-check"></i> Rola ADMIN</div>
            </div>

            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title">Wszystkie konta w bazie</span>
                    <span class="stat-card__icon"><i class="fa-solid fa-users"></i></span>
                </div>
                <div class="stat-card__value"><?= $totalUsers ?></div>
                <div class="stat-card__desc text-muted">Dane pobierane z PostgreSQL</div>
            </div>
        </section>

        <section class="data-table-container">
            <div class="table-responsive">
                <table class="data-table" aria-label="Tabela pracowników serwisu">
                    <thead>
                        <tr>
                            <th scope="col">Specjalista UR</th>
                            <th scope="col">Rola Systemowa</th>
                            <th scope="col">Telefon</th>
                            <th scope="col">Rejon Operacyjny</th>
                            <th scope="col">Status Konta</th>
                            <th scope="col">Otwarte Zlecenia</th>
                            <th scope="col" class="text-right">Akcja</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $member): ?>
                            <tr>
                                <td>
                                    <div class="flex-row">
                                        <div class="avatar-circle">
                                            <i class="fa-solid <?= $member->isAdmin() ? 'fa-user-shield' : 'fa-user-gear' ?>"></i>
                                        </div>
                                        <div>
                                            <div class="font-bold text-sm"><?= htmlspecialchars($member->fullName()) ?></div>
                                            <div class="text-xs text-muted font-mono"><?= htmlspecialchars($member->employeeCode ?? '—') ?> • <?= htmlspecialchars($member->email) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="<?= $member->isAdmin() ? 'badge-red' : 'badge-blue' ?> font-bold">
                                        <?= htmlspecialchars($member->roleName) ?>
                                    </span>
                                </td>
                                <td class="font-mono text-xs"><?= htmlspecialchars($member->phone ?? '—') ?></td>
                                <td><?= htmlspecialchars($member->baseLocation ?? '—') ?></td>
                                <td>
                                    <span class="<?= $member->accountStatus->badgeClass() ?>">
                                        <i class="fa-solid <?= $member->accountStatus->iconClass() ?>" aria-hidden="true"></i>
                                        <?= htmlspecialchars($member->accountStatus->label(), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="font-bold"><?= $member->openTicketsCount ?></span>
                                </td>
                                <td class="text-right">
                                    <a href="/admin/users/<?= $member->id ?>" class="btn-secondary btn-sm"><i class="fa-solid fa-id-card" aria-hidden="true"></i> Karta konta</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
