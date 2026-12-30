<?php

declare(strict_types=1);

namespace App\Test;

use App\Service\TicketPhotoService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TicketPhotoTests extends TestCase
{
    private const PNG_BYTES = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAFgwJ/lK3Q6wAAAABJRU5ErkJggg==';
    private const JPEG_BYTES = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';

    /** @var array<int, string> */
    private array $tempFiles = [];

    /** @var array<int, string> */
    private array $tempDirectories = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        foreach ($this->tempDirectories as $directory) {
            $this->removeDirectory($directory);
        }
    }

    #[Test]
    public function validateUploads_AcceptsJpgAndPngDetectedFromContent(): void
    {
        $jpg = $this->createTempFile((string) base64_decode(self::JPEG_BYTES, true), 'photo.jpg');
        $png = $this->createTempFile((string) base64_decode(self::PNG_BYTES, true), 'photo.png');

        $service = new TicketPhotoService();
        $uploads = $service->validateUploads($this->filesArray([
            ['name' => 'a.jpg', 'tmp_name' => $jpg],
            ['name' => 'b.png', 'tmp_name' => $png],
        ]));

        $this->assertCount(2, $uploads);
        $this->assertSame('image/jpeg', $uploads[0]['mime_type']);
        $this->assertSame('jpg', $uploads[0]['extension']);
        $this->assertSame('image/png', $uploads[1]['mime_type']);
        $this->assertSame('png', $uploads[1]['extension']);
        $this->assertSame('a.jpg', $uploads[0]['original_name']);
        $this->assertGreaterThan(0, $uploads[0]['size_bytes']);
    }

    #[Test]
    public function validateUploads_RejectsContentThatIsNotJpgOrPng(): void
    {
        $fake = $this->createTempFile('to nie jest obrazek', 'fake.jpg');

        $service = new TicketPhotoService();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Dozwolone są wyłącznie zdjęcia JPG i PNG.');

        $service->validateUploads($this->filesArray([
            ['name' => 'fake.jpg', 'tmp_name' => $fake],
        ]));
    }

    #[Test]
    public function validateUploads_RejectsMoreThanThreeFilesAtOnce(): void
    {
        $png = $this->createTempFile((string) base64_decode(self::PNG_BYTES, true), 'photo.png');

        $service = new TicketPhotoService();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Można dodać maksymalnie 3 zdjęć łącznie na zgłoszeniu.');

        $service->validateUploads($this->filesArray([
            ['name' => '1.png', 'tmp_name' => $png],
            ['name' => '2.png', 'tmp_name' => $png],
            ['name' => '3.png', 'tmp_name' => $png],
            ['name' => '4.png', 'tmp_name' => $png],
        ]));
    }

    #[Test]
    public function validateUploads_EnforcesTotalLimitIncludingExistingPhotos(): void
    {
        $png = $this->createTempFile((string) base64_decode(self::PNG_BYTES, true), 'photo.png');
        $service = new TicketPhotoService();

        try {
            $service->validateUploads($this->filesArray([
                ['name' => '1.png', 'tmp_name' => $png],
                ['name' => '2.png', 'tmp_name' => $png],
            ]), 2);
            $this->fail('Expected the total limit to reject two files when two already exist.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('maksymalnie 3', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Na zgłoszeniu może być maksymalnie 3 zdjęcia.');

        $service->validateUploads($this->filesArray([]), 3);
    }

    #[Test]
    public function validateUploads_ReturnsEmptyListWhenOptionalFilesAreMissing(): void
    {
        $service = new TicketPhotoService();

        $this->assertSame([], $service->validateUploads([]));
        $this->assertSame([], $service->validateUploads($this->filesArray([])));
    }

    #[Test]
    public function validateUploads_RejectsFileLargerThanFiveMegabytes(): void
    {
        $large = $this->createTempFile(
            (string) base64_decode(self::PNG_BYTES, true) . str_repeat("\0", TicketPhotoService::MAX_FILE_SIZE),
            'large.png',
        );

        $service = new TicketPhotoService();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Każde zdjęcie może mieć maksymalnie 5 MB.');

        $service->validateUploads($this->filesArray([
            ['name' => 'large.png', 'tmp_name' => $large],
        ]));
    }

    #[Test]
    public function store_UsesRandomNameAndRelativeStoragePath(): void
    {
        $storageRoot = $this->createTempDirectory();
        $source = $this->createTempFile((string) base64_decode(self::PNG_BYTES, true), 'source.png');
        $service = new TicketPhotoService(
            $storageRoot,
            static fn (string $from, string $to): bool => copy($from, $to),
        );
        $uploads = $service->validateUploads($this->filesArray([
            ['name' => 'awaria.png', 'tmp_name' => $source],
        ]));

        $stored = $service->store(7, $uploads);
        $again = $service->store(7, $uploads);

        $this->assertCount(1, $stored);
        $path = $stored[0]['file_path'];
        $this->assertMatchesRegularExpression('#^storage/uploads/tickets/7/[0-9a-f]{32}\.png$#', $path);
        $this->assertSame('awaria.png', $stored[0]['original_name']);
        $this->assertSame('image/png', $stored[0]['mime_type']);
        $this->assertNotSame($path, $again[0]['file_path']);
        $resolved = $service->resolvePhotoPath($path);
        $this->assertNotNull($resolved);
        $this->assertFileExists($resolved);
        $this->assertStringStartsWith(realpath($storageRoot) . DIRECTORY_SEPARATOR, $resolved);
    }

    #[Test]
    public function resolvePhotoPath_RejectsPathsOutsideStorageAndMissingFiles(): void
    {
        $storageRoot = $this->createTempDirectory();
        $service = new TicketPhotoService($storageRoot);

        $this->assertNull($service->resolvePhotoPath('storage/uploads/tickets/1/missing.jpg'));
        $this->assertNull($service->resolvePhotoPath('storage/uploads/../secret.txt'));
        $this->assertNull($service->resolvePhotoPath('uploads/tickets/1/legacy.jpg'));
        $this->assertNull($service->resolvePhotoPath('/etc/passwd'));
    }

    /**
     * @param array<int, array{name: string, tmp_name: string}> $entries
     * @return array<string, mixed>
     */
    private function filesArray(array $entries): array
    {
        return [
            'name' => array_column($entries, 'name'),
            'tmp_name' => array_column($entries, 'tmp_name'),
            'error' => array_fill(0, count($entries), UPLOAD_ERR_OK),
            'size' => array_fill(0, count($entries), 1),
        ];
    }

    private function createTempFile(string $content, string $name): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . bin2hex(random_bytes(8)) . '-' . $name;
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return $path;
    }

    private function createTempDirectory(): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'assetfix-photos-' . bin2hex(random_bytes(8));
        mkdir($path, 0775, true);
        $this->tempDirectories[] = $path;

        return $path;
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($directory);
    }
}
