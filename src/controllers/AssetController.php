<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Asset;
use App\Model\AssetApprovalStatus;
use App\Model\AssetStatus;
use App\Repository\AssetRepository;
use App\Repository\UserRepositoryInterface;

final class AssetController extends AppController
{
    public function __construct(
        private AssetRepository $assetRepository,
        private UserRepositoryInterface $userRepository,
    ) {
    }

    // Trasa zwykła: /assets (Rejestr parku maszynowego EAM)
    public function index(): void
    {
        $this->requireLogin();

        $category = isset($_GET['category']) && is_string($_GET['category']) ? $_GET['category'] : null;
        $status = isset($_GET['status']) && is_string($_GET['status']) ? strtoupper($_GET['status']) : null;
        $search = isset($_GET['q']) && is_string($_GET['q']) ? $_GET['q'] : null;

        $this->render('assets', [
            'pageTitle' => 'EAM – Park Maszynowy i Urządzenia',
            'assets' => $this->assetRepository->findAll($category, $status, $search),
            'categories' => $this->assetRepository->findCategories(),
            'stats' => $this->assetRepository->getStats(),
            'activeCategory' => $category ?? '',
            'searchQuery' => $search ?? '',
        ]);
    }

    // Trasa z parametrem: /assets/{id} (Paszport techniczny maszyny)
    public function show(int $id): void
    {
        $this->requireLogin();

        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => 'Nieprawidłowe ID maszyny']);
            return;
        }

        $asset = $this->assetRepository->findById($id);

        if ($asset === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => 'Nie znaleziono maszyny']);
            return;
        }

        $this->render('asset', [
            'pageTitle' => 'Paszport EAM – ' . $asset->name,
            'asset' => $asset,
        ]);
    }

    // Trasa zwykła: /assets/add
    public function add(): void
    {
        $this->requireRole('ADMIN', 'TECHNICIAN', 'REPORTER');

        $lockedClientId = $this->lockedClientIdForReporter();
        $this->renderAddAsset([], [], $lockedClientId);
    }

    public function store(): void
    {
        $this->requireRole('ADMIN', 'TECHNICIAN', 'REPORTER');

        $lockedClientId = $this->lockedClientIdForReporter();
        $old = $this->readAssetFormFields();
        if ($lockedClientId !== null) {
            $old['client_id'] = (string) $lockedClientId;
        }
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail($csrfToken, function () use ($old, $lockedClientId): void {
            $this->renderAddAsset(['form' => 'Nieprawidłowy token bezpieczeństwa. Odśwież formularz i spróbuj ponownie.'], $old, $lockedClientId);
        })) {

            return;
        }

        $validated = $this->validateAssetInput($old, null, $lockedClientId);
        $errors = $validated['errors'];

        if ($errors !== []) {
            http_response_code(422);
            $this->renderAddAsset($errors, $old, $lockedClientId);

            return;
        }

        $assetId = $this->assetRepository->create(
            $validated['clientId'],
            $validated['categoryId'],
            $validated['name'],
            $validated['serialNumber'],
            $validated['status'],
            $validated['manufacturer'],
            $validated['model'],
            $validated['productionYear'],
            $validated['udtNumber'],
            $validated['locationDetails'],
            $validated['assignedTechnicianId'],
            $validated['nextInspectionAt'],
        );

        $this->redirect('/assets/' . $assetId);
    }

    public function review(int $id): void
    {
        $this->requireRole('ADMIN');

        $asset = $this->findReviewableAsset($id);
        if ($asset === null) {
            return;
        }

        $this->renderReviewAsset($asset, [], $this->assetToFormFields($asset));
    }

    public function handleReview(int $id): void
    {
        $this->requireRole('ADMIN');

        $asset = $this->findReviewableAsset($id);
        if ($asset === null) {
            return;
        }

        $old = $this->readAssetFormFields();
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail($csrfToken, function () use ($asset, $old): void {
            $this->renderReviewAsset($asset, ['form' => 'Nieprawidłowy token bezpieczeństwa. Odśwież formularz i spróbuj ponownie.'], $old);
        })) {
            return;
        }

        $decision = $_POST['decision'] ?? '';
        if (!is_string($decision) || !in_array($decision, ['save', 'approve', 'reject'], true)) {
            http_response_code(400);
            $this->renderReviewAsset($asset, ['form' => 'Wybierz poprawną akcję dyspozytora.'], $old);

            return;
        }

        if ($decision === 'reject') {
            $this->assetRepository->updateApprovalStatus($id, AssetApprovalStatus::REJECTED);
            $this->redirect('/assets/' . $id);
        }

        $validated = $this->validateAssetInput($old, $id);
        $errors = $validated['errors'];

        if ($errors !== []) {
            http_response_code(422);
            $this->renderReviewAsset($asset, $errors, $old);

            return;
        }

        $approvalStatus = $decision === 'approve'
            ? AssetApprovalStatus::APPROVED
            : AssetApprovalStatus::PENDING;

        $this->assetRepository->updateAndReview(
            $id,
            $validated['clientId'],
            $validated['categoryId'],
            $validated['name'],
            $validated['serialNumber'],
            $validated['status'],
            $validated['manufacturer'],
            $validated['model'],
            $validated['productionYear'],
            $validated['udtNumber'],
            $validated['locationDetails'],
            $validated['assignedTechnicianId'],
            $validated['nextInspectionAt'],
            $approvalStatus,
        );

        $this->redirect('/assets/' . $id);
    }

    private function findReviewableAsset(int $id): ?Asset
    {
        if ($id <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => 'Nieprawidłowe ID maszyny']);

            return null;
        }

        $asset = $this->assetRepository->findById($id);
        if ($asset === null) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => 'Nie znaleziono maszyny']);

            return null;
        }

        if ($asset->approvalStatus !== AssetApprovalStatus::PENDING) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => 'Maszyna nie oczekuje na akceptację']);

            return null;
        }

        return $asset;
    }

    /** @return array<string, string> */
    private function readAssetFormFields(): array
    {
        return $this->readFormFields([
            'client_id',
            'category_id',
            'assigned_technician_id',
            'name',
            'serial_number',
            'status',
            'manufacturer',
            'model',
            'production_year',
            'udt_number',
            'location_details',
            'next_inspection_at',
        ]);
    }

    /** @return array<string, string> */
    private function assetToFormFields(Asset $asset): array
    {
        return [
            'client_id' => (string) $asset->clientId,
            'category_id' => (string) $asset->categoryId,
            'assigned_technician_id' => $asset->assignedTechnicianId !== null ? (string) $asset->assignedTechnicianId : '',
            'name' => $asset->name,
            'serial_number' => $asset->serialNumber,
            'status' => $asset->status->value,
            'manufacturer' => $asset->manufacturer ?? '',
            'model' => $asset->model ?? '',
            'production_year' => $asset->productionYear !== null ? (string) $asset->productionYear : '',
            'udt_number' => $asset->udtNumber ?? '',
            'location_details' => $asset->locationDetails ?? '',
            'next_inspection_at' => $asset->nextInspectionAt ?? '',
        ];
    }

    /**
     * @param array<string, string> $old
     * @return array<string, mixed>
     */
    private function validateAssetInput(array $old, ?int $excludeAssetId = null, ?int $lockedClientId = null): array
    {
        $errors = [];
        $clientId = $lockedClientId ?? $this->validatedForeignKey('client_id', 'Wybierz klienta istniejącego w bazie.', $errors, $this->assetRepository->clientExists(...));
        $categoryId = $this->validatedForeignKey('category_id', 'Wybierz kategorię istniejącą w bazie.', $errors, $this->assetRepository->categoryExists(...));
        $assignedTechnicianId = $this->validatedOptionalForeignKey('assigned_technician_id', 'Wybierz aktywnego technika istniejącego w bazie.', $errors, $this->assetRepository->technicianExists(...));

        $name = $this->validatedText('name', 150, true, $errors, 'Nazwa urządzenia jest wymagana i może mieć maksymalnie 150 znaków.');
        $serialNumber = $this->validatedText('serial_number', 64, true, $errors, 'Numer seryjny jest wymagany i może mieć maksymalnie 64 znaki.');
        if ($serialNumber !== null && $this->assetRepository->serialNumberExists($serialNumber, $excludeAssetId)) {
            $errors['serial_number'] = 'Urządzenie o tym numerze seryjnym już istnieje.';
        }
        $manufacturer = $this->validatedText('manufacturer', 120, false, $errors, 'Producent może mieć maksymalnie 120 znaków.');
        $model = $this->validatedText('model', 120, false, $errors, 'Model może mieć maksymalnie 120 znaków.');
        $udtNumber = $this->validatedText('udt_number', 64, false, $errors, 'Numer UDT może mieć maksymalnie 64 znaki.');
        $locationDetails = $this->validatedText('location_details', 255, false, $errors, 'Lokalizacja może mieć maksymalnie 255 znaków.');

        $status = AssetStatus::tryFrom($old['status']);
        if ($status === null) {
            $errors['status'] = 'Wybierz poprawny status urządzenia.';
        }

        $productionYear = $this->validatedProductionYear($old['production_year'], $errors);
        $nextInspectionAt = $this->validatedDate($old['next_inspection_at'], $errors);

        return [
            'errors' => $errors,
            'clientId' => $clientId,
            'categoryId' => $categoryId,
            'assignedTechnicianId' => $assignedTechnicianId,
            'name' => $name ?? '',
            'serialNumber' => $serialNumber ?? '',
            'status' => $status ?? AssetStatus::OPERATIONAL,
            'manufacturer' => $manufacturer,
            'model' => $model,
            'productionYear' => $productionYear,
            'udtNumber' => $udtNumber,
            'locationDetails' => $locationDetails,
            'nextInspectionAt' => $nextInspectionAt,
        ];
    }

    /** @param array<string, string> $errors @param array<string, string> $old */
    private function renderAddAsset(array $errors = [], array $old = [], ?int $lockedClientId = null): void
    {
        $clients = $this->assetRepository->findClientLocations();
        if ($lockedClientId !== null) {
            $clients = array_values(array_filter(
                $clients,
                static fn (array $client): bool => (int) $client['id'] === $lockedClientId,
            ));
        }

        $this->render('add-asset', [
            'pageTitle' => 'Rejestracja Nowej Maszyny w EAM',
            'categories' => $this->assetRepository->findCategories(),
            'clients' => $clients,
            'lockedClientId' => $lockedClientId,
            'technicians' => $this->assetRepository->findTechnicians(),
            'statuses' => AssetStatus::cases(),
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    private function lockedClientIdForReporter(): ?int
    {
        if (($_SESSION['role'] ?? '') !== 'REPORTER') {
            return null;
        }

        $userId = $_SESSION['user_id'] ?? null;
        $user = is_int($userId) ? $this->userRepository->findById($userId) : null;

        if ($user === null || $user->clientId === null) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => 'Brak przypisanej firmy']);
            exit;
        }

        return $user->clientId;
    }

    /** @param array<string, string> $errors @param array<string, string> $old */
    private function renderReviewAsset(Asset $asset, array $errors = [], array $old = []): void
    {
        $this->render('review-asset', [
            'pageTitle' => 'Weryfikacja Maszyny #' . $asset->id,
            'asset' => $asset,
            'categories' => $this->assetRepository->findCategories(),
            'clients' => $this->assetRepository->findClientLocations(),
            'technicians' => $this->assetRepository->findTechnicians(),
            'statuses' => AssetStatus::cases(),
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    /** @param array<string, string> $errors */
    private function validatedForeignKey(string $field, string $message, array &$errors, callable $exists): int
    {
        $value = $_POST[$field] ?? '';
        $id = is_string($value) && ctype_digit($value) ? (int) $value : 0;
        if ($id <= 0 || !$exists($id)) {
            $errors[$field] = $message;
        }

        return $id;
    }

    /** @param array<string, string> $errors */
    private function validatedOptionalForeignKey(string $field, string $message, array &$errors, callable $exists): ?int
    {
        $value = $_POST[$field] ?? '';
        if ($value === '') {
            return null;
        }

        $id = is_string($value) && ctype_digit($value) ? (int) $value : 0;
        if ($id <= 0 || !$exists($id)) {
            $errors[$field] = $message;
        }

        return $id > 0 ? $id : null;
    }

    /** @param array<string, string> $errors */
    private function validatedText(string $field, int $maxLength, bool $required, array &$errors, string $message): ?string
    {
        $value = $_POST[$field] ?? '';
        $text = is_string($value) ? trim($value) : '';
        $length = preg_match_all('/./u', $text);
        if ($length === false || ($required && $length === 0) || $length > $maxLength) {
            $errors[$field] = $message;
        }

        return $text === '' ? null : $text;
    }

    /** @param array<string, string> $errors */
    private function validatedProductionYear(string $value, array &$errors): ?int
    {
        if ($value === '') {
            return null;
        }
        if (!ctype_digit($value) || (int) $value < 1950 || (int) $value > 2100) {
            $errors['production_year'] = 'Rok produkcji musi mieścić się w zakresie 1950–2100.';

            return null;
        }

        return (int) $value;
    }

    /** @param array<string, string> $errors */
    private function validatedDate(string $value, array &$errors): ?string
    {
        if ($value === '') {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            $errors['next_inspection_at'] = 'Podaj poprawną datę następnego przeglądu.';

            return null;
        }

        return $value;
    }
}
