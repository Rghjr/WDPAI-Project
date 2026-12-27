<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Asset;
use App\Model\AssetStatus;
use App\Model\Ticket;
use App\Model\TicketPriority;
use App\Model\TicketStatus;
use App\Repository\AiSuggestionRepository;
use App\Repository\AssetRepository;
use App\Repository\TicketRepository;

final class OllamaService implements TicketDiagnosisServiceInterface
{
    public const SIMILAR_TICKETS_LIMIT = 5;
    public const CATEGORY_ASSETS_LIMIT = 10;
    public const MAX_KEYWORDS = 6;
    private const KEYWORD_MIN_LENGTH = 4;

    public function __construct(
        private OllamaClientInterface $client,
        private TicketRepository $ticketRepository,
        private AssetRepository $assetRepository,
        private AiSuggestionRepository $suggestionRepository,
    ) {
    }

    /**
     * @return array{id: int, cause: string, checks: string, parts: string, similarTicketIds: array<int, int>}
     */
    public function diagnose(Ticket $ticket, ?int $askedBy): array
    {
        $asset = $this->assetRepository->findById($ticket->assetId);

        $currentNotes = [];
        foreach ($this->ticketRepository->findHistoryByTicketId($ticket->id) as $row) {
            $note = trim((string) ($row['note'] ?? ''));
            if ($note !== '') {
                $currentNotes[] = $note;
            }
        }

        $assetHistory = $this->ticketRepository->findHistoryByAssetId($ticket->assetId, $ticket->id);
        $keywords = self::extractKeywords($ticket->title . ' ' . $ticket->description);
        $similarTickets = $this->ticketRepository->findSimilarClosedTickets(
            $ticket->id,
            $asset?->categoryId ?? 0,
            $keywords,
            self::SIMILAR_TICKETS_LIMIT,
        );
        $categoryAssets = $asset === null
            ? []
            : $this->assetRepository->findCategoryOverview(
                $asset->categoryId,
                $asset->id,
                self::CATEGORY_ASSETS_LIMIT,
            );

        $prompt = self::buildPrompt(
            $ticket,
            $asset,
            $currentNotes,
            $assetHistory,
            $similarTickets,
            $categoryAssets,
        );
        $parsed = self::parseModelResponse($this->client->generate($prompt));

        $similarTicketIds = [];
        foreach ($similarTickets as $similarTicket) {
            $similarTicketIds[] = (int) $similarTicket['id'];
        }

        $id = $this->suggestionRepository->create(
            $ticket->id,
            $askedBy,
            $parsed['cause'],
            $parsed['checks'],
            $parsed['parts'],
            $similarTicketIds,
        );

        return [
            'id' => $id,
            'cause' => $parsed['cause'],
            'checks' => $parsed['checks'],
            'parts' => $parsed['parts'],
            'similarTicketIds' => $similarTicketIds,
        ];
    }

    /**
     * @param array<int, string> $currentNotes
     * @param array<int, array<string, mixed>> $assetHistory
     * @param array<int, array<string, mixed>> $similarTickets
     * @param array<int, array<string, mixed>> $categoryAssets
     */
    public static function buildPrompt(
        Ticket $ticket,
        ?Asset $asset,
        array $currentNotes,
        array $assetHistory,
        array $similarTickets,
        array $categoryAssets,
    ): string {
        $lines = [
            'Jesteś doświadczonym diagnostą serwisowym maszyn przemysłowych.',
            'Przygotuj wstępną diagnozę awarii na podstawie wyłącznie poniższych danych.',
            'Nie masz dostępu do zdjęć ani wcześniejszych odpowiedzi AI.',
            '',
            '## Zgłoszenie',
            'Numer: #' . $ticket->id,
            'Tytuł: ' . self::oneLine($ticket->title),
            'Priorytet: ' . $ticket->priority->label(),
            'Status: ' . $ticket->status->label(),
            'Opis: ' . self::oneLine($ticket->description),
            'Notatki zgłoszenia:',
        ];

        if ($currentNotes === []) {
            $lines[] = '- Brak notatek.';
        } else {
            foreach ($currentNotes as $note) {
                $lines[] = '- ' . self::oneLine($note);
            }
        }

        $lines[] = '';
        $lines[] = '## Karta maszyny';
        foreach (self::buildAssetCardLines($ticket, $asset) as $cardLine) {
            $lines[] = $cardLine;
        }

        $lines[] = '';
        $lines[] = '## Historia zgłoszeń tej maszyny';
        if ($assetHistory === []) {
            $lines[] = 'Brak wcześniejszych zgłoszeń tej maszyny.';
        } else {
            foreach ($assetHistory as $historyTicket) {
                $lines[] = sprintf(
                    '- #%d [%s, priorytet: %s, utworzone: %s%s] %s',
                    (int) ($historyTicket['id'] ?? 0),
                    self::ticketStatusLabel((string) ($historyTicket['status'] ?? '')),
                    self::ticketPriorityLabel((string) ($historyTicket['priority'] ?? '')),
                    self::shortTimestamp($historyTicket['created_at'] ?? null),
                    isset($historyTicket['closed_at']) && $historyTicket['closed_at'] !== null
                        ? ', zamknięte: ' . self::shortTimestamp($historyTicket['closed_at'])
                        : '',
                    self::oneLine((string) ($historyTicket['title'] ?? '')),
                );
                $lines[] = '  Opis: ' . self::oneLine((string) ($historyTicket['description'] ?? ''));
                $historyNotes = trim((string) ($historyTicket['notes'] ?? ''));
                if ($historyNotes !== '') {
                    $lines[] = '  Notatki: ' . self::oneLine($historyNotes);
                }
            }
        }

        $lines[] = '';
        $lines[] = '## Podobne zamknięte naprawy';
        if ($similarTickets === []) {
            $lines[] = 'Brak podobnych zamkniętych napraw.';
        } else {
            foreach ($similarTickets as $similarTicket) {
                $lines[] = sprintf(
                    '- #%d [kategoria: %s, maszyna: %s, zamknięte: %s] %s',
                    (int) ($similarTicket['id'] ?? 0),
                    self::oneLine((string) ($similarTicket['category_name'] ?? '')),
                    self::oneLine((string) ($similarTicket['asset_name'] ?? '')),
                    self::shortTimestamp($similarTicket['closed_at'] ?? null),
                    self::oneLine((string) ($similarTicket['title'] ?? '')),
                );
                $lines[] = '  Opis: ' . self::oneLine((string) ($similarTicket['description'] ?? ''));
                $similarNotes = trim((string) ($similarTicket['notes'] ?? ''));
                if ($similarNotes !== '') {
                    $lines[] = '  Notatki: ' . self::oneLine($similarNotes);
                }
            }
        }

        $lines[] = '';
        $lines[] = '## Inne maszyny z tej samej kategorii (skrót)';
        if ($categoryAssets === []) {
            $lines[] = 'Brak innych maszyn w tej kategorii.';
        } else {
            foreach ($categoryAssets as $categoryAsset) {
                $lines[] = sprintf(
                    '- Nazwa: %s; producent: %s; model: %s; status: %s; godziny pracy: %d',
                    self::oneLine((string) ($categoryAsset['name'] ?? '')),
                    self::display(isset($categoryAsset['manufacturer']) ? (string) $categoryAsset['manufacturer'] : null),
                    self::display(isset($categoryAsset['model']) ? (string) $categoryAsset['model'] : null),
                    self::assetStatusLabel((string) ($categoryAsset['status'] ?? '')),
                    (int) ($categoryAsset['operating_hours'] ?? 0),
                );
            }
        }

        $lines[] = '';
        $lines[] = '## Polecenie';
        $lines[] = 'Ustal najbardziej prawdopodobną przyczynę, czynności kontrolne i potrzebne części.';
        $lines[] = 'Odpowiedz wyłącznie poprawnym JSON po polsku, bez markdown i komentarzy, w formacie:';
        $lines[] = '{"cause":"...","checks":"...","parts":"..."}';
        $lines[] = 'Wartości cause, checks i parts muszą być niepustymi tekstami.';

        return implode("\n", $lines);
    }

    /**
     * @return array<int, string>
     */
    public static function extractKeywords(string $text, int $limit = self::MAX_KEYWORDS): array
    {
        $matches = [];
        if (preg_match_all('/[\p{L}\p{N}]{' . self::KEYWORD_MIN_LENGTH . ',}/u', $text, $matches) === false) {
            return [];
        }

        $keywords = [];
        foreach ($matches[0] as $word) {
            $normalized = function_exists('mb_strtolower')
                ? mb_strtolower($word, 'UTF-8')
                : strtolower($word);
            if (!in_array($normalized, $keywords, true)) {
                $keywords[] = $normalized;
            }
            if (count($keywords) >= $limit) {
                break;
            }
        }

        return $keywords;
    }

    /**
     * @return array{cause: string, checks: string, parts: string}
     */
    public static function parseModelResponse(string $raw): array
    {
        $fallback = self::unavailableDiagnosis();
        $trimmed = trim($raw);
        if ($trimmed === '' || $trimmed === OllamaClient::UNAVAILABLE_MESSAGE) {
            return $fallback;
        }

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $trimmed, $matches) === 1) {
            $trimmed = trim($matches[1]);
        }

        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded)) {
            $start = strpos($trimmed, '{');
            $end = strrpos($trimmed, '}');
            if ($start !== false && $end !== false && $end > $start) {
                $candidate = substr($trimmed, $start, $end - $start + 1);
                $decoded = json_decode($candidate, true);
            }
        }

        if (!is_array($decoded)) {
            return $fallback;
        }

        $cause = $decoded['cause'] ?? null;
        $checks = $decoded['checks'] ?? null;
        $parts = $decoded['parts'] ?? null;
        if (!is_string($cause) || !is_string($checks) || !is_string($parts)) {
            return $fallback;
        }

        $cause = trim($cause);
        $checks = trim($checks);
        $parts = trim($parts);
        if ($cause === '' || $checks === '' || $parts === '') {
            return $fallback;
        }

        return [
            'cause' => $cause,
            'checks' => $checks,
            'parts' => $parts,
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function buildAssetCardLines(Ticket $ticket, ?Asset $asset): array
    {
        if ($asset === null) {
            return [
                'Nazwa: ' . $ticket->assetName,
                'Numer seryjny: ' . $ticket->assetSerialNumber,
                'Kategoria: ' . $ticket->categoryName,
                'Klient: ' . $ticket->clientName . ' (' . $ticket->clientCity . ')',
            ];
        }

        return [
            'Nazwa: ' . $asset->name,
            'Numer seryjny: ' . $asset->serialNumber,
            'Kategoria: ' . $asset->categoryName,
            'Producent: ' . self::display($asset->manufacturer),
            'Model: ' . self::display($asset->model),
            'Rok produkcji: ' . ($asset->productionYear === null ? 'brak danych' : (string) $asset->productionYear),
            'Numer UDT: ' . self::display($asset->udtNumber),
            'Lokalizacja: ' . self::display($asset->locationDetails),
            'Status: ' . $asset->status->label(),
            'Godziny pracy: ' . $asset->operatingHours,
            'Ostatni przegląd: ' . self::shortTimestamp($asset->lastInspectionAt),
            'Następny przegląd: ' . self::shortTimestamp($asset->nextInspectionAt),
            'UDT ważny do: ' . self::shortTimestamp($asset->udtValidUntil),
            'Klient: ' . $asset->clientName . ' (' . $asset->clientCity . ')',
        ];
    }

    /**
     * @return array{cause: string, checks: string, parts: string}
     */
    private static function unavailableDiagnosis(): array
    {
        return [
            'cause' => OllamaClient::UNAVAILABLE_MESSAGE,
            'checks' => OllamaClient::UNAVAILABLE_MESSAGE,
            'parts' => OllamaClient::UNAVAILABLE_MESSAGE,
        ];
    }

    private static function display(?string $value): string
    {
        $trimmed = $value === null ? '' : trim($value);

        return $trimmed === '' ? 'brak danych' : $trimmed;
    }

    private static function oneLine(string $value): string
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($value));

        return $normalized === null ? trim($value) : $normalized;
    }

    private static function shortTimestamp(mixed $value): string
    {
        if (!is_string($value) || trim($value) === '') {
            return 'brak danych';
        }

        return substr(trim($value), 0, 16);
    }

    private static function ticketStatusLabel(string $value): string
    {
        return TicketStatus::tryFrom($value)?->label() ?? $value;
    }

    private static function ticketPriorityLabel(string $value): string
    {
        return TicketPriority::tryFrom($value)?->label() ?? $value;
    }

    private static function assetStatusLabel(string $value): string
    {
        return AssetStatus::tryFrom($value)?->label() ?? $value;
    }
}
