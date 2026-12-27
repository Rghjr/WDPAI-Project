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
            <div class="flex-between flex-wrap gap-sm mb-md">
                <h2 id="pending-accounts-heading" class="font-bold text-base">
                    <i class="fa-solid fa-user-clock text-amber" aria-hidden="true"></i>
                    Konta oczekujące na aktywację (PENDING)
                </h2>
                <span class="badge-amber"><i class="fa-solid fa-clock" aria-hidden="true"></i> <?= count($pendingUsers) ?></span>
            </div>
            <div class="table-responsive">
                <table class="data-table data-table--stack" aria-label="Konta oczekujące na aktywację">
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
                                <td class="font-bold" data-label="Kandydat"><?= htmlspecialchars($pending->fullName(), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="font-mono text-xs" data-label="E-mail"><?= htmlspecialchars($pending->email, ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="Prośba o rolę"><?= htmlspecialchars($pending->requestedRole ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="Rola systemowa"><span class="badge-blue font-bold"><?= htmlspecialchars($pending->roleName, ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="text-right" data-label="Akcja">
                                    <div class="table-actions">
                                        <a href="/admin/users/<?= $pending->id ?>" class="btn-secondary btn-sm">
                                            <i class="fa-solid fa-id-card" aria-hidden="true"></i> Karta konta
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

        <section class="data-table-container" id="users-app" data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <p id="users-action-message" class="form-success" role="status" aria-live="polite" hidden></p>
            <div class="table-responsive">
                <table class="data-table data-table--stack" aria-label="Tabela pracowników serwisu">
                    <thead>
                        <tr>
                            <th scope="col">Imię i nazwisko</th>
                            <th scope="col">E-mail</th>
                            <th scope="col">Rola systemowa</th>
                            <th scope="col">Status konta</th>
                            <th scope="col" class="text-right">Akcje</th>
                        </tr>
                    </thead>
                    <tbody id="users-table-body" aria-live="polite">
                        <tr>
                            <td colspan="5" class="text-muted">Ładowanie użytkowników…</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <dialog id="reassign-dialog" class="user-dialog" aria-labelledby="reassign-dialog-title">
                <form id="reassign-form">
                    <h2 id="reassign-dialog-title">Przepnij zgłoszenia przed usunięciem konta</h2>
                    <p id="reassign-dialog-text" class="text-sm text-muted mb-md"></p>
                    <div class="form-group">
                        <label for="reassign-target">Nowe konto dla zgłoszeń:</label>
                        <select id="reassign-target" class="form-select" required></select>
                    </div>
                    <p id="reassign-error" class="form-error" role="alert" hidden></p>
                    <div class="form-actions">
                        <button type="button" id="reassign-cancel" class="btn-secondary">Anuluj</button>
                        <button type="submit" id="reassign-submit" class="btn-primary">Przepnij i usuń</button>
                    </div>
                </form>
            </dialog>
        </section>

        <script src="/js/users.js" defer></script>
