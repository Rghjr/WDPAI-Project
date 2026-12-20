<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\ClientRepository;

final class ClientController extends AppController
{
    public function __construct(
        private ClientRepository $clientRepository,
    ) {
    }

    // Trasa zwykła: /clients (Rejestr firm klientów)
    public function index(): void
    {
        $this->requireRole('ADMIN');

        $this->render('clients', [
            'pageTitle' => 'Rejestr Firm Klientów',
            'clients' => $this->clientRepository->findAll(),
        ]);
    }

    // Trasa zwykła: /clients/add
    public function add(): void
    {
        $this->requireRole('ADMIN');

        $this->renderAddClient();
    }

    public function store(): void
    {
        $this->requireRole('ADMIN');

        $old = $this->readFormFields([
            'name',
            'address',
            'city',
            'latitude',
            'longitude',
        ]);
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail(is_string($csrfToken) ? $csrfToken : '', function () use ($old): void {
            $this->renderAddClient(['form' => 'Nieprawidłowy token bezpieczeństwa. Odśwież formularz i spróbuj ponownie.'], $old);
        })) {
            return;
        }

        $validated = $this->validateClientInput();
        $errors = $validated['errors'];

        if ($errors !== []) {
            http_response_code(422);
            $this->renderAddClient($errors, $old);

            return;
        }

        $this->clientRepository->create(
            $validated['name'],
            $validated['address'],
            $validated['city'],
            $validated['latitude'],
            $validated['longitude'],
        );

        $this->redirect('/clients');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateClientInput(): array
    {
        $errors = [];

        $name = $this->validatedText('name', 150, $errors, 'Nazwa firmy jest wymagana i może mieć maksymalnie 150 znaków.');
        $address = $this->validatedText('address', 200, $errors, 'Adres jest wymagany i może mieć maksymalnie 200 znaków.');
        $city = $this->validatedText('city', 100, $errors, 'Miasto jest wymagane i może mieć maksymalnie 100 znaków.');
        $latitude = $this->validatedCoordinate('latitude', -90.0, 90.0, $errors, 'Podaj szerokość geograficzną z zakresu od -90 do 90.');
        $longitude = $this->validatedCoordinate('longitude', -180.0, 180.0, $errors, 'Podaj długość geograficzną z zakresu od -180 do 180.');

        return [
            'errors' => $errors,
            'name' => $name,
            'address' => $address,
            'city' => $city,
            'latitude' => $latitude ?? 0.0,
            'longitude' => $longitude ?? 0.0,
        ];
    }

    /**
     * @param array<string, string> $errors
     */
    private function validatedText(string $field, int $maxLength, array &$errors, string $message): string
    {
        $value = $_POST[$field] ?? '';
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
        string $field,
        float $min,
        float $max,
        array &$errors,
        string $message,
    ): ?float {
        $value = $_POST[$field] ?? '';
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

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $old
     */
    private function renderAddClient(array $errors = [], array $old = []): void
    {
        $this->render('add-client', [
            'pageTitle' => 'Dodaj nową firmę klienta',
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'old' => $old,
        ]);
    }
}
