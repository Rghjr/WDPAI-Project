<?php

declare(strict_types=1);

namespace App\Test;

use App\Model\TicketPriority;
use App\Service\PriorityChangeService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PriorityChangeTests extends TestCase
{
    #[Test]
    public function validate_TrimsAndReturnsNote(): void
    {
        $service = new PriorityChangeService();

        $this->assertSame(
            'Klient zgłosił wyciek oleju',
            $service->validate(TicketPriority::MEDIUM, TicketPriority::HIGH, '  Klient zgłosił wyciek oleju  '),
        );
    }

    #[Test]
    public function validate_AcceptsNoteWithExactlyMaxLength(): void
    {
        $service = new PriorityChangeService();
        $note = str_repeat('a', PriorityChangeService::MAX_NOTE_LENGTH);

        $this->assertSame(
            $note,
            $service->validate(TicketPriority::LOW, TicketPriority::CRITICAL, $note),
        );
    }

    #[Test]
    public function validate_RejectsEmptyOrWhitespaceOnlyNote(): void
    {
        $service = new PriorityChangeService();

        foreach (['', '   ', "\t\n"] as $note) {
            try {
                $service->validate(TicketPriority::LOW, TicketPriority::HIGH, $note);
                $this->fail('Expected empty note to be rejected.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    #[Test]
    public function validate_RejectsNoteLongerThanMaxLength(): void
    {
        $service = new PriorityChangeService();
        $note = str_repeat('a', PriorityChangeService::MAX_NOTE_LENGTH + 1);

        $this->expectException(InvalidArgumentException::class);
        $service->validate(TicketPriority::LOW, TicketPriority::HIGH, $note);
    }

    #[Test]
    public function validate_RejectsSamePriority(): void
    {
        $service = new PriorityChangeService();

        $this->expectException(InvalidArgumentException::class);
        $service->validate(TicketPriority::HIGH, TicketPriority::HIGH, 'Powód');
    }
}
