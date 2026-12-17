<?php

declare(strict_types=1);

namespace App\Tests\Form;

use App\Form\AvailabilityWindowForm;
use PHPUnit\Framework\TestCase;

/* Okno dostępności lokalu: godziny, cena, liczba miejsc i wykrywanie nakładających się okien. */
final class AvailabilityWindowFormTest extends TestCase
{
    /** @param array<string, string> $override */
    private static function window(array $override = []): AvailabilityWindowForm
    {
        return new AvailabilityWindowForm(array_replace([
            'days' => 'mon-fri',
            'from' => '08:00',
            'to' => '16:00',
            'mode' => 'seats',
            'capacity' => '6',
            'price' => '15,50',
            'minHours' => '2',
        ], $override));
    }

    public function testValidWindowPassesAndExposesValues(): void
    {
        $window = self::window();

        self::assertTrue($window->isValid());
        self::assertSame([1, 2, 3, 4, 5], $window->weekdays());
        self::assertSame(8, $window->startHour());
        self::assertSame(16, $window->endHour());
        self::assertSame(15.5, $window->priceValue());
    }

    public function testEndBeforeStartIsRejected(): void
    {
        $window = self::window(['from' => '18:00', 'to' => '10:00']);

        self::assertFalse($window->isValid());
        self::assertSame('Godzina zakończenia musi być późniejsza niż rozpoczęcia.', $window->errors()['to']);
    }

    public function testNotFullHourIsRejected(): void
    {
        $window = self::window(['from' => '08:30']);

        self::assertFalse($window->isValid());
        self::assertArrayHasKey('from', $window->errors());
    }

    public function testPriceMustBePositiveWithAtMostTwoDecimals(): void
    {
        self::assertFalse(self::window(['price' => '0'])->isValid());
        self::assertFalse(self::window(['price' => '15.555'])->isValid());
        self::assertFalse(self::window(['price' => 'dużo'])->isValid());
    }

    public function testMinimumHoursCannotExceedWindowLength(): void
    {
        $window = self::window(['from' => '10:00', 'to' => '12:00', 'minHours' => '3']);

        self::assertFalse($window->isValid());
        self::assertSame('Minimalny czas rezerwacji nie może być dłuższy niż okno.', $window->errors()['minHours']);
    }

    public function testUnknownDaySetIsRejected(): void
    {
        $window = self::window(['days' => 'every-day']);

        self::assertFalse($window->isValid());
        self::assertSame('Wybierz dni.', $window->errors()['days']);
    }

    public function testWindowsWithSharedDayAndCrossingHoursOverlap(): void
    {
        $weekdays = self::window(['days' => 'mon-fri', 'from' => '08:00', 'to' => '16:00']);
        $friday = self::window(['days' => 'fri', 'from' => '15:00', 'to' => '20:00']);

        self::assertTrue($weekdays->overlaps($friday));
        self::assertTrue($friday->overlaps($weekdays));
    }

    public function testTouchingOrSeparateWindowsDoNotOverlap(): void
    {
        $morning = self::window(['from' => '08:00', 'to' => '12:00']);
        $afternoon = self::window(['from' => '12:00', 'to' => '16:00']);
        $weekend = self::window(['days' => 'sat-sun', 'from' => '08:00', 'to' => '12:00']);

        self::assertFalse($morning->overlaps($afternoon));
        self::assertFalse($morning->overlaps($weekend));
    }

    public function testMarkedOverlapBecomesError(): void
    {
        $window = self::window();
        $window->isValid();
        $window->markOverlapWith(2);

        self::assertStringContainsString('Pokrywa się z oknem 2', $window->errors()['from']);
    }
}
