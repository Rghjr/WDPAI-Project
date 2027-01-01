<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\TicketRepository;
use App\Repository\UserRepository;

abstract class AppController
{
    public const REMEMBER_ME_LIFETIME = 2592000;

    protected ?UserRepository $accessUserRepository = null;

    protected function render(string $template, array $variables = []): void
    {
        $templatePath = dirname(__DIR__, 2) . '/public/views/' . $template . '.html.php';
        $layoutPath = dirname(__DIR__, 2) . '/public/views/layout.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        if (isset($_SESSION['user_id']) && !array_key_exists('openTicketCount', $variables)) {
            try {
                $isReporter = $this->isReporter();
                $isTechnician = $this->isTechnician();
                $reporterClientId = $isReporter ? $this->currentReporterClientId() : null;
                $technicianId = $isTechnician ? $this->currentTechnicianId() : null;
                if (($isReporter && $reporterClientId === null) || ($isTechnician && $technicianId === null)) {
                    $variables['openTicketCount'] = 0;
                } else {
                    $variables['openTicketCount'] = (new TicketRepository())->countOpen($reporterClientId, $technicianId);
                }
            } catch (\Throwable) {
                $variables['openTicketCount'] = 0;
            }
        }

        extract($variables, EXTR_SKIP);
        ob_start();
        require $templatePath;
        $content = (string) ob_get_clean();

        if (str_starts_with(strtolower(ltrim($content)), '<!doctype')) {
            echo $content;

            return;
        }

        require $layoutPath;
    }

    protected function renderJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }

    protected function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    protected function isCsrfTokenValid(string $token): bool
    {
        return isset($_SESSION['csrf_token'])
            && is_string($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    protected function appEnvironment(): string
    {
        $value = getenv('APP_ENV');

        if (!is_string($value) || $value === '') {
            $value = $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? 'development';
        }

        return is_string($value) ? $value : 'development';
    }

    protected function requireLogin(): void
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }
    }

    protected function isReporter(): bool
    {
        return ($_SESSION['role'] ?? '') === 'REPORTER';
    }

    protected function currentReporterClientId(): ?int
    {
        if (!$this->isReporter()) {
            return null;
        }

        $userId = $_SESSION['user_id'] ?? null;
        if (!is_int($userId)) {
            return null;
        }

        return ($this->accessUserRepository ?? new UserRepository())->findById($userId)?->clientId;
    }

    protected function reporterClientIdOrFail(): ?int
    {
        if (!$this->isReporter()) {
            return null;
        }

        $clientId = $this->currentReporterClientId();
        if ($clientId === null) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => t('page_title.no_company')]);
            exit;
        }

        return $clientId;
    }

    protected function isTechnician(): bool
    {
        return ($_SESSION['role'] ?? '') === 'TECHNICIAN';
    }

    protected function currentTechnicianId(): ?int
    {
        if (!$this->isTechnician()) {
            return null;
        }

        $userId = $_SESSION['user_id'] ?? null;

        return is_int($userId) ? $userId : null;
    }

    protected function technicianIdOrFail(): ?int
    {
        if (!$this->isTechnician()) {
            return null;
        }

        $technicianId = $this->currentTechnicianId();
        if ($technicianId === null) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => t('page_title.forbidden')]);
            exit;
        }

        return $technicianId;
    }

    protected function requireRole(string ...$roles): void
    {
        $this->requireLogin();

        $role = $_SESSION['role'] ?? null;

        if (!is_string($role) || !in_array($role, $roles, true)) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => t('page_title.forbidden')]);
            exit;
        }
    }

    protected function validateCsrfOrFail(string $token, callable $onCsrfFail): bool
    {
        if (!is_string($token) || !$this->isCsrfTokenValid($token)) {
            http_response_code(403);
            $onCsrfFail();

            return false;
        }

        return true;
    }

    protected function readFormFields(array $fields): array
    {
        $values = [];
        foreach ($fields as $field) {
            $value = $_POST[$field] ?? '';
            $values[$field] = is_string($value) ? $value : '';
        }

        return $values;
    }
}
