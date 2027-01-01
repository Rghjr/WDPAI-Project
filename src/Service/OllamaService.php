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
            t('diagnosis.prompt.persona'),
            t('diagnosis.prompt.task'),
            t('diagnosis.prompt.no_photos'),
            '',
            t('diagnosis.prompt.section_ticket'),
            t('diagnosis.prompt.ticket_number', ['id' => $ticket->id]),
            t('diagnosis.prompt.ticket_title', ['title' => self::oneLine($ticket->title)]),
            t('diagnosis.prompt.priority', ['priority' => self::ticketPriorityLabel($ticket->priority->value)]),
            t('diagnosis.prompt.status', ['status' => self::ticketStatusLabel($ticket->status->value)]),
            t('diagnosis.prompt.description', ['description' => self::oneLine($ticket->description)]),
            t('diagnosis.prompt.ticket_notes'),
        ];

        if ($currentNotes === []) {
            $lines[] = t('diagnosis.prompt.no_notes');
        } else {
            foreach ($currentNotes as $note) {
                $lines[] = '- ' . self::oneLine($note);
            }
        }

        $lines[] = '';
        $lines[] = t('diagnosis.prompt.section_asset');
        foreach (self::buildAssetCardLines($ticket, $asset) as $cardLine) {
            $lines[] = $cardLine;
        }

        $lines[] = '';
        $lines[] = t('diagnosis.prompt.section_history');
        if ($assetHistory === []) {
            $lines[] = t('diagnosis.prompt.no_history');
        } else {
            foreach ($assetHistory as $historyTicket) {
                $closedAt = isset($historyTicket['closed_at']) && $historyTicket['closed_at'] !== null
                    ? t('diagnosis.prompt.closed_at', ['date' => self::shortTimestamp($historyTicket['closed_at'])])
                    : '';
                $lines[] = t('diagnosis.prompt.history_item', [
                    'id' => (int) ($historyTicket['id'] ?? 0),
                    'status' => self::ticketStatusLabel((string) ($historyTicket['status'] ?? '')),
                    'priority' => self::ticketPriorityLabel((string) ($historyTicket['priority'] ?? '')),
                    'created' => self::shortTimestamp($historyTicket['created_at'] ?? null),
                    'closed' => $closedAt,
                    'title' => self::oneLine((string) ($historyTicket['title'] ?? '')),
                ]);
                $lines[] = t('diagnosis.prompt.item_description', [
                    'value' => self::oneLine((string) ($historyTicket['description'] ?? '')),
                ]);
                $historyNotes = trim((string) ($historyTicket['notes'] ?? ''));
                if ($historyNotes !== '') {
                    $lines[] = t('diagnosis.prompt.item_notes', [
                        'value' => self::oneLine($historyNotes),
                    ]);
                }
            }
        }

        $lines[] = '';
        $lines[] = t('diagnosis.prompt.section_similar');
        if ($similarTickets === []) {
            $lines[] = t('diagnosis.prompt.no_similar');
        } else {
            foreach ($similarTickets as $similarTicket) {
                $lines[] = t('diagnosis.prompt.similar_item', [
                    'id' => (int) ($similarTicket['id'] ?? 0),
                    'category' => self::oneLine((string) ($similarTicket['category_name'] ?? '')),
                    'asset' => self::oneLine((string) ($similarTicket['asset_name'] ?? '')),
                    'closed' => self::shortTimestamp($similarTicket['closed_at'] ?? null),
                    'title' => self::oneLine((string) ($similarTicket['title'] ?? '')),
                ]);
                $lines[] = t('diagnosis.prompt.item_description', [
                    'value' => self::oneLine((string) ($similarTicket['description'] ?? '')),
                ]);
                $similarNotes = trim((string) ($similarTicket['notes'] ?? ''));
                if ($similarNotes !== '') {
                    $lines[] = t('diagnosis.prompt.item_notes', [
                        'value' => self::oneLine($similarNotes),
                    ]);
                }
            }
        }

        $lines[] = '';
        $lines[] = t('diagnosis.prompt.section_category_assets');
        if ($categoryAssets === []) {
            $lines[] = t('diagnosis.prompt.no_category_assets');
        } else {
            foreach ($categoryAssets as $categoryAsset) {
                $lines[] = t('diagnosis.prompt.category_asset_item', [
                    'name' => self::oneLine((string) ($categoryAsset['name'] ?? '')),
                    'manufacturer' => self::display(
                        isset($categoryAsset['manufacturer']) ? (string) $categoryAsset['manufacturer'] : null
                    ),
                    'model' => self::display(
                        isset($categoryAsset['model']) ? (string) $categoryAsset['model'] : null
                    ),
                    'status' => self::assetStatusLabel((string) ($categoryAsset['status'] ?? '')),
                    'hours' => (int) ($categoryAsset['operating_hours'] ?? 0),
                ]);
            }
        }

        $lines[] = '';
        $lines[] = t('diagnosis.prompt.section_instruction');
        $lines[] = t('diagnosis.prompt.instruction');
        $lines[] = t('diagnosis.prompt.json_instruction');
        $lines[] = '{"cause":"...","checks":"...","parts":"..."}';
        $lines[] = t('diagnosis.prompt.json_fields');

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
        if ($trimmed === '' || $trimmed === OllamaClient::unavailableMessage()) {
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
                t('diagnosis.prompt.asset_name', ['value' => $ticket->assetName]),
                t('diagnosis.prompt.asset_serial', ['value' => $ticket->assetSerialNumber]),
                t('diagnosis.prompt.asset_category', ['value' => $ticket->categoryName]),
                t('diagnosis.prompt.asset_client', [
                    'value' => $ticket->clientName . ' (' . $ticket->clientCity . ')',
                ]),
            ];
        }

        return [
            t('diagnosis.prompt.asset_name', ['value' => $asset->name]),
            t('diagnosis.prompt.asset_serial', ['value' => $asset->serialNumber]),
            t('diagnosis.prompt.asset_category', ['value' => $asset->categoryName]),
            t('diagnosis.prompt.asset_manufacturer', ['value' => self::display($asset->manufacturer)]),
            t('diagnosis.prompt.asset_model', ['value' => self::display($asset->model)]),
            t('diagnosis.prompt.asset_production_year', [
                'value' => $asset->productionYear === null
                    ? t('diagnosis.prompt.no_data')
                    : (string) $asset->productionYear,
            ]),
            t('diagnosis.prompt.asset_udt_number', ['value' => self::display($asset->udtNumber)]),
            t('diagnosis.prompt.asset_location', ['value' => self::display($asset->locationDetails)]),
            t('diagnosis.prompt.asset_status', ['value' => self::assetStatusLabel($asset->status->value)]),
            t('diagnosis.prompt.asset_operating_hours', ['value' => $asset->operatingHours]),
            t('diagnosis.prompt.asset_last_inspection', ['value' => self::shortTimestamp($asset->lastInspectionAt)]),
            t('diagnosis.prompt.asset_next_inspection', ['value' => self::shortTimestamp($asset->nextInspectionAt)]),
            t('diagnosis.prompt.asset_udt_valid_until', ['value' => self::shortTimestamp($asset->udtValidUntil)]),
            t('diagnosis.prompt.asset_client', [
                'value' => $asset->clientName . ' (' . $asset->clientCity . ')',
            ]),
        ];
    }

    /**
     * @return array{cause: string, checks: string, parts: string}
     */
    private static function unavailableDiagnosis(): array
    {
        $message = OllamaClient::unavailableMessage();

        return [
            'cause' => $message,
            'checks' => $message,
            'parts' => $message,
        ];
    }

    private static function display(?string $value): string
    {
        $trimmed = $value === null ? '' : trim($value);

        return $trimmed === '' ? t('diagnosis.prompt.no_data') : $trimmed;
    }

    private static function oneLine(string $value): string
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($value));

        return $normalized === null ? trim($value) : $normalized;
    }

    private static function shortTimestamp(mixed $value): string
    {
        if (!is_string($value) || trim($value) === '') {
            return t('diagnosis.prompt.no_data');
        }

        return substr(trim($value), 0, 16);
    }

    private static function ticketStatusLabel(string $value): string
    {
        if (TicketStatus::tryFrom($value) === null) {
            return $value;
        }

        return t('ticket_status.' . strtolower($value));
    }

    private static function ticketPriorityLabel(string $value): string
    {
        if (TicketPriority::tryFrom($value) === null) {
            return $value;
        }

        return t('ticket_priority.' . strtolower($value));
    }

    private static function assetStatusLabel(string $value): string
    {
        if (AssetStatus::tryFrom($value) === null) {
            return $value;
        }

        return t('asset_status.' . strtolower($value));
    }
}
