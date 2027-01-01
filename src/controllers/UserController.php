<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Repository\CertificateRepository;
use App\Repository\ClientRepository;
use App\Repository\UserRepositoryInterface;
use App\Service\BaseLocationService;
use App\Service\CertificateValidationService;
use App\Service\ClientValidationService;
use App\Service\MailService;
use App\Service\ValidationService;
use PDOException;
use Throwable;

final class UserController extends AppController
{
    private ValidationService $validationService;
    private MailService $mailService;
    private ClientRepository $clientRepository;
    private ClientValidationService $clientValidationService;
    private BaseLocationService $baseLocationService;
    private CertificateRepository $certificateRepository;
    private CertificateValidationService $certificateValidationService;

    public function __construct(
        private UserRepositoryInterface $userRepository,
        ?ValidationService $validationService = null,
        ?MailService $mailService = null,
        ?ClientRepository $clientRepository = null,
        ?ClientValidationService $clientValidationService = null,
        ?BaseLocationService $baseLocationService = null,
        ?CertificateRepository $certificateRepository = null,
        ?CertificateValidationService $certificateValidationService = null,
    ) {
        $this->validationService = $validationService ?? new ValidationService();
        $this->mailService = $mailService ?? new MailService();
        $this->clientRepository = $clientRepository ?? new ClientRepository();
        $this->clientValidationService = $clientValidationService ?? new ClientValidationService();
        $this->baseLocationService = $baseLocationService ?? new BaseLocationService();
        $this->certificateRepository = $certificateRepository ?? new CertificateRepository();
        $this->certificateValidationService = $certificateValidationService ?? new CertificateValidationService();
    }

    // Trasa zwykła: /admin/users (Panel zarządzania zespołem i uprawnieniami)
    public function index(): void
    {
        $this->requireRole('ADMIN');

        $this->render('users', [
            'pageTitle' => t('page_title.users'),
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
            $this->renderUserCard($user, ['form' => t('user_card.only_pending_reject')]);

            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';
        $reasonRaw = $_POST['reason'] ?? '';
        $reason = is_string($reasonRaw) ? trim($reasonRaw) : '';

        if (!$this->validateCsrfOrFail(is_string($csrfToken) ? $csrfToken : '', function () use ($user, $reason): void {
            $this->renderUserCard(
                $user,
                ['form' => t('auth.csrf_error')],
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
                ['form' => t('user_card.not_pending_anymore')],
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
            $this->renderUserCard($user, ['form' => t('user_card.only_pending_activate')]);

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
                    ['form' => t('auth.csrf_error')],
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
                    $errors['client_id'] = t('user_card.select_company');
                } else {
                    $client = $this->clientRepository->findById((int) $fields['client_id']);
                    if ($client === null) {
                        $errors['client_id'] = t('user_card.company_not_found');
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
                ['form' => t('user_card.not_pending_anymore')],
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

    public function assignCertificate(int $id): void
    {
        $this->requireRole('ADMIN');

        $user = $this->findUserOrFail($id);
        if ($user === null) {
            return;
        }

        $fields = array_map('trim', $this->readFormFields([
            'certificate_type_id',
            'certificate_number',
            'issued_on',
            'valid_until',
        ]));

        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!$this->validateCsrfOrFail(is_string($csrfToken) ? $csrfToken : '', function () use ($user, $fields): void {
            $this->renderUserCard($user, ['form' => t('auth.csrf_error')], '', [], $fields);
        })) {
            return;
        }

        $typeIds = array_map(
            static fn ($type): int => $type->id,
            $this->certificateRepository->findTypes(),
        );
        $result = $this->certificateValidationService->validate($fields, $typeIds);

        if ($result['errors'] !== [] || $result['values']['certificate_type_id'] === null) {
            http_response_code(422);
            $this->renderUserCard($user, $result['errors'], '', [], $fields);

            return;
        }

        try {
            $this->certificateRepository->assign(
                $user->id,
                $result['values']['certificate_type_id'],
                $result['values']['certificate_number'],
                $result['values']['issued_on'],
                $result['values']['valid_until'],
            );
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23505') {
                http_response_code(422);
                $this->renderUserCard(
                    $user,
                    ['certificate_number' => t('validation.certificate.duplicate')],
                    '',
                    [],
                    $fields,
                );

                return;
            }

            throw $exception;
        }

        $this->redirect('/admin/users/' . $id . '?certificate_saved=1');
    }

    public function deleteCertificate(int $id, int $certificateId): void
    {
        $this->requireRole('ADMIN');

        $user = $this->findUserOrFail($id);
        if ($user === null) {
            return;
        }

        if ($certificateId <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_certificate_id')]);

            return;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!$this->validateCsrfOrFail(is_string($csrfToken) ? $csrfToken : '', function () use ($user): void {
            $this->renderUserCard($user, ['form' => t('auth.csrf_error')]);
        })) {
            return;
        }

        $certificate = $this->certificateRepository->findById($certificateId);
        if ($certificate === null || $certificate->userId !== $user->id) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.certificate_not_found')]);

            return;
        }

        $this->certificateRepository->deleteForUser($user->id, $certificateId);
        $this->redirect('/admin/users/' . $id . '?certificate_deleted=1');
    }

    private function findUserOrFail(int $id): ?User
    {
        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_user_id')]);

            return null;
        }

        $user = $this->userRepository->findById($id);
        if ($user === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.user_not_found')]);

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
     * @param array<string, string> $oldCertificate
     */
    private function renderUserCard(
        User $user,
        array $errors = [],
        string $oldReason = '',
        array $oldActivation = [],
        array $oldCertificate = [],
    ): void {
        $currentUserId = $_SESSION['user_id'] ?? null;

        $this->render('user', [
            'pageTitle' => t('page_title.user_card', ['name' => $user->fullName()]),
            'user' => $user,
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'oldReason' => $oldReason,
            'rejected' => isset($_GET['rejected']) && $_GET['rejected'] === '1',
            'activated' => isset($_GET['activated']) && $_GET['activated'] === '1',
            'mailFailed' => isset($_GET['mail_failed']) && $_GET['mail_failed'] === '1',
            'certificateSaved' => isset($_GET['certificate_saved']) && $_GET['certificate_saved'] === '1',
            'certificateDeleted' => isset($_GET['certificate_deleted']) && $_GET['certificate_deleted'] === '1',
            'clients' => $this->clientRepository->findAll(),
            'oldActivation' => $oldActivation,
            'oldCertificate' => $oldCertificate,
            'certificates' => $this->certificateRepository->findByUserId($user->id),
            'certificateTypes' => $this->certificateRepository->findTypes(),
            'currentUserId' => is_int($currentUserId) ? $currentUserId : 0,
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
            $this->render('not-found', ['pageTitle' => t('page_title.user_not_found')]);

            return;
        }

        $fields = array_map('trim', $this->readFormFields(['base_latitude', 'base_longitude']));
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail(
            is_string($csrfToken) ? $csrfToken : '',
            function () use ($user, $fields): void {
                $this->renderProfile(
                    $user,
                    ['form' => t('auth.csrf_error')],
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
                ['form' => t('profile.base_save_failed')],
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
            'pageTitle' => t('page_title.profile', ['name' => $user !== null ? $user->fullName() : t('profile.default_name')]),
            'user' => $user,
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'oldBaseLatitude' => $oldBaseLatitude,
            'oldBaseLongitude' => $oldBaseLongitude,
            'baseSaved' => isset($_GET['base_saved']) && $_GET['base_saved'] === '1',
            'certificates' => $user !== null ? $this->certificateRepository->findByUserId($user->id) : [],
        ]);
    }
}
