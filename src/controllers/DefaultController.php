<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\AssetRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepositoryInterface;

final class DefaultController extends AppController
{
    public function __construct(
        private TicketRepository $ticketRepository,
        private AssetRepository $assetRepository,
        private UserRepositoryInterface $userRepository,
    ) {
    }

    public function index(): void
    {
        $this->requireLogin();

        $userId = $_SESSION['user_id'] ?? null;
        if (!is_int($userId)) {
            $this->redirect('/login');

            return;
        }

        $currentUser = $this->userRepository->findById($userId);
        if ($currentUser === null) {
            $this->redirect('/login');

            return;
        }

        $reporterClientId = null;
        if ($this->isReporter()) {
            $reporterClientId = $currentUser->clientId;
            if ($reporterClientId === null) {
                http_response_code(403);
                $this->render('forbidden', ['pageTitle' => 'Brak przypisanej firmy']);

                return;
            }
        }

        $technicianId = $this->technicianIdOrFail();

        $this->render('home', [
            'pageTitle' => 'Pulpit Operacyjny | AssetFix AI',
            'currentUser' => $currentUser,
            'ticketStats' => $this->ticketRepository->getStats($reporterClientId, $technicianId),
            'assetStats' => $this->assetRepository->getStats($reporterClientId),
            'activeTickets' => $this->ticketRepository->findLatestActive(3, $reporterClientId, $technicianId),
            'criticalIncident' => $this->ticketRepository->findLatestCriticalIncident($reporterClientId, $technicianId),
        ]);
    }

    public function notFound(): void
    {
        $this->render('not-found', [
            'pageTitle' => t('page_title.not_found'),
        ]);
    }
}
