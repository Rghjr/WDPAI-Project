<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use PDO;

final class TicketInterestRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function add(int $ticketId, int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO ticket_interests (ticket_id, user_id)
             VALUES (:ticket_id, :user_id)
             ON CONFLICT (ticket_id, user_id) DO NOTHING'
        );
        $stmt->execute([
            'ticket_id' => $ticketId,
            'user_id' => $userId,
        ]);
    }

    public function remove(int $ticketId, int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM ticket_interests
             WHERE ticket_id = :ticket_id AND user_id = :user_id'
        );
        $stmt->execute([
            'ticket_id' => $ticketId,
            'user_id' => $userId,
        ]);
    }
}
