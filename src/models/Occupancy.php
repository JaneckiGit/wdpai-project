<?php

declare(strict_types=1);

namespace App\Model;

/*
 * Zajętość lokalu w najbliższych dniach: ile miejsc w każdej godzinie zajmują prośby oczekujące i potwierdzone.
 * Formularz rezerwacji sprawdza nią wybrane godziny, a widok pokazuje wolne miejsca przy każdej godzinie.
 */
final class Occupancy
{
    /**
     * @param array<string, array<int, array{seats: int, exclusive: bool}>> $booked data (Y-m-d) → godzina →
     *        zajęte miejsca i to, czy ktoś wynajął w tej godzinie cały lokal
     */
    public function __construct(private array $booked)
    {
    }

    /*
     * Wolne miejsca w jednej godzinie okna o pojemności $capacity.
     * Na wyłączność: cały lokal albo nic – każda inna rezerwacja w tej godzinie go zajmuje.
     * Miejsca do pracy: pojemność minus zajęte miejsca; rezerwacja na wyłączność zajmuje wszystkie.
     */
    public function freeSeats(string $mode, string $date, int $hour, int $capacity): int
    {
        $booked = $this->booked[$date][$hour] ?? null;

        if ($booked === null) {
            return $capacity;
        }

        if ($mode === 'exclusive' || $booked['exclusive']) {
            return 0;
        }

        return max(0, $capacity - $booked['seats']);
    }

    /**
     * Najmniej wolnych miejsc w wybranych godzinach – tyle można zarezerwować na cały wybrany czas.
     *
     * @param int[] $hours
     */
    public function freeSeatsInHours(string $mode, string $date, array $hours, int $capacity): int
    {
        $free = $capacity;

        foreach ($hours as $hour) {
            $free = min($free, $this->freeSeats($mode, $date, $hour, $capacity));
        }

        return $free;
    }
}
