<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AssetApprovalStatus;
use App\Model\Ticket;
use App\Model\TicketPriority;
use App\Model\TicketStatus;
use App\Model\VisitConflictException;
use App\Repository\AiSuggestionRepository;
use App\Repository\AssetRepository;
use App\Repository\TicketInterestRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use App\Service\MailService;
use App\Service\PriorityChangeService;
use App\Service\TicketPhotoService;
use App\Service\VisitScheduleService;
use InvalidArgumentException;
use Throwable;

final class TicketController extends AppController
{
    private VisitScheduleService $visitScheduleService;
    private PriorityChangeService $priorityChangeService;
    private UserRepository $userRepository;
    private MailService $mailService;
    private AiSuggestionRepository $aiSuggestionRepository;
    private TicketPhotoService $photoService;

    public function __construct(
        private TicketRepository $ticketRepository,
        private AssetRepository $assetRepository,
        private TicketInterestRepository $ticketInterestRepository,
        ?VisitScheduleService $visitScheduleService = null,
        ?PriorityChangeService $priorityChangeService = null,
        ?UserRepository $userRepository = null,
        ?MailService $mailService = null,
        ?AiSuggestionRepository $aiSuggestionRepository = null,
        ?TicketPhotoService $photoService = null,
    ) {
        $this->visitScheduleService = $visitScheduleService ?? new VisitScheduleService();
        $this->priorityChangeService = $priorityChangeService ?? new PriorityChangeService();
        $this->userRepository = $userRepository ?? new UserRepository();
        $this->accessUserRepository = $this->userRepository;
        $this->mailService = $mailService ?? new MailService();
        $this->aiSuggestionRepository = $aiSuggestionRepository ?? new AiSuggestionRepository();
        $this->photoService = $photoService ?? new TicketPhotoService();
    }

    // Trasa zwykła: /tickets
    public function index(): void
    {
        $this->requireLogin();
        $reporterClientId = $this->reporterClientIdOrFail();
        $technicianId = $this->technicianIdOrFail();

        $status = isset($_GET['status']) && is_string($_GET['status']) ? strtoupper($_GET['status']) : null;
        $priority = isset($_GET['priority']) && is_string($_GET['priority']) ? strtoupper($_GET['priority']) : null;
        $filter = isset($_GET['filter']) && is_string($_GET['filter']) ? strtolower($_GET['filter']) : null;
        $search = isset($_GET['q']) && is_string($_GET['q']) ? $_GET['q'] : null;

        $this->render('tickets', [
            'pageTitle' => t('page_title.tickets'),
            'tickets' => $this->ticketRepository->findAll($status, $priority, $search, $filter, $reporterClientId, $technicianId),
            'stats' => $this->ticketRepository->getStats($reporterClientId, $technicianId),
            'activeStatus' => $status,
            'activeFilter' => $filter,
            'searchQuery' => $search ?? '',
        ]);
    }

    // Trasa z parametrem: /tickets/{id}
    public function show(int $id): void
    {
        $this->requireLogin();
        $reporterClientId = $this->reporterClientIdOrFail();
        $technicianId = $this->technicianIdOrFail();

        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_ticket_id')]);
            return;
        }

        $ticket = $this->ticketRepository->findById($id);

        if ($ticket === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.ticket_not_found')]);
            return;
        }

        if ($reporterClientId !== null && $ticket->clientId !== $reporterClientId) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => t('page_title.forbidden')]);
            return;
        }

        if ($technicianId !== null && !$ticket->isVisibleToTechnician($technicianId)) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => t('page_title.forbidden')]);
            return;
        }

        $this->render('ticket', $this->buildTicketViewContext($id));
    }

    // Trasa zwykła: /tickets/add
    public function add(): void
    {
        $this->requireLogin();
        $reporterClientId = $this->reporterClientIdOrFail();

        $this->renderAddTicket([], [], $reporterClientId);
    }

    public function store(): void
    {
        $this->requireLogin();
        $reporterClientId = $this->reporterClientIdOrFail();

        $old = $this->readFormFields(['asset_id', 'priority', 'title', 'description']);
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail($csrfToken, function () use ($old, $reporterClientId): void {
            $this->renderAddTicket(['form' => t('auth.csrf_error')], $old, $reporterClientId);
        })) {

            return;
        }

        $errors = [];

        $assetId = ctype_digit($old['asset_id']) ? (int) $old['asset_id'] : 0;
        $asset = $assetId > 0 ? $this->assetRepository->findById($assetId) : null;
        if (
            $asset === null
            || $asset->approvalStatus !== AssetApprovalStatus::APPROVED
            || ($reporterClientId !== null && $asset->clientId !== $reporterClientId)
        ) {
            $errors['asset_id'] = $reporterClientId !== null
                ? t('validation.ticket.asset_own_company')
                : t('validation.ticket.asset_any');
        }

        $priority = TicketPriority::tryFrom(strtoupper($old['priority']));
        if ($priority === null) {
            $errors['priority'] = t('validation.ticket.priority_level');
        }

        $title = trim($old['title']);
        $titleLength = preg_match_all('/./u', $title);
        if ($titleLength === false || $titleLength === 0 || $titleLength > 120) {
            $errors['title'] = t('validation.ticket.title');
        }

        $description = trim($old['description']);
        if ($description === '') {
            $errors['description'] = t('validation.ticket.description');
        }

        $validatedPhotos = [];
        try {
            $validatedPhotos = $this->photoService->validateUploads($_FILES['photos'] ?? []);
        } catch (InvalidArgumentException $exception) {
            $errors['photos'] = $exception->getMessage();
        }

        if ($errors !== [] || $priority === null) {
            http_response_code(422);
            $this->renderAddTicket($errors, $old, $reporterClientId);

            return;
        }

        $reportedBy = $_SESSION['user_id'] ?? null;
        if (!is_int($reportedBy)) {
            $this->redirect('/login');
        }

        $ticketId = $this->ticketRepository->create(
            $assetId,
            $reportedBy,
            null,
            $title,
            $description,
            $priority,
        );

        $storedPhotos = [];
        try {
            $storedPhotos = $this->photoService->store($ticketId, $validatedPhotos);
            $this->ticketRepository->addPhotos($ticketId, $reportedBy, $storedPhotos);
        } catch (Throwable $exception) {
            $this->photoService->deleteStored($storedPhotos);
            error_log(sprintf(
                'Nie udało się zapisać zdjęć zgłoszenia #%d: %s',
                $ticketId,
                $exception->getMessage(),
            ));
            $this->redirect('/tickets/' . $ticketId . '?photos_failed=1');
        }

        $this->redirect('/tickets/' . $ticketId);
    }

    public function uploadPhotos(int $id): void
    {
        $this->requireLogin();

        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_ticket_id')]);
            return;
        }

        $ticket = $this->ticketRepository->findById($id);
        if ($ticket === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.ticket_not_found')]);
            return;
        }

        $role = $_SESSION['role'] ?? '';
        $userId = $_SESSION['user_id'] ?? null;
        $isAdmin = $role === 'ADMIN';
        $isAssignedTechnician = $role === 'TECHNICIAN'
            && is_int($userId)
            && $ticket->assignedTo === $userId;

        if (!$isAdmin && !$isAssignedTechnician) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => t('page_title.forbidden')]);
            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!$this->validateCsrfOrFail(
            is_string($csrfToken) ? $csrfToken : '',
            function () use ($id): void {
                $this->render('ticket', $this->buildTicketViewContext(
                    $id,
                    photoError: t('auth.csrf_error'),
                ));
            },
        )) {
            return;
        }

        try {
            $existingCount = $this->ticketRepository->countPhotosByTicketId($id);
            $validatedPhotos = $this->photoService->validateUploads($_FILES['photos'] ?? [], $existingCount);
            if ($validatedPhotos === []) {
                throw new InvalidArgumentException(t('validation.ticket.photo.missing'));
            }

            $storedPhotos = $this->photoService->store($id, $validatedPhotos);
            $this->ticketRepository->addPhotos($id, is_int($userId) ? $userId : null, $storedPhotos);
        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            $this->render('ticket', $this->buildTicketViewContext($id, photoError: $exception->getMessage()));
            return;
        } catch (Throwable $exception) {
            if (isset($storedPhotos)) {
                $this->photoService->deleteStored($storedPhotos);
            }
            error_log(sprintf(
                'Nie udało się dodać zdjęć do zgłoszenia #%d: %s',
                $id,
                $exception->getMessage(),
            ));
            http_response_code(500);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                photoError: t('validation.ticket.photo.save_failed'),
            ));
            return;
        }

        $this->redirect('/tickets/' . $id);
    }

    public function showPhoto(int $id, int $photoId): void
    {
        $this->requireLogin();
        $reporterClientId = $this->reporterClientIdOrFail();
        $technicianId = $this->technicianIdOrFail();

        if ($id <= 0 || $photoId <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_photo_id')]);
            return;
        }

        $ticket = $this->ticketRepository->findById($id);
        if ($ticket === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.ticket_not_found')]);
            return;
        }

        if ($reporterClientId !== null && $ticket->clientId !== $reporterClientId) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => t('page_title.forbidden')]);
            return;
        }

        if ($technicianId !== null && !$ticket->isVisibleToTechnician($technicianId)) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => t('page_title.forbidden')]);
            return;
        }

        $photo = $this->ticketRepository->findPhotoByTicketId($id, $photoId);
        if ($photo === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.photo_not_found')]);
            return;
        }

        $filePath = $this->photoService->resolvePhotoPath((string) $photo['file_path']);
        if ($filePath === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.photo_file_not_found')]);
            return;
        }

        $mimeType = (string) $photo['mime_type'];
        if (!isset(TicketPhotoService::ALLOWED_MIME_TYPES[$mimeType])) {
            $mimeType = 'application/octet-stream';
        }

        $extension = TicketPhotoService::ALLOWED_MIME_TYPES[(string) $photo['mime_type']] ?? 'bin';
        session_write_close();
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        http_response_code(200);
        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . (string) filesize($filePath));
        header('Content-Disposition: inline; filename="ticket-' . $id . '-photo-' . $photoId . '.' . $extension . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($filePath);
        exit;
    }

    public function updateStatus(int $id): void
    {
        $this->requireLogin();

        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_ticket_id')]);
            return;
        }

        $ticket = $this->ticketRepository->findById($id);

        if ($ticket === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.ticket_not_found')]);
            return;
        }

        // Role-based access control
        $userRole = $_SESSION['role'] ?? '';
        $isAdmin = $userRole === 'ADMIN';
        $isTechnician = $userRole === 'TECHNICIAN';
        $isAssigned = (int)($ticket->assignedTo ?? 0) === (int)$_SESSION['user_id'];

        if (!$isAdmin && (!$isTechnician || !$isAssigned)) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => t('page_title.forbidden')]);
            return;
        }

        // CSRF validation
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail($csrfToken, function () use ($id): void {
            $this->render('ticket', $this->buildTicketViewContext($id, t('auth.csrf_error')));
        })) {

            return;
        }

        $statusValue = isset($_POST['status']) && is_string($_POST['status'])
            ? strtoupper($_POST['status'])
            : '';
        $status = TicketStatus::tryFrom($statusValue);

        if ($status === null) {
            http_response_code(422);
            $this->render('ticket', $this->buildTicketViewContext($id, t('validation.ticket.status')));
            return;
        }

        // Transition to CLOSED or RESOLVED requires non-empty note
        $note = isset($_POST['notes']) && is_string($_POST['notes']) ? trim($_POST['notes']) : null;
        $isFinalStatus = in_array($status->value, ['CLOSED', 'RESOLVED'], true);
        if ($isFinalStatus && ($note === null || trim($note) === '')) {
            http_response_code(422);
            $this->render('ticket', $this->buildTicketViewContext($id, t('validation.ticket.final_status_note')));
            return;
        }

        $previousStatus = $ticket->status;

        try {
            $this->ticketRepository->updateStatus($id, $status, $_SESSION['user_id'], $note);
        } catch (VisitConflictException $exception) {
            http_response_code(422);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                statusError: $exception->getMessage(),
            ));
            return;
        }

        $mailFailed = false;
        if ($previousStatus !== $status) {
            $mailFailed = !$this->sendStatusChangedEmail($ticket, $status, $note);
        }

        $this->redirect('/tickets/' . $id . ($mailFailed ? '?mail_failed=1' : ''));
    }

    private function sendStatusChangedEmail(Ticket $ticket, TicketStatus $newStatus, ?string $note): bool
    {
        $reporter = $this->userRepository->findById($ticket->reportedBy);
        if ($reporter === null) {
            error_log(sprintf(
                'Nie udało się wysłać e-maila o zmianie statusu zgłoszenia #%d: brak zgłaszającego %d.',
                $ticket->id,
                $ticket->reportedBy,
            ));

            return false;
        }

        $changedById = $_SESSION['user_id'] ?? null;
        $changedBy = is_int($changedById) ? $this->userRepository->findById($changedById) : null;
        $changedByName = $changedBy?->fullName() ?? (string) ($_SESSION['user_name'] ?? 'System');

        try {
            $this->mailService->sendTicketStatusChangedEmail(
                $reporter->email,
                $reporter->firstName,
                $ticket->id,
                $ticket->title,
                t('ticket_status.' . strtolower($ticket->status->value)),
                t('ticket_status.' . strtolower($newStatus->value)),
                $note,
                $changedByName,
            );

            return true;
        } catch (Throwable $exception) {
            $reason = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
            error_log(sprintf(
                'Nie udało się wysłać e-maila o zmianie statusu zgłoszenia #%d na adres %s: %s',
                $ticket->id,
                $reporter->email,
                $reason,
            ));

            return false;
        }
    }

    public function updatePriority(int $id): void
    {
        $this->requireRole('ADMIN');

        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_ticket_id')]);
            return;
        }

        $ticket = $this->ticketRepository->findById($id);

        if ($ticket === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.ticket_not_found')]);
            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail(
            is_string($csrfToken) ? $csrfToken : '',
            function () use ($id): void {
                $this->render('ticket', $this->buildTicketViewContext(
                    $id,
                    priorityError: t('auth.csrf_error'),
                ));
            },
        )) {
            return;
        }

        if (!$ticket->isActive()) {
            http_response_code(400);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                priorityError: t('validation.ticket.priority_active_only'),
            ));
            return;
        }

        $fields = $this->readFormFields(['priority', 'priority_note']);
        $newPriority = TicketPriority::tryFrom(strtoupper(trim($fields['priority'])));

        if ($newPriority === null) {
            http_response_code(422);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                priorityError: t('validation.ticket.priority'),
            ));
            return;
        }

        try {
            $note = $this->priorityChangeService->validate(
                $ticket->priority,
                $newPriority,
                $fields['priority_note'],
            );
        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                priorityError: $exception->getMessage(),
            ));
            return;
        }

        $changedBy = $_SESSION['user_id'] ?? null;
        $updated = $this->ticketRepository->updatePriority(
            $id,
            $newPriority,
            is_int($changedBy) ? $changedBy : null,
            $note,
        );

        if (!$updated) {
            http_response_code(400);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                priorityError: t('validation.ticket.priority_update_failed'),
            ));
            return;
        }

        $this->redirect('/tickets/' . $id);
    }

    public function toggleInterest(int $id): void
    {
        $this->requireRole('TECHNICIAN');
        $userId = $_SESSION['user_id'] ?? null;

        if (!is_int($userId)) {
            $this->redirect('/login');
        }

        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_ticket_id')]);
            return;
        }

        $ticket = $this->ticketRepository->findById($id);

        if ($ticket === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.ticket_not_found')]);
            return;
        }

        if (!$ticket->isVisibleToTechnician($userId)) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => t('page_title.forbidden')]);
            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail(
            is_string($csrfToken) ? $csrfToken : '',
            function () use ($id): void {
                $this->render('ticket', $this->buildTicketViewContext(
                    $id,
                    null,
                    t('auth.csrf_error'),
                ));
            },
        )) {
            return;
        }

        if (!$ticket->isFreeForVolunteering()) {
            http_response_code(400);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                null,
                t('validation.ticket.interest_closed'),
            ));
            return;
        }

        if ($this->ticketInterestRepository->hasInterest($id, $userId)) {
            $this->ticketInterestRepository->remove($id, $userId);
        } else {
            $this->ticketInterestRepository->add($id, $userId);
        }

        $this->redirect('/tickets/' . $id);
    }

    public function assignTechnician(int $id): void
    {
        $this->requireRole('ADMIN');

        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_ticket_id')]);
            return;
        }

        $ticket = $this->ticketRepository->findById($id);

        if ($ticket === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.ticket_not_found')]);
            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail(
            is_string($csrfToken) ? $csrfToken : '',
            function () use ($id): void {
                $this->render('ticket', $this->buildTicketViewContext(
                    $id,
                    assignmentError: t('auth.csrf_error'),
                ));
            },
        )) {
            return;
        }

        if (!$ticket->isActive()) {
            http_response_code(400);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                assignmentError: t('validation.ticket.assign_active_only'),
            ));
            return;
        }

        $fields = $this->readFormFields([
            'assignment_action',
            'technician_id',
            'visit_start',
            'visit_duration_minutes',
        ]);
        $technicianId = null;
        $scheduledFor = null;
        $visitDurationMinutes = VisitScheduleService::DEFAULT_DURATION_MINUTES;

        if ($fields['assignment_action'] !== 'clear') {
            $rawTechnicianId = trim($fields['technician_id']);

            if ($rawTechnicianId !== '') {
                if (!ctype_digit($rawTechnicianId) || (int) $rawTechnicianId <= 0) {
                    http_response_code(422);
                    $this->render('ticket', $this->buildTicketViewContext(
                        $id,
                        assignmentError: t('validation.ticket.technician_invalid'),
                    ));
                    return;
                }

                $technicianId = (int) $rawTechnicianId;

                if (!$this->assetRepository->technicianExists($technicianId)) {
                    http_response_code(422);
                    $this->render('ticket', $this->buildTicketViewContext(
                        $id,
                        assignmentError: t('validation.ticket.technician_unavailable'),
                    ));
                    return;
                }
            }

            if ($technicianId !== null) {
                try {
                    $scheduledFor = $this->visitScheduleService->parseStart($fields['visit_start']);
                } catch (InvalidArgumentException) {
                    http_response_code(422);
                    $this->render('ticket', $this->buildTicketViewContext(
                        $id,
                        assignmentError: t('validation.visit.start'),
                    ));
                    return;
                }

                try {
                    $visitDurationMinutes = $this->visitScheduleService->parseDuration(
                        $fields['visit_duration_minutes'],
                    );
                } catch (InvalidArgumentException) {
                    http_response_code(422);
                    $this->render('ticket', $this->buildTicketViewContext(
                        $id,
                        assignmentError: t('validation.visit.duration'),
                    ));
                    return;
                }
            }
        }

        try {
            $updated = $this->ticketRepository->assignTechnician(
                $id,
                $technicianId,
                $scheduledFor,
                $visitDurationMinutes,
            );
        } catch (VisitConflictException $exception) {
            http_response_code(422);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                assignmentError: $exception->getMessage(),
            ));
            return;
        }

        if (!$updated) {
            http_response_code(400);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                assignmentError: t('validation.ticket.assign_update_failed'),
            ));
            return;
        }

        $this->redirect('/tickets/' . $id);
    }

    public function updateVisit(int $id): void
    {
        $this->requireLogin();

        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_ticket_id')]);
            return;
        }

        $ticket = $this->ticketRepository->findById($id);

        if ($ticket === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.ticket_not_found')]);
            return;
        }

        $role = $_SESSION['role'] ?? '';
        $userId = $_SESSION['user_id'] ?? null;
        $isAdmin = $role === 'ADMIN';
        $isAssignedTechnician = $role === 'TECHNICIAN'
            && is_int($userId)
            && $ticket->assignedTo === $userId;

        if (!$isAdmin && !$isAssignedTechnician) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => t('page_title.forbidden')]);
            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail(
            is_string($csrfToken) ? $csrfToken : '',
            function () use ($id): void {
                $this->render('ticket', $this->buildTicketViewContext(
                    $id,
                    visitError: t('auth.csrf_error'),
                ));
            },
        )) {
            return;
        }

        if (!$ticket->isActive()) {
            http_response_code(400);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                visitError: t('validation.visit.active_only'),
            ));
            return;
        }

        $fields = $this->readFormFields(['visit_start', 'visit_duration_minutes']);

        try {
            $scheduledFor = $this->visitScheduleService->parseStart($fields['visit_start']);
        } catch (InvalidArgumentException) {
            http_response_code(422);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                visitError: t('validation.visit.start'),
            ));
            return;
        }

        try {
            $visitDurationMinutes = $this->visitScheduleService->parseDuration(
                $fields['visit_duration_minutes'],
            );
        } catch (InvalidArgumentException) {
            http_response_code(422);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                visitError: t('validation.visit.duration'),
            ));
            return;
        }

        try {
            $updated = $this->ticketRepository->updateVisit($id, $scheduledFor, $visitDurationMinutes);
        } catch (VisitConflictException $exception) {
            http_response_code(422);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                visitError: $exception->getMessage(),
            ));
            return;
        }

        if (!$updated) {
            http_response_code(400);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                visitError: t('validation.visit.update_failed'),
            ));
            return;
        }

        $this->redirect('/tickets/' . $id);
    }

    public function arrive(int $id): void
    {
        $this->requireRole('TECHNICIAN');

        $userId = $_SESSION['user_id'] ?? null;
        if (!is_int($userId)) {
            $this->redirect('/login');
        }

        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_ticket_id')]);

            return;
        }

        $ticket = $this->ticketRepository->findById($id);
        if ($ticket === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.ticket_not_found')]);

            return;
        }

        if ($ticket->assignedTo !== $userId) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => t('page_title.forbidden')]);

            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!$this->validateCsrfOrFail(
            is_string($csrfToken) ? $csrfToken : '',
            function () use ($id): void {
                $this->render('ticket', $this->buildTicketViewContext(
                    $id,
                    arrivalError: t('auth.csrf_error'),
                ));
            },
        )) {
            return;
        }

        if (!$ticket->isActive()) {
            http_response_code(400);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                arrivalError: t('validation.ticket.arrival_active_only'),
            ));

            return;
        }

        if (!$ticket->hasClientCoordinates()) {
            http_response_code(400);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                arrivalError: t('validation.ticket.arrival_no_coordinates'),
            ));

            return;
        }

        if (!$this->userRepository->moveTechnicianToTicketClient($userId, $id)) {
            http_response_code(400);
            $this->render('ticket', $this->buildTicketViewContext(
                $id,
                arrivalError: t('validation.ticket.arrival_update_failed'),
            ));

            return;
        }

        $this->redirect('/tickets/' . $id . '?arrived=1');
    }

    private function buildTicketViewContext(
        int $id,
        ?string $statusError = null,
        ?string $interestError = null,
        ?string $assignmentError = null,
        ?string $visitError = null,
        ?string $priorityError = null,
        ?string $arrivalError = null,
        ?string $photoError = null,
    ): array {
        $ticket = $this->ticketRepository->findById($id);
        $role = $_SESSION['role'] ?? '';
        $userId = $_SESSION['user_id'] ?? null;
        $photos = array_map(
            function (array $photo) use ($id): array {
                $photo['url'] = '/tickets/' . $id . '/photos/' . (int) $photo['id'];
                $photo['available'] = $this->photoService->resolvePhotoPath((string) $photo['file_path']) !== null;

                return $photo;
            },
            $this->ticketRepository->findPhotosByTicketId($id),
        );
        $context = [
            'pageTitle' => t('page_title.ticket_detail', ['id' => $id]),
            'ticket' => $ticket,
            'history' => $this->ticketRepository->findHistoryByTicketId($id),
            'priorityHistory' => $this->ticketRepository->findPriorityHistoryByTicketId($id),
            'latestRepairNote' => $this->ticketRepository->findLatestNoteByTicketId($id),
            'photos' => $photos,
            'remainingPhotoSlots' => max(0, TicketPhotoService::MAX_FILES - count($photos)),
            'photoError' => $photoError,
            'photosFailed' => isset($_GET['photos_failed']) && $_GET['photos_failed'] === '1',
            'statusError' => $statusError,
            'statusMailFailed' => isset($_GET['mail_failed']) && $_GET['mail_failed'] === '1',
            'interestError' => $interestError,
            'assignmentError' => $assignmentError,
            'visitError' => $visitError,
            'priorityError' => $priorityError,
            'arrivalError' => $arrivalError,
            'arrived' => isset($_GET['arrived']) && $_GET['arrived'] === '1',
            'visitStartInput' => $ticket === null
                ? ''
                : $this->visitScheduleService->toInput($ticket->scheduledFor),
            'visitStartDisplay' => $ticket === null
                ? ''
                : $this->visitScheduleService->toDisplay($ticket->scheduledFor),
            'csrfToken' => $this->csrfToken(),
        ];

        $isAdmin = $role === 'ADMIN';
        $isAssignedTechnician = $role === 'TECHNICIAN'
            && is_int($userId)
            && $ticket !== null
            && $ticket->assignedTo === $userId;
        $canDiagnose = $ticket !== null && ($isAdmin || $isAssignedTechnician);

        $context['canDiagnose'] = $canDiagnose;
        $context['latestAiSuggestion'] = $canDiagnose
            ? $this->aiSuggestionRepository->findLatestByTicketId($id)
            : null;

        if ($role === 'TECHNICIAN' && $ticket !== null && is_int($userId)) {
            $context['hasOwnInterest'] = $this->ticketInterestRepository->hasInterest($id, $userId);
        }

        if ($role === 'ADMIN' && $ticket !== null) {
            $context['interestedUsers'] = $this->ticketInterestRepository->findInterestedUsers($id);
            $context['technicians'] = $this->assetRepository->findTechnicians();
        }

        return $context;
    }

    /** @param array<string, string> $errors @param array<string, string> $old */
    private function renderAddTicket(array $errors = [], array $old = [], ?int $reporterClientId = null): void
    {
        $this->render('add-ticket', [
            'pageTitle' => t('page_title.ticket_add'),
            'assets' => $this->assetRepository->findAll(
                approvalStatus: AssetApprovalStatus::APPROVED,
                clientId: $reporterClientId,
            ),
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'old' => $old,
        ]);
    }

}
