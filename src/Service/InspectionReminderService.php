<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\ReminderRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final class InspectionReminderService
{
    public const REMINDER_LEAD_DAYS = 14;

    private DateTimeZone $timezone;

    public function __construct(
        private ReminderRepositoryInterface $repository,
        private InspectionReminderNotifierInterface $notifier,
        ?DateTimeZone $timezone = null,
    ) {
        $this->timezone = $timezone ?? new DateTimeZone('Europe/Warsaw');
    }

    /**
     * @return array{
     *     target_date: string,
     *     due_assets: int,
     *     sent: int,
     *     skipped: int,
     *     failed: int,
     *     results: array<int, array{asset_id: int, recipient_email: string, status: string, error: ?string}>
     * }
     */
    public function sendDueReminders(?DateTimeImmutable $today = null): array
    {
        $referenceDay = ($today ?? new DateTimeImmutable('now', $this->timezone))
            ->setTimezone($this->timezone)
            ->setTime(0, 0);
        $targetDate = $referenceDay->modify('+' . self::REMINDER_LEAD_DAYS . ' days')->format('Y-m-d');

        $assets = $this->repository->findDueAssets($targetDate);
        $admins = $this->repository->findActiveAdmins();
        $results = [];
        $sent = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($assets as $asset) {
            $dueItems = $this->buildDueItems($asset, $targetDate);
            if ($dueItems === []) {
                continue;
            }

            foreach ($this->resolveRecipients($asset, $admins) as $recipient) {
                $logId = $this->repository->claimReminder($asset['id'], $targetDate, $recipient['email']);
                if ($logId === null) {
                    $skipped++;
                    $results[] = [
                        'asset_id' => $asset['id'],
                        'recipient_email' => $recipient['email'],
                        'status' => 'SKIPPED',
                        'error' => null,
                    ];
                    continue;
                }

                try {
                    $this->notifier->sendInspectionReminderEmail(
                        $recipient['email'],
                        $recipient['first_name'],
                        $asset['id'],
                        $asset['name'],
                        $asset['serial_number'],
                        $asset['client_name'],
                        $dueItems,
                        self::REMINDER_LEAD_DAYS,
                    );
                } catch (Throwable $exception) {
                    $errorMessage = trim($exception->getMessage());
                    if ($errorMessage === '') {
                        $errorMessage = 'Nieznany błąd wysyłki przypomnienia.';
                    }

                    $this->repository->markReminderFailed($logId, $errorMessage);
                    $failed++;
                    $results[] = [
                        'asset_id' => $asset['id'],
                        'recipient_email' => $recipient['email'],
                        'status' => 'FAILED',
                        'error' => $errorMessage,
                    ];
                    continue;
                }

                $this->repository->markReminderSent($logId);
                $sent++;
                $results[] = [
                    'asset_id' => $asset['id'],
                    'recipient_email' => $recipient['email'],
                    'status' => 'SENT',
                    'error' => null,
                ];
            }
        }

        return [
            'target_date' => $targetDate,
            'due_assets' => count($assets),
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
            'results' => $results,
        ];
    }

    /**
     * @param array{
     *     id: int,
     *     name: string,
     *     serial_number: string,
     *     udt_number: ?string,
     *     next_inspection_at: ?string,
     *     udt_valid_until: ?string,
     *     client_name: string,
     *     assigned_technician_id: ?int,
     *     technician_email: ?string,
     *     technician_first_name: ?string,
     *     technician_last_name: ?string,
     *     technician_account_status: ?string,
     *     technician_role: ?string
     * } $asset
     *
     * @return array<int, array{label: string, date: string}>
     */
    private function buildDueItems(array $asset, string $targetDate): array
    {
        $items = [];

        if ($asset['next_inspection_at'] === $targetDate) {
            $items[] = ['label' => t('mail.inspection.item_inspection'), 'date' => $targetDate];
        }

        if ($asset['udt_valid_until'] === $targetDate) {
            $items[] = ['label' => t('mail.inspection.item_udt'), 'date' => $targetDate];
        }

        return $items;
    }

    /**
     * @param array{
     *     id: int,
     *     name: string,
     *     serial_number: string,
     *     udt_number: ?string,
     *     next_inspection_at: ?string,
     *     udt_valid_until: ?string,
     *     client_name: string,
     *     assigned_technician_id: ?int,
     *     technician_email: ?string,
     *     technician_first_name: ?string,
     *     technician_last_name: ?string,
     *     technician_account_status: ?string,
     *     technician_role: ?string
     * } $asset
     * @param array<int, array{id: int, email: string, first_name: string, last_name: string}> $admins
     *
     * @return array<int, array{email: string, first_name: string}>
     */
    private function resolveRecipients(array $asset, array $admins): array
    {
        $technicianEmail = trim((string) ($asset['technician_email'] ?? ''));

        if (
            $technicianEmail !== ''
            && $asset['technician_account_status'] === 'ACTIVE'
            && $asset['technician_role'] === 'TECHNICIAN'
        ) {
            return [[
                'email' => $technicianEmail,
                'first_name' => (string) ($asset['technician_first_name'] ?? ''),
            ]];
        }

        return array_map(
            static fn (array $admin): array => [
                'email' => $admin['email'],
                'first_name' => $admin['first_name'],
            ],
            $admins
        );
    }
}
