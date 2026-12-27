<?php

declare(strict_types=1);

namespace App\Test;

use App\Controller\ApiController;
use App\Model\Asset;
use App\Model\AssetApprovalStatus;
use App\Model\AssetStatus;
use App\Model\Ticket;
use App\Model\TicketPriority;
use App\Model\TicketStatus;
use App\Repository\TicketLookupInterface;
use App\Repository\UserRepositoryInterface;
use App\Service\OllamaClient;
use App\Service\OllamaService;
use App\Service\TicketDiagnosisServiceInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class OllamaDiagnosisTests extends TestCase
{
    private mixed $originalSession = null;
    private bool $hadSession = false;
    private mixed $originalCsrfHeader = null;
    private bool $hadCsrfHeader = false;

    protected function setUp(): void
    {
        $this->hadSession = isset($_SESSION);
        $this->originalSession = $_SESSION ?? null;
        $this->hadCsrfHeader = isset($_SERVER['HTTP_X_CSRF_TOKEN']);
        $this->originalCsrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        $_SESSION = [];
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);
        http_response_code(200);
    }

    protected function tearDown(): void
    {
        if ($this->hadSession) {
            $_SESSION = $this->originalSession;
        } else {
            unset($_SESSION);
        }

        if ($this->hadCsrfHeader) {
            $_SERVER['HTTP_X_CSRF_TOKEN'] = $this->originalCsrfHeader;
        } else {
            unset($_SERVER['HTTP_X_CSRF_TOKEN']);
        }

        http_response_code(200);
    }

    #[Test]
    public function guestCannotTriggerDiagnosis(): void
    {
        $controller = new ApiController(
            $this->createMock(UserRepositoryInterface::class),
            $this->createMock(TicketLookupInterface::class),
            $this->createMock(TicketDiagnosisServiceInterface::class),
        );

        $output = $this->captureOutput(static fn () => $controller->diagnose(1));

        $this->assertSame(401, http_response_code());
        $this->assertSame(['error' => 'Unauthorized'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function reporterReceivesForbiddenWhenRequestingDiagnosis(): void
    {
        $_SESSION = ['user_id' => 10, 'role' => 'REPORTER', 'csrf_token' => 'valid-token'];
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'valid-token';

        $tickets = $this->createMock(TicketLookupInterface::class);
        $tickets->expects($this->never())->method('findById');

        $diagnosis = $this->createMock(TicketDiagnosisServiceInterface::class);
        $diagnosis->expects($this->never())->method('diagnose');

        $controller = new ApiController(
            $this->createMock(UserRepositoryInterface::class),
            $tickets,
            $diagnosis,
        );

        $output = $this->captureOutput(static fn () => $controller->diagnose(1));

        $this->assertSame(403, http_response_code());
        $this->assertSame(['error' => 'Forbidden'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function unassignedTechnicianReceivesForbiddenWhenRequestingDiagnosis(): void
    {
        $_SESSION = ['user_id' => 20, 'role' => 'TECHNICIAN', 'csrf_token' => 'valid-token'];
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'valid-token';

        $ticket = $this->makeTicket(id: 5, assignedTo: 99);

        $tickets = $this->createMock(TicketLookupInterface::class);
        $tickets->expects($this->once())->method('findById')->with(5)->willReturn($ticket);

        $diagnosis = $this->createMock(TicketDiagnosisServiceInterface::class);
        $diagnosis->expects($this->never())->method('diagnose');

        $controller = new ApiController(
            $this->createMock(UserRepositoryInterface::class),
            $tickets,
            $diagnosis,
        );

        $output = $this->captureOutput(static fn () => $controller->diagnose(5));

        $this->assertSame(403, http_response_code());
        $this->assertSame(['error' => 'Forbidden'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function invalidCsrfTokenReturnsForbidden(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN', 'csrf_token' => 'expected-token'];
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'wrong-token';

        $controller = new ApiController(
            $this->createMock(UserRepositoryInterface::class),
            $this->createMock(TicketLookupInterface::class),
            $this->createMock(TicketDiagnosisServiceInterface::class),
        );

        $output = $this->captureOutput(static fn () => $controller->diagnose(5));

        $this->assertSame(403, http_response_code());
        $this->assertSame(['error' => 'Forbidden'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function adminSavesDiagnosisAndReceivesCreatedJson(): void
    {
        $_SESSION = ['user_id' => 1, 'role' => 'ADMIN', 'csrf_token' => 'valid-token'];
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'valid-token';

        $ticket = $this->makeTicket(id: 7, assignedTo: null);
        $expected = [
            'id' => 12,
            'cause' => 'Zużyte łożysko wrzeciona',
            'checks' => 'Zmierz luz osiowy i temperaturę obudowy',
            'parts' => 'Łożysko 7208B',
            'similarTicketIds' => [3, 4],
        ];

        $tickets = $this->createMock(TicketLookupInterface::class);
        $tickets->expects($this->once())->method('findById')->with(7)->willReturn($ticket);

        $diagnosis = $this->createMock(TicketDiagnosisServiceInterface::class);
        $diagnosis->expects($this->once())->method('diagnose')->with($ticket, 1)->willReturn($expected);

        $controller = new ApiController(
            $this->createMock(UserRepositoryInterface::class),
            $tickets,
            $diagnosis,
        );

        $output = $this->captureOutput(static fn () => $controller->diagnose(7));

        $this->assertSame(201, http_response_code());
        $this->assertSame($expected, json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function assignedTechnicianSavesDiagnosisAndReceivesCreatedJson(): void
    {
        $_SESSION = ['user_id' => 25, 'role' => 'TECHNICIAN', 'csrf_token' => 'valid-token'];
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'valid-token';

        $ticket = $this->makeTicket(id: 9, assignedTo: 25);
        $expected = [
            'id' => 18,
            'cause' => 'Nieszczelność zaworu zwrotnego',
            'checks' => 'Sprawdź ciśnienie na manometrze',
            'parts' => 'Zawór zwrotny 1/2 cala',
            'similarTicketIds' => [],
        ];

        $tickets = $this->createMock(TicketLookupInterface::class);
        $tickets->expects($this->once())->method('findById')->with(9)->willReturn($ticket);

        $diagnosis = $this->createMock(TicketDiagnosisServiceInterface::class);
        $diagnosis->expects($this->once())->method('diagnose')->with($ticket, 25)->willReturn($expected);

        $controller = new ApiController(
            $this->createMock(UserRepositoryInterface::class),
            $tickets,
            $diagnosis,
        );

        $output = $this->captureOutput(static fn () => $controller->diagnose(9));

        $this->assertSame(201, http_response_code());
        $this->assertSame($expected, json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function buildPromptIncludesRequiredContextAndExcludesPhotosAndOldAi(): void
    {
        $ticket = $this->makeTicket(
            id: 42,
            assignedTo: 25,
            aiSuggestion: 'STARA_ODPOWIEDZ_AI_NIE_POWINNA_TRAFIC',
        );
        $asset = $this->makeAsset();

        $prompt = OllamaService::buildPrompt(
            $ticket,
            $asset,
            ['Sprawdzono zasilanie 400V'],
            [[
                'id' => 11,
                'status' => 'CLOSED',
                'priority' => 'HIGH',
                'created_at' => '2026-11-01 10:00:00',
                'closed_at' => '2026-11-02 12:00:00',
                'title' => 'Poprzedni wyciek oleju',
                'description' => 'Wyciek spod pokrywy',
                'notes' => 'Wymieniono uszczelkę',
            ]],
            [[
                'id' => 33,
                'category_name' => 'Obrabiarki CNC',
                'asset_name' => 'Frezarka X2',
                'closed_at' => '2026-10-15 14:30:00',
                'title' => 'Drgania wrzeciona',
                'description' => 'Głośna praca przy 8000 RPM',
                'notes' => 'Wymiana łożyska',
            ]],
            [[
                'name' => 'Tokarka T1',
                'manufacturer' => 'DMG Mori',
                'model' => 'CTX 310',
                'status' => 'OPERATIONAL',
                'operating_hours' => 1450,
            ]],
        );

        $this->assertStringContainsString('Wyciek oleju przy wrzecionie', $prompt);
        $this->assertStringContainsString('Sprawdzono zasilanie 400V', $prompt);
        $this->assertStringContainsString('SN-CNC-001', $prompt);
        $this->assertStringContainsString('Poprzedni wyciek oleju', $prompt);
        $this->assertStringContainsString('Drgania wrzeciona', $prompt);
        $this->assertStringContainsString('Tokarka T1', $prompt);
        $this->assertStringNotContainsString('STARA_ODPOWIEDZ_AI_NIE_POWINNA_TRAFIC', $prompt);
        $this->assertStringNotContainsString('.jpg', $prompt);
    }

    #[Test]
    public function parseModelResponseParsesJsonAndFallsBackOnInvalidOutput(): void
    {
        $valid = OllamaService::parseModelResponse(
            "```json\n{\"cause\":\"Uszkodzony czujnik\",\"checks\":\"Zmierz opór\",\"parts\":\"Czujnik PT100\"}\n```"
        );
        $this->assertSame([
            'cause' => 'Uszkodzony czujnik',
            'checks' => 'Zmierz opór',
            'parts' => 'Czujnik PT100',
        ], $valid);

        $fallback = OllamaService::parseModelResponse(OllamaClient::UNAVAILABLE_MESSAGE);
        $this->assertSame([
            'cause' => OllamaClient::UNAVAILABLE_MESSAGE,
            'checks' => OllamaClient::UNAVAILABLE_MESSAGE,
            'parts' => OllamaClient::UNAVAILABLE_MESSAGE,
        ], $fallback);
    }

    private function makeTicket(
        int $id,
        ?int $assignedTo,
        ?string $aiSuggestion = null,
    ): Ticket {
        return new Ticket(
            id: $id,
            assetId: 3,
            assetName: 'Centrum CNC Alpha',
            assetSerialNumber: 'SN-CNC-001',
            categoryName: 'Obrabiarki CNC',
            clientName: 'Fabryka Sp. z o.o.',
            clientCity: 'Kraków',
            clientId: 2,
            reportedBy: 10,
            reporterName: 'Ewa Zgłaszająca',
            assignedTo: $assignedTo,
            technicianName: $assignedTo === null ? 'Nieprzypisane' : 'Jan Technik',
            title: 'Awaria wrzeciona',
            description: 'Wyciek oleju przy wrzecionie i spadek obrotów',
            priority: TicketPriority::HIGH,
            status: TicketStatus::IN_PROGRESS,
            aiSuggestion: $aiSuggestion,
            scheduledFor: null,
            visitDurationMinutes: 120,
            createdAt: '2026-12-20 08:00:00',
            updatedAt: '2026-12-20 09:00:00',
            closedAt: null,
        );
    }

    private function makeAsset(): Asset
    {
        return new Asset(
            id: 3,
            clientId: 2,
            clientName: 'Fabryka Sp. z o.o.',
            clientCity: 'Kraków',
            clientAddress: 'ul. Przemysłowa 1',
            categoryId: 4,
            categoryName: 'Obrabiarki CNC',
            name: 'Centrum CNC Alpha',
            serialNumber: 'SN-CNC-001',
            status: AssetStatus::IN_REPAIR,
            manufacturer: 'Haas',
            model: 'VF-2',
            productionYear: 2021,
            udtNumber: null,
            locationDetails: 'Hala A',
            lastInspectionAt: '2026-06-01 00:00:00',
            nextInspectionAt: '2027-06-01 00:00:00',
            udtValidUntil: null,
            operatingHours: 3200,
            technicianName: 'Jan Technik',
            technicianCode: 'TECH-01',
            activeTicketId: 42,
            approvalStatus: AssetApprovalStatus::APPROVED,
            assignedTechnicianId: 25,
        );
    }

    private function captureOutput(callable $fn): string
    {
        ob_start();
        try {
            $fn();

            return (string) ob_get_clean();
        } catch (\Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }
    }
}
