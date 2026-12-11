<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UserRepository;

final class SecurityController extends AppController
{
    public function __construct(
        private UserRepository $userRepository,
    ) {
    }

    public function login(): void
    {
        if (!$this->isPost()) {
            $this->renderLogin();

            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!is_string($csrfToken) || !$this->isCsrfTokenValid($csrfToken)) {
            http_response_code(403);
            $this->renderLogin('Nieprawidłowy e-mail lub hasło.');

            return;
        }

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $user = is_string($email) && is_string($password)
            ? $this->userRepository->findAuthByEmail($email)
            : null;

        if (
            $user === null
            || !isset($user['password_hash'], $user['id'], $user['first_name'], $user['role_name'])
            || !is_string($user['password_hash'])
            || !password_verify($password, $user['password_hash'])
        ) {
            $this->renderLogin('Nieprawidłowy e-mail lub hasło.');

            return;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = (string) $user['first_name'];
        $_SESSION['role'] = (string) $user['role_name'];

        $this->redirect('/');
    }

    public function logout(): void
    {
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
