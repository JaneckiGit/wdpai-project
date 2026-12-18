<?php

declare(strict_types=1);

namespace App\Tests;

use App\Translator;
use PHPUnit\Framework\TestCase;

/* Laboratorium 14: oba katalogi tłumaczeń mają te same klucze i te same parametry w klamrach. */
final class TranslationCatalogTest extends TestCase
{
    protected function tearDown(): void
    {
        Translator::useLanguage(Translator::DEFAULT_LANGUAGE);
    }

    public function testCatalogsHaveTheSameKeys(): void
    {
        $polish = Translator::catalog('pl');
        $english = Translator::catalog('en');

        self::assertSame([], array_diff_key($polish, $english), 'Brak tłumaczenia angielskiego');
        self::assertSame([], array_diff_key($english, $polish), 'Brak tłumaczenia polskiego');
    }

    public function testCatalogsHaveTheSameParameters(): void
    {
        $english = Translator::catalog('en');

        foreach (Translator::catalog('pl') as $key => $text) {
            self::assertSame(self::parameters($text), self::parameters($english[$key]), 'Parametry klucza ' . $key);
        }
    }

    public function testInsertsParameters(): void
    {
        Translator::useLanguage('en');

        self::assertSame('The password must have at least 8 characters.', Translator::getInstance()->get('validation.password_min', ['min' => 8]));
    }

    public function testChoosesPolishPluralForm(): void
    {
        Translator::useLanguage('pl');
        $translator = Translator::getInstance();

        self::assertSame('1 miejsce', $translator->choice('seats.count', 1));
        self::assertSame('3 miejsca', $translator->choice('seats.count', 3));
        self::assertSame('12 miejsc', $translator->choice('seats.count', 12));
        self::assertSame('22 miejsca', $translator->choice('seats.count', 22));
    }

    public function testUnknownLanguageFallsBackToPolish(): void
    {
        Translator::useLanguage('../../etc/passwd');

        self::assertSame('pl', Translator::getInstance()->language());
        self::assertFalse(Translator::isSupported('de'));
    }

    /** @return string[] */
    private static function parameters(string $text): array
    {
        preg_match_all('/\{(\w+)\}/', $text, $matches);
        $names = $matches[1];
        sort($names);

        return $names;
    }
}
