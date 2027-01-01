<?php

declare(strict_types=1);

namespace App\Model;

final readonly class CertificateType
{
    public function __construct(
        public int $id,
        public string $name,
        public string $issuer,
        public ?string $description,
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
            issuer: (string) $row['issuer'],
            description: isset($row['description']) ? (string) $row['description'] : null,
        );
    }
}
