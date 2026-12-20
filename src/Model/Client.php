<?php

declare(strict_types=1);

namespace App\Model;

final readonly class Client
{
    public function __construct(
        public int $id,
        public string $name,
        public string $address,
        public string $city,
        public ?float $latitude,
        public ?float $longitude,
        public string $createdAt,
        public int $assetCount = 0,
        public int $activeTicketsCount = 0,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            name: (string) $row['name'],
            address: (string) $row['address'],
            city: (string) $row['city'],
            latitude: isset($row['latitude']) ? (float) $row['latitude'] : null,
            longitude: isset($row['longitude']) ? (float) $row['longitude'] : null,
            createdAt: (string) $row['created_at'],
            assetCount: (int) ($row['asset_count'] ?? 0),
            activeTicketsCount: (int) ($row['active_tickets_count'] ?? 0),
        );
    }
}
