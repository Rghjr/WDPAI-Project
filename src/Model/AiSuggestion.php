<?php

declare(strict_types=1);

namespace App\Model;

final readonly class AiSuggestion
{
    /**
     * @param array<int, int> $similarTicketIds
     */
    public function __construct(
        public int $id,
        public int $ticketId,
        public ?int $askedBy,
        public string $cause,
        public string $checks,
        public string $parts,
        public array $similarTicketIds,
        public string $createdAt,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            ticketId: (int) $row['ticket_id'],
            askedBy: isset($row['asked_by']) ? (int) $row['asked_by'] : null,
            cause: (string) $row['cause'],
            checks: (string) $row['checks'],
            parts: (string) $row['parts'],
            similarTicketIds: self::parseTicketIds($row['similar_ticket_ids'] ?? []),
            createdAt: (string) $row['created_at'],
        );
    }

    /**
     * @return array<int, int>
     */
    private static function parseTicketIds(mixed $value): array
    {
        if (is_array($value)) {
            return array_map('intval', array_values($value));
        }

        $trimmed = trim((string) $value, "{} \t\n\r\0\x0B");
        if ($trimmed === '') {
            return [];
        }

        return array_map('intval', explode(',', $trimmed));
    }
}
