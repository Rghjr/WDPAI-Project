<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\PasswordResetTokenRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use DateTimeImmutable;
use Throwable;

final class PasswordResetService
{
    public const TOKEN_TTL_SECONDS = 3600;

    private string $appUrl;

    public function __construct(
        private UserRepositoryInterface $userRepository,
        private PasswordResetTokenRepositoryInterface $tokenRepository,
        private MailService $mailService,
        ?string $appUrl = null,
    ) {
        $configuredUrl = $appUrl ?? self::env('APP_URL');
        $this->appUrl = rtrim($configuredUrl !== null && $configuredUrl !== '' ? $configuredUrl : 'http://localhost:8080', '/');
    }

    public function requestReset(string $email): void
    {
        $credentials = $this->userRepository->findCredentialsByEmail($email);

        if ($credentials === null || !$credentials->accountStatus->canLogin()) {
            return;
        }

        $user = $this->userRepository->findById($credentials->id);

        if ($user === null) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = new DateTimeImmutable('+' . self::TOKEN_TTL_SECONDS . ' seconds');

        $this->tokenRepository->create($credentials->id, $tokenHash, $expiresAt);

        $resetUrl = $this->appUrl . '/reset-password?' . http_build_query(['token' => $token]);

        try {
            $this->mailService->sendPasswordResetEmail($user->email, $user->firstName, $resetUrl);
        } catch (Throwable $exception) {
            $reason = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
            error_log(sprintf(
                'Nie udało się wysłać e-maila resetowania hasła na adres %s: %s',
                $user->email,
                $reason,
            ));
        }
    }

    public function isTokenValid(string $token): bool
    {
        if (!$this->hasValidFormat($token)) {
            return false;
        }

        return $this->tokenRepository->findValidByTokenHash(hash('sha256', $token)) !== null;
    }

    public function resetPassword(string $token, string $newPassword): bool
    {
        if (!$this->hasValidFormat($token)) {
            return false;
        }

        $row = $this->tokenRepository->findValidByTokenHash(hash('sha256', $token));

        if ($row === null) {
            return false;
        }

        return $this->tokenRepository->consume(
            $row['id'],
            $row['user_id'],
            password_hash($newPassword, PASSWORD_DEFAULT),
        );
    }

    private function hasValidFormat(string $token): bool
    {
        return preg_match('/^[0-9a-f]{64}$/', $token) === 1;
    }

    private static function env(string $key): ?string
    {
        foreach ([getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null] as $value) {
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
