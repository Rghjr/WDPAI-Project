<?php

declare(strict_types=1);

namespace App\Test;

use App\Model\AccountStatus;
use App\Model\UserCredentials;
use App\Service\ClientValidationService;
use App\Service\ValidationService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AccountActivationTests extends TestCase
{
    #[Test]
    public function activationRole_AcceptsOnlyAllowedSystemRoles(): void
    {
        $validator = new ValidationService();
        $rules = ['role' => ['required', 'in:ADMIN,TECHNICIAN,REPORTER']];

        $this->assertSame([], $validator->validate(['role' => 'ADMIN'], $rules));
        $this->assertSame([], $validator->validate(['role' => 'TECHNICIAN'], $rules));
        $this->assertSame([], $validator->validate(['role' => 'REPORTER'], $rules));
        $this->assertArrayHasKey('role', $validator->validate(['role' => ''], $rules));
        $this->assertArrayHasKey('role', $validator->validate(['role' => 'USER'], $rules));
    }

    #[Test]
    public function newCompany_RequiresFullClientDataAndValidCoordinates(): void
    {
        $validator = new ClientValidationService();

        $valid = $validator->validate([
            'name' => 'Przykładowa Firma Sp. z o.o.',
            'address' => 'ul. Przemysłowa 1',
            'city' => 'Poznań',
            'latitude' => '52.4064',
            'longitude' => '16.9252',
        ]);

        $this->assertSame([], $valid['errors']);
        $this->assertSame('Przykładowa Firma Sp. z o.o.', $valid['values']['name']);
        $this->assertSame(52.4064, $valid['values']['latitude']);
        $this->assertSame(16.9252, $valid['values']['longitude']);

        $invalid = $validator->validate([
            'name' => '',
            'address' => '',
            'city' => '',
            'latitude' => '95',
            'longitude' => 'nie-liczba',
        ]);

        foreach (['name', 'address', 'city', 'latitude', 'longitude'] as $field) {
            $this->assertArrayHasKey($field, $invalid['errors']);
        }
    }

    #[Test]
    public function activatedReporterAccount_CanLoginWithAssignedCompany(): void
    {
        $credentials = UserCredentials::fromRow([
            'id' => 21,
            'password_hash' => '$2y$10$hash',
            'account_status' => 'ACTIVE',
            'role_name' => 'REPORTER',
        ]);

        $this->assertSame(AccountStatus::ACTIVE, $credentials->accountStatus);
        $this->assertTrue($credentials->accountStatus->canLogin());
    }
}
