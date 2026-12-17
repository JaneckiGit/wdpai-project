<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\VenueRepository;
use App\Service\ReelStorage;

/*
 * Streaming rolki wideo (Laboratorium 13): GET /venues/{id}/reel. Plik leży poza public/, więc przeglądarka dostaje go
 * tylko tędy. Rolkę opublikowanego lokalu może obejrzeć każdy, a lokalu w innym statusie – tylko jego gospodarz
 * i administrator (podgląd przed publikacją). Odpowiedź obsługuje nagłówek Range (RFC 9110): przeglądarka pobiera
 * film kawałkami (206 Partial Content), może przewinąć do dowolnego miejsca i nie musi czekać na cały plik.
 */
final class ReelController extends AppController
{
    private const CHUNK_BYTES = 256 * 1024;

    public function stream(int $id): void
    {
        $venue = (new VenueRepository($this->database()))->find($id);
        $user = $this->currentUser();
        $canSee = $venue !== null && $venue->hasReel() && (
            $venue->isPublished()
            || ($user !== null && ($user->isAdmin() || $user->getId() === $venue->getHostId()))
        );
        $file = $canSee ? (new ReelStorage())->file((string) $venue->getReelPath()) : null;

        if ($file === null) {
            $this->renderError(404, 'Nie znaleziono rolki', 'Ta rolka nie istnieje albo nie jest jeszcze opublikowana.');
            return;
        }

        // Sesja jest już niepotrzebna: zwalniamy jej blokadę, żeby inne żądania tej osoby nie czekały do końca filmu.
        session_write_close();

        $size = (int) filesize($file);
        $range = $this->requestedRange($_SERVER['HTTP_RANGE'] ?? null, $size);

        header('Content-Type: video/mp4');
        header('Accept-Ranges: bytes');
        header('X-Content-Type-Options: nosniff');
        // Lokal w weryfikacji widzi tylko gospodarz i administrator, więc pośrednie pamięci podręczne nie mogą go trzymać.
        header('Cache-Control: ' . ($venue->isPublished() ? 'public, max-age=86400' : 'private, no-store'));

        if ($range === false) {
            http_response_code(416);
            header('Content-Range: bytes */' . $size);
            return;
        }

        [$start, $end] = $range ?? [0, $size - 1];

        if ($range !== null) {
            http_response_code(206);
            header("Content-Range: bytes {$start}-{$end}/{$size}");
        }

        header('Content-Length: ' . ($end - $start + 1));
        $this->sendBytes($file, $start, $end);
    }

    /*
     * Zakres z nagłówka Range: null – brak nagłówka albo nagłówek, którego nie obsługujemy (np. kilka zakresów naraz;
     * wtedy cały plik z kodem 200, co RFC dopuszcza), false – zakres poza plikiem (416), [początek, koniec] – bajty
     * do wysłania. Obsługiwane postacie: bytes=100-199, bytes=100- (do końca) i bytes=-500 (ostatnie 500 bajtów).
     *
     * @return array{0: int, 1: int}|false|null
     */
    private function requestedRange(?string $header, int $size): array|false|null
    {
        if ($header === null || preg_match('/^bytes=(\d*)-(\d*)$/', trim($header), $matches) !== 1) {
            return null;
        }

        [, $first, $last] = $matches;

        if ($first === '' && $last === '') {
            return null;
        }

        if ($first === '') {
            $suffix = (int) $last;

            return $suffix === 0 || $size === 0 ? false : [max(0, $size - $suffix), $size - 1];
        }

        $start = (int) $first;
        $end = $last === '' ? $size - 1 : min((int) $last, $size - 1);

        return $start >= $size || $start > $end ? false : [$start, $end];
    }

    /*
     * Wysyła bajty od $start do $end kawałkami, bez wczytywania całego filmu do pamięci. Nginx zbiera odpowiedź w swoim
     * buforze (a większą w pliku tymczasowym) i sam oddaje ją przeglądarce w jej tempie, więc proces PHP-FPM kończy pracę
     * od razu, nawet gdy widz ma wolne łącze albo wstrzymał film – inaczej kilka takich pobrań zajęłoby wszystkie procesy
     * PHP i reszta strony przestałaby odpowiadać.
     */
    private function sendBytes(string $file, int $start, int $end): void
    {
        $handle = fopen($file, 'rb');
        fseek($handle, $start);
        $remaining = $end - $start + 1;

        while ($remaining > 0 && !feof($handle) && connection_aborted() === 0) {
            $chunk = fread($handle, min(self::CHUNK_BYTES, $remaining));

            if ($chunk === false || $chunk === '') {
                break;
            }

            echo $chunk;
            flush();
            $remaining -= strlen($chunk);
        }

        fclose($handle);
    }
}
