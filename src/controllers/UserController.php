<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Repository\UserRepositoryInterface;
use App\Service\MailService;
use App\Service\ValidationService;
use Throwable;

final class UserController extends AppController
{
    private ValidationService $validationService;
    private MailService $mailService;

    public function __construct(
        private UserRepositoryInterface $userRepository,
        ?ValidationService $validationService = null,
        ?MailService $mailService = null,
    ) {
        $this->validationService = $validationService ?? new ValidationService();
        $this->mailService = $mailService ?? new MailService();
    }

    // Trasa zwykła: /admin/users (Panel zarządzania zespołem i uprawnieniami)
    public function index(): void
    {
        $this->requireRole('ADMIN');

        $this->render('users', [
            'pageTitle' => 'Zarządzanie Zespołem i Uprawnieniami',
            'users' => $this->userRepository->findAll(),
            'pendingUsers' => $this->userRepository->findPending(),
            'stats' => $this->userRepository->getStats(),
        ]);
    }

    // Trasa z parametrem: /admin/users/{id} (Karta konta użytkownika)
    public function show(int $id): void
    {
        $this->requireRole('ADMIN');

        $user = $this->findUserOrFail($id);
        if ($user === null) {
            return;
        }

        $this->renderUserCard($user);
    }

    // Trasa z parametrem: /admin/users/{id}/reject (Odrzucenie konta PENDING z powodem)
    public function reject(int $id): void
    {
        $this->requireRole('ADMIN');

        $user = $this->findUserOrFail($id);
        if ($user === null) {
            return;
        }

        if (!$user->isPending()) {
            http_response_code(400);
            $this->renderUserCard($user, ['form' => 'Odrzucić można wyłącznie konto oczekujące na aktywację.']);

            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';
        $reasonRaw = $_POST['reason'] ?? '';
        $reason = is_string($reasonRaw) ? trim($reasonRaw) : '';

        if (!$this->validateCsrfOrFail(is_string($csrfToken) ? $csrfToken : '', function () use ($user, $reason): void {
            $this->renderUserCard(
                $user,
                ['form' => 'Nieprawidłowy token bezpieczeństwa. Odśwież formularz i spróbuj ponownie.'],
                $reason,
            );
        })) {
            return;
        }

        $validationErrors = $this->validationService->validate(
            ['reason' => $reason],
            ['reason' => ['required', 'maxLength:500']],
        );

        if ($validationErrors !== []) {
            http_response_code(422);
            $this->renderUserCard(
                $user,
                ['reason' => implode(' ', $validationErrors['reason'] ?? [])],
                $reason,
            );

            return;
        }

        if (!$this->userRepository->rejectPendingAccount($id, $reason)) {
            $freshUser = $this->userRepository->findById($id) ?? $user;
            http_response_code(400);
            $this->renderUserCard(
                $freshUser,
                ['form' => 'Konto nie oczekuje już na aktywację.'],
                $reason,
            );

            return;
        }

        try {
            $this->mailService->sendAccountRejectedEmail($user->email, $user->firstName, $reason);
        } catch (Throwable $exception) {
            $reasonMessage = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
            error_log(sprintf(
                'Nie udało się wysłać e-maila o odrzuceniu konta na adres %s: %s',
                $user->email,
                $reasonMessage,
            ));

            $this->redirect('/admin/users/' . $id . '?mail_failed=1');
        }

        $this->redirect('/admin/users/' . $id . '?rejected=1');
    }

    private function findUserOrFail(int $id): ?User
    {
        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => 'Nieprawidłowe ID użytkownika']);

            return null;
        }

        $user = $this->userRepository->findById($id);
        if ($user === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => 'Nie znaleziono użytkownika']);

            return null;
        }

        return $user;
    }

    /** @param array<string, string> $errors */
    private function renderUserCard(User $user, array $errors = [], string $oldReason = ''): void
    {
        $this->render('user', [
            'pageTitle' => 'Karta konta – ' . $user->fullName(),
            'user' => $user,
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'oldReason' => $oldReason,
            'rejected' => isset($_GET['rejected']) && $_GET['rejected'] === '1',
            'mailFailed' => isset($_GET['mail_failed']) && $_GET['mail_failed'] === '1',
        ]);
    }

    // Trasa zwykła: /profile (Karta profilowa serwisanta i uprawnienia)
    public function profile(): void
    {
        $this->requireLogin();

        $userId = $_SESSION['user_id'];

        if (!is_int($userId)) {
            $this->redirect('/login');
        }

        $user = $this->userRepository->findById($userId);

        $this->render('profile', [
            'pageTitle' => 'Karta Serwisanta – ' . ($user !== null ? $user->fullName() : 'Profil'),
            'user' => $user,
        ]);
    }
}
