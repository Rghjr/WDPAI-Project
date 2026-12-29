#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Repository\ReminderRepository;
use App\Service\InspectionReminderService;
use App\Service\MailService;

$autoloadPath = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoloadPath)) {
    fwrite(STDERR, "Brak pliku vendor/autoload.php. Uruchom composer install.\n");
    exit(1);
}

require $autoloadPath;

$logDir = dirname(__DIR__) . '/var/log';
$logFile = $logDir . '/cron.log';

$writeLog = static function (string $line) use ($logDir, $logFile): void {
    $timestamp = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $formatted = '[' . $timestamp . '] ' . $line . PHP_EOL;
    fwrite(STDOUT, $formatted);

    if (!is_dir($logDir) && !@mkdir($logDir, 0775, true) && !is_dir($logDir)) {
        return;
    }

    @file_put_contents($logFile, $formatted, FILE_APPEND | LOCK_EX);
};

try {
    $service = new InspectionReminderService(
        new ReminderRepository(),
        new MailService(),
    );
    $summary = $service->sendDueReminders();

    $writeLog(sprintf(
        'Przypomnienia o przeglądach (termin %s): maszyny=%d wysłane=%d pominięte=%d błędy=%d',
        $summary['target_date'],
        $summary['due_assets'],
        $summary['sent'],
        $summary['skipped'],
        $summary['failed'],
    ));

    foreach ($summary['results'] as $result) {
        $line = sprintf(
            'maszyna=%d odbiorca=%s status=%s',
            $result['asset_id'],
            $result['recipient_email'],
            $result['status'],
        );
        if ($result['error'] !== null) {
            $line .= ' błąd=' . $result['error'];
        }
        $writeLog($line);
    }
} catch (Throwable $exception) {
    $writeLog('Błąd zadania przypomnień: ' . $exception->getMessage());
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}

exit(0);
