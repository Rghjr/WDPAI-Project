<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UserRepositoryInterface;

final class SecurityController extends AppController
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
    ) {
    }

    public function login(): void
    {
        if (!$this->isPost()) {
            $this->renderLogin();

            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail($csrfToken, function () {
            $this->renderLogin('Nieprawidłowy e-mail lub hasło.');
        })) {

            return;
        }

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $credentials = is_string($email) && is_string($password)
            ? $this->userRepository->findCredentialsByEmail($email)
            : null;

        if (
            $credentials === null
            || !password_verify($password, $credentials->passwordHash)
            || !$credentials->accountStatus->canLogin()
        ) {
            $this->renderLogin('Nieprawidłowy e-mail lub hasło.');

            return;
        }

        $user = $this->userRepository->findById($credentials->id);

        if ($user === null) {
            $this->renderLogin('Nieprawidłowy e-mail lub hasło.');

            return;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->id;
        $_SESSION['user_name'] = $user->firstName;
        $_SESSION['role'] = $user->roleName;

        $this->redirect('/');
    }

    public function logout(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/');
        }

        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail(is_string($csrfToken) ? $csrfToken : '', function (): void {
            $this->render('forbidden', ['pageTitle' => 'Nieprawidłowy token bezpieczeństwa']);
        })) {
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $cookieParameters = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $cookieParameters['path'],
                'domain' => $cookieParameters['domain'],
                'secure' => $cookieParameters['secure'],
                'httponly' => $cookieParameters['httponly'],
                'samesite' => $cookieParameters['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();

        $this->redirect('/login');
    }

    private function renderLogin(?string $error = null): void
    {
        $this->render('login', [
            'pageTitle' => 'Logowanie do systemu AssetFix AI',
            'csrfToken' => $this->csrfToken(),
            'error' => $error,
            'showDemoAccounts' => $this->appEnvironment() !== 'production',
        ]);
    }
}
