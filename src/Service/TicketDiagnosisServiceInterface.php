<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Ticket;

interface TicketDiagnosisServiceInterface
{
    /**
     * @return array{id: int, cause: string, checks: string, parts: string, similarTicketIds: array<int, int>}
     */
    public function diagnose(Ticket $ticket, ?int $askedBy): array;
}
