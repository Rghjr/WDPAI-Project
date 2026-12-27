<?php

declare(strict_types=1);

namespace App\Test;

use App\Controller\ApiController;
use App\Model\AccountStatus;
use App\Model\User;
use App\Repository\UserRepositoryInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UserApiTests extends TestCase
{
    private mixed $originalSession = null;
    private bool $hadSession = false;
    private mixed $originalCsrfHeader = null;
    private bool $hadCsrfHeader = false;

    protected function setUp(): void
    {
        $this->hadSession = isset($_SESSION);
        $this->originalSession = $_SESSION ?? null;
        $this->hadCsrfHeader = isset($_SERVER['HTTP_X_CSRF_TOKEN']);
        $this->originalCsrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        $_SESSION = [];
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);
        http_response_code(200);
    }

    protected function tearDown(): void
    {
        if ($this->hadSession) {
            $_SESSION = $this->originalSession;
        } else {
            unset($_SESSION);
        }

        if ($this->hadCsrfHeader) {
            $_SERVER['HTTP_X_CSRF_TOKEN'] = $this->originalCsrfHeader;
        } else {
            unset($_SERVER['HTTP_X_CSRF_TOKEN']);
        }

        http_response_code(200);
    }

    #[Test]
    public function adminReceivesUserListWithoutSecrets(): void
    {
        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('findAll')
            ->willReturn([
                $this->makeUser(1, 'Anna', 'Nowak', 'anna@example.com', 'ADMIN', AccountStatus::ACTIVE),
                $this->makeUser(2, 'Jan', 'Kowalski', 'jan@example.com', 'TECHNICIAN', AccountStatus::PENDING),
                $this->makeUser(3, 'Ewa', 'Zielinska', 'ewa@example.com', 'REPORTER', AccountStatus::REJECTED),
            ]);

        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN'];

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->users();
        });

        $this->assertSame(200, http_response_code());
        $payload = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        $expected = [
            [
                'id' => 1,
                'name' => 'Anna Nowak',
                'email' => 'anna@example.com',
                'role' => 'ADMIN',
                'isBlocked' => false,
            ],
            [
                'id' => 2,
                'name' => 'Jan Kowalski',
                'email' => 'jan@example.com',
                'role' => 'TECHNICIAN',
                'isBlocked' => true,
            ],
            [
                'id' => 3,
                'name' => 'Ewa Zielinska',
                'email' => 'ewa@example.com',
                'role' => 'REPORTER',
                'isBlocked' => true,
            ],
        ];

        $this->assertSame($expected, $payload);

        foreach ($payload as $item) {
            $this->assertSame(['id', 'name', 'email', 'role', 'isBlocked'], array_keys($item));
        }

        $this->assertStringNotContainsString('password', $output);
        $this->assertStringNotContainsString('$2y$', $output);
    }

    #[Test]
    public function guestReceivesUnauthorizedJson(): void
    {
        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('findAll');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->users();
        });

        $this->assertSame(401, http_response_code());
        $this->assertSame(['error' => 'Unauthorized'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function nonAdminRoleReceivesForbiddenJson(): void
    {
        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('findAll');

        foreach (['TECHNICIAN', 'REPORTER'] as $role) {
            $_SESSION = ['user_id' => 2, 'role' => $role];

            $output = $this->captureOutput(static function () use ($repository): void {
                (new ApiController($repository))->users();
            });

            $this->assertSame(403, http_response_code());
            $this->assertSame(['error' => 'Forbidden'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
        }
    }

    #[Test]
    public function adminBlocksUser(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('setBlocked')
            ->with(2, true)
            ->willReturn(true);
        $repository->expects($this->once())
            ->method('findById')
            ->with(2)
            ->willReturn($this->makeUser(2, 'Jan', 'Kowalski', 'jan@example.com', 'TECHNICIAN', AccountStatus::BLOCKED));

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->block(2, '{"blocked":true}');
        });

        $this->assertSame(200, http_response_code());
        $this->assertSame(
            [
                'id' => 2,
                'name' => 'Jan Kowalski',
                'email' => 'jan@example.com',
                'role' => 'TECHNICIAN',
                'isBlocked' => true,
            ],
            json_decode($output, true, flags: JSON_THROW_ON_ERROR),
        );
        $this->assertStringNotContainsString('password', $output);
    }

    #[Test]
    public function adminUnblocksUser(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('setBlocked')
            ->with(2, false)
            ->willReturn(true);
        $repository->expects($this->once())
            ->method('findById')
            ->with(2)
            ->willReturn($this->makeUser(2, 'Jan', 'Kowalski', 'jan@example.com', 'TECHNICIAN', AccountStatus::ACTIVE));

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->block(2, '{"blocked":false}');
        });

        $this->assertSame(200, http_response_code());
        $this->assertSame(
            [
                'id' => 2,
                'name' => 'Jan Kowalski',
                'email' => 'jan@example.com',
                'role' => 'TECHNICIAN',
                'isBlocked' => false,
            ],
            json_decode($output, true, flags: JSON_THROW_ON_ERROR),
        );
    }

    #[Test]
    public function adminCannotBlockOwnAccount(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('setBlocked');
        $repository->expects($this->never())->method('findById');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->block(1, '{"blocked":true}');
        });

        $this->assertSame(400, http_response_code());
        $this->assertSame(
            ['error' => 'Cannot block your own account'],
            json_decode($output, true, flags: JSON_THROW_ON_ERROR),
        );
    }

    #[Test]
    public function guestCannotBlockUser(): void
    {
        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('setBlocked');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->block(2, '{"blocked":true}');
        });

        $this->assertSame(401, http_response_code());
        $this->assertSame(['error' => 'Unauthorized'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function nonAdminCannotBlockUser(): void
    {
        $_SESSION = [
            'user_id' => 2,
            'role' => 'TECHNICIAN',
            'csrf_token' => 'test-csrf-token',
        ];
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'test-csrf-token';

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('setBlocked');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->block(3, '{"blocked":true}');
        });

        $this->assertSame(403, http_response_code());
        $this->assertSame(['error' => 'Forbidden'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function missingOrInvalidCsrfIsForbidden(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('setBlocked');

        foreach ([null, 'wrong-token'] as $header) {
            if ($header === null) {
                unset($_SERVER['HTTP_X_CSRF_TOKEN']);
            } else {
                $_SERVER['HTTP_X_CSRF_TOKEN'] = $header;
            }

            $output = $this->captureOutput(static function () use ($repository): void {
                (new ApiController($repository))->block(2, '{"blocked":true}');
            });

            $this->assertSame(403, http_response_code());
            $this->assertSame(['error' => 'Forbidden'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
        }
    }

    #[Test]
    public function invalidBodyIsRejected(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('setBlocked');

        foreach ([null, '', 'not-json', '[]', '{"blocked":"yes"}', '{"other":true}'] as $rawBody) {
            $output = $this->captureOutput(static function () use ($repository, $rawBody): void {
                (new ApiController($repository))->block(2, $rawBody);
            });

            $this->assertSame(400, http_response_code());
            $this->assertSame(['error' => 'Bad Request'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
        }
    }

    #[Test]
    public function invalidIdIsRejected(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('setBlocked');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->block(0, '{"blocked":true}');
        });

        $this->assertSame(400, http_response_code());
        $this->assertSame(['error' => 'Bad Request'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function unknownUserIsNotFound(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('setBlocked')
            ->with(99, true)
            ->willReturn(false);
        $repository->expects($this->never())->method('findById');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->block(99, '{"blocked":true}');
        });

        $this->assertSame(404, http_response_code());
        $this->assertSame(['error' => 'Not Found'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    private function authenticateAdmin(): void
    {
        $_SESSION = [
            'user_id' => 1,
            'role' => 'ADMIN',
            'csrf_token' => 'test-csrf-token',
        ];
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'test-csrf-token';
    }

    private function makeUser(
        int $id,
        string $firstName,
        string $lastName,
        string $email,
        string $role,
        AccountStatus $status,
    ): User {
        return User::fromRow([
            'id' => $id,
            'email' => $email,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'role_name' => $role,
            'is_active' => $status === AccountStatus::ACTIVE,
            'created_at' => '2026-01-01 00:00:00',
            'account_status' => $status->value,
        ]);
    }

    private function captureOutput(callable $action): string
    {
        ob_start();

        try {
            $action();
        } finally {
            $output = ob_get_clean();
        }

        return is_string($output) ? $output : '';
    }
}
