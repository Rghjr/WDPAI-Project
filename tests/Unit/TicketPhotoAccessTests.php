<?php

declare(strict_types=1);

namespace App\Test;

use App\Controller\TicketController;
use App\Repository\AssetRepository;
use App\Repository\TicketInterestRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use App\Service\TicketPhotoService;
use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TicketPhotoAccessTests extends TestCase
{
    private mixed $originalSession = null;
    private bool $hadSession = false;
    private mixed $originalServer = null;

    protected function setUp(): void
    {
        $this->hadSession = isset($_SESSION);
        $this->originalSession = $_SESSION ?? null;
        $this->originalServer = $_SERVER;
        $_SESSION = [];
        http_response_code(200);
    }

    protected function tearDown(): void
    {
        if ($this->hadSession) {
            $_SESSION = $this->originalSession;
        } else {
            unset($_SESSION);
        }

        $_SERVER = is_array($this->originalServer) ? $this->originalServer : [];
        http_response_code(200);
    }

    #[Test]
    public function reporterFromAnotherCompanyReceivesForbidden(): void
    {
        $_SESSION = ['user_id' => 10, 'role' => 'REPORTER', 'user_name' => 'Katarzyna Kowalczyk'];
        $photoLookupCalled = false;
        $controller = $this->makeController(
            $this->ticketRow(['client_id' => 2]),
            $this->userRow(['client_id' => 1]),
            $this->photoRow(),
            $photoLookupCalled,
        );

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->showPhoto(7, 5);
        });

        $this->assertSame(403, http_response_code());
        $this->assertStringContainsString('Brak dostępu', $output);
        $this->assertFalse($photoLookupCalled);
    }

    #[Test]
    public function reporterFromTicketCompanyCanReachPhoto(): void
    {
        $_SESSION = ['user_id' => 10, 'role' => 'REPORTER', 'user_name' => 'Katarzyna Kowalczyk'];
        $photoLookupCalled = false;
        $controller = $this->makeController(
            $this->ticketRow(['client_id' => 2]),
            $this->userRow(['client_id' => 2]),
            $this->photoRow(),
            $photoLookupCalled,
        );

        $this->captureOutput(static function () use ($controller): void {
            $controller->showPhoto(7, 5);
        });

        $this->assertSame(404, http_response_code());
        $this->assertTrue($photoLookupCalled);
    }

    #[Test]
    public function technicianAssignedToAnotherTicketReceivesForbidden(): void
    {
        $_SESSION = ['user_id' => 20, 'role' => 'TECHNICIAN', 'user_name' => 'Jan Kowalski'];
        $photoLookupCalled = false;
        $controller = $this->makeController(
            $this->ticketRow(['assigned_to' => 21, 'status' => 'IN_PROGRESS']),
            null,
            $this->photoRow(),
            $photoLookupCalled,
        );

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->showPhoto(7, 5);
        });

        $this->assertSame(403, http_response_code());
        $this->assertStringContainsString('Brak dostępu', $output);
        $this->assertFalse($photoLookupCalled);
    }

    #[Test]
    public function assignedTechnicianCanReachPhoto(): void
    {
        $_SESSION = ['user_id' => 20, 'role' => 'TECHNICIAN', 'user_name' => 'Jan Kowalski'];
        $photoLookupCalled = false;
        $controller = $this->makeController(
            $this->ticketRow(['assigned_to' => 20, 'status' => 'OPEN']),
            null,
            $this->photoRow(),
            $photoLookupCalled,
        );

        $this->captureOutput(static function () use ($controller): void {
            $controller->showPhoto(7, 5);
        });

        $this->assertSame(404, http_response_code());
        $this->assertTrue($photoLookupCalled);
    }

    #[Test]
    public function technicianCanReachPhotoOnFreeActiveTicket(): void
    {
        $_SESSION = ['user_id' => 20, 'role' => 'TECHNICIAN', 'user_name' => 'Jan Kowalski'];
        $photoLookupCalled = false;
        $controller = $this->makeController(
            $this->ticketRow(['assigned_to' => null, 'status' => 'OPEN']),
            null,
            $this->photoRow(),
            $photoLookupCalled,
        );

        $this->captureOutput(static function () use ($controller): void {
            $controller->showPhoto(7, 5);
        });

        $this->assertSame(404, http_response_code());
        $this->assertTrue($photoLookupCalled);
    }

    #[Test]
    public function dispatcherCanReachPhotoRegardlessOfCompanyOrAssignment(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN', 'user_name' => 'Admin'];
        $photoLookupCalled = false;
        $controller = $this->makeController(
            $this->ticketRow(['client_id' => 2, 'assigned_to' => 21]),
            null,
            $this->photoRow(),
            $photoLookupCalled,
        );

        $this->captureOutput(static function () use ($controller): void {
            $controller->showPhoto(7, 5);
        });

        $this->assertSame(404, http_response_code());
        $this->assertTrue($photoLookupCalled);
    }

    #[Test]
    public function missingTicketReturnsNotFound(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN', 'user_name' => 'Admin'];
        $photoLookupCalled = false;
        $controller = $this->makeController(null, null, $this->photoRow(), $photoLookupCalled);

        $this->captureOutput(static function () use ($controller): void {
            $controller->showPhoto(7, 5);
        });

        $this->assertSame(404, http_response_code());
        $this->assertFalse($photoLookupCalled);
    }

    #[Test]
    public function missingPhotoRowReturnsNotFound(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN', 'user_name' => 'Admin'];
        $photoLookupCalled = false;
        $controller = $this->makeController($this->ticketRow(), null, null, $photoLookupCalled);

        $this->captureOutput(static function () use ($controller): void {
            $controller->showPhoto(7, 5);
        });

        $this->assertSame(404, http_response_code());
        $this->assertTrue($photoLookupCalled);
    }

    #[Test]
    public function missingFileReturnsNotFoundEvenWhenAuthorized(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN', 'user_name' => 'Admin'];
        $photoLookupCalled = false;
        $controller = $this->makeController(
            $this->ticketRow(),
            null,
            $this->photoRow(['file_path' => 'storage/uploads/tickets/7/does-not-exist.png']),
            $photoLookupCalled,
        );

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->showPhoto(7, 5);
        });

        $this->assertSame(404, http_response_code());
        $this->assertStringContainsString('Nie znaleziono pliku zdjęcia', $output);
        $this->assertTrue($photoLookupCalled);
    }

    #[Test]
    public function nonPositiveIdsReturnBadRequest(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN', 'user_name' => 'Admin'];

        foreach ([[0, 5], [7, 0]] as [$ticketId, $photoId]) {
            $photoLookupCalled = false;
            $controller = $this->makeController(
                $this->ticketRow(),
                null,
                $this->photoRow(),
                $photoLookupCalled,
            );

            $this->captureOutput(static function () use ($controller, $ticketId, $photoId): void {
                $controller->showPhoto($ticketId, $photoId);
            });

            $this->assertSame(400, http_response_code());
            $this->assertFalse($photoLookupCalled);
        }
    }

    #[Test]
    public function photoLookupIsScopedToTicketId(): void
    {
        $capturedSql = '';
        $capturedParams = null;
        $stmt = $this->createMock(PDOStatement::class);
        $stmt->expects($this->once())
            ->method('execute')
            ->with($this->callback(static function (array $params) use (&$capturedParams): bool {
                $capturedParams = $params;

                return true;
            }))
            ->willReturn(true);
        $stmt->expects($this->once())
            ->method('fetch')
            ->willReturn(false);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects($this->once())
            ->method('prepare')
            ->with($this->callback(static function (string $sql) use (&$capturedSql): bool {
                $capturedSql = $sql;

                return true;
            }))
            ->willReturn($stmt);

        $photo = (new TicketRepository($pdo))->findPhotoByTicketId(7, 5);

        $this->assertNull($photo);
        $this->assertStringContainsString('id = :photo_id', $capturedSql);
        $this->assertStringContainsString('ticket_id = :ticket_id', $capturedSql);
        $this->assertSame(['photo_id' => 5, 'ticket_id' => 7], $capturedParams);
    }

    private function makeController(
        ?array $ticketRow,
        ?array $userRow,
        ?array $photoRow,
        bool &$photoLookupCalled,
    ): TicketController {
        $pdo = $this->createStub(PDO::class);
        $pdo->method('prepare')->willReturnCallback(
            function (string $sql) use ($ticketRow, $userRow, $photoRow, &$photoLookupCalled): PDOStatement {
                $stmt = $this->createStub(PDOStatement::class);
                $stmt->method('execute')->willReturn(true);

                if (str_contains($sql, 'FROM ticket_photos')) {
                    $photoLookupCalled = true;
                    $stmt->method('fetch')->willReturn($photoRow ?? false);

                    return $stmt;
                }

                if (str_contains($sql, 'FROM v_ticket_overview WHERE id = :id LIMIT 1')) {
                    $stmt->method('fetch')->willReturn($ticketRow ?? false);

                    return $stmt;
                }

                if (str_contains($sql, 'WHERE u.id = :id LIMIT 1')) {
                    $stmt->method('fetch')->willReturn($userRow ?? false);

                    return $stmt;
                }

                $stmt->method('fetch')->willReturn(false);

                return $stmt;
            },
        );

        return new TicketController(
            new TicketRepository($pdo),
            new AssetRepository($pdo),
            new TicketInterestRepository($pdo),
            userRepository: new UserRepository($pdo),
            photoService: new TicketPhotoService(
                sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'assetfix-missing-photo-storage',
            ),
        );
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function ticketRow(array $overrides = []): array
    {
        return array_merge([
            'id' => 7,
            'asset_id' => 3,
            'asset_name' => 'Suszarka bębnowa',
            'asset_serial_number' => 'SN-001',
            'category_name' => 'Suszarki',
            'client_name' => 'Firma A',
            'client_city' => 'Kraków',
            'client_id' => 2,
            'reported_by' => 10,
            'reporter_name' => 'Katarzyna Kowalczyk',
            'assigned_to' => 20,
            'technician_name' => 'Jan Kowalski',
            'title' => 'Awaria',
            'description' => 'Opis awarii',
            'priority' => 'HIGH',
            'status' => 'OPEN',
            'ai_suggestion' => null,
            'scheduled_for' => null,
            'visit_duration_minutes' => 120,
            'created_at' => '2026-12-29 10:00:00',
            'updated_at' => '2026-12-29 10:00:00',
            'closed_at' => null,
            'client_latitude' => null,
            'client_longitude' => null,
        ], $overrides);
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function userRow(array $overrides = []): array
    {
        return array_merge([
            'id' => 10,
            'client_id' => 2,
            'email' => 'reporter@example.com',
            'first_name' => 'Katarzyna',
            'last_name' => 'Kowalczyk',
            'role_name' => 'REPORTER',
            'employee_code' => null,
            'phone' => null,
            'base_location' => null,
            'is_active' => true,
            'account_status' => 'ACTIVE',
            'rejection_reason' => null,
            'requested_role' => null,
            'created_at' => '2026-01-01 00:00:00',
            'open_tickets_count' => 0,
            'completed_tickets_count' => 0,
            'company_name' => 'Firma A',
            'base_latitude' => null,
            'base_longitude' => null,
        ], $overrides);
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function photoRow(array $overrides = []): array
    {
        return array_merge([
            'id' => 5,
            'ticket_id' => 7,
            'file_path' => 'storage/uploads/tickets/7/missing.png',
            'original_name' => 'missing.png',
            'mime_type' => 'image/png',
            'size_bytes' => 123,
        ], $overrides);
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
