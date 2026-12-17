<?php

declare(strict_types=1);

namespace App\Form;

use App\Model\VenuePhoto;
use finfo;

/*
 * Zdjęcia z formularza lokalu (Laboratorium 13, kryterium 34): nowe pliki z $_FILES['photos'] i zaznaczone do usunięcia
 * zapisane zdjęcia (removePhotos[]). Każdy plik musi przejść wszystkie sprawdzenia, bo nazwę, typ z nagłówka
 * i rozszerzenie ustawia klient i może je dowolnie zmienić:
 * - kod błędu uploadu PHP i is_uploaded_file() – plik przyszedł w tym żądaniu;
 * - rozmiar do 5 MB (limit sprawdzamy sami, niezależnie od upload_max_filesize w PHP);
 * - rozszerzenie nazwy z listy (.jpg, .jpeg, .png);
 * - prawdziwy typ MIME z zawartości pliku (finfo), a nie z nagłówka Content-Type od przeglądarki;
 * - zgodność rozszerzenia z typem (np. PNG nazwany .jpg jest odrzucany);
 * - getimagesize() – plik da się odczytać jako obraz, a wymiary nie przekraczają limitu.
 */
final class VenuePhotosForm extends Form
{
    public const MAX_PHOTOS = 5;
    public const MAX_BYTES = 5 * 1024 * 1024;
    private const MAX_SIDE = 8000;
    // Prawdziwy typ pliku => dozwolone rozszerzenia nazwy; pierwsze trafia do nazwy zapisanego pliku.
    private const TYPES = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
    ];

    /** @var list<array{name: string, tmp_name: string, size: int, error: int}> wysłane pliki (puste pole pominięte) */
    private array $uploads;

    /** @var int[] numery zapisanych zdjęć tego lokalu zaznaczone do usunięcia */
    public readonly array $removeIds;

    /** @var list<array{tmp_name: string, extension: string}> pliki po sprawdzeniu */
    private array $accepted = [];

    /**
     * @param array<string, mixed> $files $_FILES['photos'] (pole photos[] z atrybutem multiple)
     * @param array<string, mixed> $input $_POST
     * @param VenuePhoto[] $existing zapisane zdjęcia lokalu (nowy lokal: brak)
     */
    public function __construct(
        array $files,
        array $input,
        private readonly array $existing,
        private readonly bool $requirePhoto,
    ) {
        $this->uploads = self::normalizeUploads($files);

        // Do usunięcia liczą się tylko numery zdjęć tego lokalu – inne wartości z żądania są pomijane.
        $requested = is_array($input['removePhotos'] ?? null) ? $input['removePhotos'] : [];
        $requestedIds = array_map('intval', array_filter($requested, static fn (mixed $id): bool => is_string($id) && ctype_digit($id)));
        $existingIds = array_map(static fn (VenuePhoto $photo): int => $photo->getId(), $existing);
        $this->removeIds = array_values(array_intersect($existingIds, $requestedIds));
    }

    /** Czy żądanie miało pliki – po błędzie 422 przeglądarka ich nie pamięta, więc widok prosi o ponowny wybór. */
    public function hasUploads(): bool
    {
        return $this->uploads !== [];
    }

    /** @return list<array{tmp_name: string, extension: string}> pliki do zapisu, dostępne po udanym isValid() */
    public function acceptedFiles(): array
    {
        return $this->accepted;
    }

    protected function validate(): void
    {
        $this->accepted = [];
        $remaining = count($this->existing) - count($this->removeIds) + count($this->uploads);

        if ($remaining > self::MAX_PHOTOS) {
            $this->addError('photos', 'Lokal może mieć najwyżej ' . self::MAX_PHOTOS . ' zdjęć – usuń część zapisanych albo wybierz mniej plików.');
        }

        if ($this->requirePhoto && $remaining === 0) {
            $this->addError('photos', 'Dodaj co najmniej jedno zdjęcie lokalu – pierwsze będzie okładką w Odkrywaj.');
        }

        foreach ($this->uploads as $index => $upload) {
            $extension = $this->checkUpload($upload, 'photos.' . $index);

            if ($extension !== null) {
                $this->accepted[] = ['tmp_name' => $upload['tmp_name'], 'extension' => $extension];
            }
        }
    }

    /* Rozszerzenie do zapisu albo null, gdy plik jest odrzucony. Każdy plik ma własny klucz błędu (photos.0, photos.1…),
       więc gospodarz widzi od razu wszystkie odrzucone pliki, a nie tylko pierwszy. */
    private function checkUpload(array $upload, string $field): ?string
    {
        $name = '„' . self::displayName($upload['name']) . '”';

        if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE) {
            return $this->reject($field, "Plik {$name} jest większy niż 5 MB.");
        }

        if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
            return $this->reject($field, "Nie udało się wgrać pliku {$name} – spróbuj ponownie.");
        }

        if ($upload['size'] > self::MAX_BYTES || filesize($upload['tmp_name']) > self::MAX_BYTES) {
            return $this->reject($field, "Plik {$name} jest większy niż 5 MB.");
        }

        $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);

        if (!in_array($extension, array_merge(...array_values(self::TYPES)), true)
            || !isset(self::TYPES[$mimeType])
            || !in_array($extension, self::TYPES[$mimeType], true)) {
            return $this->reject($field, "Plik {$name} nie jest zdjęciem JPG ani PNG.");
        }

        $size = @getimagesize($upload['tmp_name']);

        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            return $this->reject($field, "Plik {$name} nie jest poprawnym obrazem.");
        }

        if ($size[0] > self::MAX_SIDE || $size[1] > self::MAX_SIDE) {
            return $this->reject($field, "Zdjęcie {$name} może mieć najwyżej " . self::MAX_SIDE . ' px szerokości i wysokości.');
        }

        return self::TYPES[$mimeType][0];
    }

    private function reject(string $field, string $message): null
    {
        $this->addError($field, $message);

        return null;
    }

    /*
     * $_FILES dla pola photos[] ma osobne tablice name[], tmp_name[], size[] i error[] – zamieniamy je na listę plików.
     * Puste pole (UPLOAD_ERR_NO_FILE) pomijamy, a pole wysłane bez [] (jeden plik zamiast tablicy) traktujemy jak brak plików.
     */
    private static function normalizeUploads(array $files): array
    {
        if (!isset($files['name'], $files['tmp_name'], $files['size'], $files['error']) || !is_array($files['name'])) {
            return [];
        }

        $uploads = [];
        foreach ($files['name'] as $index => $name) {
            $error = (int) ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);

            if ($error === UPLOAD_ERR_NO_FILE || !is_string($name)) {
                continue;
            }

            $uploads[] = [
                'name' => $name,
                'tmp_name' => (string) ($files['tmp_name'][$index] ?? ''),
                'size' => (int) ($files['size'][$index] ?? 0),
                'error' => $error,
            ];
        }

        return $uploads;
    }

    /* Nazwa pliku do komunikatu: poprawne UTF-8 bez znaków sterujących, skrócona do 60 znaków. */
    private static function displayName(string $name): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', mb_scrub($name, 'UTF-8')) ?? '';

        return mb_strlen($name) > 60 ? mb_substr($name, 0, 57) . '…' : $name;
    }
}
