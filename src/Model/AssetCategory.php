<?php

declare(strict_types=1);

namespace App\Model;

final readonly class AssetCategory
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description,
        public int $assetCount = 0,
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
            description: isset($row['description']) ? (string) $row['description'] : null,
            assetCount: (int) ($row['asset_count'] ?? 0),
        );
    }
}
