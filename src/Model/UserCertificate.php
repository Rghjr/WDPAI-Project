<?php

declare(strict_types=1);

namespace App\Model;

final readonly class UserCertificate
{
    public function __construct(
        public int $id,
        public int $userId,
        public int $certificateTypeId,
        public string $typeName,
        public string $issuer,
        public ?string $description,
        public string $certificateNumber,
        public ?string $issuedOn,
        public ?string $validUntil,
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
            userId: (int) $row['user_id'],
            certificateTypeId: (int) $row['certificate_type_id'],
            typeName: (string) $row['type_name'],
            issuer: (string) $row['issuer'],
            description: isset($row['description']) ? (string) $row['description'] : null,
            certificateNumber: (string) $row['certificate_number'],
            issuedOn: isset($row['issued_on']) ? (string) $row['issued_on'] : null,
            validUntil: isset($row['valid_until']) ? (string) $row['valid_until'] : null,
            createdAt: (string) $row['created_at'],
        );
    }

    public function isExpired(?string $today = null): bool
    {
        if ($this->validUntil === null || $this->validUntil === '') {
            return false;
        }

        $reference = $today ?? date('Y-m-d');

        return $this->validUntil < $reference;
    }
}
