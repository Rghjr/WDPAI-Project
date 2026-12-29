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

final class ScheduleFilterTests extends TestCase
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
    public function defaultScheduleLoadsAllActiveTicketsWithoutAssignmentFilter(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN', 'user_name' => 'Admin'];
        $_GET = [];

        $prepareCount = 0;
        $capturedSql = null;
        $capturedParams = null;
        $pdo = $this->createSchedulePdo(true, $capturedSql, $capturedParams, $prepareCount);
        $controller = $this->makeController($pdo);

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->schedule();
        });

        $this->assertSame(200, http_response_code());
        $this->assertIsString($capturedSql);
        $this->assertStringContainsString("status IN ('OPEN', 'IN_PROGRESS')", $capturedSql);
        $this->assertStringNotContainsString('scheduled_for::date', $capturedSql);
        $this->assertStringNotContainsString(':assigned_technician_id', $capturedSql);
        $this->assertSame([], $capturedParams);
        $this->assertStringContainsString('Wszystkie priorytety', $output);
        $this->assertStringContainsString('Jan Kowalski', $output);
        $this->assertStringContainsString('Anna Nowak', $output);
    }

    #[Test]
    public function adminCanFilterByPriorityAndTechnician(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN', 'user_name' => 'Admin'];
        $_GET = ['tab' => 'dispatch', 'priority' => 'HIGH', 'technician' => '5'];

        $prepareCount = 0;
        $capturedSql = null;
        $capturedParams = null;
        $pdo = $this->createSchedulePdo(true, $capturedSql, $capturedParams, $prepareCount);
        $controller = $this->makeController($pdo);

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->schedule();
        });

        $this->assertSame(200, http_response_code());
        $this->assertIsString($capturedSql);
        $this->assertStringContainsString('priority = :priority', $capturedSql);
        $this->assertStringContainsString('assigned_to = :assigned_technician_id', $capturedSql);
        $this->assertSame([
            'priority' => 'HIGH',
            'assigned_technician_id' => 5,
        ], $capturedParams);
        $this->assertStringContainsString('value="HIGH" selected', $output);
        $this->assertStringContainsString('value="5" selected', $output);
    }

    #[Test]
    public function technicianSeesOnlyOwnOptionAndKeepsVisibilityScope(): void
    {
        $_SESSION = ['user_id' => 5, 'role' => 'TECHNICIAN', 'user_name' => 'Jan Kowalski'];
        $_GET = [];

        $prepareCount = 0;
        $capturedSql = null;
        $capturedParams = null;
        $pdo = $this->createSchedulePdo(true, $capturedSql, $capturedParams, $prepareCount);
        $controller = $this->makeController($pdo);

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->schedule();
        });

        $this->assertSame(200, http_response_code());
        $this->assertIsString($capturedSql);
        $this->assertStringContainsString('assigned_to = :technician_id', $capturedSql);
        $this->assertStringNotContainsString(':assigned_technician_id', $capturedSql);
        $this->assertSame(['technician_id' => 5], $capturedParams);
        $this->assertStringContainsString('Jan Kowalski', $output);
        $this->assertStringNotContainsString('Anna Nowak', $output);
    }

    #[Test]
    public function technicianFilteringOwnTicketsExcludesUnassigned(): void
    {
        $_SESSION = ['user_id' => 5, 'role' => 'TECHNICIAN', 'user_name' => 'Jan Kowalski'];
        $_GET = ['technician' => '5'];

        $prepareCount = 0;
        $capturedSql = null;
        $capturedParams = null;
        $pdo = $this->createSchedulePdo(true, $capturedSql, $capturedParams, $prepareCount);
        $controller = $this->makeController($pdo);

        $this->captureOutput(static function () use ($controller): void {
            $controller->schedule();
        });

        $this->assertSame(200, http_response_code());
        $this->assertIsString($capturedSql);
        $this->assertStringContainsString('assigned_to = :technician_id', $capturedSql);
        $this->assertStringContainsString('assigned_to = :assigned_technician_id', $capturedSql);
        $this->assertSame([
            'technician_id' => 5,
            'assigned_technician_id' => 5,
        ], $capturedParams);
    }

    #[Test]
    public function technicianCannotFilterAnotherTechnician(): void
    {
        $_SESSION = ['user_id' => 5, 'role' => 'TECHNICIAN', 'user_name' => 'Jan Kowalski'];
        $_GET = ['technician' => '7'];

        $prepareCount = 0;
        $capturedSql = null;
        $capturedParams = null;
        $pdo = $this->createSchedulePdo(true, $capturedSql, $capturedParams, $prepareCount);
        $controller = $this->makeController($pdo);

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->schedule();
        });

        $this->assertSame(403, http_response_code());
        $this->assertStringContainsString('Brak dostępu', $output);
        $this->assertSame(0, $prepareCount);
    }

    #[Test]
    public function invalidPriorityReturnsBadRequest(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN', 'user_name' => 'Admin'];
        $_GET = ['priority' => 'URGENT'];

        $prepareCount = 0;
        $capturedSql = null;
        $capturedParams = null;
        $pdo = $this->createSchedulePdo(true, $capturedSql, $capturedParams, $prepareCount);
        $controller = $this->makeController($pdo);

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->schedule();
        });

        $this->assertSame(400, http_response_code());
        $this->assertStringContainsString('Nieprawidłowy filtr priorytetu', $output);
        $this->assertSame(0, $prepareCount);
    }

    #[Test]
    public function malformedTechnicianReturnsBadRequest(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN', 'user_name' => 'Admin'];
        $_GET = ['technician' => 'abc'];

        $prepareCount = 0;
        $capturedSql = null;
        $capturedParams = null;
        $pdo = $this->createSchedulePdo(true, $capturedSql, $capturedParams, $prepareCount);
        $controller = $this->makeController($pdo);

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->schedule();
        });

        $this->assertSame(400, http_response_code());
        $this->assertStringContainsString('Nieprawidłowy filtr technika', $output);
        $this->assertSame(0, $prepareCount);
    }

    #[Test]
    public function unknownTechnicianReturnsNotFound(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN', 'user_name' => 'Admin'];
        $_GET = ['technician' => '99'];

        $prepareCount = 0;
        $capturedSql = null;
        $capturedParams = null;
        $pdo = $this->createSchedulePdo(false, $capturedSql, $capturedParams, $prepareCount);
        $controller = $this->makeController($pdo);

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->schedule();
        });

        $this->assertSame(404, http_response_code());
        $this->assertStringContainsString('Nie znaleziono technika', $output);
        $this->assertSame(1, $prepareCount);
    }

    #[Test]
    public function udtTabIgnoresScheduleFilters(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN', 'user_name' => 'Admin'];
        $_GET = ['tab' => 'udt', 'priority' => 'UNKNOWN', 'technician' => 'abc'];

        $prepareCount = 0;
        $capturedSql = null;
        $capturedParams = null;
        $pdo = $this->createSchedulePdo(true, $capturedSql, $capturedParams, $prepareCount);
        $controller = $this->makeController($pdo);

        $output = $this->captureOutput(static function () use ($controller): void {
            $controller->schedule();
        });

        $this->assertSame(200, http_response_code());
        $this->assertStringContainsString('Harmonogram przeglądów UDT', $output);
        $this->assertIsString($capturedSql);
        $this->assertStringNotContainsString('priority = :priority', $capturedSql);
        $this->assertStringNotContainsString(':assigned_technician_id', $capturedSql);
        $this->assertSame([], $capturedParams);
    }

    #[Test]
    public function repositoryFiltersByPriorityAndAssignedTechnician(): void
    {
        $capturedSql = '';
        $capturedParams = null;

        $stmt = $this->createMock(PDOStatement::class);
        $stmt->expects($this->once())
            ->method('execute')
            ->with($this->callback(static function (array $params) use (&$capturedParams): bool {
                $capturedParams = $params;

                return true;
            }));
        $stmt->method('fetchAll')->willReturn([]);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects($this->once())
            ->method('prepare')
            ->with($this->callback(static function (string $sql) use (&$capturedSql): bool {
                $capturedSql = $sql;

                return true;
            }))
            ->willReturn($stmt);

        $rows = (new TicketRepository($pdo))->findAll(null, 'HIGH', null, 'active', null, 7, 9);

        $this->assertSame([], $rows);
        $this->assertStringContainsString("status IN ('OPEN', 'IN_PROGRESS')", $capturedSql);
        $this->assertStringContainsString('priority = :priority', $capturedSql);
        $this->assertStringContainsString('assigned_to = :assigned_technician_id', $capturedSql);
        $this->assertSame([
            'technician_id' => 7,
            'priority' => 'HIGH',
            'assigned_technician_id' => 9,
        ], $capturedParams);
    }

    private function makeController(PDO $pdo): DispatchController
    {
        return new DispatchController(
            new AssetRepository($pdo),
            $this->createStub(UserRepositoryInterface::class),
            new TicketRepository($pdo),
        );
    }

    private function createSchedulePdo(
        bool $technicianExists,
        ?string &$capturedTicketSql,
        ?array &$capturedTicketParams,
        int &$prepareCount,
    ): PDO {
        $pdo = $this->createStub(PDO::class);
        $pdo->method('prepare')->willReturnCallback(function (string $sql) use (
            $technicianExists,
            &$capturedTicketSql,
            &$capturedTicketParams,
            &$prepareCount,
        ): PDOStatement {
            $prepareCount++;
            $stmt = $this->createStub(PDOStatement::class);

            if (str_contains($sql, 'AS active_count')) {
                $stmt->method('execute')->willReturn(true);
                $stmt->method('fetch')->willReturn(['total' => 0, 'active_count' => 0]);

                return $stmt;
            }

            if (str_contains($sql, 'FROM v_ticket_overview WHERE 1=1')) {
                $capturedTicketSql = $sql;
                $stmt->method('execute')->willReturnCallback(
                    static function (?array $params = null) use (&$capturedTicketParams): bool {
                        $capturedTicketParams = $params ?? [];

                        return true;
                    },
                );
                $stmt->method('fetchAll')->willReturn([]);

                return $stmt;
            }

            if (str_contains($sql, 'FROM v_upcoming_inspections')) {
                $stmt->method('fetchAll')->willReturn([]);

                return $stmt;
            }

            if (str_contains($sql, 'SELECT EXISTS')) {
                $stmt->method('fetchColumn')->willReturn($technicianExists);

                return $stmt;
            }

            if (str_contains($sql, 'ORDER BY u.first_name')) {
                $stmt->method('fetchAll')->willReturn([
                    ['id' => 5, 'name' => 'Jan Kowalski'],
                    ['id' => 7, 'name' => 'Anna Nowak'],
                ]);

                return $stmt;
            }

            if (str_contains($sql, 'FROM assets')) {
                $stmt->method('execute')->willReturn(true);
                $stmt->method('fetch')->willReturn(['total' => 0, 'due_7_days' => 0, 'due_30_days' => 0]);

                return $stmt;
            }

            return $stmt;
        });
        $pdo->method('query')->willReturnCallback(function (string $sql): PDOStatement {
            $stmt = $this->createStub(PDOStatement::class);
            $stmt->method('fetchAll')->willReturn([
                ['id' => 5, 'name' => 'Jan Kowalski'],
                ['id' => 7, 'name' => 'Anna Nowak'],
            ]);

            return $stmt;
        });

        return $pdo;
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
