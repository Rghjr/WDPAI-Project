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
$diagnosisCause = $latestAiSuggestion?->cause ?? ($hasLegacyAiSuggestion ? $ticket->aiSuggestion : t('ticket_detail.ai_default_cause'));
$diagnosisChecks = $latestAiSuggestion?->checks ?? t('ticket_detail.ai_default_checks');
$diagnosisParts = $latestAiSuggestion?->parts ?? t('ticket_detail.ai_default_parts');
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
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.back'), ENT_QUOTES, 'UTF-8') ?>
            </a>
            <div class="flex-row">
                <button type="button" class="btn-secondary btn-sm" onclick="window.print()">
                    <i class="fa-solid fa-print" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.print'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
        </div>

        <div class="detail-layout">
            <div class="detail-main">
                <article class="card-block">
                    <div class="flex-between mb-md">
                        <div>
                            <span class="task-id"><?= htmlspecialchars(t('ticket_detail.order_code', ['id' => $ticketId]), ENT_QUOTES, 'UTF-8') ?></span>
                            <h1 class="text-xl font-extrabold">
                                <?= htmlspecialchars($ticket->title) ?>
                            </h1>
                            <div class="mt-xs">
                                <a href="/assets/<?= $ticket->assetId ?>" class="text-xs text-blue font-semibold">
                                    <i class="fa-solid fa-passport"></i> <?= htmlspecialchars(t('ticket_detail.open_passport', ['name' => $ticket->assetName]), ENT_QUOTES, 'UTF-8') ?> &rarr;
                                </a>
                            </div>
                        </div>
                        <div>
                            <span class="<?= $ticket->status->badgeClass() ?>"><i class="fa-solid <?= $ticket->status->iconClass() ?>"></i> <?= htmlspecialchars(t('ticket_status.' . strtolower($statusValue)), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <div class="meta-grid">
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('ticket_detail.serial_label'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value font-mono"><?= htmlspecialchars($ticket->assetSerialNumber) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('ticket_detail.created_label'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value"><?= htmlspecialchars(substr($ticket->createdAt, 0, 16)) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('ticket_detail.sla_label'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value text-red"><i class="fa-solid fa-fire"></i> <?= htmlspecialchars(t('ticket_priority.sla_' . strtolower($ticket->priority->value)), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('ticket_detail.technician_label'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value"><?= htmlspecialchars($ticket->technicianName) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('ticket_detail.visit_start_label'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value"><?= htmlspecialchars($visitStartDisplay !== '' ? $visitStartDisplay : t('ticket_detail.visit_not_scheduled'), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('ticket_detail.visit_duration_label'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value"><?= $ticket->visitDurationMinutes ?> min</div>
                        </div>
                    </div>

                    <div class="mt-md">
                        <h2 class="text-sm font-bold text-muted">
                            <i class="fa-solid fa-align-left" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.description_title'), ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <div class="description-box">
                            <?= htmlspecialchars($ticket->description) ?>
                        </div>
                    </div>
                </article>

                <section class="card-block">
                    <h2><i class="fa-solid fa-align-left" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.last_note_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if ($latestRepairNote !== null && $latestRepairNote !== ''): ?>
                        <div class="description-box"><?= htmlspecialchars($latestRepairNote) ?></div>
                    <?php else: ?>
                        <p class="text-muted text-sm"><?= htmlspecialchars(t('ticket_detail.no_note'), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </section>

                <?php if ($canUpdateStatus): ?>
                <section class="card-block">
                    <h2><i class="fa-solid fa-sliders" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.status_update_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if ($statusMailFailed): ?>
                        <p class="form-error" role="alert">
                            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                            <?= htmlspecialchars(t('ticket_detail.status_mail_failed'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                    <form action="/tickets/<?= $ticketId ?>" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                        <div class="form-group">
                            <label for="status"><?= htmlspecialchars(t('ticket_detail.status_select_label'), ENT_QUOTES, 'UTF-8') ?></label>
                            <select id="status" name="status" class="form-select">
                                <option value="OPEN" <?= $statusValue === 'OPEN' ? 'selected' : '' ?>><?= htmlspecialchars(t('ticket_detail.status_option_open'), ENT_QUOTES, 'UTF-8') ?></option>
                                <option value="IN_PROGRESS" <?= $statusValue === 'IN_PROGRESS' ? 'selected' : '' ?>><?= htmlspecialchars(t('ticket_detail.status_option_in_progress'), ENT_QUOTES, 'UTF-8') ?></option>
                                <option value="RESOLVED" <?= $statusValue === 'RESOLVED' ? 'selected' : '' ?>><?= htmlspecialchars(t('ticket_detail.status_option_resolved'), ENT_QUOTES, 'UTF-8') ?></option>
                                <option value="CLOSED" <?= $statusValue === 'CLOSED' ? 'selected' : '' ?>><?= htmlspecialchars(t('ticket_detail.status_option_closed'), ENT_QUOTES, 'UTF-8') ?></option>
                            </select>
                            <?php if (isset($statusError)): ?>
                                <p class="text-red" role="alert"><?= htmlspecialchars($statusError) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="notes"><?= htmlspecialchars(t('ticket_detail.notes_label'), ENT_QUOTES, 'UTF-8') ?></label>
                            <textarea id="notes" name="notes" class="form-textarea" placeholder="<?= htmlspecialchars(t('ticket_detail.notes_placeholder'), ENT_QUOTES, 'UTF-8') ?>"></textarea>
                        </div>
                        <button type="submit" class="btn-primary">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.status_submit'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    </form>
                </section>
                <?php endif; ?>

                <?php if ($currentRole === 'ADMIN'): ?>
                <section class="card-block">
                    <h2><i class="fa-solid fa-fire" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.priority_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if (!empty($priorityError)): ?>
                        <p class="text-red" role="alert"><?= htmlspecialchars((string) $priorityError) ?></p>
                    <?php endif; ?>
                    <?php if ($canChangePriority): ?>
                        <form action="/tickets/<?= $ticketId ?>/priority" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="form-group">
                                <label for="priority"><?= htmlspecialchars(t('ticket_detail.priority_select_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                <select id="priority" name="priority" class="form-select" required>
                                    <?php foreach (TicketPriority::cases() as $priorityOption): ?>
                                        <option value="<?= htmlspecialchars($priorityOption->value) ?>" <?= $priorityOption === $ticket->priority ? 'selected' : '' ?>>
                                            <?= htmlspecialchars(t('ticket_priority.' . strtolower($priorityOption->value)), ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="priority_note"><?= htmlspecialchars(t('ticket_detail.priority_note_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input type="text" id="priority_note" name="priority_note" class="form-input" maxlength="<?= PriorityChangeService::MAX_NOTE_LENGTH ?>" required>
                                <p class="text-muted text-xs"><?= htmlspecialchars(t('ticket_detail.priority_note_hint', ['max' => PriorityChangeService::MAX_NOTE_LENGTH]), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.priority_submit'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </form>
                    <?php else: ?>
                        <p class="text-muted text-sm"><?= htmlspecialchars(t('ticket_detail.priority_inactive'), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <?php if ($canEditVisit || ($canSeeVisitForm && !empty($visitError))): ?>
                <section class="card-block">
                    <h2><i class="fa-solid fa-calendar-day" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.visit_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if (!empty($visitError)): ?>
                        <p class="text-red" role="alert"><?= htmlspecialchars((string) $visitError) ?></p>
                    <?php endif; ?>
                    <?php if ($canEditVisit): ?>
                        <form action="/tickets/<?= $ticketId ?>/visit" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="form-group">
                                <label for="visit_start"><?= htmlspecialchars(t('ticket_detail.visit_start_input_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input type="datetime-local" id="visit_start" name="visit_start" class="form-input" value="<?= htmlspecialchars($visitStartInput, ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="form-group">
                                <label for="visit_duration_minutes"><?= htmlspecialchars(t('ticket_detail.visit_duration_input_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input type="number" id="visit_duration_minutes" name="visit_duration_minutes" class="form-input" min="1" step="1" value="<?= $ticket->visitDurationMinutes ?>">
                                <p class="text-muted text-xs"><?= htmlspecialchars(t('ticket_detail.visit_duration_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.visit_submit'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </form>
                    <?php else: ?>
                        <p class="text-muted text-sm"><?= htmlspecialchars(t('ticket_detail.visit_inactive'), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <?php if ($canMarkArrival || !empty($arrivalError)): ?>
                <section class="card-block">
                    <h2><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.arrival_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if (!empty($arrivalError)): ?>
                        <p class="text-red" role="alert"><?= htmlspecialchars((string) $arrivalError) ?></p>
                    <?php endif; ?>
                    <?php if ($arrived): ?>
                        <p class="text-green" role="status"><?= htmlspecialchars(t('ticket_detail.arrived'), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if ($canMarkArrival): ?>
                        <p class="text-muted text-sm">
                            <?= htmlspecialchars(t('ticket_detail.arrival_hint'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <form action="/tickets/<?= $ticketId ?>/arrive" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.arrival_submit'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <?php if ($canVolunteer): ?>
                <section class="card-block">
                    <h2><i class="fa-solid fa-hand" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.volunteer_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if (!empty($interestError)): ?>
                        <p class="text-red" role="alert"><?= htmlspecialchars((string) $interestError) ?></p>
                    <?php endif; ?>
                    <p class="text-muted text-sm">
                        <?= htmlspecialchars(t('ticket_detail.volunteer_hint'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <form action="/tickets/<?= $ticketId ?>/interest" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <?php if ($hasOwnInterest): ?>
                            <p><strong><?= htmlspecialchars(t('ticket_detail.volunteer_active'), ENT_QUOTES, 'UTF-8') ?></strong></p>
                            <button type="submit" class="btn-secondary">
                                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.volunteer_withdraw'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        <?php else: ?>
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-hand" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.volunteer_submit'), ENT_QUOTES, 'UTF-8') ?>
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
                    <h2><i class="fa-solid fa-users" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.interested_title', ['count' => count($interestedUsers)]), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if (!empty($assignmentError)): ?>
                        <p class="text-red" role="alert"><?= htmlspecialchars((string) $assignmentError) ?></p>
                    <?php endif; ?>
                    <?php if (empty($interestedUsers)): ?>
                        <p class="text-muted text-sm"><?= htmlspecialchars(t('ticket_detail.interested_empty'), ENT_QUOTES, 'UTF-8') ?></p>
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
                                <label for="technician_id"><?= htmlspecialchars(t('ticket_detail.assign_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                <select id="technician_id" name="technician_id" class="form-select">
                                    <option value=""><?= htmlspecialchars(t('ticket_detail.assign_pool'), ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php foreach ($technicians as $technician): ?>
                                        <?php $technicianId = (int) $technician['id']; ?>
                                        <option value="<?= $technicianId ?>" <?= $ticket->assignedTo === $technicianId ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string) $technician['name']) ?><?= isset($interestedIds[$technicianId]) ? htmlspecialchars(t('ticket_detail.assign_interested_suffix'), ENT_QUOTES, 'UTF-8') : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="assign_visit_start"><?= htmlspecialchars(t('ticket_detail.visit_start_input_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input type="datetime-local" id="assign_visit_start" name="visit_start" class="form-input" value="<?= htmlspecialchars($visitStartInput, ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="form-group">
                                <label for="assign_visit_duration_minutes"><?= htmlspecialchars(t('ticket_detail.visit_duration_input_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input type="number" id="assign_visit_duration_minutes" name="visit_duration_minutes" class="form-input" min="1" step="1" value="<?= $ticket->visitDurationMinutes ?>">
                                <p class="text-muted text-xs"><?= htmlspecialchars(t('ticket_detail.visit_duration_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="flex-row flex-wrap gap-sm">
                                <button type="submit" class="btn-primary">
                                    <i class="fa-solid fa-user-check" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.assign_submit'), ENT_QUOTES, 'UTF-8') ?>
                                </button>
                                <?php if ($ticket->assignedTo !== null): ?>
                                    <button type="submit" name="assignment_action" value="clear" class="btn-secondary">
                                        <i class="fa-solid fa-user-minus" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.assign_unassign'), ENT_QUOTES, 'UTF-8') ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    <?php elseif (!$ticket->isActive()): ?>
                        <p class="text-muted text-sm mt-md"><?= htmlspecialchars(t('ticket_detail.assign_inactive'), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <section class="card-block">
                    <h2><i class="fa-solid fa-arrow-up-short-wide" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.priority_history_title', ['count' => count($priorityHistory)]), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if (empty($priorityHistory)): ?>
                        <p class="text-muted text-sm"><?= htmlspecialchars(t('ticket_detail.priority_history_empty'), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php else: ?>
                        <ul class="asset-meta-list">
                            <?php foreach ($priorityHistory as $entry): ?>
                                <li class="flex-between">
                                    <div>
                                        <strong>
                                            <?= htmlspecialchars(t('ticket_priority.' . strtolower((string) $entry['old_priority'])), ENT_QUOTES, 'UTF-8') ?>
                                            &rarr;
                                            <?= htmlspecialchars(t('ticket_priority.' . strtolower((string) $entry['new_priority'])), ENT_QUOTES, 'UTF-8') ?>
                                        </strong>
                                        <div class="text-muted text-xs">
                                            <?= htmlspecialchars((string) ($entry['note'] ?? '')) ?>
                                            • <?= htmlspecialchars(trim((string) ($entry['changed_by_name'] ?? '')) ?: t('common.system'), ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    </div>
                                    <span class="text-muted text-xs font-mono"><?= htmlspecialchars(substr((string) $entry['created_at'], 0, 16)) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>

                <section class="card-block">
                    <h2><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.status_history_title', ['count' => count($history)]), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if (empty($history)): ?>
                        <p class="text-muted text-sm"><?= htmlspecialchars(t('ticket_detail.status_history_empty'), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php else: ?>
                        <ul class="asset-meta-list">
                            <?php foreach ($history as $entry): ?>
                                <li class="flex-between">
                                    <div>
                                        <strong><?= htmlspecialchars(t('ticket_status.' . strtolower((string) $entry['new_status'])), ENT_QUOTES, 'UTF-8') ?></strong>
                                        <?php if (!empty($entry['old_status'])): ?>
                                            <span class="text-muted text-xs">(<?= htmlspecialchars(t('ticket_detail.history_from', ['status' => t('ticket_status.' . strtolower((string) $entry['old_status']))]), ENT_QUOTES, 'UTF-8') ?>)</span>
                                        <?php endif; ?>
                                        <div class="text-muted text-xs">
                                            <?= htmlspecialchars((string) ($entry['note'] ?? '')) ?>
                                            • <?= htmlspecialchars(trim((string) ($entry['changed_by_name'] ?? '')) ?: t('common.system'), ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    </div>
                                    <span class="text-muted text-xs font-mono"><?= htmlspecialchars(substr((string) $entry['created_at'], 0, 16)) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>

                <section class="card-block">
                    <h2><i class="fa-solid fa-camera" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.photos_title', ['count' => count($photos)]), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if ($photosFailed): ?>
                        <p class="form-error" role="alert">
                            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                            <?= htmlspecialchars(t('ticket_detail.photos_failed'), ENT_QUOTES, 'UTF-8') ?>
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
                                            <?= htmlspecialchars(t('ticket_detail.photo_missing_demo'), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php endif; ?>
                                    <div class="photo-meta">
                                        <strong><?= htmlspecialchars((string) $photo['original_name']) ?></strong>
                                        <span class="text-muted text-xs">(<?= htmlspecialchars((string) $photo['mime_type']) ?>, <?= number_format((int) $photo['size_bytes'] / 1024, 1) ?> KB)</span>
                                        <span class="text-muted text-xs"><?= htmlspecialchars(trim((string) ($photo['uploaded_by_name'] ?? '')) ?: t('ticket_detail.uploaded_by_fallback'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted text-sm mb-md"><?= htmlspecialchars(t('ticket_detail.no_photos'), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if ($canUpdateStatus): ?>
                        <?php if ($remainingPhotoSlots > 0): ?>
                            <form action="/tickets/<?= $ticketId ?>/photos" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <div class="upload-dropzone">
                                    <i class="fa-solid fa-cloud-arrow-up upload-icon"></i>
                                    <label for="ticket-photos" class="font-semibold text-sm">
                                        <?= htmlspecialchars(t('ticket_detail.photo_upload_label', ['count' => $remainingPhotoSlots]), ENT_QUOTES, 'UTF-8') ?>
                                    </label>
                                    <input type="file" id="ticket-photos" name="photos[]" multiple accept="image/jpeg,image/png" class="mt-sm">
                                    <p class="text-muted text-xs"><?= htmlspecialchars(t('ticket_detail.photo_upload_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <button type="submit" class="btn-primary mt-md">
                                    <i class="fa-solid fa-upload" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.photo_upload_submit'), ENT_QUOTES, 'UTF-8') ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <p class="text-muted text-sm"><?= htmlspecialchars(t('ticket_detail.photo_limit'), ENT_QUOTES, 'UTF-8') ?></p>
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
                    data-i18n="<?= jsTranslations([
                        'saved' => 'ticket_diagnosis.saved',
                        'similar' => 'ticket_diagnosis.similar',
                        'noSimilar' => 'ticket_diagnosis.no_similar',
                        'analysingStatus' => 'ticket_diagnosis.analysing_status',
                        'analysingLabel' => 'ticket_diagnosis.analysing_label',
                        'savedStatus' => 'ticket_diagnosis.saved_status',
                        'failed' => 'ticket_diagnosis.failed',
                        'defaultLabel' => 'ticket_detail.ai_run',
                    ]) ?>"
                >
                    <div class="ai-widget-header">
                        <div class="ai-widget-brand">
                            <span class="ai-widget-icon"><i class="fa-solid fa-brain" aria-hidden="true"></i></span>
                            <div>
                                <div class="ai-widget-title">Smart Diagnosis AI</div>
                                <div class="ai-widget-subtitle"><?= htmlspecialchars(t('ticket_detail.ai_subtitle'), ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        </div>
                        <span class="ai-badge"><?= htmlspecialchars(t('ticket_detail.ai_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="ai-suggestion-box" id="ai-diagnosis-result" aria-live="polite">
                        <div class="ai-result-section">
                            <strong><?= htmlspecialchars(t('ticket_detail.ai_cause_title'), ENT_QUOTES, 'UTF-8') ?></strong>
                            <p id="ai-diagnosis-cause"><?= htmlspecialchars($diagnosisCause) ?></p>
                        </div>
                        <div class="ai-result-section">
                            <strong><?= htmlspecialchars(t('ticket_detail.ai_checks_title'), ENT_QUOTES, 'UTF-8') ?></strong>
                            <p id="ai-diagnosis-checks"><?= htmlspecialchars($diagnosisChecks) ?></p>
                        </div>
                        <div class="ai-result-section">
                            <strong><?= htmlspecialchars(t('ticket_detail.ai_parts_title'), ENT_QUOTES, 'UTF-8') ?></strong>
                            <p id="ai-diagnosis-parts"><?= htmlspecialchars($diagnosisParts) ?></p>
                        </div>
                    </div>

                    <p class="text-muted text-xs ai-diagnosis-meta" id="ai-diagnosis-meta">
                        <?php if ($latestAiSuggestion !== null): ?>
                            <?= htmlspecialchars(t('ticket_detail.ai_last_diagnosis', ['id' => $latestAiSuggestion->id, 'date' => substr($latestAiSuggestion->createdAt, 0, 16)]), ENT_QUOTES, 'UTF-8') ?>
                            <?php if ($latestAiSuggestion->similarTicketIds !== []): ?>
                                <?= htmlspecialchars(t('ticket_detail.ai_similar', ['ids' => implode(', ', array_map(static fn (int $similarId): string => '#' . $similarId, $latestAiSuggestion->similarTicketIds))]), ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <?= htmlspecialchars(t('ticket_detail.ai_no_history'), ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>
                    </p>

                    <div class="ai-diagnosis-actions">
                        <button type="button" id="ai-diagnose-button" class="btn-ai btn-full">
                            <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                            <span id="ai-diagnose-label"><?= htmlspecialchars(t('ticket_detail.ai_run'), ENT_QUOTES, 'UTF-8') ?></span>
                        </button>
                    </div>

                    <p class="form-error" id="ai-diagnosis-error" role="alert" hidden></p>
                    <p class="text-muted text-xs" id="ai-diagnosis-status" role="status" aria-live="polite"></p>

                    <div class="text-muted text-xs mt-sm">
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                        <?= htmlspecialchars(t('ticket_detail.ai_scope_note'), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="card-block">
                    <h2><i class="fa-solid fa-industry" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.machine_card_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <div class="asset-meta-list">
                        <div class="flex-between">
                            <span class="text-muted"><?= htmlspecialchars(t('ticket_detail.field_name'), ENT_QUOTES, 'UTF-8') ?></span>
                            <strong><?= htmlspecialchars($ticket->assetName) ?></strong>
                        </div>
                        <div class="flex-between">
                            <span class="text-muted"><?= htmlspecialchars(t('ticket_detail.field_serial'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="font-mono"><?= htmlspecialchars($ticket->assetSerialNumber) ?></span>
                        </div>
                        <div class="flex-between">
                            <span class="text-muted"><?= htmlspecialchars(t('ticket_detail.field_client_city'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span><?= htmlspecialchars($ticket->clientName) ?> (<?= htmlspecialchars($ticket->clientCity) ?>)</span>
                        </div>
                        <div class="flex-between">
                            <span class="text-muted"><?= htmlspecialchars(t('ticket_detail.field_category'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span><?= htmlspecialchars($ticket->categoryName) ?></span>
                        </div>
                    </div>
                    <div class="mt-md pt-md border-top">
                        <a href="/assets/<?= $ticket->assetId ?>" class="btn-secondary btn-full">
                            <i class="fa-solid fa-circle-nodes" aria-hidden="true"></i> <?= htmlspecialchars(t('ticket_detail.open_eam'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </div>
                </div>
            </aside>
        </div>

        <?php if ($canDiagnose): ?>
            <script src="/js/ticket-diagnosis.js" defer></script>
        <?php endif; ?>
