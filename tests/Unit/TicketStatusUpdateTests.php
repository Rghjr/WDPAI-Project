<?php

declare(strict_types=1);

namespace App\Test;

use App\Model\TicketStatus;
use App\Repository\TicketRepository;
use InvalidArgumentException;
use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TicketStatusUpdateTests extends TestCase
{
    #[Test]
    public function updateStatus_RejectsFinalStatusWithoutNote(): void
    {
        $repository = new TicketRepository($this->createStub(PDO::class));

        foreach ([TicketStatus::RESOLVED, TicketStatus::CLOSED] as $status) {
            foreach ([null, '', '   '] as $note) {
                try {
                    $repository->updateStatus(5, $status, 1, $note);
                    $this->fail('Expected final status without a note to be rejected.');
                } catch (InvalidArgumentException) {
                    $this->addToAssertionCount(1);
                }
            }
        }
    }

    #[Test]
    public function updateStatus_SameStatusWithNoteInsertsHistoryWithoutUpdatingTicket(): void
    {
        $lockStmt = $this->createMock(PDOStatement::class);
        $lockStmt->expects($this->once())
            ->method('execute')
            ->with(['id' => 5]);
        $lockStmt->expects($this->once())
            ->method('fetchColumn')
            ->willReturn('OPEN');

        $insertStmt = $this->createMock(PDOStatement::class);
        $insertStmt->expects($this->once())
            ->method('execute')
            ->with([
                'ticket_id' => 5,
                'changed_by' => 9,
                'old_status' => 'OPEN',
                'new_status' => 'OPEN',
                'note' => 'Nowa notatka serwisowa',
            ]);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects($this->once())->method('beginTransaction');
        $pdo->expects($this->once())->method('commit');
        $pdo->expects($this->never())->method('rollBack');
        $pdo->expects($this->exactly(2))
            ->method('prepare')
            ->willReturnCallback(static function (string $sql) use ($lockStmt, $insertStmt): PDOStatement {
                if (str_contains($sql, 'FOR UPDATE')) {
                    return $lockStmt;
                }

                if (str_contains($sql, 'INSERT INTO ticket_history')) {
                    return $insertStmt;
                }

                throw new RuntimeException('Unexpected SQL: ' . $sql);
            });

        $repository = new TicketRepository($pdo);
        $repository->updateStatus(5, TicketStatus::OPEN, 9, '  Nowa notatka serwisowa  ');
    }

    #[Test]
    public function updateStatus_ChangedStatusRecordsCurrentUserEvenWithoutNote(): void
    {
        $lockStmt = $this->createStub(PDOStatement::class);
        $lockStmt->method('fetchColumn')->willReturn('OPEN');

        $visitStmt = $this->createStub(PDOStatement::class);
        $visitStmt->method('fetch')->willReturn(false);

        $updateTicketStmt = $this->createMock(PDOStatement::class);
        $updateTicketStmt->expects($this->once())
            ->method('execute')
            ->with(['id' => 5, 'status' => 'IN_PROGRESS']);

        $updateHistoryStmt = $this->createMock(PDOStatement::class);
        $updateHistoryStmt->expects($this->once())
            ->method('execute')
            ->with([
                'ticket_id' => 5,
                'changed_by' => 1,
                'note' => null,
            ]);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects($this->once())->method('beginTransaction');
        $pdo->expects($this->once())->method('commit');
        $pdo->expects($this->never())->method('rollBack');
        $pdo->expects($this->exactly(4))
            ->method('prepare')
            ->willReturnCallback(static function (string $sql) use (
                $lockStmt,
                $visitStmt,
                $updateTicketStmt,
                $updateHistoryStmt,
            ): PDOStatement {
                if (str_contains($sql, 'FOR UPDATE')) {
                    return $lockStmt;
                }

                if (str_contains($sql, 'SELECT assigned_to, scheduled_for')) {
                    return $visitStmt;
                }

                if (str_contains($sql, 'UPDATE tickets')) {
                    return $updateTicketStmt;
                }

                if (str_contains($sql, 'UPDATE ticket_history')) {
                    return $updateHistoryStmt;
                }

                throw new RuntimeException('Unexpected SQL: ' . $sql);
            });

        $repository = new TicketRepository($pdo);
        $repository->updateStatus(5, TicketStatus::IN_PROGRESS, 1);
    }
}
