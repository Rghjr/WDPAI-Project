<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\LoginAttemptRepositoryInterface;

final class LoginThrottle
{
    private const WINDOW_MINUTES = 15;

    private LoginAttemptRepositoryInterface $repo;

    public function __construct(LoginAttemptRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    /**
     * Returns rate-limit details when the email and IP pair is blocked.
     *
     * @return array{blocked: true, error: string, retry_after: int}|null
     */
    public function checkBlocked(string $email, string $ip): ?array
    {
        $email = strtolower(trim($email));

        if ($this->repo->isBlocked($email, $ip)) {
            return $this->blockedResult();
        }

        return null;
    }

    /**
     * Records a login attempt or returns rate-limit details when blocked.
     *
     * @return array{blocked: true, error: string, retry_after: int}|null
     */
    public function checkAndRecordAttempt(string $email, string $ip, bool $success): ?array
    {
        $email = strtolower(trim($email));

        if ($success) {
            $this->repo->clearFailedAttempts($email, $ip);
            $this->repo->recordAttempt($email, $ip, true);

            return null;
        }

        $blocked = $this->checkBlocked($email, $ip);
        if ($blocked !== null) {
            return $blocked;
        }

        $this->repo->recordAttempt($email, $ip, false);

        return null;
    }

    /**
     * @return array{blocked: true, error: string, retry_after: int}
     */
    private function blockedResult(): array
    {
        return [
            'blocked' => true,
            'error' => 'Too many failed login attempts. Please try again later.',
            'retry_after' => self::WINDOW_MINUTES * 60,
        ];
    }
}
