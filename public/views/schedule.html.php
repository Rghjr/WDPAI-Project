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
                    Harmonogram i Dyspozycja Zespołu UR
                </h1>
                <p class="greeting-subtitle">
                    Planowanie zleceń serwisowych oraz terminarz przeglądów okresowych UDT (PostgreSQL)
                </p>
            </div>
            <div class="flex-row flex-wrap gap-sm">
                <div class="view-tab-pill-group">
                    <a href="/schedule?tab=dispatch" class="view-tab-btn <?= ($activeTab !== 'udt' ? 'active' : '') ?>">
                        <i class="fa-solid fa-users"></i> Zaplanowane zlecenia (<?= count($scheduledTickets) ?>)
                    </a>
                    <a href="/schedule?tab=udt" class="view-tab-btn <?= ($activeTab === 'udt' ? 'active' : '') ?>">
                        <i class="fa-solid fa-shield-halved"></i> Dozór UDT &amp; CRON (<?= $dueUdtInSevenDays ?> pilne)
                    </a>
                </div>
            </div>
        </header>

        <section class="stats-grid mb-lg" aria-label="Wskaźniki dyspozycji">
            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title">Aktywne zlecenia</span>
                    <span class="stat-card__icon"><i class="fa-solid fa-calendar-check"></i></span>
                </div>
                <div class="stat-card__value text-blue"><?= $activeTicketsCount ?> / <?= $totalTicketsCount ?></div>
                <div class="stat-card__desc text-muted">Otwarte i w toku realizacji</div>
            </div>

            <div class="stat-card <?= ($dueUdtInSevenDays > 0 ? 'critical' : '') ?>">
                <div class="stat-card__top">
                    <span class="stat-card__title">Przeglądy UDT (&le; 7 dni)</span>
                    <span class="stat-card__icon"><i class="fa-solid fa-bell"></i></span>
                </div>
                <div class="stat-card__value text-red"><?= $dueUdtInSevenDays ?></div>
                <div class="stat-card__desc text-red"><i class="fa-solid fa-triangle-exclamation"></i> Zakres dziennego zadania CRON</div>
            </div>

            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__title">Przeglądy w 30 dni</span>
                    <span class="stat-card__icon"><i class="fa-solid fa-shield-halved"></i></span>
                </div>
                <div class="stat-card__value text-amber"><?= $dueUdtInThirtyDays ?></div>
                <div class="stat-card__desc text-muted">Nadchodzące inspekcje</div>
            </div>
        </section>

        <?php if ($activeTab === 'udt'): ?>
            <section class="data-table-container">
                <div class="table-responsive">
                    <table class="data-table data-table--stack" aria-label="Harmonogram przeglądów UDT">
                        <thead>
                            <tr>
                                <th scope="col">Maszyna &amp; S/N</th>
                                <th scope="col">Klient</th>
                                <th scope="col">Nr UDT</th>
                                <th scope="col">Termin przeglądu</th>
                                <th scope="col">Pozostało dni</th>
                                <th scope="col">Opiekun</th>
                                <th scope="col" class="text-right">Akcja</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcomingInspections as $insp): ?>
                                <?php $days = (int) $insp['days_until_inspection']; ?>
                                <tr>
                                    <td data-label="Maszyna i S/N">
                                        <div>
                                            <a href="/assets/<?= (int) $insp['asset_id'] ?>" class="font-bold text-blue"><?= htmlspecialchars((string) $insp['asset_name']) ?></a>
                                            <div class="text-xs font-mono text-muted"><?= htmlspecialchars((string) $insp['serial_number']) ?></div>
                                        </div>
                                    </td>
                                    <td data-label="Klient"><?= htmlspecialchars((string) $insp['client_name']) ?> (<?= htmlspecialchars((string) $insp['client_city']) ?>)</td>
                                    <td class="font-mono text-xs" data-label="Nr UDT"><?= htmlspecialchars((string) ($insp['udt_number'] ?? '—')) ?></td>
                                    <td class="font-mono" data-label="Termin przeglądu"><?= htmlspecialchars((string) $insp['next_inspection_at']) ?></td>
                                    <td data-label="Pozostało dni">
                                        <span class="<?= $days <= 7 ? 'badge-red' : ($days <= 30 ? 'badge-amber' : 'badge-green') ?>">
                                            <?= $days < 0 ? 'Przeterminowany (' . abs($days) . ' dni)' : $days . ' dni' ?>
                                        </span>
                                    </td>
                                    <td data-label="Opiekun"><?= htmlspecialchars(trim((string) ($insp['technician_name'] ?? '')) ?: 'Nieprzypisany') ?></td>
                                    <td class="text-right" data-label="Akcja">
                                        <a href="/assets/<?= (int) $insp['asset_id'] ?>" class="btn-secondary btn-sm">Paszport EAM</a>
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
                    <form method="get" action="/schedule" class="schedule-filter-form" aria-label="Filtry harmonogramu zleceń">
                        <input type="hidden" name="tab" value="dispatch">
                        <div class="schedule-filter-field">
                            <label for="schedule-priority">Typ zadania (priorytet)</label>
                            <select id="schedule-priority" name="priority" class="form-select">
                                <option value="">Wszystkie priorytety</option>
                                <?php foreach ($priorities as $priority): ?>
                                    <option value="<?= htmlspecialchars($priority->value) ?>" <?= $activePriorityFilter === $priority->value ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($priority->label()) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="schedule-filter-field">
                            <label for="schedule-technician">Technik</label>
                            <select id="schedule-technician" name="technician" class="form-select">
                                <option value="">Wszyscy technicy</option>
                                <?php foreach ($technicians as $technician): ?>
                                    <option value="<?= (int) $technician['id'] ?>" <?= (int) $technician['id'] === $activeTechnicianFilter ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string) ($technician['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn-secondary btn-sm">Filtruj</button>
                        <a href="/schedule?tab=dispatch" class="btn-secondary btn-sm"<?= $hasScheduleFilters ? '' : ' hidden' ?>>Wyczyść filtry</a>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="data-table data-table--stack" aria-label="Zaplanowane zlecenia serwisowe">
                        <thead>
                            <tr>
                                <th scope="col">Zlecenie</th>
                                <th scope="col">Maszyna &amp; Klient</th>
                                <th scope="col">Priorytet</th>
                                <th scope="col">Status</th>
                                <th scope="col">Technik</th>
                                <th scope="col" class="text-right">Akcja</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($scheduledTickets)): ?>
                                <tr>
                                    <td colspan="6" class="text-muted">Brak zleceń spełniających wybrane filtry.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($scheduledTickets as $item): ?>
                                <tr>
                                    <td data-label="Zlecenie"><a href="/tickets/<?= $item->id ?>" class="ticket-code">#WO-<?= $item->id ?></a></td>
                                    <td data-label="Maszyna i klient">
                                        <div>
                                            <div class="font-semibold"><?= htmlspecialchars($item->title) ?></div>
                                            <div class="text-xs text-muted"><?= htmlspecialchars($item->assetName) ?> • <?= htmlspecialchars($item->clientCity) ?></div>
                                        </div>
                                    </td>
                                    <td data-label="Priorytet"><span class="<?= $item->priority->badgeClass() ?>"><?= htmlspecialchars($item->priority->label()) ?></span></td>
                                    <td data-label="Status"><span class="<?= $item->status->badgeClass() ?>"><?= htmlspecialchars($item->status->label()) ?></span></td>
                                    <td data-label="Technik"><?= htmlspecialchars($item->technicianName) ?></td>
                                    <td class="text-right" data-label="Akcja">
                                        <a href="/tickets/<?= $item->id ?>" class="btn-secondary btn-sm">Szczegóły</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
