<?php

declare(strict_types=1);

namespace App\Test;

use App\Repository\ReminderRepository;
use App\Repository\ReminderRepositoryInterface;
use App\Service\InspectionReminderNotifierInterface;
use App\Service\InspectionReminderService;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class InspectionReminderTests extends TestCase
{
    private const TODAY = '2026-01-01';
    private const TARGET_DATE = '2026-01-15';

    #[Test]
    public function sendDueReminders_MailsAssignedActiveTechnicianOnce(): void
    {
        $asset = $this->assetRow([
            'next_inspection_at' => self::TARGET_DATE,
            'technician_email' => 'piotr.kowalski@assetfix.ai',
            'technician_first_name' => 'Piotr',
            'technician_account_status' => 'ACTIVE',
            'technician_role' => 'TECHNICIAN',
        ]);

        $repository = $this->createMock(ReminderRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('findDueAssets')
            ->with(self::TARGET_DATE)
            ->willReturn([$asset]);
        $repository->method('findActiveAdmins')->willReturn([
            $this->adminRow(1, 'admin@assetfix.ai', 'Janina'),
        ]);
        $repository->expects($this->once())
            ->method('claimReminder')
            ->with(10, self::TARGET_DATE, 'piotr.kowalski@assetfix.ai')
            ->willReturn(50);
        $repository->expects($this->once())->method('markReminderSent')->with(50);
        $repository->expects($this->never())->method('markReminderFailed');

        $captured = null;
        $notifier = $this->createMock(InspectionReminderNotifierInterface::class);
        $notifier->expects($this->once())
            ->method('sendInspectionReminderEmail')
            ->with(
                'piotr.kowalski@assetfix.ai',
                'Piotr',
                10,
                'Turbina Wiatrowa V90 #07',
                'TURB-2024-9007',
                'Polenergia Farma Margonin S.A.',
                [['label' => 'Przegląd okresowy', 'date' => self::TARGET_DATE]],
                14,
            )
            ->willReturnCallback(static function (...$args) use (&$captured): void {
                $captured = $args;
            });

        $summary = $this->service($repository, $notifier)->sendDueReminders($this->today());

        $this->assertSame(self::TARGET_DATE, $summary['target_date']);
        $this->assertSame(1, $summary['due_assets']);
        $this->assertSame(1, $summary['sent']);
        $this->assertSame(0, $summary['skipped']);
        $this->assertSame(0, $summary['failed']);
        $this->assertNotNull($captured);
    }

    #[Test]
    public function sendDueReminders_FallsBackToEveryActiveAdminWithoutUsableTechnician(): void
    {
        $assets = [
            $this->assetRow([
                'id' => 11,
                'next_inspection_at' => self::TARGET_DATE,
                'technician_email' => null,
                'technician_account_status' => null,
                'technician_role' => null,
            ]),
            $this->assetRow([
                'id' => 12,
                'next_inspection_at' => self::TARGET_DATE,
                'technician_email' => 'blocked.tech@assetfix.ai',
                'technician_account_status' => 'BLOCKED',
                'technician_role' => 'TECHNICIAN',
            ]),
        ];

        $repository = $this->createMock(ReminderRepositoryInterface::class);
        $repository->method('findDueAssets')->willReturn($assets);
        $repository->method('findActiveAdmins')->willReturn([
            $this->adminRow(1, 'admin@assetfix.ai', 'Janina'),
            $this->adminRow(2, 'tomasz.kaczmarek@assetfix.ai', 'Tomasz'),
        ]);
        $claimed = [];
        $repository->expects($this->exactly(4))
            ->method('claimReminder')
            ->willReturnCallback(static function (int $assetId, string $date, string $email) use (&$claimed): int {
                $claimed[] = [$assetId, $date, $email];
                return count($claimed);
            });
        $repository->expects($this->exactly(4))->method('markReminderSent');

        $sentTo = [];
        $notifier = $this->createMock(InspectionReminderNotifierInterface::class);
        $notifier->expects($this->exactly(4))
            ->method('sendInspectionReminderEmail')
            ->willReturnCallback(static function (string $email, string $firstName) use (&$sentTo): void {
                $sentTo[] = [$email, $firstName];
            });

        $summary = $this->service($repository, $notifier)->sendDueReminders($this->today());

        $this->assertSame(4, $summary['sent']);
        $this->assertSame([
            [11, self::TARGET_DATE, 'admin@assetfix.ai'],
            [11, self::TARGET_DATE, 'tomasz.kaczmarek@assetfix.ai'],
            [12, self::TARGET_DATE, 'admin@assetfix.ai'],
            [12, self::TARGET_DATE, 'tomasz.kaczmarek@assetfix.ai'],
        ], $claimed);
        $this->assertContains(['admin@assetfix.ai', 'Janina'], $sentTo);
        $this->assertContains(['tomasz.kaczmarek@assetfix.ai', 'Tomasz'], $sentTo);
    }

    #[Test]
    public function sendDueReminders_SkipsAlreadyLoggedReminder(): void
    {
        $asset = $this->assetRow([
            'next_inspection_at' => self::TARGET_DATE,
            'technician_email' => 'piotr.kowalski@assetfix.ai',
            'technician_account_status' => 'ACTIVE',
            'technician_role' => 'TECHNICIAN',
        ]);

        $repository = $this->createMock(ReminderRepositoryInterface::class);
        $repository->method('findDueAssets')->willReturn([$asset]);
        $repository->method('findActiveAdmins')->willReturn([]);
        $repository->expects($this->once())
            ->method('claimReminder')
            ->with(10, self::TARGET_DATE, 'piotr.kowalski@assetfix.ai')
            ->willReturn(null);
        $repository->expects($this->never())->method('markReminderSent');
        $repository->expects($this->never())->method('markReminderFailed');

        $notifier = $this->createMock(InspectionReminderNotifierInterface::class);
        $notifier->expects($this->never())->method('sendInspectionReminderEmail');

        $summary = $this->service($repository, $notifier)->sendDueReminders($this->today());

        $this->assertSame(0, $summary['sent']);
        $this->assertSame(1, $summary['skipped']);
        $this->assertSame(0, $summary['failed']);
        $this->assertSame('SKIPPED', $summary['results'][0]['status']);
    }

    #[Test]
    public function sendDueReminders_LogsFailureAndContinues(): void
    {
        $asset = $this->assetRow([
            'next_inspection_at' => self::TARGET_DATE,
            'udt_valid_until' => self::TARGET_DATE,
            'technician_email' => 'piotr.kowalski@assetfix.ai',
            'technician_first_name' => 'Piotr',
            'technician_account_status' => 'ACTIVE',
            'technician_role' => 'TECHNICIAN',
        ]);

        $repository = $this->createMock(ReminderRepositoryInterface::class);
        $repository->method('findDueAssets')->willReturn([$asset]);
        $repository->method('findActiveAdmins')->willReturn([]);
        $repository->expects($this->once())
            ->method('claimReminder')
            ->willReturn(77);
        $repository->expects($this->never())->method('markReminderSent');
        $repository->expects($this->once())
            ->method('markReminderFailed')
            ->with(77, 'SMTP connection timeout');

        $notifier = $this->createMock(InspectionReminderNotifierInterface::class);
        $notifier->expects($this->once())
            ->method('sendInspectionReminderEmail')
            ->with(
                'piotr.kowalski@assetfix.ai',
                'Piotr',
                10,
                'Turbina Wiatrowa V90 #07',
                'TURB-2024-9007',
                'Polenergia Farma Margonin S.A.',
                [
                    ['label' => 'Przegląd okresowy', 'date' => self::TARGET_DATE],
                    ['label' => 'Ważność UDT', 'date' => self::TARGET_DATE],
                ],
                14,
            )
            ->willThrowException(new RuntimeException('SMTP connection timeout'));

        $summary = $this->service($repository, $notifier)->sendDueReminders($this->today());

        $this->assertSame(0, $summary['sent']);
        $this->assertSame(1, $summary['failed']);
        $this->assertSame('FAILED', $summary['results'][0]['status']);
        $this->assertSame('SMTP connection timeout', $summary['results'][0]['error']);
    }

    #[Test]
    public function repository_FindsAssetsDueOnTargetDateForBothDateFields(): void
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

        $rows = (new ReminderRepository($pdo))->findDueAssets(self::TARGET_DATE);

        $this->assertSame([], $rows);
        $this->assertStringContainsString('a.next_inspection_at = CAST(:next_date AS date)', $capturedSql);
        $this->assertStringContainsString('a.udt_valid_until = CAST(:udt_date AS date)', $capturedSql);
        $this->assertSame([
            'next_date' => self::TARGET_DATE,
            'udt_date' => self::TARGET_DATE,
        ], $capturedParams);
    }

    #[Test]
    public function repository_ClaimsReminderWithUniqueConflictProtection(): void
    {
        $capturedSql = '';

        $stmt = $this->createMock(PDOStatement::class);
        $stmt->expects($this->once())->method('execute');
        $stmt->method('bindValue')->willReturn(true);
        $stmt->method('fetchColumn')->willReturn(false);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects($this->once())
            ->method('prepare')
            ->with($this->callback(static function (string $sql) use (&$capturedSql): bool {
                $capturedSql = $sql;

                return true;
            }))
            ->willReturn($stmt);

        $result = (new ReminderRepository($pdo))->claimReminder(10, self::TARGET_DATE, 'admin@assetfix.ai');

        $this->assertNull($result);
        $this->assertStringContainsString(
            'ON CONFLICT (asset_id, reminder_for_date, recipient_email) DO NOTHING',
            $capturedSql
        );
        $this->assertStringContainsString('RETURNING id', $capturedSql);
    }

    private function service(
        ReminderRepositoryInterface $repository,
        InspectionReminderNotifierInterface $notifier,
    ): InspectionReminderService {
        return new InspectionReminderService(
            $repository,
            $notifier,
            new DateTimeZone('Europe/Warsaw'),
        );
    }

    private function today(): DateTimeImmutable
    {
        return new DateTimeImmutable(self::TODAY . ' 08:00:00', new DateTimeZone('Europe/Warsaw'));
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function assetRow(array $overrides = []): array
    {
        return array_merge([
            'id' => 10,
            'name' => 'Turbina Wiatrowa V90 #07',
            'serial_number' => 'TURB-2024-9007',
            'udt_number' => 'UDT-POZ-7715/2021',
            'next_inspection_at' => null,
            'udt_valid_until' => null,
            'client_name' => 'Polenergia Farma Margonin S.A.',
            'assigned_technician_id' => 3,
            'technician_email' => null,
            'technician_first_name' => null,
            'technician_last_name' => null,
            'technician_account_status' => null,
            'technician_role' => null,
        ], $overrides);
    }

    /**
     * @return array{id: int, email: string, first_name: string, last_name: string}
     */
    private function adminRow(int $id, string $email, string $firstName): array
    {
        return [
            'id' => $id,
            'email' => $email,
            'first_name' => $firstName,
            'last_name' => 'Admin',
        ];
    }
}
