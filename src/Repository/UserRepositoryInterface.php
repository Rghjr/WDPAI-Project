<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;
use App\Model\UserCredentials;

interface UserRepositoryInterface
{
    /**
     * @return array<int, User>
     */
    public function findAll(): array;

    public function findDefaultTechnician(): ?User;

    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    public function existsByEmail(string $email): bool;

    public function findCredentialsByEmail(string $email): ?UserCredentials;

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
    ): int;

    /**
     * @return array<string, int>
     */
    public function getStats(): array;
}
