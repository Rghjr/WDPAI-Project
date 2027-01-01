<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\AssetCategoryRepository;

final class CategoryController extends AppController
{
    public function __construct(
        private AssetCategoryRepository $categoryRepository,
    ) {
    }

    // Trasa zwykła: /categories (Kategorie maszyn)
    public function index(): void
    {
        $this->requireRole('ADMIN');

        $this->render('categories', [
            'pageTitle' => t('page_title.categories'),
            'categories' => $this->categoryRepository->findAll(),
        ]);
    }

    // Trasa zwykła: /categories/add
    public function add(): void
    {
        $this->requireRole('ADMIN');

        $this->renderAddCategory();
    }

    public function store(): void
    {
        $this->requireRole('ADMIN');

        $old = $this->readFormFields([
            'name',
            'description',
        ]);
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!$this->validateCsrfOrFail(is_string($csrfToken) ? $csrfToken : '', function () use ($old): void {
            $this->renderAddCategory(['form' => t('auth.csrf_error')], $old);
        })) {
            return;
        }

        $validated = $this->validateCategoryInput();
        $errors = $validated['errors'];

        if ($errors !== []) {
            http_response_code(422);
            $this->renderAddCategory($errors, $old);

            return;
        }

        $this->categoryRepository->create(
            $validated['name'],
            $validated['description'],
        );

        $this->redirect('/categories');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCategoryInput(): array
    {
        $errors = [];

        $name = $this->validatedText('name', 100, $errors, t('category_form.name_error'));
        if (!isset($errors['name']) && $this->categoryRepository->nameExists($name)) {
            $errors['name'] = t('category_form.name_exists');
        }

        $description = $this->validatedOptionalText('description', 255, $errors, t('category_form.description_error'));

        return [
            'errors' => $errors,
            'name' => $name,
            'description' => $description,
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
    private function validatedOptionalText(string $field, int $maxLength, array &$errors, string $message): ?string
    {
        $value = $_POST[$field] ?? '';
        $text = is_string($value) ? trim($value) : '';

        if ($text === '') {
            return null;
        }

        $length = preg_match_all('/./u', $text);
        if ($length === false || $length > $maxLength) {
            $errors[$field] = $message;
        }

        return $text;
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $old
     */
    private function renderAddCategory(array $errors = [], array $old = []): void
    {
        $this->render('add-category', [
            'pageTitle' => t('page_title.category_add'),
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'old' => $old,
        ]);
    }
}
