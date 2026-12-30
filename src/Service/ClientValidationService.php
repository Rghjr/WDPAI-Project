<?php

declare(strict_types=1);

namespace App\Service;

final class ClientValidationService
{
    /**
     * @param array<string, mixed> $input
     * @return array{
     *     errors: array<string, string>,
     *     values: array{name: string, address: string, city: string, latitude: float, longitude: float}
     * }
     */
    public function validate(array $input): array
    {
        $errors = [];

        $name = $this->validatedText(
            $input['name'] ?? '',
            'name',
            150,
            $errors,
            t('validation.client.name'),
        );
        $address = $this->validatedText(
            $input['address'] ?? '',
            'address',
            200,
            $errors,
            t('validation.client.address'),
        );
        $city = $this->validatedText(
            $input['city'] ?? '',
            'city',
            100,
            $errors,
            t('validation.client.city'),
        );
        $latitude = $this->validatedCoordinate(
            $input['latitude'] ?? '',
            'latitude',
            -90.0,
            90.0,
            $errors,
            t('validation.client.latitude'),
        );
        $longitude = $this->validatedCoordinate(
            $input['longitude'] ?? '',
            'longitude',
            -180.0,
            180.0,
            $errors,
            t('validation.client.longitude'),
        );

        return [
            'errors' => $errors,
            'values' => [
                'name' => $name,
                'address' => $address,
                'city' => $city,
                'latitude' => $latitude ?? 0.0,
                'longitude' => $longitude ?? 0.0,
            ],
        ];
    }

    /**
     * @param array<string, string> $errors
     */
    private function validatedText(
        mixed $value,
        string $field,
        int $maxLength,
        array &$errors,
        string $message,
    ): string {
        $text = is_string($value) ? trim($value) : '';
        $length = preg_match_all('/./u', $text);

        if ($length === false || $length === 0 || $length > $maxLength) {
            $errors[$field] = $message;
        }

        return $text;
    }

    /**
     * @param array<string, string> $errors
     */
    private function validatedCoordinate(
        mixed $value,
        string $field,
        float $min,
        float $max,
        array &$errors,
        string $message,
    ): ?float {
        $text = is_string($value) ? trim($value) : '';

        if ($text === '' || preg_match('/^[+-]?\d+(?:\.\d+)?$/', $text) !== 1) {
            $errors[$field] = $message;

            return null;
        }

        $number = (float) $text;

        if (!is_finite($number) || $number < $min || $number > $max) {
            $errors[$field] = $message;

            return null;
        }

        return $number;
    }
}
