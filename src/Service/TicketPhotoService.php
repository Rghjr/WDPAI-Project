<?php

declare(strict_types=1);

namespace App\Service;

use Closure;
use finfo;
use InvalidArgumentException;
use RuntimeException;

final class TicketPhotoService
{
    public const MAX_FILES = 3;
    public const MAX_FILE_SIZE = 5 * 1024 * 1024;
    public const RELATIVE_PREFIX = 'storage/uploads/';

    /** @var array<string, string> */
    public const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function __construct(
        private ?string $storageRoot = null,
        private ?Closure $fileMover = null,
    ) {
    }

    public function storageRoot(): string
    {
        return rtrim($this->storageRoot ?? dirname(__DIR__, 2) . '/storage/uploads', '/\\');
    }

    /**
     * @param array<string, mixed> $files
     * @return array<int, array{tmp_name: string, original_name: string, mime_type: string, size_bytes: int, extension: string}>
     */
    public function validateUploads(array $files, int $existingCount = 0): array
    {
        $remaining = self::MAX_FILES - $existingCount;
        if ($remaining <= 0) {
            throw new InvalidArgumentException('Na zgłoszeniu może być maksymalnie 3 zdjęcia.');
        }

        $entries = $this->normalizeFiles($files);
        if ($entries === []) {
            return [];
        }

        if (count($entries) > $remaining) {
            throw new InvalidArgumentException(
                sprintf('Można dodać maksymalnie %d zdjęć łącznie na zgłoszeniu.', self::MAX_FILES),
            );
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $validated = [];

        foreach ($entries as $entry) {
            $tmpName = $entry['tmp_name'];
            if (!is_file($tmpName)) {
                throw new InvalidArgumentException('Nie udało się odczytać przesłanego zdjęcia.');
            }

            $size = filesize($tmpName);
            if ($size === false || $size <= 0 || $size > self::MAX_FILE_SIZE) {
                throw new InvalidArgumentException('Każde zdjęcie może mieć maksymalnie 5 MB.');
            }

            $mimeType = $finfo->file($tmpName);
            if (!is_string($mimeType) || !isset(self::ALLOWED_MIME_TYPES[$mimeType])) {
                throw new InvalidArgumentException('Dozwolone są wyłącznie zdjęcia JPG i PNG.');
            }

            $validated[] = [
                'tmp_name' => $tmpName,
                'original_name' => $this->normalizeOriginalName($entry['name']),
                'mime_type' => $mimeType,
                'size_bytes' => $size,
                'extension' => self::ALLOWED_MIME_TYPES[$mimeType],
            ];
        }

        return $validated;
    }

    /**
     * @param array<int, array{tmp_name: string, original_name: string, mime_type: string, size_bytes: int, extension: string}> $uploads
     * @return array<int, array{file_path: string, original_name: string, mime_type: string, size_bytes: int}>
     */
    public function store(int $ticketId, array $uploads): array
    {
        if ($uploads === []) {
            return [];
        }

        if ($ticketId <= 0) {
            throw new InvalidArgumentException('Nieprawidłowe ID zgłoszenia.');
        }

        $directory = $this->storageRoot() . DIRECTORY_SEPARATOR . 'tickets' . DIRECTORY_SEPARATOR . $ticketId;
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Nie udało się utworzyć katalogu na zdjęcia.');
        }

        $mover = $this->fileMover ?? static fn (string $from, string $to): bool => move_uploaded_file($from, $to);
        $stored = [];

        try {
            foreach ($uploads as $upload) {
                if (!in_array($upload['extension'], self::ALLOWED_MIME_TYPES, true)) {
                    throw new InvalidArgumentException('Dozwolone są wyłącznie zdjęcia JPG i PNG.');
                }

                $fileName = bin2hex(random_bytes(16)) . '.' . $upload['extension'];
                $targetPath = $directory . DIRECTORY_SEPARATOR . $fileName;

                if (!$mover($upload['tmp_name'], $targetPath)) {
                    throw new RuntimeException('Nie udało się zapisać zdjęcia.');
                }

                $stored[] = [
                    'file_path' => self::RELATIVE_PREFIX . 'tickets/' . $ticketId . '/' . $fileName,
                    'original_name' => $upload['original_name'],
                    'mime_type' => $upload['mime_type'],
                    'size_bytes' => $upload['size_bytes'],
                ];
            }
        } catch (\Throwable $exception) {
            $this->deleteStored($stored);
            throw $exception;
        }

        return $stored;
    }

    /**
     * @param array<int, array{file_path: string}> $storedPhotos
     */
    public function deleteStored(array $storedPhotos): void
    {
        foreach ($storedPhotos as $photo) {
            $path = $this->resolvePhotoPath($photo['file_path']);
            if ($path !== null) {
                @unlink($path);
            }
        }
    }

    public function resolvePhotoPath(string $filePath): ?string
    {
        $normalized = ltrim(str_replace('\\', '/', $filePath), '/');
        if (!str_starts_with($normalized, self::RELATIVE_PREFIX)) {
            return null;
        }

        $relativeToStorage = substr($normalized, strlen(self::RELATIVE_PREFIX));
        if ($relativeToStorage === '' || str_contains($relativeToStorage, "\0")) {
            return null;
        }

        $base = realpath($this->storageRoot());
        if ($base === false) {
            return null;
        }

        $candidate = realpath(
            $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeToStorage),
        );
        if ($candidate === false || !is_file($candidate)) {
            return null;
        }

        $basePrefix = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($candidate, $basePrefix)) {
            return null;
        }

        return $candidate;
    }

    /**
     * @param array<string, mixed> $files
     * @return array<int, array{name: string, tmp_name: string}>
     */
    private function normalizeFiles(array $files): array
    {
        if (!isset($files['name'])) {
            return [];
        }

        $names = is_array($files['name']) ? array_values($files['name']) : [$files['name']];
        $tmpNames = isset($files['tmp_name']) && is_array($files['tmp_name'])
            ? array_values($files['tmp_name'])
            : [$files['tmp_name'] ?? ''];
        $errors = isset($files['error']) && is_array($files['error'])
            ? array_values($files['error'])
            : [$files['error'] ?? UPLOAD_ERR_NO_FILE];

        $entries = [];
        foreach ($names as $index => $name) {
            $error = (int) ($errors[$index] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if ($error !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException(
                    $error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE
                        ? 'Każde zdjęcie może mieć maksymalnie 5 MB.'
                        : 'Nie udało się przesłać zdjęcia. Spróbuj ponownie.',
                );
            }

            $tmpName = $tmpNames[$index] ?? '';
            if (!is_string($tmpName) || $tmpName === '') {
                throw new InvalidArgumentException('Nie udało się przesłać zdjęcia. Spróbuj ponownie.');
            }

            $entries[] = [
                'name' => is_string($name) ? $name : '',
                'tmp_name' => $tmpName,
            ];
        }

        return $entries;
    }

    private function normalizeOriginalName(string $name): string
    {
        $baseName = basename(str_replace('\\', '/', $name));
        if ($baseName === '' || $baseName === '.' || $baseName === '..') {
            $baseName = 'zdjecie';
        }

        if (strlen($baseName) <= 255) {
            return $baseName;
        }

        $truncated = '';
        foreach (preg_split('//u', $baseName, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $character) {
            if (strlen($truncated) + strlen($character) > 255) {
                break;
            }
            $truncated .= $character;
        }

        return $truncated !== '' ? $truncated : 'zdjecie';
    }
}
