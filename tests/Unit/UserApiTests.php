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

    #[Test]
    public function adminChangesUserStatusToEveryState(): void
    {
        $this->authenticateAdmin();

        $cases = [
            [AccountStatus::ACTIVE, null, []],
            [AccountStatus::PENDING, null, []],
            [AccountStatus::REJECTED, 'Nieprawidłowe dane', ['reason' => 'Nieprawidłowe dane']],
            [AccountStatus::BLOCKED, null, []],
        ];

        foreach ($cases as [$status, $reason, $extra]) {
            $repository = $this->createMock(UserRepositoryInterface::class);
            $repository->expects($this->once())
                ->method('setAccountStatus')
                ->with(2, $status, $reason)
                ->willReturn(true);
            $repository->expects($this->once())
                ->method('findById')
                ->with(2)
                ->willReturn($this->makeUser(
                    2,
                    'Jan',
                    'Kowalski',
                    'jan@example.com',
                    'TECHNICIAN',
                    $status,
                ));

            $rawBody = json_encode(['status' => $status->value] + $extra, JSON_THROW_ON_ERROR);
            $output = $this->captureOutput(static function () use ($repository, $rawBody): void {
                (new ApiController($repository))->status(2, $rawBody);
            });

            $this->assertSame(200, http_response_code());
            $this->assertSame(
                [
                    'id' => 2,
                    'name' => 'Jan Kowalski',
                    'email' => 'jan@example.com',
                    'role' => 'TECHNICIAN',
                    'isBlocked' => $status !== AccountStatus::ACTIVE,
                ],
                json_decode($output, true, flags: JSON_THROW_ON_ERROR),
            );
        }
    }

    #[Test]
    public function rejectedStatusRequiresNonEmptyReasonUpTo500Characters(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('setAccountStatus');

        $invalidBodies = [
            '{"status":"REJECTED"}',
            '{"status":"REJECTED","reason":""}',
            '{"status":"REJECTED","reason":"   "}',
            '{"status":"REJECTED","reason":123}',
            '{"status":"REJECTED","reason":null}',
            json_encode(['status' => 'REJECTED', 'reason' => str_repeat('a', 501)], JSON_THROW_ON_ERROR),
        ];

        foreach ($invalidBodies as $rawBody) {
            $output = $this->captureOutput(static function () use ($repository, $rawBody): void {
                (new ApiController($repository))->status(2, $rawBody);
            });

            $this->assertSame(400, http_response_code());
            $this->assertSame(['error' => 'Bad Request'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
        }

        $accepted = [
            [str_repeat('a', 500), str_repeat('a', 500)],
            ['  Awaria maszyny  ', 'Awaria maszyny'],
        ];

        foreach ($accepted as [$rawReason, $storedReason]) {
            $repository = $this->createMock(UserRepositoryInterface::class);
            $repository->expects($this->once())
                ->method('setAccountStatus')
                ->with(2, AccountStatus::REJECTED, $storedReason)
                ->willReturn(true);
            $repository->expects($this->once())
                ->method('findById')
                ->with(2)
                ->willReturn($this->makeUser(
                    2,
                    'Jan',
                    'Kowalski',
                    'jan@example.com',
                    'TECHNICIAN',
                    AccountStatus::REJECTED,
                ));

            $rawBody = json_encode(['status' => 'REJECTED', 'reason' => $rawReason], JSON_THROW_ON_ERROR);
            $this->captureOutput(static function () use ($repository, $rawBody): void {
                (new ApiController($repository))->status(2, $rawBody);
            });

            $this->assertSame(200, http_response_code());
        }
    }

    #[Test]
    public function invalidStatusBodyIsRejected(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('setAccountStatus');

        $invalidBodies = [
            null,
            '',
            'not-json',
            '[]',
            '{"status":"UNKNOWN"}',
            '{"status":1}',
            '{"status":null}',
            '{"other":"ACTIVE"}',
        ];

        foreach ($invalidBodies as $rawBody) {
            $output = $this->captureOutput(static function () use ($repository, $rawBody): void {
                (new ApiController($repository))->status(2, $rawBody);
            });

            $this->assertSame(400, http_response_code());
            $this->assertSame(['error' => 'Bad Request'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
        }
    }

    #[Test]
    public function adminCannotLowerOwnAccountStatus(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('setAccountStatus');
        $repository->expects($this->never())->method('findById');

        $bodies = [
            '{"status":"PENDING"}',
            '{"status":"BLOCKED"}',
            '{"status":"REJECTED","reason":"Nieprawidłowe dane"}',
        ];

        foreach ($bodies as $rawBody) {
            $output = $this->captureOutput(static function () use ($repository, $rawBody): void {
                (new ApiController($repository))->status(1, $rawBody);
            });

            $this->assertSame(400, http_response_code());
            $this->assertSame(
                ['error' => 'Cannot change your own account status'],
                json_decode($output, true, flags: JSON_THROW_ON_ERROR),
            );
        }
    }

    #[Test]
    public function adminCanSetOwnStatusToActiveIdempotently(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('setAccountStatus')
            ->with(1, AccountStatus::ACTIVE, null)
            ->willReturn(true);
        $repository->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($this->makeUser(1, 'Anna', 'Nowak', 'anna@example.com', 'ADMIN', AccountStatus::ACTIVE));

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->status(1, '{"status":"ACTIVE"}');
        });

        $this->assertSame(200, http_response_code());
        $this->assertSame(
            [
                'id' => 1,
                'name' => 'Anna Nowak',
                'email' => 'anna@example.com',
                'role' => 'ADMIN',
                'isBlocked' => false,
            ],
            json_decode($output, true, flags: JSON_THROW_ON_ERROR),
        );
    }

    #[Test]
    public function guestCannotChangeStatus(): void
    {
        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('setAccountStatus');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->status(2, '{"status":"PENDING"}');
        });

        $this->assertSame(401, http_response_code());
        $this->assertSame(['error' => 'Unauthorized'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function nonAdminCannotChangeStatus(): void
    {
        $_SESSION = [
            'user_id' => 2,
            'role' => 'TECHNICIAN',
            'csrf_token' => 'test-csrf-token',
        ];
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'test-csrf-token';

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('setAccountStatus');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->status(3, '{"status":"BLOCKED"}');
        });

        $this->assertSame(403, http_response_code());
        $this->assertSame(['error' => 'Forbidden'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function missingOrInvalidCsrfIsForbiddenForStatus(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('setAccountStatus');

        foreach ([null, 'wrong-token'] as $header) {
            if ($header === null) {
                unset($_SERVER['HTTP_X_CSRF_TOKEN']);
            } else {
                $_SERVER['HTTP_X_CSRF_TOKEN'] = $header;
            }

            $output = $this->captureOutput(static function () use ($repository): void {
                (new ApiController($repository))->status(2, '{"status":"PENDING"}');
            });

            $this->assertSame(403, http_response_code());
            $this->assertSame(['error' => 'Forbidden'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
        }
    }

    #[Test]
    public function invalidIdIsRejectedForStatus(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('setAccountStatus');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->status(0, '{"status":"PENDING"}');
        });

        $this->assertSame(400, http_response_code());
        $this->assertSame(['error' => 'Bad Request'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function unknownUserIsNotFoundForStatus(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('setAccountStatus')
            ->with(99, AccountStatus::PENDING, null)
            ->willReturn(false);
        $repository->expects($this->never())->method('findById');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->status(99, '{"status":"PENDING"}');
        });

        $this->assertSame(404, http_response_code());
        $this->assertSame(['error' => 'Not Found'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function adminDeletesUserWithoutTicketsIncludingBlocked(): void
    {
        $this->authenticateAdmin();

        foreach ([AccountStatus::ACTIVE, AccountStatus::BLOCKED] as $status) {
            $repository = $this->createMock(UserRepositoryInterface::class);
            $repository->expects($this->once())
                ->method('findById')
                ->with(2)
                ->willReturn($this->makeUser(2, 'Jan', 'Kowalski', 'jan@example.com', 'TECHNICIAN', $status));
            $repository->expects($this->once())
                ->method('countReportedTickets')
                ->with(2)
                ->willReturn(0);
            $repository->expects($this->once())
                ->method('delete')
                ->with(2, null)
                ->willReturn(true);

            $output = $this->captureOutput(static function () use ($repository): void {
                (new ApiController($repository))->delete(2);
            });

            $this->assertSame(204, http_response_code());
            $this->assertSame('', $output);
        }
    }

    #[Test]
    public function adminReassignsTicketsBeforeDeletingUser(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->exactly(2))
            ->method('findById')
            ->willReturnCallback(fn (int $id): User => $this->makeUser(
                $id,
                'Jan',
                'Kowalski',
                $id === 2 ? 'jan@example.com' : 'anna@example.com',
                $id === 2 ? 'REPORTER' : 'ADMIN',
                AccountStatus::BLOCKED,
            ));
        $repository->expects($this->once())
            ->method('countReportedTickets')
            ->with(2)
            ->willReturn(3);
        $repository->expects($this->once())
            ->method('delete')
            ->with(2, 5)
            ->willReturn(true);

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->delete(2, '{"reassignToUserId":5}');
        });

        $this->assertSame(204, http_response_code());
        $this->assertSame('', $output);
    }

    #[Test]
    public function deletingUserWithTicketsRequiresTargetAccount(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->any())
            ->method('findById')
            ->with(2)
            ->willReturn($this->makeUser(2, 'Jan', 'Kowalski', 'jan@example.com', 'REPORTER', AccountStatus::ACTIVE));
        $repository->expects($this->any())
            ->method('countReportedTickets')
            ->with(2)
            ->willReturn(2);
        $repository->expects($this->never())->method('delete');

        foreach ([null, '', 'not-json', '[]', '{}', '{"reassignToUserId":null}'] as $rawBody) {
            $output = $this->captureOutput(static function () use ($repository, $rawBody): void {
                (new ApiController($repository))->delete(2, $rawBody);
            });

            $this->assertSame(409, http_response_code());
            $this->assertSame(
                ['error' => 'Tickets must be reassigned before deleting the user'],
                json_decode($output, true, flags: JSON_THROW_ON_ERROR),
            );
        }
    }

    #[Test]
    public function invalidReassignTargetIsRejected(): void
    {
        $this->authenticateAdmin();

        $invalidTargets = ['"5"', '0', '-1', '2', '1.5', 'true', '[]'];

        foreach ($invalidTargets as $target) {
            $repository = $this->createMock(UserRepositoryInterface::class);
            $repository->expects($this->once())
                ->method('findById')
                ->with(2)
                ->willReturn($this->makeUser(2, 'Jan', 'Kowalski', 'jan@example.com', 'REPORTER', AccountStatus::ACTIVE));
            $repository->expects($this->once())
                ->method('countReportedTickets')
                ->with(2)
                ->willReturn(1);
            $repository->expects($this->never())->method('delete');

            $rawBody = '{"reassignToUserId":' . $target . '}';
            $output = $this->captureOutput(static function () use ($repository, $rawBody): void {
                (new ApiController($repository))->delete(2, $rawBody);
            });

            $this->assertSame(400, http_response_code());
            $this->assertSame(['error' => 'Bad Request'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
        }

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->exactly(2))
            ->method('findById')
            ->willReturnCallback(fn (int $id): ?User => $id === 2
                ? $this->makeUser(2, 'Jan', 'Kowalski', 'jan@example.com', 'REPORTER', AccountStatus::ACTIVE)
                : null);
        $repository->expects($this->once())
            ->method('countReportedTickets')
            ->with(2)
            ->willReturn(1);
        $repository->expects($this->never())->method('delete');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->delete(2, '{"reassignToUserId":99}');
        });

        $this->assertSame(400, http_response_code());
        $this->assertSame(['error' => 'Bad Request'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function adminCannotDeleteOwnAccount(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('findById');
        $repository->expects($this->never())->method('countReportedTickets');
        $repository->expects($this->never())->method('delete');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->delete(1, '{"reassignToUserId":5}');
        });

        $this->assertSame(400, http_response_code());
        $this->assertSame(
            ['error' => 'Cannot delete your own account'],
            json_decode($output, true, flags: JSON_THROW_ON_ERROR),
        );
    }

    #[Test]
    public function invalidIdIsRejectedForDelete(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('delete');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->delete(0);
        });

        $this->assertSame(400, http_response_code());
        $this->assertSame(['error' => 'Bad Request'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function unknownUserIsNotFoundForDelete(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('findById')
            ->with(99)
            ->willReturn(null);
        $repository->expects($this->never())->method('delete');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->delete(99);
        });

        $this->assertSame(404, http_response_code());
        $this->assertSame(['error' => 'Not Found'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function failedDeleteReturnsNotFound(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('findById')
            ->with(2)
            ->willReturn($this->makeUser(2, 'Jan', 'Kowalski', 'jan@example.com', 'TECHNICIAN', AccountStatus::ACTIVE));
        $repository->expects($this->once())
            ->method('countReportedTickets')
            ->with(2)
            ->willReturn(0);
        $repository->expects($this->once())
            ->method('delete')
            ->with(2, null)
            ->willReturn(false);

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->delete(2);
        });

        $this->assertSame(404, http_response_code());
        $this->assertSame(['error' => 'Not Found'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function guestAndNonAdminCannotDeleteUser(): void
    {
        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('delete');

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->delete(2);
        });
        $this->assertSame(401, http_response_code());
        $this->assertSame(['error' => 'Unauthorized'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));

        $_SESSION = [
            'user_id' => 2,
            'role' => 'TECHNICIAN',
            'csrf_token' => 'test-csrf-token',
        ];
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'test-csrf-token';

        $output = $this->captureOutput(static function () use ($repository): void {
            (new ApiController($repository))->delete(3);
        });
        $this->assertSame(403, http_response_code());
        $this->assertSame(['error' => 'Forbidden'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function missingOrInvalidCsrfIsForbiddenForDelete(): void
    {
        $this->authenticateAdmin();

        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('delete');

        foreach ([null, 'wrong-token'] as $header) {
            if ($header === null) {
                unset($_SERVER['HTTP_X_CSRF_TOKEN']);
            } else {
                $_SERVER['HTTP_X_CSRF_TOKEN'] = $header;
            }

            $output = $this->captureOutput(static function () use ($repository): void {
                (new ApiController($repository))->delete(2);
            });

            $this->assertSame(403, http_response_code());
            $this->assertSame(['error' => 'Forbidden'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
        }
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
