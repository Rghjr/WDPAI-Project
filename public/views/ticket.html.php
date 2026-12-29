<?php

declare(strict_types=1);

use App\Model\TicketPriority;
use App\Service\PriorityChangeService;

$ticketId = $ticket->id;
$statusValue = $ticket->status->value;
$currentRole = $_SESSION['role'] ?? '';
$currentUserId = $_SESSION['user_id'] ?? null;
$latestRepairNote = $latestRepairNote ?? null;
$canUpdateStatus = $currentRole === 'ADMIN'
    || ($currentRole === 'TECHNICIAN' && is_int($currentUserId) && $ticket->assignedTo === $currentUserId);
$canVolunteer = $currentRole === 'TECHNICIAN'
    && is_int($currentUserId)
    && $ticket->isFreeForVolunteering();
$isAssignedTechnician = $currentRole === 'TECHNICIAN'
    && is_int($currentUserId)
    && $ticket->assignedTo === $currentUserId;
$canEditVisit = $ticket->isActive() && ($currentRole === 'ADMIN' || $isAssignedTechnician);
$canSeeVisitForm = $currentRole === 'ADMIN' || $isAssignedTechnician;
$canMarkArrival = $isAssignedTechnician && $ticket->isActive();
$canDiagnose = $canDiagnose ?? false;
$latestAiSuggestion = $latestAiSuggestion ?? null;
$hasLegacyAiSuggestion = $ticket->aiSuggestion !== null && trim($ticket->aiSuggestion) !== '';
$diagnosisCause = $latestAiSuggestion?->cause ?? ($hasLegacyAiSuggestion ? $ticket->aiSuggestion : 'Brak wygenerowanej diagnozy AI dla tego zgłoszenia.');
$diagnosisChecks = $latestAiSuggestion?->checks ?? 'Uruchom diagnozę AI, aby uzyskać listę czynności kontrolnych.';
$diagnosisParts = $latestAiSuggestion?->parts ?? 'Uruchom diagnozę AI, aby uzyskać listę potrzebnych części.';
$hasOwnInterest = $hasOwnInterest ?? false;
$canViewInterestedUsers = $currentRole === 'ADMIN';
$interestedUsers = $interestedUsers ?? [];
$assignmentError = $assignmentError ?? null;
$visitError = $visitError ?? null;
$priorityError = $priorityError ?? null;
$arrivalError = $arrivalError ?? null;
$arrived = $arrived ?? false;
$statusMailFailed = $statusMailFailed ?? false;
$priorityHistory = $priorityHistory ?? [];
$canChangePriority = $currentRole === 'ADMIN' && $ticket->isActive();
$visitStartInput = $visitStartInput ?? '';
$visitStartDisplay = $visitStartDisplay ?? '';
$canManageAssignment = $canViewInterestedUsers && $ticket->isActive();
$technicians = $technicians ?? [];
$photoError = $photoError ?? null;
$photosFailed = $photosFailed ?? false;
$remainingPhotoSlots = $remainingPhotoSlots ?? 0;
$interestedIds = [];
foreach ($interestedUsers as $interestedUser) {
    $interestedIds[(int) $interestedUser['user_id']] = true;
}
?>
        <div class="flex-between mb-lg">
            <a href="/tickets" class="btn-secondary btn-sm">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Wróć do rejestru zleceń
            </a>
            <div class="flex-row">
                <button type="button" class="btn-secondary btn-sm" onclick="window.print()">
                    <i class="fa-solid fa-print" aria-hidden="true"></i> Drukuj protokół
                </button>
            </div>
        </div>

        <div class="detail-layout">
            <div class="detail-main">
                <article class="card-block">
                    <div class="flex-between mb-md">
                        <div>
                            <span class="task-id">Zlecenie serwisowe #WO-<?= $ticketId ?></span>
                            <h1 class="text-xl font-extrabold">
                                <?= htmlspecialchars($ticket->title) ?>
                            </h1>
                            <div class="mt-xs">
                                <a href="/assets/<?= $ticket->assetId ?>" class="text-xs text-blue font-semibold">
                                    <i class="fa-solid fa-passport"></i> Otwórz paszport techniczny maszyny: <?= htmlspecialchars($ticket->assetName) ?> &rarr;
                                </a>
                            </div>
                        </div>
                        <div>
                            <span class="<?= $ticket->status->badgeClass() ?>"><i class="fa-solid <?= $ticket->status->iconClass() ?>"></i> <?= htmlspecialchars($ticket->status->label()) ?></span>
                        </div>
                    </div>

                    <div class="meta-grid">
                        <div class="meta-item">
                            <div class="meta-label">Numer seryjny maszyny</div>
                            <div class="meta-value font-mono"><?= htmlspecialchars($ticket->assetSerialNumber) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Data i czas zgłoszenia</div>
                            <div class="meta-value"><?= htmlspecialchars(substr($ticket->createdAt, 0, 16)) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Poziom SLA / Priorytet</div>
                            <div class="meta-value text-red"><i class="fa-solid fa-fire"></i> <?= htmlspecialchars($ticket->priority->slaLabel()) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Przypisany technik</div>
                            <div class="meta-value"><?= htmlspecialchars($ticket->technicianName) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Początek wizyty</div>
                            <div class="meta-value"><?= htmlspecialchars($visitStartDisplay !== '' ? $visitStartDisplay : 'Nie zaplanowano') ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Czas wizyty</div>
                            <div class="meta-value"><?= $ticket->visitDurationMinutes ?> min</div>
                        </div>
                    </div>

                    <div class="mt-md">
                        <h2 class="text-sm font-bold text-muted">
                            <i class="fa-solid fa-align-left" aria-hidden="true"></i> Opis usterki wprowadzony przez operatora
                        </h2>
                        <div class="description-box">
                            <?= htmlspecialchars($ticket->description) ?>
                        </div>
                    </div>
                </article>

                <section class="card-block">
                    <h2><i class="fa-solid fa-align-left" aria-hidden="true"></i> Ostatnia notatka serwisowa</h2>
                    <?php if ($latestRepairNote !== null && $latestRepairNote !== ''): ?>
                        <div class="description-box"><?= htmlspecialchars($latestRepairNote) ?></div>
                    <?php else: ?>
                        <p class="text-muted text-sm">Brak notatki serwisowej.</p>
                    <?php endif; ?>
                </section>

                <?php if ($canUpdateStatus): ?>
                <section class="card-block">
                    <h2><i class="fa-solid fa-sliders" aria-hidden="true"></i> Aktualizacja statusu przez serwisanta</h2>
                    <?php if ($statusMailFailed): ?>
                        <p class="form-error" role="alert">
                            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                            Status został zmieniony, ale nie udało się wysłać e-maila do zgłaszającego. Sprawdź konfigurację poczty.
                        </p>
                    <?php endif; ?>
                    <form action="/tickets/<?= $ticketId ?>" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                        <div class="form-group">
                            <label for="status">Zmień bieżący status zlecenia:</label>
                            <select id="status" name="status" class="form-select">
                                <option value="OPEN" <?= $statusValue === 'OPEN' ? 'selected' : '' ?>>Otwarte (Oczekuje na podjęcie)</option>
                                <option value="IN_PROGRESS" <?= $statusValue === 'IN_PROGRESS' ? 'selected' : '' ?>>W trakcie naprawy</option>
                                <option value="RESOLVED" <?= $statusValue === 'RESOLVED' ? 'selected' : '' ?>>Rozwiązane (Zakończono serwis)</option>
                                <option value="CLOSED" <?= $statusValue === 'CLOSED' ? 'selected' : '' ?>>Zamknięte</option>
                            </select>
                            <?php if (isset($statusError)): ?>
                                <p class="text-red" role="alert"><?= htmlspecialchars($statusError) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="notes">Notatka serwisowa / podsumowanie podjętych czynności:</label>
                            <textarea id="notes" name="notes" class="form-textarea" placeholder="Wprowadź wykonane czynności serwisowe, wymienione części lub uwagi..."></textarea>
                        </div>
                        <button type="submit" class="btn-primary">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Zapisz zmianę statusu
                        </button>
                    </form>
                </section>
                <?php endif; ?>

                <?php if ($currentRole === 'ADMIN'): ?>
                <section class="card-block">
                    <h2><i class="fa-solid fa-fire" aria-hidden="true"></i> Zmiana priorytetu</h2>
                    <?php if (!empty($priorityError)): ?>
                        <p class="text-red" role="alert"><?= htmlspecialchars((string) $priorityError) ?></p>
                    <?php endif; ?>
                    <?php if ($canChangePriority): ?>
                        <form action="/tickets/<?= $ticketId ?>/priority" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="form-group">
                                <label for="priority">Nowy priorytet zlecenia:</label>
                                <select id="priority" name="priority" class="form-select" required>
                                    <?php foreach (TicketPriority::cases() as $priorityOption): ?>
                                        <option value="<?= htmlspecialchars($priorityOption->value) ?>" <?= $priorityOption === $ticket->priority ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($priorityOption->label()) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="priority_note">Krótka notatka z powodem zmiany (wymagana):</label>
                                <input type="text" id="priority_note" name="priority_note" class="form-input" maxlength="<?= PriorityChangeService::MAX_NOTE_LENGTH ?>" required>
                                <p class="text-muted text-xs">Maksymalnie <?= PriorityChangeService::MAX_NOTE_LENGTH ?> znaków.</p>
                            </div>
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Zapisz priorytet
                            </button>
                        </form>
                    <?php else: ?>
                        <p class="text-muted text-sm">Zmiana priorytetu jest dostępna tylko dla aktywnych zgłoszeń.</p>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <?php if ($canEditVisit || ($canSeeVisitForm && !empty($visitError))): ?>
                <section class="card-block">
                    <h2><i class="fa-solid fa-calendar-day" aria-hidden="true"></i> Termin wizyty</h2>
                    <?php if (!empty($visitError)): ?>
                        <p class="text-red" role="alert"><?= htmlspecialchars((string) $visitError) ?></p>
                    <?php endif; ?>
                    <?php if ($canEditVisit): ?>
                        <form action="/tickets/<?= $ticketId ?>/visit" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="form-group">
                                <label for="visit_start">Początek wizyty (czas polski, opcjonalnie):</label>
                                <input type="datetime-local" id="visit_start" name="visit_start" class="form-input" value="<?= htmlspecialchars($visitStartInput, ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="form-group">
                                <label for="visit_duration_minutes">Czas wizyty w minutach:</label>
                                <input type="number" id="visit_duration_minutes" name="visit_duration_minutes" class="form-input" min="1" step="1" value="<?= $ticket->visitDurationMinutes ?>">
                                <p class="text-muted text-xs">Domyślnie 120 minut; wartość musi być większa od zera.</p>
                            </div>
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Zapisz termin wizyty
                            </button>
                        </form>
                    <?php else: ?>
                        <p class="text-muted text-sm">Zmiana terminu wizyty jest dostępna tylko dla aktywnych zgłoszeń.</p>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <?php if ($canMarkArrival || !empty($arrivalError)): ?>
                <section class="card-block">
                    <h2><i class="fa-solid fa-location-dot" aria-hidden="true"></i> Potwierdzenie przyjazdu</h2>
                    <?php if (!empty($arrivalError)): ?>
                        <p class="text-red" role="alert"><?= htmlspecialchars((string) $arrivalError) ?></p>
                    <?php endif; ?>
                    <?php if ($arrived): ?>
                        <p class="text-green" role="status">Zapisano Twoją pozycję na mapie.</p>
                    <?php endif; ?>
                    <?php if ($canMarkArrival): ?>
                        <p class="text-muted text-sm">
                            Po dotarciu na miejsce potwierdź przyjazd. Twoja pinezka na mapie zostanie przeniesiona do lokalizacji klienta.
                        </p>
                        <form action="/tickets/<?= $ticketId ?>/arrive" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-location-dot" aria-hidden="true"></i> Jestem na miejscu
                            </button>
                        </form>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <?php if ($canVolunteer): ?>
                <section class="card-block">
                    <h2><i class="fa-solid fa-hand" aria-hidden="true"></i> Chcę to wziąć</h2>
                    <?php if (!empty($interestError)): ?>
                        <p class="text-red" role="alert"><?= htmlspecialchars((string) $interestError) ?></p>
                    <?php endif; ?>
                    <p class="text-muted text-sm">
                        Zgłoszenie jest wolne. Możesz zgłosić chęć jego podjęcia albo wycofać ją później.
                    </p>
                    <form action="/tickets/<?= $ticketId ?>/interest" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <?php if ($hasOwnInterest): ?>
                            <p><strong>Wyraziłeś chęć wzięcia tego zgłoszenia.</strong></p>
                            <button type="submit" class="btn-secondary">
                                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Wycofaj chęć
                            </button>
                        <?php else: ?>
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-hand" aria-hidden="true"></i> Chcę to wziąć
                            </button>
                        <?php endif; ?>
                    </form>
                </section>
                <?php elseif ($canVolunteer === false && $currentRole === 'TECHNICIAN' && !empty($interestError)): ?>
                <section class="card-block">
                    <p class="text-red" role="alert"><?= htmlspecialchars((string) $interestError) ?></p>
                </section>
                <?php endif; ?>

                <?php if ($canViewInterestedUsers): ?>
                <section class="card-block">
                    <h2><i class="fa-solid fa-users" aria-hidden="true"></i> Chętni technicy (<?= count($interestedUsers) ?>)</h2>
                    <?php if (!empty($assignmentError)): ?>
                        <p class="text-red" role="alert"><?= htmlspecialchars((string) $assignmentError) ?></p>
                    <?php endif; ?>
                    <?php if (empty($interestedUsers)): ?>
                        <p class="text-muted text-sm">Brak chętnych do tego zgłoszenia.</p>
                    <?php else: ?>
                        <ul class="asset-meta-list">
                            <?php foreach ($interestedUsers as $interestedUser): ?>
                                <li class="flex-between">
                                    <span><i class="fa-solid fa-user" aria-hidden="true"></i> <?= htmlspecialchars($interestedUser['full_name']) ?></span>
                                    <span class="text-muted text-xs font-mono"><?= htmlspecialchars(substr($interestedUser['created_at'], 0, 16)) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if ($canManageAssignment): ?>
                        <form action="/tickets/<?= $ticketId ?>/assign" method="POST" class="mt-md">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="form-group">
                                <label for="technician_id">Przypisz technika (z listy chętnych albo spoza niej):</label>
                                <select id="technician_id" name="technician_id" class="form-select">
                                    <option value="">— Oddaj do puli (bez technika) —</option>
                                    <?php foreach ($technicians as $technician): ?>
                                        <?php $technicianId = (int) $technician['id']; ?>
                                        <option value="<?= $technicianId ?>" <?= $ticket->assignedTo === $technicianId ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string) $technician['name']) ?><?= isset($interestedIds[$technicianId]) ? ' (chętny)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="assign_visit_start">Początek wizyty (czas polski, opcjonalnie):</label>
                                <input type="datetime-local" id="assign_visit_start" name="visit_start" class="form-input" value="<?= htmlspecialchars($visitStartInput, ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="form-group">
                                <label for="assign_visit_duration_minutes">Czas wizyty w minutach:</label>
                                <input type="number" id="assign_visit_duration_minutes" name="visit_duration_minutes" class="form-input" min="1" step="1" value="<?= $ticket->visitDurationMinutes ?>">
                                <p class="text-muted text-xs">Domyślnie 120 minut; wartość musi być większa od zera.</p>
                            </div>
                            <div class="flex-row flex-wrap gap-sm">
                                <button type="submit" class="btn-primary">
                                    <i class="fa-solid fa-user-check" aria-hidden="true"></i> Zapisz przypisanie
                                </button>
                                <?php if ($ticket->assignedTo !== null): ?>
                                    <button type="submit" name="assignment_action" value="clear" class="btn-secondary">
                                        <i class="fa-solid fa-user-minus" aria-hidden="true"></i> Zdejmij i oddaj do puli
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    <?php elseif (!$ticket->isActive()): ?>
                        <p class="text-muted text-sm mt-md">Przypisywanie technika jest dostępne tylko dla aktywnych zgłoszeń.</p>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <section class="card-block">
                    <h2><i class="fa-solid fa-arrow-up-short-wide" aria-hidden="true"></i> Historia zmian priorytetu (<?= count($priorityHistory) ?>)</h2>
                    <?php if (empty($priorityHistory)): ?>
                        <p class="text-muted text-sm">Brak zmian priorytetu.</p>
                    <?php else: ?>
                        <ul class="asset-meta-list">
                            <?php foreach ($priorityHistory as $entry): ?>
                                <li class="flex-between">
                                    <div>
                                        <strong>
                                            <?= htmlspecialchars(TicketPriority::from((string) $entry['old_priority'])->label()) ?>
                                            &rarr;
                                            <?= htmlspecialchars(TicketPriority::from((string) $entry['new_priority'])->label()) ?>
                                        </strong>
                                        <div class="text-muted text-xs">
                                            <?= htmlspecialchars((string) ($entry['note'] ?? '')) ?>
                                            • <?= htmlspecialchars(trim((string) ($entry['changed_by_name'] ?? '')) ?: 'System') ?>
                                        </div>
                                    </div>
                                    <span class="text-muted text-xs font-mono"><?= htmlspecialchars(substr((string) $entry['created_at'], 0, 16)) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>

                <section class="card-block">
                    <h2><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Historia zmian statusu (<?= count($history) ?>)</h2>
                    <?php if (empty($history)): ?>
                        <p class="text-muted text-sm">Brak wpisów w historii.</p>
                    <?php else: ?>
                        <ul class="asset-meta-list">
                            <?php foreach ($history as $entry): ?>
                                <li class="flex-between">
                                    <div>
                                        <strong><?= htmlspecialchars((string) $entry['new_status']) ?></strong>
                                        <?php if (!empty($entry['old_status'])): ?>
                                            <span class="text-muted text-xs">(z <?= htmlspecialchars((string) $entry['old_status']) ?>)</span>
                                        <?php endif; ?>
                                        <div class="text-muted text-xs">
                                            <?= htmlspecialchars((string) ($entry['note'] ?? '')) ?>
                                            • <?= htmlspecialchars(trim((string) ($entry['changed_by_name'] ?? '')) ?: 'System') ?>
                                        </div>
                                    </div>
                                    <span class="text-muted text-xs font-mono"><?= htmlspecialchars(substr((string) $entry['created_at'], 0, 16)) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>

                <section class="card-block">
                    <h2><i class="fa-solid fa-camera" aria-hidden="true"></i> Dokumentacja fotograficzna (<?= count($photos) ?>/3)</h2>
                    <?php if ($photosFailed): ?>
                        <p class="form-error" role="alert">
                            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                            Zgłoszenie zostało utworzone, ale nie udało się zapisać zdjęć. Możesz dodać je ponownie z karty zgłoszenia.
                        </p>
                    <?php endif; ?>
                    <?php if (!empty($photoError)): ?>
                        <p class="form-error" role="alert"><?= htmlspecialchars((string) $photoError) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($photos)): ?>
                        <ul class="photo-gallery mb-md">
                            <?php foreach ($photos as $photo): ?>
                                <li class="photo-card">
                                    <?php if (!empty($photo['available'])): ?>
                                        <a href="<?= htmlspecialchars((string) $photo['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                                            <img
                                                src="<?= htmlspecialchars((string) $photo['url'], ENT_QUOTES, 'UTF-8') ?>"
                                                alt="<?= htmlspecialchars((string) $photo['original_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                loading="lazy"
                                                class="photo-thumb"
                                            >
                                        </a>
                                    <?php else: ?>
                                        <span class="photo-missing">
                                            <i class="fa-regular fa-image" aria-hidden="true"></i>
                                            Brak pliku demo
                                        </span>
                                    <?php endif; ?>
                                    <div class="photo-meta">
                                        <strong><?= htmlspecialchars((string) $photo['original_name']) ?></strong>
                                        <span class="text-muted text-xs">(<?= htmlspecialchars((string) $photo['mime_type']) ?>, <?= number_format((int) $photo['size_bytes'] / 1024, 1) ?> KB)</span>
                                        <span class="text-muted text-xs"><?= htmlspecialchars(trim((string) ($photo['uploaded_by_name'] ?? '')) ?: 'Zgłaszający') ?></span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted text-sm mb-md">Brak zdjęć.</p>
                    <?php endif; ?>
                    <?php if ($canUpdateStatus): ?>
                        <?php if ($remainingPhotoSlots > 0): ?>
                            <form action="/tickets/<?= $ticketId ?>/photos" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <div class="upload-dropzone">
                                    <i class="fa-solid fa-cloud-arrow-up upload-icon"></i>
                                    <label for="ticket-photos" class="font-semibold text-sm">
                                        Dodaj zdjęcia JPG/PNG (do 5 MB każde, pozostało: <?= $remainingPhotoSlots ?>)
                                    </label>
                                    <input type="file" id="ticket-photos" name="photos[]" multiple accept="image/jpeg,image/png" class="mt-sm">
                                    <p class="text-muted text-xs">Możesz dodać maksymalnie 3 zdjęcia łącznie na zgłoszenie.</p>
                                </div>
                                <button type="submit" class="btn-primary mt-md">
                                    <i class="fa-solid fa-upload" aria-hidden="true"></i> Dodaj zdjęcia
                                </button>
                            </form>
                        <?php else: ?>
                            <p class="text-muted text-sm">Osiągnięto limit 3 zdjęć na zgłoszenie.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            </div>

            <aside class="detail-sidebar">
                <?php if ($canDiagnose): ?>
                <div
                    class="ai-diagnosis-widget mb-lg"
                    id="ai-diagnosis-widget"
                    data-diagnose-url="/api/tickets/<?= $ticketId ?>/diagnose"
                    data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                >
                    <div class="ai-widget-header">
                        <div class="ai-widget-brand">
                            <span class="ai-widget-icon"><i class="fa-solid fa-brain" aria-hidden="true"></i></span>
                            <div>
                                <div class="ai-widget-title">Smart Diagnosis AI</div>
                                <div class="ai-widget-subtitle">Moduł Ollama (Lokalny LLM)</div>
                            </div>
                        </div>
                        <span class="ai-badge">Analiza AI</span>
                    </div>

                    <div class="ai-suggestion-box" id="ai-diagnosis-result" aria-live="polite">
                        <div class="ai-result-section">
                            <strong>Prawdopodobna przyczyna</strong>
                            <p id="ai-diagnosis-cause"><?= htmlspecialchars($diagnosisCause) ?></p>
                        </div>
                        <div class="ai-result-section">
                            <strong>Co sprawdzić</strong>
                            <p id="ai-diagnosis-checks"><?= htmlspecialchars($diagnosisChecks) ?></p>
                        </div>
                        <div class="ai-result-section">
                            <strong>Potrzebne części</strong>
                            <p id="ai-diagnosis-parts"><?= htmlspecialchars($diagnosisParts) ?></p>
                        </div>
                    </div>

                    <p class="text-muted text-xs ai-diagnosis-meta" id="ai-diagnosis-meta">
                        <?php if ($latestAiSuggestion !== null): ?>
                            Ostatnia diagnoza #<?= $latestAiSuggestion->id ?> z <?= htmlspecialchars(substr($latestAiSuggestion->createdAt, 0, 16)) ?>.
                            <?php if ($latestAiSuggestion->similarTicketIds !== []): ?>
                                Podobne zgłoszenia: <?= htmlspecialchars(implode(', ', array_map(static fn (int $similarId): string => '#' . $similarId, $latestAiSuggestion->similarTicketIds))) ?>.
                            <?php endif; ?>
                        <?php else: ?>
                            Każde kliknięcie zapisuje nowy wiersz w tabeli ai_suggestions.
                        <?php endif; ?>
                    </p>

                    <div class="ai-diagnosis-actions">
                        <button type="button" id="ai-diagnose-button" class="btn-ai btn-full">
                            <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                            <span id="ai-diagnose-label">Uruchom diagnozę AI</span>
                        </button>
                    </div>

                    <p class="form-error" id="ai-diagnosis-error" role="alert" hidden></p>
                    <p class="text-muted text-xs" id="ai-diagnosis-status" role="status" aria-live="polite"></p>

                    <div class="text-muted text-xs mt-sm">
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                        Analiza obejmuje opis, notatki, kartę maszyny, historię maszyny, podobne zamknięte naprawy i skrót maszyn z kategorii. Bez zdjęć i starszych odpowiedzi AI.
                    </div>
                </div>
                <?php endif; ?>

                <div class="card-block">
                    <h2><i class="fa-solid fa-industry" aria-hidden="true"></i> Karta maszyny</h2>
                    <div class="asset-meta-list">
                        <div class="flex-between">
                            <span class="text-muted">Nazwa:</span>
                            <strong><?= htmlspecialchars($ticket->assetName) ?></strong>
                        </div>
                        <div class="flex-between">
                            <span class="text-muted">Numer seryjny:</span>
                            <span class="font-mono"><?= htmlspecialchars($ticket->assetSerialNumber) ?></span>
                        </div>
                        <div class="flex-between">
                            <span class="text-muted">Klient / Miasto:</span>
                            <span><?= htmlspecialchars($ticket->clientName) ?> (<?= htmlspecialchars($ticket->clientCity) ?>)</span>
                        </div>
                        <div class="flex-between">
                            <span class="text-muted">Kategoria:</span>
                            <span><?= htmlspecialchars($ticket->categoryName) ?></span>
                        </div>
                    </div>
                    <div class="mt-md pt-md border-top">
                        <a href="/assets/<?= $ticket->assetId ?>" class="btn-secondary btn-full">
                            <i class="fa-solid fa-circle-nodes" aria-hidden="true"></i> Otwórz w EAM maszyn
                        </a>
                    </div>
                </div>
            </aside>
        </div>

        <?php if ($canDiagnose): ?>
            <script src="/js/ticket-diagnosis.js" defer></script>
        <?php endif; ?>
