<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;
use DateTimeZone;
use Exception;
use InvalidArgumentException;

final class VisitScheduleService
{
    public const DEFAULT_DURATION_MINUTES = 120;

    private DateTimeZone $timezone;

    public function __construct(?DateTimeZone $timezone = null)
    {
        $this->timezone = $timezone ?? new DateTimeZone('Europe/Warsaw');
    }

    public function parseStart(string $raw): ?string
    {
        $value = trim($raw);
        if ($value === '') {
            return null;
        }

        $start = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, $this->timezone);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $start === false
            || (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        ) {
            throw new InvalidArgumentException('Nieprawidłowy początek wizyty.');
        }

        return $start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:sP');
    }

    public function parseDuration(string $raw): int
    {
        $value = trim($raw);
        if ($value === '') {
            return self::DEFAULT_DURATION_MINUTES;
        }

        $duration = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($duration === false) {
            throw new InvalidArgumentException('Czas wizyty musi być liczbą całkowitą większą od zera.');
        }

        return $duration;
    }

    public function toInput(?string $scheduledFor): string
    {
        $start = $this->parseStoredStart($scheduledFor);

        return $start === null ? '' : $start->setTimezone($this->timezone)->format('Y-m-d\TH:i');
    }

    public function toDisplay(?string $scheduledFor): string
    {
        $start = $this->parseStoredStart($scheduledFor);

        return $start === null ? '' : $start->setTimezone($this->timezone)->format('Y-m-d H:i');
    }

    private function parseStoredStart(?string $value): ?DateTimeImmutable
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (Exception) {
            return null;
        }
    }
}
