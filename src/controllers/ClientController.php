<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use App\Repository\ClientRepository;
use App\Service\ClientValidationService;

final class ClientController extends AppController
{
    private ClientValidationService $clientValidationService;

    public function __construct(
        private ClientRepository $clientRepository,
        ?ClientValidationService $clientValidationService = null,
    ) {
        $this->clientValidationService = $clientValidationService ?? new ClientValidationService();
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

        $old = $this->readClientFormFields();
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

        $values = $validated['values'];
        $this->clientRepository->create(
            $values['name'],
            $values['address'],
            $values['city'],
            $values['latitude'],
            $values['longitude'],
        );

        $this->redirect('/clients');
    }

    // Trasa z parametrem: /clients/{id}/edit
    public function edit(int $id): void
    {
        $this->requireRole('ADMIN');

        $client = $this->findClientOrFail($id);
        if ($client === null) {
            return;
        }

        $this->renderEditClient($client, [], $this->clientToFormFields($client));
    }

    public function update(int $id): void
    {
        $this->requireRole('ADMIN');

        $client = $this->findClientOrFail($id);
        if ($client === null) {
            return;
        }

        $old = $this->readClientFormFields();
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail(is_string($csrfToken) ? $csrfToken : '', function () use ($client, $old): void {
            $this->renderEditClient($client, ['form' => 'Nieprawidłowy token bezpieczeństwa. Odśwież formularz i spróbuj ponownie.'], $old);
        })) {
            return;
        }

        $validated = $this->validateClientInput();
        $errors = $validated['errors'];

        if ($errors !== []) {
            http_response_code(422);
            $this->renderEditClient($client, $errors, $old);

            return;
        }

        $values = $validated['values'];
        $this->clientRepository->update(
            $id,
            $values['name'],
            $values['address'],
            $values['city'],
            $values['latitude'],
            $values['longitude'],
        );

        $this->redirect('/clients');
    }

    private function findClientOrFail(int $id): ?Client
    {
        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => 'Nieprawidłowe ID firmy']);

            return null;
        }

        $client = $this->clientRepository->findById($id);
        if ($client === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => 'Nie znaleziono firmy']);

            return null;
        }

        return $client;
    }

    /** @return array<string, string> */
    private function readClientFormFields(): array
    {
        return $this->readFormFields([
            'name',
            'address',
            'city',
            'latitude',
            'longitude',
        ]);
    }

    /** @return array<string, string> */
    private function clientToFormFields(Client $client): array
    {
        return [
            'name' => $client->name,
            'address' => $client->address,
            'city' => $client->city,
            'latitude' => $client->latitude !== null ? number_format($client->latitude, 6, '.', '') : '',
            'longitude' => $client->longitude !== null ? number_format($client->longitude, 6, '.', '') : '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateClientInput(): array
    {
        return $this->clientValidationService->validate($this->readClientFormFields());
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

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $old
     */
    private function renderEditClient(Client $client, array $errors = [], array $old = []): void
    {
        $this->render('edit-client', [
            'pageTitle' => 'Edytuj firmę klienta',
            'client' => $client,
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'old' => $old,
        ]);
    }
}
