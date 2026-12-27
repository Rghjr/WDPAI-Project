<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use App\Model\AiSuggestion;
use PDO;

final class AiSuggestionRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * @param array<int, int> $similarTicketIds
     */
    public function create(
        int $ticketId,
        ?int $askedBy,
        string $cause,
        string $checks,
        string $parts,
        array $similarTicketIds = [],
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO ai_suggestions
                (ticket_id, asked_by, cause, checks, parts, similar_ticket_ids)
             VALUES
                (:ticket_id, :asked_by, :cause, :checks, :parts, CAST(:similar_ticket_ids AS BIGINT[]))
             RETURNING id'
        );
        $stmt->execute([
            'ticket_id' => $ticketId,
            'asked_by' => $askedBy,
            'cause' => $cause,
            'checks' => $checks,
            'parts' => $parts,
            'similar_ticket_ids' => $this->formatTicketIds($similarTicketIds),
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<int, AiSuggestion>
     */
    public function findByTicketId(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, ticket_id, asked_by, cause, checks, parts, similar_ticket_ids, created_at
             FROM ai_suggestions
             WHERE ticket_id = :ticket_id
             ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute(['ticket_id' => $ticketId]);

        return array_map(AiSuggestion::fromRow(...), $stmt->fetchAll());
    }

    public function findLatestByTicketId(int $ticketId): ?AiSuggestion
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, ticket_id, asked_by, cause, checks, parts, similar_ticket_ids, created_at
             FROM ai_suggestions
             WHERE ticket_id = :ticket_id
             ORDER BY created_at DESC, id DESC
             LIMIT 1'
        );
        $stmt->execute(['ticket_id' => $ticketId]);
        $row = $stmt->fetch();

        return $row === false ? null : AiSuggestion::fromRow($row);
    }

    /**
     * @param array<int, int> $ticketIds
     */
    private function formatTicketIds(array $ticketIds): string
    {
        $normalized = array_values(array_unique(array_map('intval', $ticketIds)));

        return '{' . implode(',', $normalized) . '}';
    }
}
