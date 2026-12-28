<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\AccountStatus;
use App\Model\User;
use App\Model\UserCredentials;

interface UserRepositoryInterface
{
    /**
     * @return array<int, User>
     */
    public function findAll(): array;

    /**
     * @return array<int, User>
     */
    public function findPending(): array;

    public function findDefaultTechnician(): ?User;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findTechnicianLocations(?int $technicianId = null): array;

    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    public function existsByEmail(string $email): bool;

    public function findCredentialsByEmail(string $email): ?UserCredentials;

    public function findRoleIdByName(string $roleName): ?int;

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
    ): int;

    public function rejectPendingAccount(int $id, string $reason): bool;

    public function setBlocked(int $id, bool $blocked): bool;

    public function setAccountStatus(int $id, AccountStatus $status, ?string $reason = null): bool;

    public function countReportedTickets(int $id): int;

    public function delete(int $id, ?int $reassignToUserId = null): bool;

    /**
     * @param array{name: string, address: string, city: string, latitude: float, longitude: float}|null $newClient
     */
    public function activatePendingAccount(
        int $id,
        string $roleName,
        ?int $clientId = null,
        ?array $newClient = null,
    ): bool;

    public function updateTechnicianBaseCoordinates(int $technicianId, float $latitude, float $longitude): bool;

    public function moveTechnicianToTicketClient(int $technicianId, int $ticketId): bool;

    /**
     * @return array<string, int>
     */
    public function getStats(): array;
}
