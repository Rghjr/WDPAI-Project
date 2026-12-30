<?php

declare(strict_types=1);

namespace App\Controller;

final class LanguageController extends AppController
{
    public function change(string $code): void
    {
        if (!in_array($code, supportedLanguages(), true)) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.not_found')]);

            return;
        }

        $_SESSION['lang'] = $code;
        $this->redirect($this->resolveRedirectTarget());
    }

    private function resolveRedirectTarget(): string
    {
        $redirect = $_GET['redirect'] ?? '';
        if (is_string($redirect) && $this->isLocalPath($redirect)) {
            return $redirect;
        }

        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if (is_string($referer) && $referer !== '') {
            $parts = parse_url($referer);
            if (is_array($parts)) {
                $refererHost = $parts['host'] ?? '';
                $requestHost = $_SERVER['HTTP_HOST'] ?? '';
                $requestHostName = is_string($requestHost)
                    ? parse_url('http://' . $requestHost, PHP_URL_HOST)
                    : null;

                if ($refererHost !== '' && is_string($requestHostName) && $refererHost === $requestHostName) {
                    $path = $parts['path'] ?? '/';
                    $query = isset($parts['query']) ? '?' . $parts['query'] : '';
                    $candidate = $path . $query;

                    if ($this->isLocalPath($candidate)) {
                        return $candidate;
                    }
                }
            }
        }

        return '/';
    }

    private function isLocalPath(string $path): bool
    {
        return $path !== ''
            && str_starts_with($path, '/')
            && !str_starts_with($path, '//')
            && !str_contains($path, '\\')
            && !str_contains($path, "\r")
            && !str_contains($path, "\n");
    }
}
