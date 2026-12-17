<?php

declare(strict_types=1);

namespace App\Service;

/*
 * Odczyt długości i wymiarów filmu MP4 bez zewnętrznych programów (Laboratorium 13). Plik MP4 składa się z „pudełek”
 * (box): 4 bajty rozmiaru, 4 bajty typu i treść. Długość jest w moov/mvhd (duration / timescale), a wymiary ścieżki
 * wideo w moov/trak/tkhd (liczby 16.16) – ścieżkę wideo rozpoznajemy po moov/trak/mdia/hdlr = 'vide'.
 * Telefon często zapisuje pionowy film jako poziomy z macierzą obrotu o 90°, więc przy takim obrocie zamieniamy
 * szerokość z wysokością. Zwraca null, gdy pliku nie da się odczytać jako MP4 z filmem – także przy długości albo
 * wymiarze równym 0: tak zapisuje mvhd np. MP4 pofragmentowany (do streamingu na żywo), w którym długości nie da się
 * odczytać z jednego miejsca, a 0 przeszłoby przez limit 60 s.
 */
final class Mp4Inspector
{
    private const MAX_MOOV_BYTES = 16 * 1024 * 1024;

    /** @return array{duration: float, width: int, height: int}|null */
    public function inspect(string $file): ?array
    {
        $handle = @fopen($file, 'rb');

        if ($handle === false) {
            return null;
        }

        try {
            $moov = $this->readTopLevelBox($handle, 'moov');
        } finally {
            fclose($handle);
        }

        if ($moov === null) {
            return null;
        }

        $duration = null;
        $video = null;

        foreach ($this->children($moov) as [$type, $body]) {
            if ($type === 'mvhd') {
                $duration = $this->movieDuration($body);
            } elseif ($type === 'trak' && $video === null) {
                $video = $this->videoTrackSize($body);
            }
        }

        if ($duration === null || $duration <= 0 || $video === null || $video[0] <= 0 || $video[1] <= 0) {
            return null;
        }

        return ['duration' => $duration, 'width' => $video[0], 'height' => $video[1]];
    }

    /* Treść pudełka najwyższego poziomu o danym typie; moov bywa na początku albo na końcu pliku. */
    private function readTopLevelBox($handle, string $wanted): ?string
    {
        $fileSize = fstat($handle)['size'];
        $offset = 0;

        while ($offset + 8 <= $fileSize) {
            fseek($handle, $offset);
            $header = fread($handle, 8);

            if ($header === false || strlen($header) < 8) {
                return null;
            }

            $size = unpack('N', substr($header, 0, 4))[1];
            $type = substr($header, 4, 4);
            $headerSize = 8;

            if ($size === 1) {
                $large = fread($handle, 8);

                if ($large === false || strlen($large) < 8) {
                    return null;
                }

                $size = unpack('J', $large)[1];
                $headerSize = 16;
            } elseif ($size === 0) {
                $size = $fileSize - $offset;
            }

            if ($size < $headerSize || $offset + $size > $fileSize) {
                return null;
            }

            if ($type === $wanted) {
                $bodySize = $size - $headerSize;

                if ($bodySize > self::MAX_MOOV_BYTES) {
                    return null;
                }

                $body = $bodySize === 0 ? '' : fread($handle, $bodySize);

                return $body !== false && strlen($body) === $bodySize ? $body : null;
            }

            $offset += $size;
        }

        return null;
    }

    /** @return list<array{0: string, 1: string}> pudełka [typ, treść] wewnątrz treści pudełka-kontenera */
    private function children(string $data): array
    {
        $boxes = [];
        $offset = 0;
        $length = strlen($data);

        while ($offset + 8 <= $length) {
            $size = unpack('N', substr($data, $offset, 4))[1];
            $type = substr($data, $offset + 4, 4);
            $headerSize = 8;

            if ($size === 1 && $offset + 16 <= $length) {
                $size = unpack('J', substr($data, $offset + 8, 8))[1];
                $headerSize = 16;
            } elseif ($size === 0) {
                $size = $length - $offset;
            }

            if ($size < $headerSize || $offset + $size > $length) {
                break;
            }

            $boxes[] = [$type, substr($data, $offset + $headerSize, $size - $headerSize)];
            $offset += $size;
        }

        return $boxes;
    }

    private function movieDuration(string $mvhd): ?float
    {
        $version = ord($mvhd[0] ?? "\x00");
        $fields = $version === 1 ? substr($mvhd, 20, 12) : substr($mvhd, 12, 8);

        if (strlen($fields) < ($version === 1 ? 12 : 8)) {
            return null;
        }

        $timescale = unpack('N', substr($fields, 0, 4))[1];
        $duration = $version === 1 ? unpack('J', substr($fields, 4, 8))[1] : unpack('N', substr($fields, 4, 4))[1];

        return $timescale > 0 ? $duration / $timescale : null;
    }

    /** @return array{0: int, 1: int}|null wyświetlane [szerokość, wysokość] ścieżki wideo albo null dla innej ścieżki */
    private function videoTrackSize(string $trak): ?array
    {
        $tkhd = null;
        $isVideo = false;

        foreach ($this->children($trak) as [$type, $body]) {
            if ($type === 'tkhd') {
                $tkhd = $body;
            } elseif ($type === 'mdia') {
                foreach ($this->children($body) as [$childType, $childBody]) {
                    if ($childType === 'hdlr' && substr($childBody, 8, 4) === 'vide') {
                        $isVideo = true;
                    }
                }
            }
        }

        if (!$isVideo || $tkhd === null) {
            return null;
        }

        // Po polach czasu (wersja 0: 20 bajtów, wersja 1: 32) jest 8 bajtów zapasu, 8 bajtów warstwy, grupy i głośności,
        // 36 bajtów macierzy i na końcu szerokość oraz wysokość.
        $matrixOffset = (ord($tkhd[0] ?? "\x00") === 1 ? 4 + 32 : 4 + 20) + 8 + 8;

        if (strlen($tkhd) < $matrixOffset + 36 + 8) {
            return null;
        }

        $fixed = static fn (int $at): int => unpack('l', pack('L', unpack('N', substr($tkhd, $at, 4))[1]))[1];
        $width = intdiv(unpack('N', substr($tkhd, $matrixOffset + 36, 4))[1], 65536);
        $height = intdiv(unpack('N', substr($tkhd, $matrixOffset + 40, 4))[1], 65536);

        // Macierz [a b; c d]: obrót o 90° albo 270° to a = 0 i b ≠ 0.
        if ($fixed($matrixOffset) === 0 && $fixed($matrixOffset + 4) !== 0) {
            [$width, $height] = [$height, $width];
        }

        return [$width, $height];
    }
}
