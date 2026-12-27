<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AccountStatus;
use App\Model\User;
use App\Repository\UserRepositoryInterface;

final class ApiController extends AppController
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
    ) {
    }

    public function users(): void
    {
        if (!isset($_SESSION['user_id'])) {
            $this->renderJson(['error' => 'Unauthorized'], 401);

            return;
        }

        if (($_SESSION['role'] ?? null) !== 'ADMIN') {
            $this->renderJson(['error' => 'Forbidden'], 403);

            return;
        }

        $users = array_map(
            static fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->fullName(),
                'email' => $user->email,
                'role' => $user->roleName,
                'isBlocked' => $user->accountStatus !== AccountStatus::ACTIVE,
            ],
            $this->userRepository->findAll(),
        );

        $this->renderJson($users);
    }
}
