<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\Mp4Inspector;
use PHPUnit\Framework\TestCase;

/*
 * Odczyt długości i kadru rolki (Laboratorium 13). Test nie potrzebuje prawdziwego filmu: buduje plik MP4 z samych
 * pudełek, które czyta Mp4Inspector – ftyp, moov/mvhd (czas), moov/trak/tkhd (wymiary, macierz obrotu)
 * i moov/trak/mdia/hdlr (typ ścieżki). Pudełko = 4 bajty rozmiaru, 4 bajty typu i treść.
 */
final class Mp4InspectorTest extends TestCase
{
    private const IDENTITY = [0x00010000, 0, 0, 0, 0x00010000, 0, 0, 0, 0x40000000];
    // Obrót o 90°: a = 0, b = 1, c = -1, d = 0 (liczby 16.16, -1 zapisane jako 0xFFFF0000).
    private const ROTATED_90 = [0, 0x00010000, 0, 0xFFFF0000, 0, 0, 0, 0, 0x40000000];

    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            unlink($file);
        }
    }

    public function testReadsDurationAndSizeOfVerticalVideo(): void
    {
        $file = $this->mp4(timescale: 1000, duration: 8000, width: 360, height: 640);

        self::assertSame(['duration' => 8.0, 'width' => 360, 'height' => 640], (new Mp4Inspector())->inspect($file));
    }

    public function testSwapsSizeOfPhoneVideoSavedWithRotation(): void
    {
        $file = $this->mp4(timescale: 600, duration: 3000, width: 640, height: 360, matrix: self::ROTATED_90);

        self::assertSame(['duration' => 5.0, 'width' => 360, 'height' => 640], (new Mp4Inspector())->inspect($file));
    }

    public function testFindsMoovAtTheEndOfFile(): void
    {
        $file = $this->mp4(timescale: 1000, duration: 4000, width: 360, height: 640, moovFirst: false);

        self::assertSame(4.0, (new Mp4Inspector())->inspect($file)['duration'] ?? null);
    }

    public function testZeroDurationIsUnreadable(): void
    {
        // Tak wygląda mvhd w MP4 pofragmentowanym – 0 nie może przejść przez limit 60 s.
        $file = $this->mp4(timescale: 1000, duration: 0, width: 180, height: 320);

        self::assertNull((new Mp4Inspector())->inspect($file));
    }

    public function testFileWithoutVideoTrackIsUnreadable(): void
    {
        $file = $this->mp4(timescale: 1000, duration: 5000, width: 0, height: 0, handler: 'soun');

        self::assertNull((new Mp4Inspector())->inspect($file));
    }

    public function testTextFileIsUnreadable(): void
    {
        $file = $this->write('to nie jest film');

        self::assertNull((new Mp4Inspector())->inspect($file));
    }

    public function testMissingFileIsUnreadable(): void
    {
        self::assertNull((new Mp4Inspector())->inspect(sys_get_temp_dir() . '/brak-pliku.mp4'));
    }

    /** @param list<int> $matrix */
    private function mp4(
        int $timescale,
        int $duration,
        int $width,
        int $height,
        array $matrix = self::IDENTITY,
        string $handler = 'vide',
        bool $moovFirst = true,
    ): string {
        // mvhd w wersji 0: wersja i flagi, czas utworzenia i zmiany, timescale, duration, potem reszta pól.
        $mvhd = self::box('mvhd', "\0\0\0\0" . pack('NNNN', 0, 0, $timescale, $duration) . str_repeat("\0", 80));
        // tkhd w wersji 0: 20 bajtów czasu i numeru ścieżki, 16 bajtów zapasu, warstwy i głośności, macierz, wymiary.
        $tkhd = self::box('tkhd', "\0\0\0\0" . str_repeat("\0", 20) . str_repeat("\0", 16)
            . pack('N*', ...$matrix) . pack('NN', $width << 16, $height << 16));
        $hdlr = self::box('hdlr', "\0\0\0\0" . "\0\0\0\0" . $handler . str_repeat("\0", 13));
        $moov = self::box('moov', $mvhd . self::box('trak', $tkhd . self::box('mdia', $hdlr)));
        $ftyp = self::box('ftyp', 'isom' . pack('N', 512) . 'isomiso2avc1mp41');
        $mdat = self::box('mdat', str_repeat("\0", 64));

        return $this->write($moovFirst ? $ftyp . $moov . $mdat : $ftyp . $mdat . $moov);
    }

    private static function box(string $type, string $body): string
    {
        return pack('N', 8 + strlen($body)) . $type . $body;
    }

    private function write(string $bytes): string
    {
        $file = tempnam(sys_get_temp_dir(), 'mp4');
        file_put_contents($file, $bytes);
        $this->files[] = $file;

        return $file;
    }
}
