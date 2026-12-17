<?php

declare(strict_types=1);

namespace App\Form;

use App\Service\Mp4Inspector;
use finfo;

/*
 * Rolka z formularza lokalu (Laboratorium 13): plik z $_FILES['reel'] albo zaznaczone „Usuń rolkę” (removeReel).
 * Rolka jest opcjonalna. Sprawdzenia jak przy zdjęciach (kod błędu, is_uploaded_file(), rozmiar, rozszerzenie,
 * prawdziwy typ z finfo), a do tego treść pliku MP4: długość do 60 s i pionowy kadr (wysokość większa od szerokości)
 * odczytane przez Mp4Inspector.
 */
final class VenueReelForm extends Form
{
    public const MAX_BYTES = 50 * 1024 * 1024;
    public const MAX_SECONDS = 60;
    // Zapas na zaokrąglenie długości przez program do montażu (film „60 s” bywa zapisany jako 60,02 s).
    private const DURATION_TOLERANCE = 0.5;

    /** @var array{name: string, tmp_name: string, size: int, error: int}|null */
    private ?array $upload;

    public readonly bool $remove;

    private ?string $accepted = null;

    /**
     * @param array<string, mixed> $file $_FILES['reel']
     * @param array<string, mixed> $input $_POST
     */
    public function __construct(array $file, array $input, private readonly Mp4Inspector $inspector)
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        $this->upload = $error === UPLOAD_ERR_NO_FILE || !is_string($file['name'] ?? null) || !is_string($file['tmp_name'] ?? null)
            ? null
            : ['name' => $file['name'], 'tmp_name' => $file['tmp_name'], 'size' => (int) ($file['size'] ?? 0), 'error' => $error];
        $this->remove = ($input['removeReel'] ?? null) === '1';
    }

    public function hasUpload(): bool
    {
        return $this->upload !== null;
    }

    /* Plik tymczasowy nowej rolki po udanym isValid() albo null, gdy gospodarz nie wybrał pliku. */
    public function acceptedFile(): ?string
    {
        return $this->accepted;
    }

    protected function validate(): void
    {
        $this->accepted = null;

        if ($this->upload === null) {
            return;
        }

        $upload = $this->upload;

        if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE
            || $upload['size'] > self::MAX_BYTES) {
            $this->addError('reel', 'Rolka może mieć najwyżej 50 MB.');
            return;
        }

        if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
            $this->addError('reel', 'Nie udało się wgrać rolki – spróbuj ponownie.');
            return;
        }

        if (filesize($upload['tmp_name']) > self::MAX_BYTES) {
            $this->addError('reel', 'Rolka może mieć najwyżej 50 MB.');
            return;
        }

        $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);

        if ($extension !== 'mp4' || $mimeType !== 'video/mp4') {
            $this->addError('reel', 'Rolka musi być filmem MP4.');
            return;
        }

        $video = $this->inspector->inspect($upload['tmp_name']);

        if ($video === null) {
            $this->addError('reel', 'Nie udało się odczytać filmu – zapisz go ponownie jako MP4 (H.264).');
            return;
        }

        if ($video['duration'] > self::MAX_SECONDS + self::DURATION_TOLERANCE) {
            $this->addError('reel', 'Rolka może trwać najwyżej ' . self::MAX_SECONDS . ' s – ten film ma ' . (int) round($video['duration']) . ' s.');
            return;
        }

        if ($video['height'] <= $video['width']) {
            $this->addError('reel', 'Rolka musi być pionowa (np. 9:16) – ten film ma ' . $video['width'] . '×' . $video['height'] . ' px.');
            return;
        }

        $this->accepted = $upload['tmp_name'];
    }
}
