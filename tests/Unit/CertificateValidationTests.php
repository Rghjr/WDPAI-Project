<?php

declare(strict_types=1);

namespace App\Test;

use App\Model\UserCertificate;
use App\Service\CertificateValidationService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CertificateValidationTests extends TestCase
{
    private mixed $originalSession = null;
    private bool $hadSession = false;

    protected function setUp(): void
    {
        $this->hadSession = isset($_SESSION);
        $this->originalSession = $_SESSION ?? null;
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        if ($this->hadSession) {
            $_SESSION = $this->originalSession;
        } else {
            unset($_SESSION);
        }
    }

    #[Test]
    public function acceptsValidAssignmentWithOptionalDates(): void
    {
        $result = (new CertificateValidationService())->validate([
            'certificate_type_id' => '2',
            'certificate_number' => 'SEP-KRK-E1-1042',
            'issued_on' => '2023-06-15',
            'valid_until' => '2028-06-15',
        ], [1, 2, 3]);

        $this->assertSame([], $result['errors']);
        $this->assertSame(2, $result['values']['certificate_type_id']);
        $this->assertSame('SEP-KRK-E1-1042', $result['values']['certificate_number']);
        $this->assertSame('2023-06-15', $result['values']['issued_on']);
        $this->assertSame('2028-06-15', $result['values']['valid_until']);
    }

    #[Test]
    public function rejectsMissingTypeUnknownTypeAndInvalidDates(): void
    {
        $service = new CertificateValidationService();

        $missing = $service->validate([
            'certificate_type_id' => '',
            'certificate_number' => '',
            'issued_on' => '15-06-2023',
            'valid_until' => '2028-13-01',
        ], [1, 2]);

        $this->assertArrayHasKey('certificate_type_id', $missing['errors']);
        $this->assertArrayHasKey('certificate_number', $missing['errors']);
        $this->assertArrayHasKey('issued_on', $missing['errors']);
        $this->assertArrayHasKey('valid_until', $missing['errors']);

        $unknown = $service->validate([
            'certificate_type_id' => '9',
            'certificate_number' => 'ABC',
            'issued_on' => '2024-01-10',
            'valid_until' => '2023-01-10',
        ], [1, 2]);

        $this->assertSame('Wybrany typ certyfikatu nie istnieje.', $unknown['errors']['certificate_type_id']);
        $this->assertSame(
            'Data ważności nie może być wcześniejsza niż data wydania.',
            $unknown['errors']['valid_until'],
        );
    }

    #[Test]
    public function detectsExpiredCertificateByValidUntilDate(): void
    {
        $expired = new UserCertificate(
            id: 1,
            userId: 3,
            certificateTypeId: 2,
            typeName: 'UDT',
            issuer: 'UDT',
            description: null,
            certificateNumber: 'UDT-W-5508',
            issuedOn: '2021-08-18',
            validUntil: '2026-08-18',
            createdAt: '2021-08-18 10:00:00',
        );
        $permanent = new UserCertificate(
            id: 2,
            userId: 3,
            certificateTypeId: 2,
            typeName: 'UDT',
            issuer: 'UDT',
            description: null,
            certificateNumber: 'UDT-W-1',
            issuedOn: '2021-08-18',
            validUntil: null,
            createdAt: '2021-08-18 10:00:00',
        );

        $this->assertTrue($expired->isExpired('2027-01-01'));
        $this->assertFalse($expired->isExpired('2026-08-18'));
        $this->assertFalse($permanent->isExpired('2027-01-01'));
    }
}
