<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/*
 * Pliki rolek wideo (Laboratorium 13). W odróżnieniu od zdjęć leżą poza katalogiem public/, w storage/reels/, więc
 * Nginx ich nie poda – rolka trafia do przeglądarki tylko przez ReelController, który sprawdza, kto może ją obejrzeć
 * (rolka lokalu w weryfikacji jest widoczna tylko dla gospodarza i administratora). Losowa nazwa jak w PhotoStorage.
 */
final class ReelStorage
{
    private const DIRECTORY = 'storage/reels';
    private const PATH_PATTERN = '#^storage/reels/[0-9a-f]{32}\.mp4$#';

    private string $projectDirectory;

    public function __construct(?string $projectDirectory = null)
    {
        $this->projectDirectory = $projectDirectory ?? dirname(__DIR__, 2);
    }

    /* Przenosi wgrany plik i zwraca ścieżkę względem katalogu projektu, np. storage/reels/3f9c….mp4. */
    public function store(string $temporaryPath): string
    {
        $directory = $this->projectDirectory . '/' . self::DIRECTORY;

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Nie udało się utworzyć katalogu na rolki.');
        }

        $path = self::DIRECTORY . '/' . bin2hex(random_bytes(16)) . '.mp4';

        if (!move_uploaded_file($temporaryPath, $this->projectDirectory . '/' . $path)) {
            throw new RuntimeException('Nie udało się zapisać rolki.');
        }

        chmod($this->projectDirectory . '/' . $path, 0644);

        return $path;
    }

    /* Pełna ścieżka pliku do odczytu albo null, gdy ścieżka z bazy nie ma kształtu nadanego przez store() lub pliku brak. */
    public function file(string $path): ?string
    {
        $file = $this->projectDirectory . '/' . $path;

        return preg_match(self::PATH_PATTERN, $path) === 1 && is_file($file) ? $file : null;
    }

    public function delete(string $path): void
    {
        $file = $this->file($path);

        if ($file !== null) {
            unlink($file);
        }
    }
}
