<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\AssetRepository;
use App\Repository\TicketRepository;

final class DiagnosticController extends AppController
{
    public function __construct(
        private TicketRepository $ticketRepository,
        private AssetRepository $assetRepository,
    ) {
    }

    // Trasa zwykła: /diagnostics (Centrum Predykcyjnej Analityki i Smart Diagnosis AI)
    public function index(): void
    {
        $this->requireRole('ADMIN', 'TECHNICIAN');
        $technicianId = $this->technicianIdOrFail();

        $this->render('diagnostics', [
            'pageTitle' => 'Centrum Analityki Predykcyjnej – Smart Diagnosis AI (Ollama)',
            'criticalIncident' => $this->ticketRepository->findLatestCriticalIncident(null, $technicianId),
            'aiDiagnosedTickets' => $this->ticketRepository->findAiDiagnosed(8, null, $technicianId),
            'ticketStats' => $this->ticketRepository->getStats(null, $technicianId),
            'assetStats' => $this->assetRepository->getStats(null),
        ]);
    }
}
