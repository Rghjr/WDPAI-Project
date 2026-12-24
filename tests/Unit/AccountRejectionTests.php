<?php

declare(strict_types=1);

namespace App\Test;

use App\Model\AccountStatus;
use App\Model\User;
use App\Service\ValidationService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AccountRejectionTests extends TestCase
{
    #[Test]
    public function pendingAccount_IsMarkedAsPendingAndHasStatusBadge(): void
    {
        $user = User::fromRow([
            'id' => 11,
            'email' => 'pending@example.com',
            'first_name' => 'Anna',
            'last_name' => 'Nowak',
            'role_name' => 'REPORTER',
            'is_active' => false,
            'account_status' => 'PENDING',
            'requested_role' => 'TECHNICIAN',
            'created_at' => '2026-12-24 10:00:00+00',
        ]);

        $this->assertTrue($user->isPending());
        $this->assertSame(AccountStatus::PENDING, $user->accountStatus);
        $this->assertSame('OCZEKUJĄCE', $user->accountStatus->label());
        $this->assertSame('badge-amber', $user->accountStatus->badgeClass());
        $this->assertSame('TECHNICIAN', $user->requestedRole);
    }

    #[Test]
    public function rejectedAccount_StoresReasonAndCannotLogin(): void
    {
        $user = User::fromRow([
            'id' => 12,
            'email' => 'rejected@example.com',
            'first_name' => 'Jan',
            'last_name' => 'Kowalski',
            'role_name' => 'TECHNICIAN',
            'is_active' => false,
            'account_status' => 'REJECTED',
            'rejection_reason' => 'Nieprawidłowe dane firmy',
            'created_at' => '2026-12-24 10:00:00+00',
        ]);

        $this->assertFalse($user->isPending());
        $this->assertSame(AccountStatus::REJECTED, $user->accountStatus);
        $this->assertFalse($user->accountStatus->canLogin());
        $this->assertSame('Nieprawidłowe dane firmy', $user->rejectionReason);
    }

    #[Test]
    public function rejectionReason_RequiresNonEmptyValueWithinLengthLimit(): void
    {
        $validator = new ValidationService();
        $rules = ['reason' => ['required', 'maxLength:500']];

        $emptyErrors = $validator->validate(['reason' => '   '], $rules);
        $tooLongErrors = $validator->validate(['reason' => str_repeat('a', 501)], $rules);
        $validErrors = $validator->validate(['reason' => 'Brak potwierdzenia zatrudnienia'], $rules);

        $this->assertArrayHasKey('reason', $emptyErrors);
        $this->assertArrayHasKey('reason', $tooLongErrors);
        $this->assertSame([], $validErrors);
    }
}
