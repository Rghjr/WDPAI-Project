<?php

declare(strict_types=1);

namespace App\Repository;

use DateTimeImmutable;

interface PasswordResetTokenRepositoryInterface
{
    public function create(int $userId, string $tokenHash, DateTimeImmutable $expiresAt): void;

    /**
     * @return array{id: int, user_id: int}|null
     */
    public function findValidByTokenHash(string $tokenHash): ?array;

    public function consume(int $tokenId, int $userId, string $passwordHash): bool;
}
