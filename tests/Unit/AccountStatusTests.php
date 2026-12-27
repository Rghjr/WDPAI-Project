<?php

declare(strict_types=1);

namespace App\Test;

use App\Model\AccountStatus;
use App\Model\UserCredentials;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AccountStatusTests extends TestCase
{
    #[Test]
    public function activeAccount_CanLogin(): void
    {
        $credentials = UserCredentials::fromRow([
            'id' => 1,
            'password_hash' => '$2y$10$hash',
            'account_status' => 'ACTIVE',
            'role_name' => 'ADMIN',
        ]);

        $this->assertSame(AccountStatus::ACTIVE, $credentials->accountStatus);
        $this->assertTrue($credentials->accountStatus->canLogin());
    }

    #[Test]
    public function pendingAccount_CannotLogin(): void
    {
        $credentials = UserCredentials::fromRow([
            'id' => 2,
            'password_hash' => '$2y$10$hash',
            'account_status' => 'PENDING',
            'role_name' => 'REPORTER',
        ]);

        $this->assertSame(AccountStatus::PENDING, $credentials->accountStatus);
        $this->assertFalse($credentials->accountStatus->canLogin());
    }

    #[Test]
    public function rejectedAccount_CannotLogin(): void
    {
        $credentials = UserCredentials::fromRow([
            'id' => 3,
            'password_hash' => '$2y$10$hash',
            'account_status' => 'REJECTED',
            'role_name' => 'TECHNICIAN',
        ]);

        $this->assertSame(AccountStatus::REJECTED, $credentials->accountStatus);
        $this->assertFalse($credentials->accountStatus->canLogin());
    }

    #[Test]
    public function blockedAccount_CannotLogin(): void
    {
        $credentials = UserCredentials::fromRow([
            'id' => 5,
            'password_hash' => '$2y$10$hash',
            'account_status' => 'BLOCKED',
            'role_name' => 'ADMIN',
        ]);

        $this->assertSame(AccountStatus::BLOCKED, $credentials->accountStatus);
        $this->assertFalse($credentials->accountStatus->canLogin());
    }

    #[Test]
    public function missingOrUnknownStatus_DefaultsToPendingAndCannotLogin(): void
    {
        $credentials = UserCredentials::fromRow([
            'id' => 4,
            'password_hash' => '$2y$10$hash',
            'role_name' => 'TECHNICIAN',
        ]);

        $this->assertSame(AccountStatus::PENDING, $credentials->accountStatus);
        $this->assertFalse($credentials->accountStatus->canLogin());
    }
}
