<?php

declare(strict_types=1);

namespace App\Service;

interface InspectionReminderNotifierInterface
{
    /**
     * @param array<int, array{label: string, date: string}> $dueItems
     */
    public function sendInspectionReminderEmail(
        string $recipientEmail,
        string $firstName,
        int $assetId,
        string $assetName,
        string $serialNumber,
        ?string $clientName,
        array $dueItems,
        int $daysUntil,
    ): void;
}
