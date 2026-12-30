<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\TicketPriority;
use InvalidArgumentException;

final class PriorityChangeService
{
    public const MAX_NOTE_LENGTH = 200;

    public function validate(TicketPriority $current, TicketPriority $new, string $note): string
    {
        if ($current === $new) {
            throw new InvalidArgumentException(t('validation.priority.same'));
        }

        $note = trim($note);
        if ($note === '') {
            throw new InvalidArgumentException(t('validation.priority.note_required'));
        }

        $noteLength = preg_match_all('/./u', $note);
        if ($noteLength === false || $noteLength > self::MAX_NOTE_LENGTH) {
            throw new InvalidArgumentException(
                t('validation.priority.note_too_long', ['max' => self::MAX_NOTE_LENGTH]),
            );
        }

        return $note;
    }
}
