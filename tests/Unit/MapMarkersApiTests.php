<?php

declare(strict_types=1);

namespace App\Test;

use App\Controller\DispatchController;
use App\Repository\AssetRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepositoryInterface;
use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MapMarkersApiTests extends TestCase
{
    private mixed $originalSession = null;
    private bool $hadSession = false;
    private mixed $originalGet = null;

    protected function setUp(): void
    {
        $this->hadSession = isset($_SESSION);
        $this->originalSession = $_SESSION ?? null;
        $this->originalGet = $_GET;
        $_SESSION = [];
        $_GET = [];
        http_response_code(200);
    }

    protected function tearDown(): void
    {
        if ($this->hadSession) {
            $_SESSION = $this->originalSession;
        } else {
            unset($_SESSION);
        }

        $_GET = is_array($this->originalGet) ? $this->originalGet : [];
        http_response_code(200);
    }

    #[Test]
    public function guestReceivesUnauthorizedJson(): void
    {
        $controller = $this->makeController(
            $this->createNeverPreparePdo(),
            $this->neverCalledUserRepository(),
            $this->createNeverPreparePdo(),
        );

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->mapMarkers();
        });

        $this->assertSame(401, http_response_code());
        $this->assertSame(['error' => 'Unauthorized'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function reporterReceivesForbiddenJson(): void
    {
        $_SESSION = ['user_id' => 3, 'role' => 'REPORTER'];

        $controller = $this->makeController(
            $this->createNeverPreparePdo(),
            $this->neverCalledUserRepository(),
            $this->createNeverPreparePdo(),
        );

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->mapMarkers();
        });

        $this->assertSame(403, http_response_code());
        $this->assertSame(['error' => 'Forbidden'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function malformedTechnicianIdIsRejected(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN'];

        foreach (['abc', '0', '-5', '1.5', ' 5'] as $rawId) {
            $_GET = ['technician' => $rawId];

            $controller = $this->makeController(
                $this->createNeverPreparePdo(),
                $this->neverCalledUserRepository(),
                $this->createNeverPreparePdo(),
            );

            $output = $this->captureOutput(static function () use ($controller): void {
                $controller->mapMarkers();
            });

            $this->assertSame(400, http_response_code());
            $this->assertSame(['error' => 'Bad Request'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
        }
    }

    #[Test]
    public function unknownTechnicianIdIsRejected(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN'];
        $_GET = ['technician' => '99'];

        $assetStmt = $this->createMock(PDOStatement::class);
        $assetStmt->expects($this->once())->method('execute')->with(['id' => 99]);
        $assetStmt->expects($this->once())->method('fetchColumn')->willReturn(false);

        $assetPdo = $this->createMock(PDO::class);
        $assetPdo->expects($this->once())->method('prepare')->willReturn($assetStmt);

        $controller = $this->makeController(
            $assetPdo,
            $this->neverCalledUserRepository(),
            $this->createNeverPreparePdo(),
        );

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->mapMarkers();
        });

        $this->assertSame(400, http_response_code());
        $this->assertSame(['error' => 'Bad Request'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function emptyTechnicianReturnsAllMarkers(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN'];

        $ticketStmt = $this->createMock(PDOStatement::class);
        $ticketStmt->expects($this->once())->method('execute')->with([]);
        $ticketStmt->expects($this->once())->method('fetchAll')->willReturn([]);

        $ticketPdo = $this->createMock(PDO::class);
        $ticketPdo->expects($this->once())->method('prepare')->willReturn($ticketStmt);

        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects($this->once())->method('findTechnicianLocations')->with(null)->willReturn([]);

        $controller = $this->makeController($this->createNeverPreparePdo(), $users, $ticketPdo);

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->mapMarkers();
        });

        $this->assertSame(200, http_response_code());
        $this->assertSame(
            ['tickets' => [], 'technicians' => []],
            json_decode($output, true, flags: JSON_THROW_ON_ERROR),
        );
    }

    #[Test]
    public function technicianFilterReturnsMatchingMarkers(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN'];
        $_GET = ['technician' => '5'];

        $assetStmt = $this->createMock(PDOStatement::class);
        $assetStmt->expects($this->once())->method('execute')->with(['id' => 5]);
        $assetStmt->expects($this->once())->method('fetchColumn')->willReturn(true);

        $assetPdo = $this->createMock(PDO::class);
        $assetPdo->expects($this->once())->method('prepare')->willReturn($assetStmt);

        $capturedParams = null;
        $ticketStmt = $this->createMock(PDOStatement::class);
        $ticketStmt->expects($this->once())
            ->method('execute')
            ->with($this->callback(static function (array $params) use (&$capturedParams): bool {
                $capturedParams = $params;

                return true;
            }));
        $ticketStmt->expects($this->once())->method('fetchAll')->willReturn([
            [
                'id' => 3,
                'title' => 'Awaria prasy',
                'priority' => 'HIGH',
                'status' => 'IN_PROGRESS',
                'client_name' => 'ACME',
                'client_city' => 'Kraków',
                'client_latitude' => 50.0614,
                'client_longitude' => 19.9366,
                'assigned_to' => 5,
                'technician_name' => 'Jan Kowalski',
            ],
        ]);

        $ticketPdo = $this->createMock(PDO::class);
        $ticketPdo->expects($this->once())->method('prepare')->willReturn($ticketStmt);

        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects($this->once())
            ->method('findTechnicianLocations')
            ->with(5)
            ->willReturn([
                [
                    'id' => 5,
                    'name' => 'Jan Kowalski',
                    'employee_code' => 'T-005',
                    'base_location' => 'Kraków',
                    'last_latitude' => 50.1,
                    'last_longitude' => 19.9,
                    'last_seen_at' => '2026-12-28 10:00:00',
                ],
            ]);

        $controller = $this->makeController($assetPdo, $users, $ticketPdo);

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->mapMarkers();
        });

        $this->assertSame(200, http_response_code());
        $payload = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['assigned_technician_id' => 5], $capturedParams);
        $this->assertSame([
            [
                'id' => 3,
                'title' => 'Awaria prasy',
                'priority' => 'HIGH',
                'priorityLabel' => 'WYSOKI',
                'status' => 'IN_PROGRESS',
                'statusLabel' => 'W trakcie',
                'clientName' => 'ACME',
                'clientCity' => 'Kraków',
                'latitude' => 50.0614,
                'longitude' => 19.9366,
                'technicianName' => 'Jan Kowalski',
                'url' => '/tickets/3',
            ],
        ], $payload['tickets']);
        $this->assertSame([
            [
                'id' => 5,
                'name' => 'Jan Kowalski',
                'employeeCode' => 'T-005',
                'baseLocation' => 'Kraków',
                'latitude' => 50.1,
                'longitude' => 19.9,
                'lastSeenAt' => '2026-12-28 10:00:00',
            ],
        ], $payload['technicians']);
    }

    private function makeController(
        PDO $assetPdo,
        UserRepositoryInterface $userRepository,
        PDO $ticketPdo,
    ): DispatchController {
        return new DispatchController(
            new AssetRepository($assetPdo),
            $userRepository,
            new TicketRepository($ticketPdo),
        );
    }

    private function createNeverPreparePdo(): PDO
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects($this->never())->method('prepare');

        return $pdo;
    }

    private function neverCalledUserRepository(): UserRepositoryInterface
    {
        $repository = $this->createMock(UserRepositoryInterface::class);
        $repository->expects($this->never())->method('findTechnicianLocations');

        return $repository;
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
