<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use PDO;

final class ReminderRepository implements ReminderRepositoryInterface
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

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
    public function findDueAssets(string $targetDate): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                a.id,
                a.name,
                a.serial_number,
                a.udt_number,
                a.next_inspection_at::text AS next_inspection_at,
                a.udt_valid_until::text AS udt_valid_until,
                c.name AS client_name,
                a.assigned_technician_id,
                u.email AS technician_email,
                u.first_name AS technician_first_name,
                u.last_name AS technician_last_name,
                u.account_status::text AS technician_account_status,
                r.name AS technician_role
             FROM assets a
             JOIN clients c ON c.id = a.client_id
             LEFT JOIN users u ON u.id = a.assigned_technician_id
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE a.next_inspection_at = CAST(:next_date AS date)
                OR a.udt_valid_until = CAST(:udt_date AS date)
             ORDER BY a.id ASC"
        );
        $stmt->execute([
            'next_date' => $targetDate,
            'udt_date' => $targetDate,
        ]);

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'serial_number' => (string) $row['serial_number'],
                'udt_number' => $row['udt_number'] === null ? null : (string) $row['udt_number'],
                'next_inspection_at' => $row['next_inspection_at'] === null ? null : (string) $row['next_inspection_at'],
                'udt_valid_until' => $row['udt_valid_until'] === null ? null : (string) $row['udt_valid_until'],
                'client_name' => (string) $row['client_name'],
                'assigned_technician_id' => $row['assigned_technician_id'] === null ? null : (int) $row['assigned_technician_id'],
                'technician_email' => $row['technician_email'] === null ? null : (string) $row['technician_email'],
                'technician_first_name' => $row['technician_first_name'] === null ? null : (string) $row['technician_first_name'],
                'technician_last_name' => $row['technician_last_name'] === null ? null : (string) $row['technician_last_name'],
                'technician_account_status' => $row['technician_account_status'] === null ? null : (string) $row['technician_account_status'],
                'technician_role' => $row['technician_role'] === null ? null : (string) $row['technician_role'],
            ],
            $stmt->fetchAll()
        );
    }

    /**
     * @return array<int, array{id: int, email: string, first_name: string, last_name: string}>
     */
    public function findActiveAdmins(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.id, u.email, u.first_name, u.last_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE r.name = 'ADMIN'
               AND u.account_status = 'ACTIVE'
               AND TRIM(u.email) <> ''
             ORDER BY u.id ASC"
        );
        $stmt->execute();

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'email' => (string) $row['email'],
                'first_name' => (string) $row['first_name'],
                'last_name' => (string) $row['last_name'],
            ],
            $stmt->fetchAll()
        );
    }

    public function claimReminder(int $assetId, string $reminderForDate, string $recipientEmail): ?int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO reminder_logs (
                asset_id,
                reminder_for_date,
                recipient_email,
                status,
                error_message
             ) VALUES (
                :asset_id,
                CAST(:reminder_for_date AS date),
                :recipient_email,
                'FAILED',
                'Wysyłka w toku'
             )
             ON CONFLICT (asset_id, reminder_for_date, recipient_email) DO NOTHING
             RETURNING id"
        );
        $stmt->bindValue(':asset_id', $assetId, PDO::PARAM_INT);
        $stmt->bindValue(':reminder_for_date', $reminderForDate);
        $stmt->bindValue(':recipient_email', $recipientEmail);
        $stmt->execute();
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function markReminderSent(int $id): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE reminder_logs
             SET status = 'SENT',
                 error_message = NULL
             WHERE id = :id"
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function markReminderFailed(int $id, string $errorMessage): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE reminder_logs
             SET status = 'FAILED',
                 error_message = :error_message
             WHERE id = :id"
        );
        $stmt->bindValue(':error_message', $errorMessage);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
