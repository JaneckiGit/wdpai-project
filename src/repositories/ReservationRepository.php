<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Occupancy;
use App\Model\Reservation;
use DateTimeImmutable;
use PDO;

final class ReservationRepository
{
    // Wspólny początek zapytań odczytu – kolumny wypisane raz zamiast w każdej metodzie.
    // JOIN-y dodają nazwę lokalu (Moje rezerwacje) oraz imię i nazwisko najemcy (prośby w panelu gospodarza).
    private const SELECT = "SELECT reservations.id, reservations.venue_id, reservations.user_id, reservations.mode,
            reservations.purpose, reservations.reservation_date, reservations.start_hour, reservations.end_hour,
            reservations.seats, reservations.status, reservations.created_at, reservations.updated_at,
            venues.name AS venue_name, users.first_name || ' ' || users.last_name AS guest_name
         FROM reservations
         JOIN venues ON venues.id = reservations.venue_id
         JOIN users ON users.id = reservations.user_id";

    public function __construct(private PDO $database)
    {
    }

    /** @return list<Reservation> */
    public function findAll(): array
    {
        $statement = $this->database->query(
            self::SELECT . ' ORDER BY reservations.reservation_date, reservations.start_hour'
        );

        $reservations = [];
        foreach ($statement->fetchAll() as $row) {
            $reservations[] = $this->mapRowToReservation($row);
        }

        return $reservations;
    }

    /** @return list<Reservation> rezerwacje jednego najemcy (Moje rezerwacje) */
    public function findByUser(int $userId): array
    {
        $statement = $this->database->prepare(
            self::SELECT . ' WHERE reservations.user_id = :user_id ORDER BY reservations.reservation_date, reservations.start_hour'
        );
        $statement->execute(['user_id' => $userId]);

        $reservations = [];
        foreach ($statement->fetchAll() as $row) {
            $reservations[] = $this->mapRowToReservation($row);
        }

        return $reservations;
    }

    /** @return list<Reservation> prośby czekające na decyzję w lokalach jednego gospodarza (JOIN venues) */
    public function findPendingForHost(int $hostId): array
    {
        $statement = $this->database->prepare(
            self::SELECT . " WHERE reservations.status = 'pending' AND venues.host_id = :host_id
             ORDER BY reservations.reservation_date, reservations.start_hour"
        );
        $statement->execute(['host_id' => $hostId]);

        $reservations = [];
        foreach ($statement->fetchAll() as $row) {
            $reservations[] = $this->mapRowToReservation($row);
        }

        return $reservations;
    }

    public function find(int $id): ?Reservation
    {
        $statement = $this->database->prepare(
            self::SELECT . ' WHERE reservations.id = :id'
        );
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToReservation($row);
    }

    /*
     * Zajęte godziny lokalu od $from do $to. Miejsca trzymają prośby oczekujące i potwierdzone; odrzucone i anulowane
     * je zwalniają. generate_series rozpisuje rezerwację na godziny (18–21 → 18, 19, 20), a GROUP BY sumuje miejsca
     * wszystkich rezerwacji w tej samej godzinie – 5 miejsc o 9:00–11:00 i 5 o 10:00–12:00 zajmują 10 miejsc tylko o 10:00.
     */
    public function findOccupancy(int $venueId, DateTimeImmutable $from, DateTimeImmutable $to): Occupancy
    {
        $statement = $this->database->prepare(
            "SELECT reservations.reservation_date, booked.hour,
                    COALESCE(SUM(reservations.seats), 0) AS seats,
                    bool_or(reservations.mode = 'exclusive') AS exclusive
             FROM reservations
             CROSS JOIN LATERAL generate_series(reservations.start_hour, reservations.end_hour - 1) AS booked (hour)
             WHERE reservations.venue_id = :venue_id
               AND reservations.status IN ('pending', 'accepted')
               AND reservations.reservation_date BETWEEN :from AND :to
             GROUP BY reservations.reservation_date, booked.hour"
        );
        $statement->execute([
            'venue_id' => $venueId,
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
        ]);

        $booked = [];
        foreach ($statement->fetchAll() as $row) {
            $booked[(string) $row['reservation_date']][(int) $row['hour']] = [
                'seats' => (int) $row['seats'],
                'exclusive' => (bool) $row['exclusive'],
            ];
        }

        return new Occupancy($booked);
    }

    public function save(Reservation $reservation): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO reservations (venue_id, user_id, mode, purpose, reservation_date, start_hour, end_hour, seats, status)
             VALUES (:venue_id, :user_id, :mode, :purpose, :reservation_date, :start_hour, :end_hour, :seats, :status)
             RETURNING id'
        );
        $statement->execute([
            'venue_id' => $reservation->getVenueId(),
            'user_id' => $reservation->getUserId(),
            'mode' => $reservation->getMode(),
            'purpose' => $reservation->getPurpose(),
            'reservation_date' => $reservation->getDate()->format('Y-m-d'),
            'start_hour' => $reservation->getStartHour(),
            'end_hour' => $reservation->getEndHour(),
            'seats' => $reservation->getSeats(),
            'status' => $reservation->getStatus(),
        ]);

        $reservation->setId((int) $statement->fetchColumn());
    }

    /* Po złożeniu prośby aplikacja zmienia już tylko jej status: anulowanie zapisuje go tutaj, a decyzję gospodarza decidePendingForHost(). */
    public function update(Reservation $reservation): void
    {
        if ($reservation->getId() === null) {
            throw new \InvalidArgumentException('Nie można zaktualizować rezerwacji bez id.');
        }

        $statement = $this->database->prepare(
            'UPDATE reservations
             SET status = :status,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $reservation->getId(),
            'status' => $reservation->getStatus(),
        ]);
    }

    /*
     * Decyzja gospodarza o prośbie (POST /api/host/requests/{id}): jedno zapytanie zmienia status tylko oczekującej
     * prośby w lokalu tego gospodarza. Zero zmienionych wierszy (false) to prośba cudza, nieistniejąca albo już
     * rozstrzygnięta – także gdy ten sam gospodarz kliknął w dwóch kartach naraz.
     */
    public function decidePendingForHost(int $id, int $hostId, string $status): bool
    {
        $statement = $this->database->prepare(
            "UPDATE reservations
             SET status = :status,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id
               AND status = 'pending'
               AND venue_id IN (SELECT id FROM venues WHERE host_id = :host_id)"
        );
        $statement->execute([
            'id' => $id,
            'host_id' => $hostId,
            'status' => $status,
        ]);

        return $statement->rowCount() > 0;
    }

    /*
     * Zadanie CRON (Laboratorium 13, bin/expire-requests.php): prośby bez decyzji gospodarza złożone co najmniej
     * $hours godzin temu albo takie, których termin już się zaczął (data i godzina w strefie Europe/Warsaw), dostają
     * status 'expired' i przestają zajmować miejsca (findOccupancy() liczy tylko 'pending' i 'accepted').
     * Jedno UPDATE … WHERE status = 'pending' działa także przy ponownym albo równoległym uruchomieniu: prośba
     * wygasa tylko raz, a decyzja gospodarza w tej samej chwili wygrywa albo przegrywa w całości.
     * Zwraca wygasłe prośby z danymi najemcy i lokalu do e-maila.
     *
     * @return list<array{id: int, email: string, first_name: string, venue_name: string, reservation_date: string, start_hour: int, end_hour: int}>
     */
    public function expirePending(int $hours): array
    {
        $statement = $this->database->prepare(
            "WITH expired AS (
                 UPDATE reservations
                 SET status = 'expired',
                     updated_at = CURRENT_TIMESTAMP
                 WHERE status = 'pending'
                   AND (created_at <= CURRENT_TIMESTAMP - make_interval(hours => :hours)
                        OR (reservation_date + make_interval(hours => start_hour)) AT TIME ZONE 'Europe/Warsaw'
                           <= CURRENT_TIMESTAMP)
                 RETURNING id, user_id, venue_id, reservation_date, start_hour, end_hour
             )
             SELECT expired.id, users.email, users.first_name, venues.name AS venue_name,
                    expired.reservation_date, expired.start_hour, expired.end_hour
             FROM expired
             JOIN users ON users.id = expired.user_id
             JOIN venues ON venues.id = expired.venue_id
             ORDER BY expired.id"
        );
        $statement->execute(['hours' => $hours]);

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'email' => (string) $row['email'],
                'first_name' => (string) $row['first_name'],
                'venue_name' => (string) $row['venue_name'],
                'reservation_date' => (string) $row['reservation_date'],
                'start_hour' => (int) $row['start_hour'],
                'end_hour' => (int) $row['end_hour'],
            ],
            $statement->fetchAll(),
        );
    }

    /*
     * Prośby czekające na decyzję gospodarza, któremu odebrano rolę, są odrzucane – bez roli nie ma panelu,
     * więc nikt by na nie nie odpowiedział. Potwierdzone rezerwacje zostają bez zmian.
     */
    public function rejectPendingForHost(int $hostId): void
    {
        $statement = $this->database->prepare(
            "UPDATE reservations
             SET status = 'rejected',
                 updated_at = CURRENT_TIMESTAMP
             WHERE status = 'pending'
               AND venue_id IN (SELECT id FROM venues WHERE host_id = :host_id)"
        );
        $statement->execute(['host_id' => $hostId]);
    }

    public function delete(int $id): void
    {
        $statement = $this->database->prepare(
            'DELETE FROM reservations WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
    }

    /** @param array<string, mixed> $row */
    private function mapRowToReservation(array $row): Reservation
    {
        return new Reservation(
            (int) $row['id'],
            (int) $row['venue_id'],
            (int) $row['user_id'],
            (string) $row['mode'],
            (string) $row['purpose'],
            new DateTimeImmutable((string) $row['reservation_date']),
            (int) $row['start_hour'],
            (int) $row['end_hour'],
            $row['seats'] === null ? null : (int) $row['seats'],
            (string) $row['status'],
            new DateTimeImmutable((string) $row['created_at']),
            new DateTimeImmutable((string) $row['updated_at']),
            (string) $row['venue_name'],
            (string) $row['guest_name'],
        );
    }
}
