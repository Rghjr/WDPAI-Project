<?php

declare(strict_types=1);

namespace App\Test;

use App\Service\VisitScheduleService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class VisitScheduleTests extends TestCase
{
    #[Test]
    public function parseStart_ConvertsWarsawLocalTimeToUtc(): void
    {
        $service = new VisitScheduleService();

        $this->assertSame('2026-12-27 09:00:00+00:00', $service->parseStart('2026-12-27T10:00'));
        $this->assertSame('2026-07-01 08:00:00+00:00', $service->parseStart('2026-07-01T10:00'));
        $this->assertNull($service->parseStart(''));
    }

    #[Test]
    public function parseStart_RejectsInvalidDate(): void
    {
        $service = new VisitScheduleService();

        $this->expectException(InvalidArgumentException::class);
        $service->parseStart('2026-02-31T10:00');
    }

    #[Test]
    public function parseDuration_DefaultsTo120AndAcceptsPositiveIntegers(): void
    {
        $service = new VisitScheduleService();

        $this->assertSame(120, $service->parseDuration(''));
        $this->assertSame(1, $service->parseDuration('1'));
        $this->assertSame(90, $service->parseDuration('90'));
        $this->assertSame(999999, $service->parseDuration('999999'));
    }

    #[Test]
    public function parseDuration_RejectsZeroNegativeNonIntegerAndText(): void
    {
        $service = new VisitScheduleService();

        foreach (['0', '-5', '1.5', 'abc'] as $value) {
            try {
                $service->parseDuration($value);
                $this->fail('Expected invalid duration for: ' . $value);
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    #[Test]
    public function toInputAndDisplay_UseWarsawTime(): void
    {
        $service = new VisitScheduleService();

        $this->assertSame('2026-12-27T10:00', $service->toInput('2026-12-27 09:00:00+00'));
        $this->assertSame('2026-12-27 10:00', $service->toDisplay('2026-12-27 09:00:00+00'));
        $this->assertSame('', $service->toInput(null));
        $this->assertSame('', $service->toDisplay(null));
    }
}
