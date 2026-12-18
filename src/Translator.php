<?php

declare(strict_types=1);

namespace App;

/*
Laboratorium 14 (kryterium 30): tłumaczenia interfejsu. Teksty nie są wpisane w widokach, kontrolerach ani formularzach,
tylko w katalogach translations/pl.php i translations/en.php – tablicach klucz => tekst. Kod prosi o tekst po kluczu,
np. get('validation.email'), a parametry w tekście zapisuje się w klamrach: get('validation.password_min', ['min' => 8])
dla „Hasło musi mieć co najmniej {min} znaków.”.

Język wybiera użytkownik przełącznikiem PL / EN; public/index.php zapisuje wybór w ciasteczku „lang”. Wartość spoza listy
LANGUAGES jest pomijana, więc z ciasteczka nigdy nie powstaje dowolna ścieżka pliku. Bez wyboru (także w testach
jednostkowych) obowiązuje polski.
*/
final class Translator
{
    public const LANGUAGES = ['pl', 'en'];
    public const DEFAULT_LANGUAGE = 'pl';
    public const COOKIE = 'lang';

    private static ?self $instance = null;

    /** @var array<string, string> */
    private array $messages;

    private function __construct(private readonly string $language)
    {
        $this->messages = self::catalog($language);
    }

    /* Jedna instancja na żądanie – katalog jest wczytywany raz. */
    public static function getInstance(): self
    {
        return self::$instance ??= new self(self::requestedLanguage());
    }

    /* Ustawia język na resztę żądania (po zmianie języka przełącznikiem i w testach). */
    public static function useLanguage(string $language): void
    {
        self::$instance = new self(in_array($language, self::LANGUAGES, true) ? $language : self::DEFAULT_LANGUAGE);
    }

    public static function isSupported(mixed $language): bool
    {
        return is_string($language) && in_array($language, self::LANGUAGES, true);
    }

    /** @return array<string, string> */
    public static function catalog(string $language): array
    {
        return require dirname(__DIR__) . '/translations/' . $language . '.php';
    }

    public function language(): string
    {
        return $this->language;
    }

    /* Tekst dla klucza z wstawionymi parametrami; brakujący klucz zwraca sam klucz, żeby było widać, czego brakuje. */
    public function get(string $key, array $params = []): string
    {
        $text = $this->messages[$key] ?? $key;

        foreach ($params as $name => $value) {
            $text = str_replace('{' . $name . '}', (string) $value, $text);
        }

        return $text;
    }

    /* Odmiana przez liczbę: klucz.one / klucz.few / klucz.many, np. „1 miejsce”, „3 miejsca”, „5 miejsc”.
       Polski ma trzy formy, angielski dwie – w en.php forma few ma ten sam tekst co many. */
    public function choice(string $key, int $count, array $params = []): string
    {
        $lastDigit = $count % 10;
        $lastTwoDigits = $count % 100;

        $form = match (true) {
            $count === 1 => 'one',
            $lastDigit >= 2 && $lastDigit <= 4 && ($lastTwoDigits < 12 || $lastTwoDigits > 14) => 'few',
            default => 'many',
        };

        return $this->get($key . '.' . $form, $params + ['count' => $count]);
    }

    /** @return array<string, string> teksty z kluczami zaczynającymi się od prefiksu, np. 'js.' dla skryptów */
    public function withPrefix(string $prefix): array
    {
        return array_filter($this->messages, static fn (string $key): bool => str_starts_with($key, $prefix), ARRAY_FILTER_USE_KEY);
    }

    private static function requestedLanguage(): string
    {
        $language = $_COOKIE[self::COOKIE] ?? null;

        return self::isSupported($language) ? $language : self::DEFAULT_LANGUAGE;
    }
}
