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
                    Rejestr Zgłoszeń i Zleceń Serwisowych
                </h1>
                <p class="greeting-subtitle">
                    Zarządzanie incydentami, naprawami i predykcyjną diagnostyką maszyn (PostgreSQL)
                </p>
            </div>
            <div class="flex-row flex-wrap gap-sm">
                <span class="meta-pill">
                    Aktywne zgłoszenia: <strong class="text-blue"><?= $activeCount ?></strong>
                </span>
                <a href="/tickets/add" class="btn-primary">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj nowe zgłoszenie
                </a>
            </div>
        </header>

        <div class="data-table-container">
            <div class="table-toolbar">
                <form class="table-search" method="GET" action="/tickets">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="text" name="q" value="<?= htmlspecialchars((string) $searchQuery) ?>" placeholder="Szukaj po tytule, maszynie, S/N lub kliencie..." aria-label="Wyszukaj zlecenie">
                </form>
                <div class="table-filters" role="group" aria-label="Filtry statusu">
                    <a href="/tickets" class="filter-btn <?= $activeStatus === null && $activeFilter === null ? 'active' : '' ?>">Wszystkie (<?= $totalCount ?>)</a>
                    <a href="/tickets?filter=active" class="filter-btn <?= $activeFilter === 'active' ? 'active' : '' ?>">Aktywne (<?= $activeCount ?>)</a>
                    <a href="/tickets?status=OPEN" class="filter-btn <?= $activeStatus === 'OPEN' ? 'active' : '' ?>">Otwarte (<?= $openCount ?>)</a>
                    <a href="/tickets?status=IN_PROGRESS" class="filter-btn <?= $activeStatus === 'IN_PROGRESS' ? 'active' : '' ?>">W toku (<?= $inProgressCount ?>)</a>
                    <a href="/tickets?status=RESOLVED" class="filter-btn <?= $activeStatus === 'RESOLVED' ? 'active' : '' ?>">Rozwiązane (<?= $resolvedCount ?>)</a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table data-table--stack" aria-label="Lista zleceń serwisowych">
                    <thead>
                        <tr>
                            <th scope="col">Kod Zlecenia</th>
                            <th scope="col">Urządzenie &amp; S/N</th>
                            <th scope="col">Tytuł Usterki</th>
                            <th scope="col">Priorytet</th>
                            <th scope="col">Status</th>
                            <th scope="col">Przypisany</th>
                            <th scope="col" class="text-right">Akcja</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tickets)): ?>
                            <tr>
                                <td colspan="7" class="text-muted">Brak zgłoszeń spełniających kryteria.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tickets as $ticket): ?>
                                <tr>
                                    <td data-label="Kod zlecenia">
                                        <a href="/tickets/<?= $ticket->id ?>" class="ticket-code">
                                            #WO-<?= $ticket->id ?>
                                        </a>
                                    </td>
                                    <td data-label="Urządzenie i S/N">
                                        <div>
                                            <div class="font-semibold"><?= htmlspecialchars($ticket->assetName) ?></div>
                                            <span class="badge-serial"><?= htmlspecialchars($ticket->assetSerialNumber) ?></span>
                                        </div>
                                    </td>
                                    <td data-label="Tytuł usterki">
                                        <div>
                                            <div class="font-semibold"><?= htmlspecialchars($ticket->title) ?></div>
                                            <?php if (!$isReporter && $ticket->aiSuggestion !== null && $ticket->aiSuggestion !== ''): ?>
                                                <span class="text-muted text-xs"><i class="fa-solid fa-wand-magic-sparkles text-ai"></i> Smart Diagnosis dostępna</span>
                                            <?php else: ?>
                                                <span class="text-muted text-xs"><?= htmlspecialchars($ticket->clientName) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="Priorytet">
                                        <span class="<?= $ticket->priority->badgeClass() ?>"><i class="fa-solid <?= $ticket->priority->iconClass() ?>" aria-hidden="true"></i> <?= $ticket->priority->label() ?></span>
                                    </td>
                                    <td data-label="Status">
                                        <span class="<?= $ticket->status->badgeClass() ?>"><i class="fa-solid <?= $ticket->status->iconClass() ?>" aria-hidden="true"></i> <?= $ticket->status->label() ?></span>
                                    </td>
                                    <td data-label="Przypisany">
                                        <div class="flex-row gap-xs">
                                            <span class="user-pill__avatar"><i class="fa-solid fa-user"></i></span>
                                            <span><?= htmlspecialchars($ticket->technicianName) ?></span>
                                        </div>
                                    </td>
                                    <td class="text-right" data-label="Akcja">
                                        <a href="/tickets/<?= $ticket->id ?>" class="btn-secondary btn-sm">
                                            Szczegóły <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
