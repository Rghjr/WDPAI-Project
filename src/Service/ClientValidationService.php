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
            'Nazwa firmy jest wymagana i może mieć maksymalnie 150 znaków.',
        );
        $address = $this->validatedText(
            $input['address'] ?? '',
            'address',
            200,
            $errors,
            'Adres jest wymagany i może mieć maksymalnie 200 znaków.',
        );
        $city = $this->validatedText(
            $input['city'] ?? '',
            'city',
            100,
            $errors,
            'Miasto jest wymagane i może mieć maksymalnie 100 znaków.',
        );
        $latitude = $this->validatedCoordinate(
            $input['latitude'] ?? '',
            'latitude',
            -90.0,
            90.0,
            $errors,
            'Podaj szerokość geograficzną z zakresu od -90 do 90.',
        );
        $longitude = $this->validatedCoordinate(
            $input['longitude'] ?? '',
            'longitude',
            -180.0,
            180.0,
            $errors,
            'Podaj długość geograficzną z zakresu od -180 do 180.',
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
