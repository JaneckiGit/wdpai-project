<?php

declare(strict_types=1);

namespace App\Tests;

use App\AllowMethods;
use App\Controller\AppController;
use App\Routing;
use PHPUnit\Framework\TestCase;

/*
 * Router (Laboratorium 2, 405 z Laboratorium 12). Zamiast prawdziwych kontrolerów, które łączą się z bazą, trasy
 * wskazują kontroler testowy – zapisuje, która akcja została wywołana i z jakimi parametrami.
 */
final class RoutingTest extends TestCase
{
    private Routing $routing;

    protected function setUp(): void
    {
        RecordingController::$calls = [];
        $this->routing = new Routing();
        $this->routing->get('/venues', RecordingController::class, 'index');
        $this->routing->get('/venues/{id}', RecordingController::class, 'show');
        $this->routing->post('/api/reservations/{id}/cancel', RecordingController::class, 'cancel');
        $this->routing->get('/logout', RecordingController::class, 'logout');
    }

    public function testStaticRouteCallsAction(): void
    {
        self::assertTrue($this->routing->dispatch('GET', '/venues'));
        self::assertSame([['index', []]], RecordingController::$calls);
    }

    public function testQueryStringIsIgnoredWhenMatching(): void
    {
        self::assertTrue($this->routing->dispatch('GET', '/venues?purpose=work&mode=seats'));
        self::assertSame([['index', []]], RecordingController::$calls);
    }

    public function testPathParameterIsPassedAsInt(): void
    {
        self::assertTrue($this->routing->dispatch('GET', '/venues/42'));
        self::assertSame([['show', [42]]], RecordingController::$calls);
    }

    public function testNonNumericIdDoesNotMatch(): void
    {
        self::assertFalse($this->routing->dispatch('GET', '/venues/abc'));
        self::assertSame([], $this->routing->allowedMethods(), 'brak trasy = 404');
        self::assertSame([], RecordingController::$calls);
    }

    public function testUnknownPathIsNotFound(): void
    {
        self::assertFalse($this->routing->dispatch('GET', '/venues/1/edit/extra'));
        self::assertSame([], $this->routing->allowedMethods());
    }

    public function testWrongMethodReportsAllowedMethodsFor405(): void
    {
        self::assertFalse($this->routing->dispatch('GET', '/api/reservations/7/cancel'));
        self::assertSame(['POST'], $this->routing->allowedMethods());
        self::assertSame([], RecordingController::$calls);
    }

    public function testAllowMethodsAttributeBlocksActionBeforeControllerIsCreated(): void
    {
        $this->routing->controllerFactory(RecordingController::class, static function (): never {
            self::fail('Kontroler nie powinien powstać dla niedozwolonej metody.');
        });

        self::assertFalse($this->routing->dispatch('GET', '/logout'));
        self::assertSame(['POST'], $this->routing->allowedMethods());
    }

    public function testControllerFactoryIsUsedForMatchingRoute(): void
    {
        $created = 0;
        $this->routing->controllerFactory(RecordingController::class, static function () use (&$created): RecordingController {
            $created++;

            return new RecordingController();
        });

        $this->routing->dispatch('GET', '/venues/5');

        self::assertSame(1, $created);
        self::assertSame([['show', [5]]], RecordingController::$calls);
    }
}

/* Kontroler testowy: AppController bez konstruktora nie otwiera połączenia z bazą, dopóki akcja o nie nie poprosi. */
final class RecordingController extends AppController
{
    /** @var list<array{0: string, 1: list<int|string>}> */
    public static array $calls = [];

    public function index(): void
    {
        self::$calls[] = ['index', []];
    }

    public function show(int $id): void
    {
        self::$calls[] = ['show', [$id]];
    }

    public function cancel(int $id): void
    {
        self::$calls[] = ['cancel', [$id]];
    }

    #[AllowMethods(['POST'])]
    public function logout(): void
    {
        self::$calls[] = ['logout', []];
    }
}
