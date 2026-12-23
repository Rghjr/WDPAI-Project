<?php

declare(strict_types=1);

namespace App\Model;

final readonly class UserCredentials
{
    public function __construct(
        public int $id,
        public string $passwordHash,
        public AccountStatus $accountStatus,
        public string $roleName,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            passwordHash: (string) $row['password_hash'],
            accountStatus: AccountStatus::tryFrom((string) ($row['account_status'] ?? '')) ?? AccountStatus::PENDING,
            roleName: (string) $row['role_name'],
        );
    }

    public function isAdmin(): bool
    {
        return $this->roleName === 'ADMIN';
    }
}
