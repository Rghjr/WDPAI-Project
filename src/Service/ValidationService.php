<?php

declare(strict_types=1);

namespace App\Service;

use Closure;

final class ValidationService
{
    private ?Closure $uniqueChecker = null;

    public function setUniqueChecker(callable $checker): void
    {
        $this->uniqueChecker = Closure::fromCallable($checker);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string|array<int, string>> $rules
     * @return array<string, array<int, string>>
     */
    public function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? '';

            foreach ((array) $fieldRules as $rule) {
                $error = $this->validateRule($field, $value, $rule, $data);
                if ($error !== null) {
                    $errors[$field][] = $error;
                }
            }
        }

        return $errors;
    }

    /**
     * @param mixed $value
     * @param array<string, mixed> $data
     */
    private function validateRule(string $field, mixed $value, string $rule, array $data): ?string
    {
        if ($rule === 'required') {
            if (!is_string($value) || trim($value) === '') {
                return 'Pole "' . $field . '" jest wymagane.';
            }

            return null;
        }

        if ($rule === 'email') {
            if (is_string($value) && trim($value) !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                return 'Pole "' . $field . '" musi być poprawnym adresem e-mail.';
            }

            return null;
        }

        if (preg_match('/^minLength:(\d+)$/', $rule, $match) === 1) {
            $min = (int) $match[1];
            $length = is_string($value) ? strlen(trim($value)) : 0;
            if ($length < $min) {
                return 'Pole "' . $field . '" musi mieć przynajmniej ' . $min . ' znaków.';
            }

            return null;
        }

        if (preg_match('/^maxLength:(\d+)$/', $rule, $match) === 1) {
            $max = (int) $match[1];
            $length = is_string($value) ? strlen(trim($value)) : 0;
            if ($length > $max) {
                return 'Pole "' . $field . '" może mieć maksymalnie ' . $max . ' znaków.';
            }

            return null;
        }

        if (preg_match('/^matches:(\w+)$/', $rule, $match) === 1) {
            $otherField = $match[1];
            if (!isset($data[$otherField]) || $data[$otherField] !== $value) {
                return 'Pole "' . $field . '" musi być identyczne z polem "' . $otherField . '".';
            }

            return null;
        }

        if (preg_match('/^in:(.+)$/', $rule, $match) === 1) {
            $allowed = explode(',', $match[1]);
            if (!in_array($value, $allowed, true)) {
                return 'Pole "' . $field . '" musi mieć jedną z wartości: ' . implode(', ', $allowed) . '.';
            }

            return null;
        }

        if ($rule === 'unique') {
            if ($this->uniqueChecker !== null) {
                if (!($this->uniqueChecker)($value)) {
                    return 'Podana wartość już istnieje w systemie.';
                }
            } else {
                return 'Pole "' . $field . '" musi być unikalne.';
            }
        }

        return null;
    }
}
