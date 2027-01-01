<?php

declare(strict_types=1);

namespace App\Service;

final class BaseLocationService
{
    /**
     * @param array<string, mixed> $input
     * @return array{
     *     errors: array<string, string>,
     *     values: array{latitude: ?float, longitude: ?float}
     * }
     */
    public function validate(array $input): array
    {
        $errors = [];
        $latitude = $this->parseCoordinate(
            $input['latitude'] ?? '',
            -90.0,
            90.0,
            t('validation.base.latitude'),
            $errors,
            'latitude',
        );
        $longitude = $this->parseCoordinate(
            $input['longitude'] ?? '',
            -180.0,
            180.0,
            t('validation.base.longitude'),
            $errors,
            'longitude',
        );

        return [
            'errors' => $errors,
            'values' => [
                'latitude' => $latitude,
                'longitude' => $longitude,
            ],
        ];
    }

    /**
     * @param array<string, string> $errors
     */
    private function parseCoordinate(
        mixed $raw,
        float $min,
        float $max,
        string $label,
        array &$errors,
        string $field,
    ): ?float {
        $value = is_string($raw) ? trim($raw) : '';

        if ($value === '') {
            $errors[$field] = t('validation.base.required', ['label' => $label]);

            return null;
        }

        if (preg_match('/^[+-]?\d+(?:[.,]\d+)?$/', $value) !== 1) {
            $errors[$field] = t('validation.base.number', ['label' => $label]);

            return null;
        }

        $number = (float) str_replace(',', '.', $value);
        if ($number < $min || $number > $max) {
            $errors[$field] = t('validation.base.range', [
                'label' => $label,
                'min' => $this->formatBound($min),
                'max' => $this->formatBound($max),
            ]);

            return null;
        }

        return $number;
    }

    private function formatBound(float $bound): string
    {
        return rtrim(rtrim(number_format($bound, 1, '.', ''), '0'), '.');
    }
}
