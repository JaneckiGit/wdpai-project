<?php

declare(strict_types=1);

namespace App\Repository;

use App\Translator;
use PDO;

/*
 * Słowniki z bazy: kod => nazwa w kolejności sort_order, np. ['work' => 'Praca', 'meetings' => 'Spotkania i szkolenia'].
 * Każda metoda ma stałe zapytanie (nazwy tabeli nie da się przekazać jako parametru), więc wystarcza query().
 * Laboratorium 14: nazwa w bazie jest polska; w innym języku bierzemy ją z katalogu tłumaczeń po kodzie
 * (np. dict.purposes.work), a kod bez tłumaczenia zostaje z nazwą z bazy.
 */
final class DictionaryRepository
{
    public function __construct(private PDO $database)
    {
    }

    /** @return array<string, string> */
    public function purposes(): array
    {
        return self::translated('purposes', $this->database->query('SELECT code, name FROM purposes ORDER BY sort_order')->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /** @return array<string, string> */
    public function venueTypes(): array
    {
        return self::translated('venue_types', $this->database->query('SELECT code, name FROM venue_types ORDER BY sort_order')->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /** @return array<string, string> */
    public function amenities(): array
    {
        return self::translated('amenities', $this->database->query('SELECT code, name FROM amenities ORDER BY sort_order')->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /**
     * @param array<string, string> $names
     * @return array<string, string>
     */
    private static function translated(string $table, array $names): array
    {
        $translator = Translator::getInstance();

        foreach ($names as $code => $name) {
            $key = 'dict.' . $table . '.' . $code;
            $text = $translator->get($key);
            $names[$code] = $text === $key ? $name : $text;
        }

        return $names;
    }
}
