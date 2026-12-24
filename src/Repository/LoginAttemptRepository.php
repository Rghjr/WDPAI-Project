<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use PDO;

final class LoginAttemptRepository implements LoginAttemptRepositoryInterface
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_MINUTES = 15;

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function recordAttempt(string $email, string $ip, bool $success): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO login_attempts (email, ip, attempted_at, success) VALUES (:email, :ip, NOW(), :success)'
        );
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->bindValue(':ip', $ip, PDO::PARAM_STR);
        $stmt->bindValue(':success', $success, PDO::PARAM_BOOL);
        $stmt->execute();
    }

    public function clearFailedAttempts(string $email, string $ip): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM login_attempts
             WHERE email = :email
               AND ip = :ip
               AND success = FALSE'
        );
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->bindValue(':ip', $ip, PDO::PARAM_STR);
        $stmt->execute();
    }

    public function countRecentFailedAttempts(string $email, string $ip, int $minutes): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*)::int AS count
             FROM login_attempts
             WHERE email = :email
               AND ip = :ip
               AND success = FALSE
               AND attempted_at >= NOW() - (:minutes * INTERVAL '1 minute')"
        );
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->bindValue(':ip', $ip, PDO::PARAM_STR);
        $stmt->bindValue(':minutes', $minutes, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();

        return (int) ($row['count'] ?? 0);
    }

    public function isBlocked(string $email, string $ip): bool
    {
        return $this->countRecentFailedAttempts($email, $ip, self::WINDOW_MINUTES) >= self::MAX_ATTEMPTS;
    }
}
