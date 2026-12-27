<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Ticket;

interface TicketLookupInterface
{
    public function findById(int $id): ?Ticket;
}
