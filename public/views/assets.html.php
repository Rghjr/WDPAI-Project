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
                    Park Maszynowy i Rejestr Zasobów (EAM)
                </h1>
                <p class="greeting-subtitle">
                    Ewidencja maszyn, historia przeglądów UDT i stan techniczny (PostgreSQL)
                </p>
            </div>
            <div class="flex-row flex-wrap gap-sm">
                <span class="meta-pill">
                    Łącznie maszyn w bazie: <strong class="text-blue"><?= $totalAssets ?></strong>
                </span>
                <a href="/tickets/add" class="btn-secondary">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Zgłoś awarię
                </a>
                <a href="/assets/add" class="btn-primary">
                    <i class="fa-solid fa-circle-plus" aria-hidden="true"></i> Zarejestruj nową maszynę
                </a>
            </div>
        </header>

        <section class="stats-grid mb-lg" aria-label="Status floty">
            <a href="/assets" class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title">Aktywne urządzenia</span>
                    <span class="stat-card__icon"><i class="fa-solid fa-check-double" aria-hidden="true"></i></span>
                </div>
                <div class="stat-card__value"><?= $operationalCount ?></div>
                <div class="stat-card__desc text-green"><i class="fa-solid fa-circle text-xs" aria-hidden="true"></i> Stan operacyjny OK</div>
            </a>

            <div class="stat-card critical">
                <div class="stat-card__top">
                    <span class="stat-card__title">Awarie / W naprawie</span>
                    <span class="stat-card__icon"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
                </div>
                <div class="stat-card__value"><?= $failureCount ?></div>
                <div class="stat-card__desc"><i class="fa-solid fa-fire" aria-hidden="true"></i> Wymagana obsługa serwisowa</div>
            </div>

            <?php if ($isReporter): ?>
            <div class="stat-card">
            <?php else: ?>
            <a href="/schedule" class="stat-card">
            <?php endif; ?>
                <div class="stat-card__top">
                    <span class="stat-card__title">Przeglądy w 30 dni</span>
                    <span class="stat-card__icon"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></span>
                </div>
                <div class="stat-card__value"><?= $due30Days ?></div>
                <div class="stat-card__desc"><i class="fa-solid fa-bell" aria-hidden="true"></i> Dozór UDT i CRON</div>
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
                    <input type="text" name="q" value="<?= htmlspecialchars((string) $searchQuery) ?>" placeholder="Szukaj po nazwie, numerze seryjnym, kategorii..." aria-label="Szukaj maszyny">
                </form>
                <div class="table-filters" role="group" aria-label="Filtry kategorii">
                    <a href="/assets" class="filter-btn <?= $activeCategory === '' ? 'active' : '' ?>">Wszystkie</a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="/assets?category=<?= urlencode((string) $cat['name']) ?>" class="filter-btn <?= $activeCategory === $cat['name'] ? 'active' : '' ?>">
                            <?= htmlspecialchars((string) $cat['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table data-table--stack" aria-label="Ewidencja maszyn">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Nazwa Urządzenia</th>
                            <th scope="col">Numer Seryjny</th>
                            <th scope="col">Kategoria</th>
                            <th scope="col">Status Techniczny</th>
                            <th scope="col">Następny Przegląd</th>
                            <th scope="col" class="text-right">Akcja</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($assets)): ?>
                            <tr>
                                <td colspan="7" class="text-muted">Brak maszyn spełniających kryteria.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($assets as $asset): ?>
                                <tr>
                                    <td class="font-mono" data-label="ID">#<?= $asset->id ?></td>
                                    <td data-label="Nazwa urządzenia">
                                        <div>
                                            <a href="/assets/<?= $asset->id ?>" class="font-bold text-blue"><?= htmlspecialchars($asset->name) ?></a>
                                            <div class="text-muted text-xs"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($asset->clientName) ?>, <?= htmlspecialchars($asset->clientCity) ?></div>
                                        </div>
                                    </td>
                                    <td data-label="Numer seryjny">
                                        <span class="badge-serial"><?= htmlspecialchars($asset->serialNumber) ?></span>
                                    </td>
                                    <td data-label="Kategoria"><?= htmlspecialchars($asset->categoryName) ?></td>
                                    <td data-label="Status techniczny">
                                        <div>
                                            <span class="<?= $asset->status->badgeClass() ?>"><i class="fa-solid <?= $asset->status->iconClass() ?>"></i> <?= $asset->status->label() ?></span>
                                            <?php if ($asset->approvalStatus !== \App\Model\AssetApprovalStatus::APPROVED): ?>
                                                <div class="mt-xs">
                                                    <span class="<?= $asset->approvalStatus->badgeClass() ?>"><i class="fa-solid <?= $asset->approvalStatus->iconClass() ?>"></i> <?= $asset->approvalStatus->label() ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="Następny przegląd"><?= htmlspecialchars($asset->nextInspectionAt ?? 'Brak danych') ?></td>
                                    <td class="text-right" data-label="Akcja">
                                        <div class="table-actions">
                                            <a href="/assets/<?= $asset->id ?>" class="btn-secondary btn-sm">
                                                <i class="fa-solid fa-passport"></i> Paszport EAM
                                            </a>
                                            <?php if (($_SESSION['role'] ?? '') === 'ADMIN' && $asset->approvalStatus === \App\Model\AssetApprovalStatus::PENDING): ?>
                                                <a href="/assets/<?= $asset->id ?>/review" class="btn-primary btn-sm">
                                                    <i class="fa-solid fa-clipboard-check"></i> Weryfikuj
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($asset->activeTicketId !== null): ?>
                                                <a href="/tickets/<?= $asset->activeTicketId ?>" class="btn-primary btn-sm">
                                                    <i class="fa-solid fa-wrench"></i> Serwis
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
