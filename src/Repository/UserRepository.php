<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use App\Model\AccountStatus;
use App\Model\User;
use App\Model\UserCredentials;
use PDO;
use Throwable;

final class UserRepository implements UserRepositoryInterface
{
    private const USER_SELECT = "SELECT
                u.id,
                u.client_id,
                u.email,
                u.first_name,
                u.last_name,
                u.employee_code,
                u.phone,
                u.base_location,
                u.base_latitude,
                u.base_longitude,
                u.company_name,
                u.is_active,
                u.account_status,
                u.rejection_reason,
                u.requested_role,
                u.created_at,
                r.name AS role_name,
                fn_open_tickets_for_technician(u.id) AS open_tickets_count,
                (
                    SELECT COUNT(*)::int
                    FROM tickets t
                    WHERE t.assigned_to = u.id AND t.status IN ('RESOLVED', 'CLOSED')
                ) AS completed_tickets_count
             FROM users u
             JOIN roles r ON r.id = u.role_id";

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * @return array<int, User>
     */
    public function findAll(): array
    {
        $stmt = $this->pdo->prepare(
            self::USER_SELECT . ' ORDER BY r.name ASC, u.last_name ASC'
        );
        $stmt->execute();

        return array_map(User::fromRow(...), $stmt->fetchAll());
    }

    /**
     * @return array<int, User>
     */
    public function findPending(): array
    {
        $stmt = $this->pdo->prepare(
            self::USER_SELECT . " WHERE u.account_status = 'PENDING' ORDER BY u.created_at ASC, u.id ASC"
        );
        $stmt->execute();

        return array_map(User::fromRow(...), $stmt->fetchAll());
    }

    public function findDefaultTechnician(): ?User
    {
        $stmt = $this->pdo->prepare(
            self::USER_SELECT . " WHERE r.name = 'TECHNICIAN' AND u.account_status = 'ACTIVE' ORDER BY u.id ASC LIMIT 1"
        );
        $stmt->execute();
        $row = $stmt->fetch();

        return $row === false ? null : User::fromRow($row);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findTechnicianLocations(?int $technicianId = null): array
    {
        $sql = "SELECT
                    u.id,
                    CONCAT(u.first_name, ' ', u.last_name) AS name,
                    u.employee_code,
                    u.base_location,
                    u.last_latitude,
                    u.last_longitude,
                    u.last_seen_at
                FROM users u
                JOIN roles r ON r.id = u.role_id
                WHERE r.name = 'TECHNICIAN'
                  AND u.account_status = 'ACTIVE'
                  AND u.last_latitude IS NOT NULL
                  AND u.last_longitude IS NOT NULL";
        $params = [];

        if ($technicianId !== null) {
            $sql .= ' AND u.id = :technician_id';
            $params['technician_id'] = $technicianId;
        }

        $sql .= ' ORDER BY u.last_name ASC, u.first_name ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?User
    {
        $stmt = $this->pdo->prepare(
            self::USER_SELECT . ' WHERE u.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);

        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch();

        return $row === false ? null : User::fromRow($row);
    }

    public function findByEmail(string $email): ?User
    {
        $stmt = $this->pdo->prepare(
            self::USER_SELECT . ' WHERE LOWER(u.email) = LOWER(:email) LIMIT 1'
        );
        $stmt->execute(['email' => $email]);

        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch();

        return $row === false ? null : User::fromRow($row);
    }

    public function existsByEmail(string $email): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT EXISTS (
                SELECT 1
                FROM users u
                WHERE LOWER(u.email) = LOWER(:email)
             )'
        );
        $stmt->execute(['email' => $email]);

        return (bool) $stmt->fetchColumn();
    }

    public function findRoleIdByName(string $roleName): ?int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
        $stmt->execute(['name' => $roleName]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function findCredentialsByEmail(string $email): ?UserCredentials
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                u.id,
                u.password_hash,
                u.account_status,
                r.name AS role_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE LOWER(u.email) = LOWER(:email)
             LIMIT 1'
        );
        $stmt->execute(['email' => $email]);

        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch();

        return $row === false ? null : UserCredentials::fromRow($row);
    }

    public function create(
        int $roleId,
        string $email,
        string $passwordHash,
        string $firstName,
        string $lastName,
        ?string $employeeCode = null,
        ?string $phone = null,
        ?string $baseLocation = null,
        bool $isActive = true,
        AccountStatus $accountStatus = AccountStatus::ACTIVE,
        ?string $requestedRole = null,
        ?string $companyName = null,
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (
                role_id,
                email,
                password_hash,
                first_name,
                last_name,
                employee_code,
                phone,
                base_location,
                company_name,
                is_active,
                account_status,
                requested_role
             ) VALUES (
                :role_id,
                :email,
                :password_hash,
                :first_name,
                :last_name,
                :employee_code,
                :phone,
                :base_location,
                :company_name,
                :is_active,
                :account_status,
                :requested_role
             ) RETURNING id'
        );

        $stmt->bindValue(':role_id', $roleId, PDO::PARAM_INT);
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':password_hash', $passwordHash);
        $stmt->bindValue(':first_name', $firstName);
        $stmt->bindValue(':last_name', $lastName);
        $stmt->bindValue(
            ':employee_code',
            $employeeCode,
            $employeeCode === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $stmt->bindValue(':phone', $phone, $phone === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(
            ':base_location',
            $baseLocation,
            $baseLocation === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $stmt->bindValue(
            ':company_name',
            $companyName,
            $companyName === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $stmt->bindValue(':is_active', $isActive ? 'true' : 'false');
        $stmt->bindValue(':account_status', $accountStatus->value);
        $stmt->bindValue(
            ':requested_role',
            $requestedRole,
            $requestedRole === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function rejectPendingAccount(int $id, string $reason): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE users
             SET account_status = 'REJECTED',
                 rejection_reason = :reason,
                 is_active = FALSE,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND account_status = 'PENDING'
             RETURNING id"
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':reason', $reason);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    public function setBlocked(int $id, bool $blocked): bool
    {
        return $this->setAccountStatus($id, $blocked ? AccountStatus::BLOCKED : AccountStatus::ACTIVE);
    }

    public function setAccountStatus(int $id, AccountStatus $status, ?string $reason = null): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET account_status = :account_status,
                 is_active = :is_active,
                 rejection_reason = :rejection_reason,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id
             RETURNING id'
        );
        $stmt->bindValue(':account_status', $status->value);
        $stmt->bindValue(':is_active', $status === AccountStatus::ACTIVE ? 'true' : 'false');
        $rejectionReason = $status === AccountStatus::REJECTED ? $reason : null;
        $stmt->bindValue(':rejection_reason', $rejectionReason, $rejectionReason === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    public function countReportedTickets(int $id): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)::int FROM tickets WHERE reported_by = :id'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function delete(int $id, ?int $reassignToUserId = null): bool
    {
        $this->pdo->beginTransaction();

        try {
            if ($reassignToUserId !== null) {
                $reassignStmt = $this->pdo->prepare(
                    'UPDATE tickets
                     SET reported_by = :reassign_to
                     WHERE reported_by = :id'
                );
                $reassignStmt->bindValue(':reassign_to', $reassignToUserId, PDO::PARAM_INT);
                $reassignStmt->bindValue(':id', $id, PDO::PARAM_INT);
                $reassignStmt->execute();
            }

            $deleteStmt = $this->pdo->prepare(
                'DELETE FROM users WHERE id = :id RETURNING id'
            );
            $deleteStmt->bindValue(':id', $id, PDO::PARAM_INT);
            $deleteStmt->execute();

            $deleted = $deleteStmt->fetchColumn() !== false;

            if ($deleted) {
                $this->pdo->commit();
            } else {
                $this->pdo->rollBack();
            }

            return $deleted;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @param array{name: string, address: string, city: string, latitude: float, longitude: float}|null $newClient
     */
    public function activatePendingAccount(
        int $id,
        string $roleName,
        ?int $clientId = null,
        ?array $newClient = null,
    ): bool {
        $roleId = $this->findRoleIdByName($roleName);
        if ($roleId === null) {
            return false;
        }

        $this->pdo->beginTransaction();

        try {
            $resolvedClientId = null;

            if ($roleName === 'REPORTER') {
                if ($newClient !== null) {
                    $resolvedClientId = (new ClientRepository($this->pdo))->create(
                        $newClient['name'],
                        $newClient['address'],
                        $newClient['city'],
                        $newClient['latitude'],
                        $newClient['longitude'],
                    );
                } else {
                    $resolvedClientId = $clientId;
                }

                if ($resolvedClientId === null) {
                    $this->pdo->rollBack();

                    return false;
                }
            }

            $stmt = $this->pdo->prepare(
                "UPDATE users
                 SET role_id = :role_id,
                     client_id = :client_id,
                     account_status = 'ACTIVE',
                     is_active = TRUE,
                     rejection_reason = NULL,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND account_status = 'PENDING'
                 RETURNING id"
            );
            $stmt->bindValue(':role_id', $roleId, PDO::PARAM_INT);
            $stmt->bindValue(
                ':client_id',
                $resolvedClientId,
                $resolvedClientId === null ? PDO::PARAM_NULL : PDO::PARAM_INT
            );
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->fetchColumn() === false) {
                $this->pdo->rollBack();

                return false;
            }

            $this->pdo->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function updateTechnicianBaseCoordinates(int $technicianId, float $latitude, float $longitude): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE users u
             SET base_latitude = :base_latitude,
                 base_longitude = :base_longitude,
                 last_latitude = :last_latitude,
                 last_longitude = :last_longitude,
                 last_seen_at = CURRENT_TIMESTAMP,
                 updated_at = CURRENT_TIMESTAMP
             WHERE u.id = :id
               AND u.role_id = (SELECT id FROM roles WHERE name = 'TECHNICIAN')
             RETURNING u.id"
        );
        $latitudeValue = number_format($latitude, 6, '.', '');
        $longitudeValue = number_format($longitude, 6, '.', '');
        $stmt->bindValue(':base_latitude', $latitudeValue);
        $stmt->bindValue(':base_longitude', $longitudeValue);
        $stmt->bindValue(':last_latitude', $latitudeValue);
        $stmt->bindValue(':last_longitude', $longitudeValue);
        $stmt->bindValue(':id', $technicianId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    public function moveTechnicianToTicketClient(int $technicianId, int $ticketId): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE users u
             SET last_latitude = c.latitude,
                 last_longitude = c.longitude,
                 last_seen_at = CURRENT_TIMESTAMP,
                 updated_at = CURRENT_TIMESTAMP
             FROM tickets t
             JOIN assets a ON a.id = t.asset_id
             JOIN clients c ON c.id = a.client_id
             WHERE u.id = :technician_id
               AND u.role_id = (SELECT id FROM roles WHERE name = 'TECHNICIAN')
               AND t.id = :ticket_id
               AND t.assigned_to = u.id
               AND t.status IN ('OPEN', 'IN_PROGRESS')
               AND c.latitude IS NOT NULL
               AND c.longitude IS NOT NULL
             RETURNING u.id"
        );
        $stmt->bindValue(':technician_id', $technicianId, PDO::PARAM_INT);
        $stmt->bindValue(':ticket_id', $ticketId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @return array<string, int>
     */
    public function getStats(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                COUNT(*)::int AS total,
                COUNT(*) FILTER (WHERE r.name = 'TECHNICIAN' AND u.account_status = 'ACTIVE')::int AS active_technicians,
                COUNT(*) FILTER (WHERE r.name = 'ADMIN' AND u.account_status = 'ACTIVE')::int AS active_admins,
                COUNT(*) FILTER (WHERE u.account_status = 'PENDING')::int AS pending_accounts
             FROM users u
             JOIN roles r ON r.id = u.role_id"
        );
        $stmt->execute();

        /** @var array<string, int> $row */
        $row = $stmt->fetch() ?: [];

        return $row;
    }
}
