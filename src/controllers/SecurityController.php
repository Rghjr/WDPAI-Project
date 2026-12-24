<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AccountStatus;
use App\Repository\LoginAttemptRepository;
use App\Repository\PasswordResetTokenRepository;
use App\Repository\UserRepositoryInterface;
use App\Service\LoginThrottle;
use App\Service\MailService;
use App\Service\PasswordResetService;
use App\Service\ValidationService;
use PDOException;
use Throwable;

final class SecurityController extends AppController
{
    private ValidationService $validationService;
    private MailService $mailService;
    private LoginThrottle $loginThrottle;
    private PasswordResetService $passwordResetService;

    public function __construct(
        private UserRepositoryInterface $userRepository,
        ?ValidationService $validationService = null,
        ?MailService $mailService = null,
        ?LoginThrottle $loginThrottle = null,
        ?PasswordResetService $passwordResetService = null,
    ) {
        $this->validationService = $validationService ?? new ValidationService();
        $this->mailService = $mailService ?? new MailService();
        $this->loginThrottle = $loginThrottle ?? new LoginThrottle(new LoginAttemptRepository());
        $this->passwordResetService = $passwordResetService ?? new PasswordResetService(
            $userRepository,
            new PasswordResetTokenRepository(),
            $this->mailService,
        );
    }

    public function login(): void
    {
        if (!$this->isPost()) {
            $this->renderLogin(
                registered: isset($_GET['registered']) && $_GET['registered'] === '1',
                reset: isset($_GET['reset']) && $_GET['reset'] === '1',
            );

            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail(is_string($csrfToken) ? $csrfToken : '', function () {
            $this->renderLogin('Nieprawidłowy e-mail lub hasło.');
        })) {

            return;
        }

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $emailValue = is_string($email) ? $email : '';
        $passwordValue = is_string($password) ? $password : '';
        $ip = $this->clientIp();

        $blockedResult = $this->loginThrottle->checkBlocked($emailValue, $ip);
        if ($blockedResult !== null) {
            $this->renderTooManyAttempts($blockedResult['retry_after'], $emailValue);

            return;
        }

        $credentials = is_string($email) && is_string($password)
            ? $this->userRepository->findCredentialsByEmail($emailValue)
            : null;

        if (
            $credentials === null
            || !password_verify($passwordValue, $credentials->passwordHash)
            || !$credentials->accountStatus->canLogin()
        ) {
            $this->renderFailedLogin($emailValue, $ip);

            return;
        }

        $user = $this->userRepository->findById($credentials->id);

        if ($user === null) {
            $this->renderFailedLogin($emailValue, $ip);

            return;
        }

        $this->loginThrottle->checkAndRecordAttempt($emailValue, $ip, true);

        $rememberValue = $_POST['remember'] ?? '';
        $remember = is_string($rememberValue) && $rememberValue !== '' && $rememberValue !== '0';

        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->id;
        $_SESSION['user_name'] = $user->firstName;
        $_SESSION['role'] = $user->roleName;
        $_SESSION['remember_me'] = $remember;

        if ($remember) {
            $cookieParameters = session_get_cookie_params();
            setcookie(session_name(), session_id(), [
                'expires' => time() + self::REMEMBER_ME_LIFETIME,
                'path' => $cookieParameters['path'],
                'domain' => $cookieParameters['domain'],
                'secure' => $cookieParameters['secure'],
                'httponly' => $cookieParameters['httponly'],
                'samesite' => $cookieParameters['samesite'] ?? 'Lax',
            ]);
        }

        $this->redirect('/');
    }

    public function register(): void
    {
        if (!$this->isPost()) {
            $this->renderRegister();

            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';
        $data = $this->readFormFields([
            'first_name',
            'last_name',
            'email',
            'company_name',
            'requested_role',
            'password',
            'password_confirm',
        ]);
        $old = [
            'first_name' => trim($data['first_name']),
            'last_name' => trim($data['last_name']),
            'email' => trim($data['email']),
            'company_name' => trim($data['company_name']),
            'requested_role' => $data['requested_role'],
        ];

        if (!$this->validateCsrfOrFail(is_string($csrfToken) ? $csrfToken : '', function () use ($old): void {
            $this->renderRegister(['form' => 'Nieprawidłowy token bezpieczeństwa. Odśwież formularz i spróbuj ponownie.'], $old);
        })) {
            return;
        }

        $input = $old + [
            'password' => $data['password'],
            'password_confirm' => $data['password_confirm'],
        ];
        $requestsReporterRole = $old['requested_role'] === 'REPORTER';

        $validationErrors = $this->validationService->validate($input, [
            'first_name' => ['required', 'maxLength:80'],
            'last_name' => ['required', 'maxLength:80'],
            'email' => ['required', 'email', 'maxLength:150'],
            'company_name' => $requestsReporterRole ? ['required', 'maxLength:150'] : [],
            'requested_role' => ['required', 'in:TECHNICIAN,REPORTER'],
            'password' => ['required', 'minLength:8', 'maxLength:64'],
            'password_confirm' => ['required', 'matches:password'],
        ]);
        $errors = array_map(
            static fn (array $messages): string => implode(' ', $messages),
            $validationErrors,
        );

        if ($errors !== []) {
            http_response_code(422);
            $this->renderRegister($errors, $old);

            return;
        }

        $existingCredentials = $this->userRepository->findCredentialsByEmail($old['email']);
        if ($existingCredentials !== null) {
            if ($existingCredentials->accountStatus === AccountStatus::PENDING) {
                $existingUser = $this->userRepository->findById($existingCredentials->id);
                try {
                    $this->mailService->sendWelcomeEmail(
                        $existingUser?->email ?? $old['email'],
                        $existingUser?->firstName ?? $old['first_name'],
                    );
                } catch (Throwable $exception) {
                    $reason = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
                    error_log(sprintf(
                        'Nie udało się ponownie wysłać e-maila powitalnego na adres %s: %s',
                        $old['email'],
                        $reason,
                    ));
                }
            }

            $this->redirect('/login?registered=1');
        }

        $roleId = $this->userRepository->findRoleIdByName('REPORTER');
        if ($roleId === null) {
            http_response_code(500);
            $this->renderRegister(
                ['form' => 'Nie udało się przyjąć rejestracji. Spróbuj ponownie później.'],
                $old,
            );

            return;
        }

        try {
            $this->userRepository->create(
                roleId: $roleId,
                email: $old['email'],
                passwordHash: password_hash($input['password'], PASSWORD_DEFAULT),
                firstName: $old['first_name'],
                lastName: $old['last_name'],
                isActive: false,
                accountStatus: AccountStatus::PENDING,
                requestedRole: $old['requested_role'],
                companyName: $requestsReporterRole ? $old['company_name'] : null,
            );
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23505') {
                $this->redirect('/login?registered=1');
            }

            throw $exception;
        }

        try {
            $this->mailService->sendWelcomeEmail($old['email'], $old['first_name']);
        } catch (Throwable $exception) {
            $reason = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
            error_log(sprintf(
                'Nie udało się wysłać e-maila powitalnego na adres %s: %s',
                $old['email'],
                $reason,
            ));
            http_response_code(500);
            $this->renderRegister(
                ['form' => 'Konto zostało utworzone i oczekuje na zatwierdzenie, ale nie udało się wysłać e-maila powitalnego.'],
                $old,
            );

            return;
        }

        $this->redirect('/login?registered=1');
    }

    public function forgotPassword(): void
    {
        if (!$this->isPost()) {
            $this->renderForgotPassword();

            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail(is_string($csrfToken) ? $csrfToken : '', function (): void {
            $this->renderForgotPassword('Nieprawidłowy token bezpieczeństwa. Odśwież formularz i spróbuj ponownie.');
        })) {
            return;
        }

        $emailRaw = $_POST['email'] ?? '';
        $email = is_string($emailRaw) ? trim($emailRaw) : '';

        $validationErrors = $this->validationService->validate(
            ['email' => $email],
            ['email' => ['required', 'email', 'maxLength:150']],
        );

        if ($validationErrors !== []) {
            http_response_code(422);
            $this->renderForgotPassword($this->flattenErrors($validationErrors), $email);

            return;
        }

        try {
            $this->passwordResetService->requestReset($email);
        } catch (Throwable $exception) {
            error_log(sprintf(
                'Nie udało się utworzyć resetu hasła dla adresu %s: %s',
                $email,
                $exception->getMessage(),
            ));
        }

        $this->renderForgotPassword(
            null,
            $email,
            'Jeśli podany adres należy do aktywnego konta, wysłaliśmy na niego link do zmiany hasła. Link jest ważny przez godzinę.',
        );
    }

    public function resetPassword(): void
    {
        if (!$this->isPost()) {
            $token = $_GET['token'] ?? '';
            $tokenValue = is_string($token) ? $token : '';
            $valid = $this->passwordResetService->isTokenValid($tokenValue);
            $this->renderResetPassword(
                error: $valid ? null : 'Link do zmiany hasła jest nieprawidłowy lub wygasł.',
                token: $tokenValue,
                tokenValid: $valid,
            );

            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';
        $tokenRaw = $_POST['token'] ?? '';
        $tokenValue = is_string($tokenRaw) ? $tokenRaw : '';

        if (!$this->validateCsrfOrFail(is_string($csrfToken) ? $csrfToken : '', function () use ($tokenValue): void {
            $this->renderResetPassword(
                error: 'Nieprawidłowy token bezpieczeństwa. Odśwież formularz i spróbuj ponownie.',
                token: $tokenValue,
                tokenValid: $this->passwordResetService->isTokenValid($tokenValue),
            );
        })) {
            return;
        }

        if (!$this->passwordResetService->isTokenValid($tokenValue)) {
            http_response_code(422);
            $this->renderResetPassword(
                error: 'Link do zmiany hasła jest nieprawidłowy lub wygasł.',
                token: $tokenValue,
                tokenValid: false,
            );

            return;
        }

        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';
        $passwordValue = is_string($password) ? $password : '';
        $passwordConfirmValue = is_string($passwordConfirm) ? $passwordConfirm : '';

        $validationErrors = $this->validationService->validate([
            'password' => $passwordValue,
            'password_confirm' => $passwordConfirmValue,
        ], [
            'password' => ['required', 'minLength:8', 'maxLength:64'],
            'password_confirm' => ['required', 'matches:password'],
        ]);

        if ($validationErrors !== []) {
            http_response_code(422);
            $this->renderResetPassword(
                error: null,
                token: $tokenValue,
                tokenValid: true,
                errors: array_map(
                    static fn (array $messages): string => implode(' ', $messages),
                    $validationErrors,
                ),
            );

            return;
        }

        if (!$this->passwordResetService->resetPassword($tokenValue, $passwordValue)) {
            http_response_code(422);
            $this->renderResetPassword(
                error: 'Link do zmiany hasła jest nieprawidłowy lub wygasł.',
                token: $tokenValue,
                tokenValid: false,
            );

            return;
        }

        $this->redirect('/login?reset=1');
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

    private function renderFailedLogin(string $email, string $ip): void
    {
        $blockedResult = $this->loginThrottle->checkAndRecordAttempt($email, $ip, false);
        if ($blockedResult !== null) {
            $this->renderTooManyAttempts($blockedResult['retry_after'], $email);

            return;
        }

        $this->renderLogin('Nieprawidłowy e-mail lub hasło.', false, $email);
    }

    private function renderTooManyAttempts(int $retryAfter, string $email): void
    {
        http_response_code(429);
        header('Retry-After: ' . $retryAfter);
        $this->renderLogin(
            'Zbyt wiele nieudanych prób logowania. Spróbuj ponownie później.',
            false,
            $email,
        );
    }

    private function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        return is_string($ip) && $ip !== '' ? $ip : '0.0.0.0';
    }

    private function renderLogin(
        ?string $error = null,
        bool $registered = false,
        string $email = '',
        bool $reset = false,
    ): void {
        $info = null;
        if ($reset) {
            $info = 'Hasło zostało zmienione. Możesz zalogować się nowym hasłem.';
        } elseif ($registered) {
            $info = 'Rejestracja została przyjęta. Konto oczekuje na zatwierdzenie przez administratora.';
        }

        $this->render('login', [
            'pageTitle' => 'Logowanie do systemu AssetFix AI',
            'csrfToken' => $this->csrfToken(),
            'error' => $error,
            'info' => $info,
            'email' => $email,
            'showDemoAccounts' => $this->appEnvironment() !== 'production',
        ]);
    }

    private function renderForgotPassword(
        ?string $error = null,
        string $email = '',
        ?string $info = null,
    ): void {
        $this->render('forgot-password', [
            'pageTitle' => 'Odzyskiwanie hasła w AssetFix AI',
            'csrfToken' => $this->csrfToken(),
            'error' => $error,
            'info' => $info,
            'email' => $email,
        ]);
    }

    /**
     * @param array<string, string> $errors
     */
    private function renderResetPassword(
        ?string $error,
        string $token,
        bool $tokenValid,
        array $errors = [],
    ): void {
        $this->render('reset-password', [
            'pageTitle' => 'Ustawienie nowego hasła w AssetFix AI',
            'csrfToken' => $this->csrfToken(),
            'error' => $error,
            'token' => $token,
            'tokenValid' => $tokenValid,
            'errors' => $errors,
        ]);
    }

    /**
     * @param array<string, array<int, string>> $errors
     */
    private function flattenErrors(array $errors): string
    {
        return implode(' ', array_map(
            static fn (array $messages): string => implode(' ', $messages),
            $errors,
        ));
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $old
     */
    private function renderRegister(array $errors = [], array $old = []): void
    {
        $this->render('register', [
            'pageTitle' => 'Rejestracja konta w AssetFix AI',
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'old' => $old,
        ]);
    }
}
