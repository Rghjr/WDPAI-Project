<?php

declare(strict_types=1);

/**
 * @return list<string>
 */
function supportedLanguages(): array
{
    return ['pl', 'en'];
}

function currentLanguage(): string
{
    $language = $_SESSION['lang'] ?? null;

    return is_string($language) && in_array($language, supportedLanguages(), true)
        ? $language
        : 'pl';
}

/**
 * @param array<string, string|int> $replacements
 */
function t(string $key, array $replacements = []): string
{
    static $catalogs = [];

    $language = currentLanguage();

    if (!array_key_exists($language, $catalogs)) {
        $catalogs[$language] = [];
        $path = dirname(__DIR__) . '/lang/' . $language . '.php';

        if (is_file($path)) {
            $catalog = require $path;
            if (is_array($catalog)) {
                $catalogs[$language] = $catalog;
            }
        }
    }

    $message = $catalogs[$language][$key] ?? null;
    if (!is_string($message)) {
        return $key;
    }

    if ($replacements === []) {
        return $message;
    }

    $pairs = [];
    foreach ($replacements as $name => $value) {
        $pairs[':' . $name] = (string) $value;
    }

    return strtr($message, $pairs);
}

/**
 * @param array<string, string> $messages JavaScript key => translation catalog key
 */
function jsTranslations(array $messages): string
{
    $translated = [];
    foreach ($messages as $key => $catalogKey) {
        $translated[$key] = t($catalogKey);
    }

    $json = json_encode(
        $translated,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
    );

    return htmlspecialchars($json, ENT_QUOTES, 'UTF-8');
}
