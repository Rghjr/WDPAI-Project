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

    public function hasInterest(int $ticketId, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1
             FROM ticket_interests
             WHERE ticket_id = :ticket_id AND user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([
            'ticket_id' => $ticketId,
            'user_id' => $userId,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @return array<int, array{user_id: int, full_name: string, created_at: string}>
     */
    public function findInterestedUsers(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT ti.user_id,
                    CONCAT(u.first_name, ' ', u.last_name) AS full_name,
                    ti.created_at
             FROM ticket_interests ti
             JOIN users u ON u.id = ti.user_id
             WHERE ti.ticket_id = :ticket_id
             ORDER BY ti.created_at ASC"
        );
        $stmt->execute(['ticket_id' => $ticketId]);

        return array_map(
            static fn (array $row): array => [
                'user_id' => (int) $row['user_id'],
                'full_name' => trim((string) $row['full_name']),
                'created_at' => (string) $row['created_at'],
            ],
            $stmt->fetchAll(),
        );
    }
}
