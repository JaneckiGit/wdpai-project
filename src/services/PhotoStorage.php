<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/*
 * Pliki zdjęć lokali na dysku (Laboratorium 13, kryterium 34). Plik dostaje losową nazwę (32 znaki szesnastkowe)
 * z rozszerzeniem wynikającym z prawdziwego typu pliku, więc nazwa od użytkownika nie trafia ani na dysk, ani do bazy,
 * a dwa pliki „foto.jpg” się nie nadpiszą. Katalog leży w public/, więc Nginx podaje zdjęcia sam, bez PHP.
 */
final class PhotoStorage
{
    public const URL_DIRECTORY = '/uploads/venues';
    private const PATH_PATTERN = '#^/uploads/venues/[0-9a-f]{32}\.(jpg|png)$#';

    private string $publicDirectory;

    public function __construct(?string $publicDirectory = null)
    {
        $this->publicDirectory = $publicDirectory ?? dirname(__DIR__, 2) . '/public';
    }

    /* Przenosi wgrany plik z katalogu tymczasowego PHP i zwraca jego ścieżkę w adresie strony. */
    public function store(string $temporaryPath, string $extension): string
    {
        $directory = $this->publicDirectory . self::URL_DIRECTORY;

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Nie udało się utworzyć katalogu na zdjęcia.');
        }

        $path = self::URL_DIRECTORY . '/' . bin2hex(random_bytes(16)) . '.' . $extension;

        // move_uploaded_file() przenosi tylko plik wgrany w tym żądaniu – nie da się nim skopiować innego pliku serwera.
        if (!move_uploaded_file($temporaryPath, $this->publicDirectory . $path)) {
            throw new RuntimeException('Nie udało się zapisać zdjęcia.');
        }

        chmod($this->publicDirectory . $path, 0644);

        return $path;
    }

    /* Usuwa plik zdjęcia. Ścieżka musi mieć kształt nadany przez store(), więc nie da się nią usunąć innego pliku. */
    public function delete(string $path): void
    {
        $file = $this->publicDirectory . $path;

        if (preg_match(self::PATH_PATTERN, $path) === 1 && is_file($file)) {
            unlink($file);
        }
    }
}
