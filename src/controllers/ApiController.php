<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AccountStatus;
use App\Model\User;
use App\Repository\UserRepositoryInterface;
use JsonException;

final class ApiController extends AppController
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
    ) {
    }

    public function users(): void
    {
        if (!$this->requireAdminApi()) {
            return;
        }

        $users = array_map(
            fn (User $user): array => $this->serializeUser($user),
            $this->userRepository->findAll(),
        );

        $this->renderJson($users);
    }

    public function block(int $id, ?string $rawBody = null): void
    {
        if (!$this->requireAdminApi()) {
            return;
        }

        if (!$this->requireCsrfHeader()) {
            return;
        }

        if ($id <= 0) {
            $this->renderJson(['error' => 'Bad Request'], 400);

            return;
        }

        $payload = $this->decodeBody($rawBody);
        if (!is_array($payload) || !array_key_exists('blocked', $payload) || !is_bool($payload['blocked'])) {
            $this->renderJson(['error' => 'Bad Request'], 400);

            return;
        }

        $blocked = $payload['blocked'];
        $currentUserId = (int) ($_SESSION['user_id'] ?? 0);

        if ($blocked && $id === $currentUserId) {
            $this->renderJson(['error' => 'Cannot block your own account'], 400);

            return;
        }

        if (!$this->userRepository->setBlocked($id, $blocked)) {
            $this->renderJson(['error' => 'Not Found'], 404);

            return;
        }

        $user = $this->userRepository->findById($id);
        if ($user === null) {
            $this->renderJson(['error' => 'Not Found'], 404);

            return;
        }

        $this->renderJson($this->serializeUser($user));
    }

    public function status(int $id, ?string $rawBody = null): void
    {
        if (!$this->requireAdminApi()) {
            return;
        }

        if (!$this->requireCsrfHeader()) {
            return;
        }

        if ($id <= 0) {
            $this->renderJson(['error' => 'Bad Request'], 400);

            return;
        }

        $payload = $this->decodeBody($rawBody);
        if (!is_array($payload) || !isset($payload['status']) || !is_string($payload['status'])) {
            $this->renderJson(['error' => 'Bad Request'], 400);

            return;
        }

        $status = AccountStatus::tryFrom($payload['status']);
        if ($status === null) {
            $this->renderJson(['error' => 'Bad Request'], 400);

            return;
        }

        $reason = null;
        if ($status === AccountStatus::REJECTED) {
            $rawReason = $payload['reason'] ?? null;
            if (!is_string($rawReason)) {
                $this->renderJson(['error' => 'Bad Request'], 400);

                return;
            }

            $reason = trim($rawReason);
            if ($reason === '' || strlen($reason) > 500) {
                $this->renderJson(['error' => 'Bad Request'], 400);

                return;
            }
        }

        $currentUserId = (int) ($_SESSION['user_id'] ?? 0);
        if ($id === $currentUserId && $status !== AccountStatus::ACTIVE) {
            $this->renderJson(['error' => 'Cannot change your own account status'], 400);

            return;
        }

        if (!$this->userRepository->setAccountStatus($id, $status, $reason)) {
            $this->renderJson(['error' => 'Not Found'], 404);

            return;
        }

        $user = $this->userRepository->findById($id);
        if ($user === null) {
            $this->renderJson(['error' => 'Not Found'], 404);

            return;
        }

        $this->renderJson($this->serializeUser($user));
    }

    public function delete(int $id, ?string $rawBody = null): void
    {
        if (!$this->requireAdminApi()) {
            return;
        }

        if (!$this->requireCsrfHeader()) {
            return;
        }

        if ($id <= 0) {
            $this->renderJson(['error' => 'Bad Request'], 400);

            return;
        }

        $currentUserId = (int) ($_SESSION['user_id'] ?? 0);
        if ($id === $currentUserId) {
            $this->renderJson(['error' => 'Cannot delete your own account'], 400);

            return;
        }

        if ($this->userRepository->findById($id) === null) {
            $this->renderJson(['error' => 'Not Found'], 404);

            return;
        }

        $reassignToUserId = null;
        if ($this->userRepository->countReportedTickets($id) > 0) {
            $payload = $this->decodeBody($rawBody);
            if (!is_array($payload) || !array_key_exists('reassignToUserId', $payload) || $payload['reassignToUserId'] === null) {
                $this->renderJson(['error' => 'Tickets must be reassigned before deleting the user'], 409);

                return;
            }

            $target = $payload['reassignToUserId'];
            if (!is_int($target) || $target <= 0 || $target === $id) {
                $this->renderJson(['error' => 'Bad Request'], 400);

                return;
            }

            if ($this->userRepository->findById($target) === null) {
                $this->renderJson(['error' => 'Bad Request'], 400);

                return;
            }

            $reassignToUserId = $target;
        }

        if (!$this->userRepository->delete($id, $reassignToUserId)) {
            $this->renderJson(['error' => 'Not Found'], 404);

            return;
        }

        http_response_code(204);
    }

    private function requireCsrfHeader(): bool
    {
        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!is_string($csrfToken) || !$this->isCsrfTokenValid($csrfToken)) {
            $this->renderJson(['error' => 'Forbidden'], 403);

            return false;
        }

        return true;
    }

    private function requireAdminApi(): bool
    {
        if (!isset($_SESSION['user_id'])) {
            $this->renderJson(['error' => 'Unauthorized'], 401);

            return false;
        }

        if (($_SESSION['role'] ?? null) !== 'ADMIN') {
            $this->renderJson(['error' => 'Forbidden'], 403);

            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeBody(?string $rawBody): ?array
    {
        if ($rawBody === null) {
            $rawBody = file_get_contents('php://input');
        }

        if (!is_string($rawBody) || $rawBody === '') {
            return null;
        }

        try {
            $decoded = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @return array{id: int, name: string, email: string, role: string, isBlocked: bool}
     */
    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->fullName(),
            'email' => $user->email,
            'role' => $user->roleName,
            'isBlocked' => $user->accountStatus !== AccountStatus::ACTIVE,
        ];
    }
}
