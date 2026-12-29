<?php

declare(strict_types=1);

namespace App\Repository;

interface ReminderRepositoryInterface
{
    /**
     * @return array<int, array{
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
     * }>
     */
    public function findDueAssets(string $targetDate): array;

    /**
     * @return array<int, array{id: int, email: string, first_name: string, last_name: string}>
     */
    public function findActiveAdmins(): array;

    public function claimReminder(int $assetId, string $reminderForDate, string $recipientEmail): ?int;

    public function markReminderSent(int $id): void;

    public function markReminderFailed(int $id, string $errorMessage): void;
}
