<?php

declare(strict_types=1);

namespace App\Test;

use App\Model\Ticket;
use App\Model\TicketPriority;
use App\Model\TicketStatus;
use App\Model\User;
use App\Repository\UserRepository;
use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TechnicianPresenceTests extends TestCase
{
    #[Test]
    public function updateBaseCoordinates_StoresBaseAndMovesPresencePin(): void
    {
        $bound = [];
        $stmt = $this->createMock(PDOStatement::class);
        $stmt->expects($this->exactly(5))
            ->method('bindValue')
            ->willReturnCallback(static function (string $name, mixed $value, int|string|null $type = null) use (&$bound): bool {
                $bound[$name] = [$value, $type];

                return true;
            });
        $stmt->expects($this->once())->method('execute');
        $stmt->expects($this->once())->method('fetchColumn')->willReturn('7');

        $pdo = $this->createMock(PDO::class);
        $pdo->expects($this->once())
            ->method('prepare')
            ->with($this->callback(static function (string $sql): bool {
                foreach ([
                    'base_latitude = :base_latitude',
                    'base_longitude = :base_longitude',
                    'last_latitude = :last_latitude',
                    'last_longitude = :last_longitude',
                    'last_seen_at = CURRENT_TIMESTAMP',
                    "name = 'TECHNICIAN'",
                    'RETURNING u.id',
                ] as $fragment) {
                    if (!str_contains($sql, $fragment)) {
                        throw new RuntimeException('Missing SQL fragment: ' . $fragment);
                    }
                }

                return true;
            }))
            ->willReturn($stmt);

        $repository = new UserRepository($pdo);

        $this->assertTrue($repository->updateTechnicianBaseCoordinates(7, 52.4064, 16.9252));
        $this->assertSame('52.406400', $bound[':base_latitude'][0]);
        $this->assertSame('16.925200', $bound[':base_longitude'][0]);
        $this->assertSame('52.406400', $bound[':last_latitude'][0]);
        $this->assertSame('16.925200', $bound[':last_longitude'][0]);
        $this->assertSame([7, PDO::PARAM_INT], $bound[':id']);
    }

    #[Test]
    public function moveToTicketClient_RequiresAssignedTechnicianOnActiveTicketWithClientCoordinates(): void
    {
        $bound = [];
        $stmt = $this->createMock(PDOStatement::class);
        $stmt->expects($this->exactly(2))
            ->method('bindValue')
            ->willReturnCallback(static function (string $name, mixed $value, int|string|null $type = null) use (&$bound): bool {
                $bound[$name] = [$value, $type];

                return true;
            });
        $stmt->expects($this->once())->method('execute');
        $stmt->expects($this->once())->method('fetchColumn')->willReturn('7');

        $pdo = $this->createMock(PDO::class);
        $pdo->expects($this->once())
            ->method('prepare')
            ->with($this->callback(static function (string $sql): bool {
                foreach ([
                    'SET last_latitude = c.latitude',
                    'last_longitude = c.longitude',
                    'last_seen_at = CURRENT_TIMESTAMP',
                    "name = 'TECHNICIAN'",
                    't.assigned_to = u.id',
                    "t.status IN ('OPEN', 'IN_PROGRESS')",
                    'c.latitude IS NOT NULL',
                    'c.longitude IS NOT NULL',
                    'RETURNING u.id',
                ] as $fragment) {
                    if (!str_contains($sql, $fragment)) {
                        throw new RuntimeException('Missing SQL fragment: ' . $fragment);
                    }
                }

                return true;
            }))
            ->willReturn($stmt);

        $repository = new UserRepository($pdo);

        $this->assertTrue($repository->moveTechnicianToTicketClient(7, 5));
        $this->assertSame([7, PDO::PARAM_INT], $bound[':technician_id']);
        $this->assertSame([5, PDO::PARAM_INT], $bound[':ticket_id']);
    }

    #[Test]
    public function moveToTicketClient_ReturnsFalseWhenNoRowMatches(): void
    {
        $stmt = $this->createStub(PDOStatement::class);
        $stmt->method('fetchColumn')->willReturn(false);

        $pdo = $this->createStub(PDO::class);
        $pdo->method('prepare')->willReturn($stmt);

        $repository = new UserRepository($pdo);

        $this->assertFalse($repository->moveTechnicianToTicketClient(7, 999));
    }

    #[Test]
    public function models_ExposeBaseCoordinatesAndClientCoordinates(): void
    {
        $user = User::fromRow([
            'id' => 7,
            'email' => 'tech@example.com',
            'first_name' => 'Jan',
            'last_name' => 'Technik',
            'role_name' => 'TECHNICIAN',
            'is_active' => true,
            'created_at' => '2026-01-01 10:00:00',
            'base_latitude' => '52.406400',
            'base_longitude' => '16.925200',
        ]);
        $ticket = Ticket::fromRow([
            'id' => 5,
            'asset_id' => 3,
            'asset_name' => 'Tokarka CNC',
            'asset_serial_number' => 'SN-1',
            'category_name' => 'CNC',
            'client_name' => 'Firma',
            'client_city' => 'Poznań',
            'client_id' => 2,
            'reported_by' => 9,
            'reporter_name' => 'Jan Zgłaszający',
            'assigned_to' => 7,
            'title' => 'Awaria',
            'description' => 'Opis',
            'priority' => TicketPriority::HIGH->value,
            'status' => TicketStatus::OPEN->value,
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-01 10:00:00',
            'client_latitude' => '52.410000',
            'client_longitude' => '16.930000',
        ]);

        $this->assertTrue($user->isTechnician());
        $this->assertSame(52.4064, $user->baseLatitude);
        $this->assertSame(16.9252, $user->baseLongitude);
        $this->assertTrue($ticket->hasClientCoordinates());
        $this->assertSame(52.41, $ticket->clientLatitude);
        $this->assertSame(16.93, $ticket->clientLongitude);
    }
}
