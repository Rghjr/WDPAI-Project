<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\TicketPriority;
use App\Model\TicketStatus;
use App\Repository\AssetRepository;
use App\Repository\TicketRepository;

final class TicketController extends AppController
{
    public function __construct(
        private TicketRepository $ticketRepository,
        private AssetRepository $assetRepository,
    ) {
    }

    // Trasa zwykła: /tickets
    public function index(): void
    {
        $status = isset($_GET['status']) && is_string($_GET['status']) ? strtoupper($_GET['status']) : null;
        $priority = isset($_GET['priority']) && is_string($_GET['priority']) ? strtoupper($_GET['priority']) : null;
        $filter = isset($_GET['filter']) && is_string($_GET['filter']) ? strtolower($_GET['filter']) : null;
        $search = isset($_GET['q']) && is_string($_GET['q']) ? $_GET['q'] : null;

        $this->render('tickets', [
            'pageTitle' => 'AssetFix AI – Lista Zgłoszeń Awarii',
            'tickets' => $this->ticketRepository->findAll($status, $priority, $search, $filter),
            'stats' => $this->ticketRepository->getStats(),
            'activeStatus' => $status,
            'activeFilter' => $filter,
            'searchQuery' => $search ?? '',
        ]);
    }

    // Trasa z parametrem: /tickets/{id}
    public function show(int $id): void
    {
        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => 'Nieprawidłowe ID zgłoszenia']);
            return;
        }

        $ticket = $this->ticketRepository->findById($id);

        if ($ticket === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => 'Nie znaleziono zgłoszenia']);
            return;
        }

        $this->render('ticket', [
            'pageTitle' => 'Szczegóły Awarii #' . $id,
            'ticket' => $ticket,
            'history' => $this->ticketRepository->findHistoryByTicketId($id),
            'photos' => $this->ticketRepository->findPhotosByTicketId($id),
        ]);
    }

    // Trasa zwykła: /tickets/add
    public function add(): void
    {
        $this->requireLogin();

        $this->renderAddTicket();
    }

    public function store(): void
    {
        $this->requireLogin();

        $old = $this->addFormValues();
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!is_string($csrfToken) || !$this->isCsrfTokenValid($csrfToken)) {
            http_response_code(403);
            $this->renderAddTicket(['form' => 'Nieprawidłowy token bezpieczeństwa. Odśwież formularz i spróbuj ponownie.'], $old);

            return;
        }

        $errors = [];

        $assetId = ctype_digit($old['asset_id']) ? (int) $old['asset_id'] : 0;
        if ($assetId <= 0 || $this->assetRepository->findById($assetId) === null) {
            $errors['asset_id'] = 'Wybierz poprawną maszynę z bazy.';
        }

        $priority = TicketPriority::tryFrom(strtoupper($old['priority']));
        if ($priority === null) {
            $errors['priority'] = 'Wybierz poprawny poziom pilności.';
        }

        $title = trim($old['title']);
        $titleLength = preg_match_all('/./u', $title);
        if ($titleLength === false || $titleLength === 0 || $titleLength > 120) {
            $errors['title'] = 'Tytuł zgłoszenia jest wymagany i może mieć maksymalnie 120 znaków.';
        }

        $description = trim($old['description']);
        if ($description === '') {
            $errors['description'] = 'Opis objawów jest wymagany.';
        }

        if ($errors !== [] || $priority === null) {
            http_response_code(422);
            $this->renderAddTicket($errors, $old);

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

        $this->redirect('/tickets/' . $ticketId);
    }

    public function updateStatus(int $id): void
    {
        $ticket = $this->ticketRepository->findById($id);

        if ($ticket === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => 'Nie znaleziono zgłoszenia']);
            return;
        }

        // CSRF validation
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!is_string($csrfToken) || !$this->isCsrfTokenValid($csrfToken)) {
            http_response_code(403);
            $this->render('ticket', [
                'pageTitle' => 'Szczegóły Awarii #' . $id,
                'ticket' => $ticket,
                'history' => $this->ticketRepository->findHistoryByTicketId($id),
                'photos' => $this->ticketRepository->findPhotosByTicketId($id),
                'statusError' => 'Nieprawidłowy token bezpieczeństwa.',
                'csrfToken' => $this->csrfToken(),
            ]);
            return;
        }

        // Role-based access control
        $userRole = $_SESSION['role'] ?? '';
        $isAdmin = $userRole === 'ADMIN';
        $isTechnician = $userRole === 'TECHNICIAN';
        $isAssigned = (int)($ticket->assignedTo ?? 0) === (int)$_SESSION['user_id'];

        if (!$isAdmin && (!$isTechnician || !$isAssigned)) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => 'Brak dostępu']);
            return;
        }

        $statusValue = isset($_POST['status']) && is_string($_POST['status'])
            ? strtoupper($_POST['status'])
            : '';
        $status = TicketStatus::tryFrom($statusValue);

        if ($status === null) {
            http_response_code(422);
            $this->render('ticket', [
                'pageTitle' => 'Szczegóły Awarii #' . $id,
                'ticket' => $ticket,
                'history' => $this->ticketRepository->findHistoryByTicketId($id),
                'photos' => $this->ticketRepository->findPhotosByTicketId($id),
                'statusError' => 'Wybierz poprawny status zgłoszenia.',
                'csrfToken' => $this->csrfToken(),
            ]);
            return;
        }

        // Transition to CLOSED or RESOLVED requires non-empty note
        $note = isset($_POST['notes']) && is_string($_POST['notes']) ? trim($_POST['notes']) : null;
        $isFinalStatus = in_array($status->value, ['CLOSED', 'RESOLVED'], true);
        if ($isFinalStatus && ($note === null || trim($note) === '')) {
            http_response_code(422);
            $this->render('ticket', [
                'pageTitle' => 'Szczegóły Awarii #' . $id,
                'ticket' => $ticket,
                'history' => $this->ticketRepository->findHistoryByTicketId($id),
                'photos' => $this->ticketRepository->findPhotosByTicketId($id),
                'statusError' => 'Przejście na status "Zamknięte" lub "Rozwiązane" wymaga wprowadzenia notatki.',
                'csrfToken' => $this->csrfToken(),
            ]);
            return;
        }

        $this->ticketRepository->updateStatus($id, $status, $_SESSION['user_id'], $note);

        header('Location: /tickets/' . $id, true, 303);
        exit;
    }

    /** @param array<string, string> $errors @param array<string, string> $old */
    private function renderAddTicket(array $errors = [], array $old = []): void
    {
        $this->render('add-ticket', [
            'pageTitle' => 'Zgłoś Nową Awarię',
            'assets' => $this->assetRepository->findAll(),
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    /** @return array<string, string> */
    private function addFormValues(): array
    {
        $fields = ['asset_id', 'priority', 'title', 'description'];
        $values = [];
        foreach ($fields as $field) {
            $value = $_POST[$field] ?? '';
            $values[$field] = is_string($value) ? $value : '';
        }

        return $values;
    }
}
