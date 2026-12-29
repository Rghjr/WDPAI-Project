<?php

declare(strict_types=1);

namespace App\Test;

use App\Service\BaseLocationService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class BaseLocationTests extends TestCase
{
    #[Test]
    public function validate_AcceptsDotAndCommaDecimals(): void
    {
        $service = new BaseLocationService();

        $dot = $service->validate(['latitude' => '52.4064', 'longitude' => '16.9252']);
        $comma = $service->validate(['latitude' => '52,4064', 'longitude' => '-16,9252']);

        $this->assertSame([], $dot['errors']);
        $this->assertSame(52.4064, $dot['values']['latitude']);
        $this->assertSame(16.9252, $dot['values']['longitude']);
        $this->assertSame([], $comma['errors']);
        $this->assertSame(52.4064, $comma['values']['latitude']);
        $this->assertSame(-16.9252, $comma['values']['longitude']);
    }

    #[Test]
    public function validate_AcceptsBoundaryValues(): void
    {
        $service = new BaseLocationService();

        $result = $service->validate(['latitude' => '-90', 'longitude' => '180']);

        $this->assertSame([], $result['errors']);
        $this->assertSame(-90.0, $result['values']['latitude']);
        $this->assertSame(180.0, $result['values']['longitude']);
    }

    #[Test]
    public function validate_RequiresBothCoordinates(): void
    {
        $service = new BaseLocationService();

        $result = $service->validate(['latitude' => '', 'longitude' => '   ']);

        $this->assertArrayHasKey('latitude', $result['errors']);
        $this->assertArrayHasKey('longitude', $result['errors']);
        $this->assertNull($result['values']['latitude']);
        $this->assertNull($result['values']['longitude']);
    }

    #[Test]
    public function validate_RejectsMalformedAndOutOfRangeValues(): void
    {
        $service = new BaseLocationService();

        $malformed = $service->validate(['latitude' => '52.4.1', 'longitude' => 'abc']);
        $this->assertArrayHasKey('latitude', $malformed['errors']);
        $this->assertArrayHasKey('longitude', $malformed['errors']);

        $outOfRange = $service->validate(['latitude' => '90.0001', 'longitude' => '-180.0001']);
        $this->assertArrayHasKey('latitude', $outOfRange['errors']);
        $this->assertArrayHasKey('longitude', $outOfRange['errors']);
        $this->assertStringContainsString('-90', $outOfRange['errors']['latitude']);
        $this->assertStringContainsString('180', $outOfRange['errors']['longitude']);
    }
}
