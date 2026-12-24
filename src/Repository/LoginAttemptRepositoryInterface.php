<?php

declare(strict_types=1);

namespace App\Repository;

interface LoginAttemptRepositoryInterface
{
    public function recordAttempt(string $email, string $ip, bool $success): void;

    public function clearFailedAttempts(string $email, string $ip): void;

    public function countRecentFailedAttempts(string $email, string $ip, int $minutes): int;

    public function isBlocked(string $email, string $ip): bool;
}
