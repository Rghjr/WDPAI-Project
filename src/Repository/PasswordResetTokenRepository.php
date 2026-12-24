<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use DateTimeImmutable;
use PDO;
use Throwable;

final class PasswordResetTokenRepository implements PasswordResetTokenRepositoryInterface
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function create(int $userId, string $tokenHash, DateTimeImmutable $expiresAt): void
    {
        $this->pdo->beginTransaction();

        try {
            $invalidate = $this->pdo->prepare(
                'UPDATE password_reset_tokens
                 SET used_at = NOW()
                 WHERE user_id = :user_id AND used_at IS NULL'
            );
            $invalidate->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $invalidate->execute();

            $stmt = $this->pdo->prepare(
                'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
                 VALUES (:user_id, :token_hash, :expires_at)'
            );
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);
            $stmt->bindValue(':expires_at', $expiresAt->format('Y-m-d H:i:sP'), PDO::PARAM_STR);
            $stmt->execute();

            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function findValidByTokenHash(string $tokenHash): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id
             FROM password_reset_tokens
             WHERE token_hash = :token_hash
               AND used_at IS NULL
               AND expires_at > NOW()
             LIMIT 1'
        );
        $stmt->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();

        if (!is_array($row)) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'user_id' => (int) $row['user_id'],
        ];
    }

    public function consume(int $tokenId, int $userId, string $passwordHash): bool
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'UPDATE password_reset_tokens
                 SET used_at = NOW()
                 WHERE id = :id
                   AND user_id = :user_id
                   AND used_at IS NULL
                   AND expires_at > NOW()
                 RETURNING id'
            );
            $stmt->bindValue(':id', $tokenId, PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->fetchColumn() === false) {
                $this->pdo->rollBack();

                return false;
            }

            $updatePassword = $this->pdo->prepare(
                'UPDATE users SET password_hash = :password_hash WHERE id = :user_id'
            );
            $updatePassword->bindValue(':password_hash', $passwordHash, PDO::PARAM_STR);
            $updatePassword->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $updatePassword->execute();

            $invalidate = $this->pdo->prepare(
                'UPDATE password_reset_tokens
                 SET used_at = NOW()
                 WHERE user_id = :user_id AND used_at IS NULL'
            );
            $invalidate->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $invalidate->execute();

            $this->pdo->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}
