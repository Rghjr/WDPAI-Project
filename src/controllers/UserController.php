<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Repository\ClientRepository;
use App\Repository\UserRepositoryInterface;
use App\Service\BaseLocationService;
use App\Service\ClientValidationService;
use App\Service\MailService;
use App\Service\ValidationService;
use Throwable;

final class UserController extends AppController
{
    private ValidationService $validationService;
    private MailService $mailService;
    private ClientRepository $clientRepository;
    private ClientValidationService $clientValidationService;
    private BaseLocationService $baseLocationService;

    public function __construct(
        private UserRepositoryInterface $userRepository,
        ?ValidationService $validationService = null,
        ?MailService $mailService = null,
        ?ClientRepository $clientRepository = null,
        ?ClientValidationService $clientValidationService = null,
        ?BaseLocationService $baseLocationService = null,
    ) {
        $this->validationService = $validationService ?? new ValidationService();
        $this->mailService = $mailService ?? new MailService();
        $this->clientRepository = $clientRepository ?? new ClientRepository();
        $this->clientValidationService = $clientValidationService ?? new ClientValidationService();
        $this->baseLocationService = $baseLocationService ?? new BaseLocationService();
    }

    // Trasa zwykła: /admin/users (Panel zarządzania zespołem i uprawnieniami)
    public function index(): void
    {
        $this->requireRole('ADMIN');

        $this->render('users', [
            'pageTitle' => 'Zarządzanie Zespołem i Uprawnieniami',
            'pendingUsers' => $this->userRepository->findPending(),
            'stats' => $this->userRepository->getStats(),
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    // Trasa z parametrem: /admin/users/{id} (Karta konta użytkownika)
    public function show(int $id): void
    {
        $this->requireRole('ADMIN');

        $user = $this->findUserOrFail($id);
        if ($user === null) {
            return;
        }

        $this->renderUserCard($user);
    }

    // Trasa z parametrem: /admin/users/{id}/reject (Odrzucenie konta PENDING z powodem)
    public function reject(int $id): void
    {
        $this->requireRole('ADMIN');

        $user = $this->findUserOrFail($id);
        if ($user === null) {
            return;
        }

        if (!$user->isPending()) {
            http_response_code(400);
            $this->renderUserCard($user, ['form' => 'Odrzucić można wyłącznie konto oczekujące na aktywację.']);

            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';
        $reasonRaw = $_POST['reason'] ?? '';
        $reason = is_string($reasonRaw) ? trim($reasonRaw) : '';

        if (!$this->validateCsrfOrFail(is_string($csrfToken) ? $csrfToken : '', function () use ($user, $reason): void {
            $this->renderUserCard(
                $user,
                ['form' => 'Nieprawidłowy token bezpieczeństwa. Odśwież formularz i spróbuj ponownie.'],
                $reason,
            );
        })) {
            return;
        }

        $validationErrors = $this->validationService->validate(
            ['reason' => $reason],
            ['reason' => ['required', 'maxLength:500']],
        );

        if ($validationErrors !== []) {
            http_response_code(422);
            $this->renderUserCard(
                $user,
                ['reason' => implode(' ', $validationErrors['reason'] ?? [])],
                $reason,
            );

            return;
        }

        if (!$this->userRepository->rejectPendingAccount($id, $reason)) {
            $freshUser = $this->userRepository->findById($id) ?? $user;
            http_response_code(400);
            $this->renderUserCard(
                $freshUser,
                ['form' => 'Konto nie oczekuje już na aktywację.'],
                $reason,
            );

            return;
        }

        try {
            $this->mailService->sendAccountRejectedEmail($user->email, $user->firstName, $reason);
        } catch (Throwable $exception) {
            $reasonMessage = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
            error_log(sprintf(
                'Nie udało się wysłać e-maila o odrzuceniu konta na adres %s: %s',
                $user->email,
                $reasonMessage,
            ));

            $this->redirect('/admin/users/' . $id . '?mail_failed=1');
        }

        $this->redirect('/admin/users/' . $id . '?rejected=1');
    }

    // Trasa z parametrem: /admin/users/{id}/activate (Aktywacja konta PENDING z rolą i firmą)
    public function activate(int $id): void
    {
        $this->requireRole('ADMIN');

        $user = $this->findUserOrFail($id);
        if ($user === null) {
            return;
        }

        if (!$user->isPending()) {
            http_response_code(400);
            $this->renderUserCard($user, ['form' => 'Aktywować można wyłącznie konto oczekujące na aktywację.']);

            return;
        }

        $fields = $this->readActivationFields();
        $oldActivation = [
            'role' => $fields['role'],
            'company_mode' => $fields['company_mode'],
            'client_id' => $fields['client_id'],
            'company_name' => $fields['company_name'],
            'company_address' => $fields['company_address'],
            'company_city' => $fields['company_city'],
            'company_latitude' => $fields['company_latitude'],
            'company_longitude' => $fields['company_longitude'],
        ];

        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!$this->validateCsrfOrFail(
            is_string($csrfToken) ? $csrfToken : '',
            function () use ($user, $oldActivation): void {
                $this->renderUserCard(
                    $user,
                    ['form' => 'Nieprawidłowy token bezpieczeństwa. Odśwież formularz i spróbuj ponownie.'],
                    '',
                    $oldActivation,
                );
            },
        )) {
            return;
        }

        $errors = $this->flattenErrors($this->validationService->validate(
            ['role' => $fields['role']],
            ['role' => ['required', 'in:ADMIN,TECHNICIAN,REPORTER']],
        ));

        $clientId = null;
        $newClient = null;
        $clientName = null;

        if (!isset($errors['role']) && $fields['role'] === 'REPORTER') {
            $modeErrors = $this->validationService->validate(
                ['company_mode' => $fields['company_mode']],
                ['company_mode' => ['required', 'in:existing,new']],
            );

            if (isset($modeErrors['company_mode'])) {
                $errors['company_mode'] = implode(' ', $modeErrors['company_mode']);
            } elseif ($fields['company_mode'] === 'existing') {
                if ($fields['client_id'] === '' || !ctype_digit($fields['client_id']) || (int) $fields['client_id'] <= 0) {
                    $errors['client_id'] = 'Wybierz firmę z listy.';
                } else {
                    $client = $this->clientRepository->findById((int) $fields['client_id']);
                    if ($client === null) {
                        $errors['client_id'] = 'Wybrana firma nie istnieje.';
                    } else {
                        $clientId = $client->id;
                        $clientName = $client->name;
                    }
                }
            } else {
                $clientResult = $this->clientValidationService->validate([
                    'name' => $fields['company_name'],
                    'address' => $fields['company_address'],
                    'city' => $fields['company_city'],
                    'latitude' => $fields['company_latitude'],
                    'longitude' => $fields['company_longitude'],
                ]);

                foreach ($clientResult['errors'] as $field => $message) {
                    $errors['company_' . $field] = $message;
                }

                if ($clientResult['errors'] === []) {
                    $newClient = $clientResult['values'];
                    $clientName = $newClient['name'];
                }
            }
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->renderUserCard($user, $errors, '', $oldActivation);

            return;
        }

        $activated = $this->userRepository->activatePendingAccount(
            $id,
            $fields['role'],
            $clientId,
            $newClient,
        );

        if (!$activated) {
            $freshUser = $this->userRepository->findById($id) ?? $user;
            http_response_code(400);
            $this->renderUserCard(
                $freshUser,
                ['form' => 'Konto nie oczekuje już na aktywację.'],
                '',
                $oldActivation,
            );

            return;
        }

        try {
            $this->mailService->sendAccountActivatedEmail(
                $user->email,
                $user->firstName,
                $fields['role'],
                $clientName,
            );
        } catch (Throwable $exception) {
            $reasonMessage = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
            error_log(sprintf(
                'Nie udało się wysłać e-maila o aktywacji konta na adres %s: %s',
                $user->email,
                $reasonMessage,
            ));

            $this->redirect('/admin/users/' . $id . '?activated=1&mail_failed=1');
        }

        $this->redirect('/admin/users/' . $id . '?activated=1');
    }

    private function findUserOrFail(int $id): ?User
    {
        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => 'Nieprawidłowe ID użytkownika']);

            return null;
        }

        $user = $this->userRepository->findById($id);
        if ($user === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => 'Nie znaleziono użytkownika']);

            return null;
        }

        return $user;
    }

    /** @return array<string, string> */
    private function readActivationFields(): array
    {
        $fields = $this->readFormFields([
            'role',
            'company_mode',
            'client_id',
            'company_name',
            'company_address',
            'company_city',
            'company_latitude',
            'company_longitude',
        ]);

        return array_map('trim', $fields);
    }

    /**
     * @param array<string, array<int, string>> $errors
     * @return array<string, string>
     */
    private function flattenErrors(array $errors): array
    {
        return array_map(
            static fn (array $messages): string => implode(' ', $messages),
            $errors,
        );
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $oldActivation
     */
    private function renderUserCard(
        User $user,
        array $errors = [],
        string $oldReason = '',
        array $oldActivation = [],
    ): void {
        $this->render('user', [
            'pageTitle' => 'Karta konta – ' . $user->fullName(),
            'user' => $user,
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'oldReason' => $oldReason,
            'rejected' => isset($_GET['rejected']) && $_GET['rejected'] === '1',
            'activated' => isset($_GET['activated']) && $_GET['activated'] === '1',
            'mailFailed' => isset($_GET['mail_failed']) && $_GET['mail_failed'] === '1',
            'clients' => $this->clientRepository->findAll(),
            'oldActivation' => $oldActivation,
        ]);
    }

    // Trasa zwykła: /profile (Karta profilowa serwisanta i uprawnienia)
    public function profile(): void
    {
        $this->requireLogin();

        $userId = $_SESSION['user_id'] ?? null;

        if (!is_int($userId)) {
            $this->redirect('/login');
        }

        $user = $this->userRepository->findById($userId);

        $this->renderProfile($user);
    }

    // Trasa zwykła: POST /profile/base-coordinates (Zapis bazy technika i przeniesienie pinezki)
    public function updateBaseLocation(): void
    {
        $this->requireRole('TECHNICIAN');

        $userId = $_SESSION['user_id'] ?? null;
        if (!is_int($userId)) {
            $this->redirect('/login');
        }

        $user = $this->userRepository->findById($userId);
        if ($user === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => 'Nie znaleziono użytkownika']);

            return;
        }

        $fields = array_map('trim', $this->readFormFields(['base_latitude', 'base_longitude']));
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail(
            is_string($csrfToken) ? $csrfToken : '',
            function () use ($user, $fields): void {
                $this->renderProfile(
                    $user,
                    ['form' => 'Nieprawidłowy token bezpieczeństwa. Odśwież formularz i spróbuj ponownie.'],
                    $fields['base_latitude'],
                    $fields['base_longitude'],
                );
            },
        )) {
            return;
        }

        $result = $this->baseLocationService->validate([
            'latitude' => $fields['base_latitude'],
            'longitude' => $fields['base_longitude'],
        ]);

        $latitude = $result['values']['latitude'];
        $longitude = $result['values']['longitude'];

        if ($result['errors'] !== [] || $latitude === null || $longitude === null) {
            http_response_code(422);
            $this->renderProfile(
                $user,
                $result['errors'],
                $fields['base_latitude'],
                $fields['base_longitude'],
            );

            return;
        }

        if (!$this->userRepository->updateTechnicianBaseCoordinates($userId, $latitude, $longitude)) {
            http_response_code(400);
            $this->renderProfile(
                $user,
                ['form' => 'Nie udało się zapisać współrzędnych bazy.'],
                $fields['base_latitude'],
                $fields['base_longitude'],
            );

            return;
        }

        $this->redirect('/profile?base_saved=1');
    }

    /**
     * @param array<string, string> $errors
     */
    private function renderProfile(
        ?User $user,
        array $errors = [],
        string $oldBaseLatitude = '',
        string $oldBaseLongitude = '',
    ): void {
        $this->render('profile', [
            'pageTitle' => 'Karta Serwisanta – ' . ($user !== null ? $user->fullName() : 'Profil'),
            'user' => $user,
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'oldBaseLatitude' => $oldBaseLatitude,
            'oldBaseLongitude' => $oldBaseLongitude,
            'baseSaved' => isset($_GET['base_saved']) && $_GET['base_saved'] === '1',
        ]);
    }
}
