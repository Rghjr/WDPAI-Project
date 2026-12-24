<?php

declare(strict_types=1);

namespace App\Test;

use App\Repository\LoginAttemptRepositoryInterface;
use App\Service\LoginThrottle;
use App\Service\ValidationService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class AuthTests extends TestCase
{
    private LoginThrottle $loginThrottle;
    private MockObject&LoginAttemptRepositoryInterface $loginRepoMock;

    protected function setUp(): void
    {
        $this->loginRepoMock = $this->createMock(LoginAttemptRepositoryInterface::class);
        $this->loginThrottle = new LoginThrottle($this->loginRepoMock);
    }

    // -------------------------------------------------
    // LoginThrottle tests
    // -------------------------------------------------

    #[Test]
    public function loginThrottle_FourFailedAttempts_NotBlocked_AttemptRecorded(): void
    {
        $this->loginRepoMock->method('isBlocked')
            ->with('user@example.com', '127.0.0.1')
            ->willReturn(false);

        $this->loginRepoMock->expects($this->once())
            ->method('recordAttempt')
            ->with('user@example.com', '127.0.0.1', false);

        $result = $this->loginThrottle->checkAndRecordAttempt(
            ' User@Example.com ',
            '127.0.0.1',
            false
        );

        $this->assertNull($result);
    }

    #[Test]
    public function loginThrottle_WhenBlocked_ReturnsRateLimitInfoWithoutRecording(): void
    {
        $this->loginRepoMock->method('isBlocked')
            ->with('user@example.com', '127.0.0.1')
            ->willReturn(true);

        $this->loginRepoMock->expects($this->never())
            ->method('recordAttempt');

        $result = $this->loginThrottle->checkAndRecordAttempt(
            'user@example.com',
            '127.0.0.1',
            false
        );

        $this->assertIsArray($result);
        $this->assertTrue($result['blocked']);
        $this->assertSame(900, $result['retry_after']);
    }

    #[Test]
    public function loginThrottle_Success_ClearsFailuresAndRecordsSuccess(): void
    {
        $this->loginRepoMock->expects($this->once())
            ->method('clearFailedAttempts')
            ->with('user@example.com', '127.0.0.1');

        $this->loginRepoMock->expects($this->once())
            ->method('recordAttempt')
            ->with('user@example.com', '127.0.0.1', true);

        $result = $this->loginThrottle->checkAndRecordAttempt(
            ' User@Example.com ',
            '127.0.0.1',
            true
        );

        $this->assertNull($result);
    }

    #[Test]
    public function loginThrottle_CheckBlocked_ReturnsRateLimitInfo(): void
    {
        $this->loginRepoMock->method('isBlocked')
            ->with('user@example.com', '127.0.0.1')
            ->willReturn(true);

        $result = $this->loginThrottle->checkBlocked(' User@Example.com ', '127.0.0.1');

        $this->assertIsArray($result);
        $this->assertTrue($result['blocked']);
        $this->assertSame(900, $result['retry_after']);
    }

    // -------------------------------------------------
    // ValidationService tests
    // -------------------------------------------------

    #[Test]
    public function validationService_ValidatesRequiredEmailLengthMatchesInAndUnique(): void
    {
        $validator = new ValidationService();
        $validator->setUniqueChecker(static fn (mixed $email): bool => $email !== 'taken@example.com');

        $errors = $validator->validate(
            [
                'email' => 'taken@example.com',
                'password' => 'abc',
                'password_confirm' => 'xyz',
                'role' => 'GUEST',
            ],
            [
                'email' => ['required', 'email', 'unique'],
                'password' => ['required', 'minLength:8', 'maxLength:64'],
                'password_confirm' => ['matches:password'],
                'role' => ['in:ADMIN,TECHNICIAN,REPORTER'],
            ]
        );

        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('password', $errors);
        $this->assertArrayHasKey('password_confirm', $errors);
        $this->assertArrayHasKey('role', $errors);
    }

    #[Test]
    public function validationService_ReturnsEmptyArrayForValidInput(): void
    {
        $validator = new ValidationService();
        $validator->setUniqueChecker(static fn (mixed $email): bool => $email !== 'taken@example.com');

        $errors = $validator->validate(
            [
                'email' => 'new@example.com',
                'password' => 'StrongPass123!',
                'password_confirm' => 'StrongPass123!',
                'role' => 'TECHNICIAN',
            ],
            [
                'email' => ['required', 'email', 'unique'],
                'password' => ['required', 'minLength:8', 'maxLength:64'],
                'password_confirm' => ['matches:password'],
                'role' => ['in:ADMIN,TECHNICIAN,REPORTER'],
            ]
        );

        $this->assertSame([], $errors);
    }

    // -------------------------------------------------
    // Hash creation tests
    // -------------------------------------------------

    #[Test]
    public function passwordHash_IsDifferentFromPlainPassword(): void
    {
        $password = 'MojeHaslo123!';
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $this->assertNotEquals($password, $hash);
        $this->assertStringStartsWith('$2y$', $hash);
    }

    #[Test]
    public function passwordVerify_AcceptsValidHash(): void
    {
        $password = 'TestHaslo456!';
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $this->assertTrue(password_verify($password, $hash));
    }

    #[Test]
    public function passwordVerify_RejectsWrongPassword(): void
    {
        $password = 'Original123';
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $this->assertFalse(password_verify('WrongPassword', $hash));
    }
}
