<?php

declare(strict_types=1);

namespace App\Service;

use CurlHandle;
use Throwable;

final class OllamaClient implements OllamaClientInterface
{
    public const DEFAULT_URL = 'http://ollama:11434';
    public const DEFAULT_MODEL = 'llama3';
    public const TIMEOUT_SECONDS = 90;

    private string $url;
    private string $model;
    private int $timeoutSeconds;

    public function __construct(
        ?string $url = null,
        ?string $model = null,
        int $timeoutSeconds = self::TIMEOUT_SECONDS,
    ) {
        $this->url = rtrim($url ?? self::env('OLLAMA_URL', self::DEFAULT_URL), '/');
        $this->model = $model ?? self::env('OLLAMA_MODEL', self::DEFAULT_MODEL);
        $this->timeoutSeconds = $timeoutSeconds > 0 ? $timeoutSeconds : self::TIMEOUT_SECONDS;
    }

    public static function unavailableMessage(): string
    {
        return t('diagnosis.unavailable');
    }

    public function generate(string $prompt): string
    {
        $payload = json_encode(
            [
                'model' => $this->model,
                'prompt' => $prompt,
                'stream' => false,
            ],
            JSON_UNESCAPED_UNICODE,
        );

        if ($payload === false) {
            return self::unavailableMessage();
        }

        $handle = null;

        try {
            $handle = curl_init($this->url . '/api/generate');
            if ($handle === false) {
                return self::unavailableMessage();
            }

            curl_setopt_array(
                $handle,
                [
                    CURLOPT_POST => true,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
                    CURLOPT_POSTFIELDS => $payload,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => $this->timeoutSeconds,
                ],
            );

            $body = curl_exec($handle);
            $statusCode = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        } catch (Throwable) {
            return self::unavailableMessage();
        } finally {
            if ($handle instanceof CurlHandle) {
                curl_close($handle);
            }
        }

        if (!is_string($body) || $statusCode < 200 || $statusCode >= 300) {
            return self::unavailableMessage();
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return self::unavailableMessage();
        }

        $response = $decoded['response'] ?? null;
        if (!is_string($response) || trim($response) === '') {
            return self::unavailableMessage();
        }

        return trim($response);
    }

    private static function env(string $key, string $default): string
    {
        foreach ([getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null] as $value) {
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return $default;
    }
}
