<?php

declare(strict_types=1);

namespace App\Test;

use App\Controller\AppController;
use App\Routing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RoutingStubController extends AppController
{
    public static array $calls = [];

    public function update(int $id): void
    {
        self::$calls[] = ['update', $id];
    }

    public function remove(int $id): void
    {
        self::$calls[] = ['remove', $id];
    }

    public function language(string $code): void
    {
        self::$calls[] = ['language', $code];
    }
}

final class RoutingTests extends TestCase
{
    protected function setUp(): void
    {
        RoutingStubController::$calls = [];
    }

    #[Test]
    public function patchRouteDispatchesNumericIdAsInt(): void
    {
        $routing = new Routing();
        $routing->patch('/items/{id}', RoutingStubController::class, 'update');

        $matched = $routing->dispatch('PATCH', '/items/42');

        $this->assertTrue($matched);
        $this->assertSame([['update', 42]], RoutingStubController::$calls);
    }

    #[Test]
    public function deleteRouteDispatchesNumericIdAsInt(): void
    {
        $routing = new Routing();
        $routing->delete('/items/{id}', RoutingStubController::class, 'remove');

        $matched = $routing->dispatch('DELETE', '/items/7');

        $this->assertTrue($matched);
        $this->assertSame([['remove', 7]], RoutingStubController::$calls);
    }

    #[Test]
    public function patchRouteDoesNotMatchPostMethod(): void
    {
        $routing = new Routing();
        $routing->patch('/items/{id}', RoutingStubController::class, 'update');

        $matched = $routing->dispatch('POST', '/items/42');

        $this->assertFalse($matched);
        $this->assertSame([], RoutingStubController::$calls);
    }

    #[Test]
    public function deleteRouteDoesNotMatchGetMethod(): void
    {
        $routing = new Routing();
        $routing->delete('/items/{id}', RoutingStubController::class, 'remove');

        $matched = $routing->dispatch('GET', '/items/7');

        $this->assertFalse($matched);
        $this->assertSame([], RoutingStubController::$calls);
    }

    #[Test]
    public function nonNumericIdDoesNotMatchAnyRoute(): void
    {
        $routing = new Routing();
        $routing->patch('/items/{id}', RoutingStubController::class, 'update');
        $routing->delete('/items/{id}', RoutingStubController::class, 'remove');

        $this->assertFalse($routing->dispatch('PATCH', '/items/abc'));
        $this->assertFalse($routing->dispatch('DELETE', '/items/abc'));
        $this->assertSame([], RoutingStubController::$calls);
    }

    #[Test]
    public function languageRouteDispatchesStringCode(): void
    {
        $routing = new Routing();
        $routing->get('/lang/{code}', RoutingStubController::class, 'language');

        $matched = $routing->dispatch('GET', '/lang/en');

        $this->assertTrue($matched);
        $this->assertSame([['language', 'en']], RoutingStubController::$calls);
    }

    #[Test]
    public function unknownPathReturnsFalse(): void
    {
        $routing = new Routing();
        $routing->delete('/items/{id}', RoutingStubController::class, 'remove');

        $this->assertFalse($routing->dispatch('DELETE', '/missing/1'));
        $this->assertSame([], RoutingStubController::$calls);
    }
}
