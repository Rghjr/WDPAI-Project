<?php

declare(strict_types=1);

namespace App\Test;

use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MapPinsTests extends TestCase
{
    #[Test]
    public function activeMapTickets_FilterByTechnicianAndRespectVisibility(): void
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
        $stmt->expects($this->once())
            ->method('fetchAll')
            ->willReturn([['id' => 3]]);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects($this->once())
            ->method('prepare')
            ->with($this->callback(static function (string $sql) use (&$capturedSql): bool {
                $capturedSql = $sql;

                return true;
            }))
            ->willReturn($stmt);

        $rows = (new TicketRepository($pdo))->findActiveMapTickets(null, 7, 9);

        $this->assertSame([['id' => 3]], $rows);
        $this->assertStringContainsString("status IN ('OPEN', 'IN_PROGRESS')", $capturedSql);
        $this->assertStringContainsString('assigned_to = :assigned_technician_id', $capturedSql);
        $this->assertSame([
            'technician_id' => 7,
            'assigned_technician_id' => 9,
        ], $capturedParams);
    }

    #[Test]
    public function activeMapTickets_WithoutFilterHasNoParams(): void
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

        $rows = (new TicketRepository($pdo))->findActiveMapTickets();

        $this->assertSame([], $rows);
        $this->assertStringNotContainsString(':assigned_technician_id', $capturedSql);
        $this->assertSame([], $capturedParams);
    }

    #[Test]
    public function technicianLocations_FilterByTechnician(): void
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
        $stmt->expects($this->once())
            ->method('fetchAll')
            ->willReturn([['id' => 5, 'name' => 'Anna Zielińska']]);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects($this->once())
            ->method('prepare')
            ->with($this->callback(static function (string $sql) use (&$capturedSql): bool {
                $capturedSql = $sql;

                return true;
            }))
            ->willReturn($stmt);

        $rows = (new UserRepository($pdo))->findTechnicianLocations(5);

        $this->assertSame([['id' => 5, 'name' => 'Anna Zielińska']], $rows);
        $this->assertStringContainsString("r.name = 'TECHNICIAN'", $capturedSql);
        $this->assertStringContainsString("u.account_status = 'ACTIVE'", $capturedSql);
        $this->assertStringContainsString('u.last_latitude IS NOT NULL', $capturedSql);
        $this->assertStringContainsString('u.id = :technician_id', $capturedSql);
        $this->assertSame(['technician_id' => 5], $capturedParams);
    }
}
