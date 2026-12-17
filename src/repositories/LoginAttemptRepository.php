<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/*
 * Nieudane próby logowania (Security Bingo A4 i E5, Laboratorium 12). Próby liczymy dla pary e-mail i adres IP:
 * sam e-mail pozwoliłby obcej osobie zablokować cudze konto, a sam adres IP – wszystkim osobom z jednej sieci.
 */
final class LoginAttemptRepository
{
    public function __construct(private PDO $database)
    {
    }

    /* Blokada pary e-mail + IP do końca bieżącej transakcji (pg_advisory_xact_lock z liczbą z hashtext()): drugie
       logowanie na ten sam e-mail z tego samego adresu czeka, aż pierwsze zapisze swoją próbę i zakończy transakcję.
       Wiersza do zablokowania przez FOR UPDATE nie ma (e-mail może nie mieć konta), więc blokujemy samą parę. */
    public function lock(string $email, string $ipAddress): void
    {
        $statement = $this->database->prepare('SELECT pg_advisory_xact_lock(hashtext(:pair))');
        $statement->execute(['pair' => $email . ' ' . $ipAddress]);
    }

    /* Zadanie CRON (Laboratorium 13, bin/cleanup-login-attempts.php): próby starsze niż okno liczenia nie wpływają
       już na blokadę, więc można je usunąć. Zwraca liczbę usuniętych wierszy. */
    public function deleteOlderThan(int $minutes): int
    {
        $statement = $this->database->prepare(
            'DELETE FROM login_attempts WHERE attempted_at < CURRENT_TIMESTAMP - make_interval(mins => :minutes)'
        );
        $statement->execute(['minutes' => $minutes]);

        return $statement->rowCount();
    }

    public function recordFailure(string $email, string $ipAddress): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO login_attempts (email, ip_address) VALUES (:email, :ip_address)'
        );
        $statement->execute(['email' => $email, 'ip_address' => $ipAddress]);
    }

    /* Formularz jest zablokowany, gdy w ostatnich $windowMinutes minutach było co najmniej $maxFailures nieudanych prób,
       a ostatnia z nich była mniej niż $lockMinutes minut temu. Próby w czasie blokady nie są zapisywane, więc blokada
       kończy się $lockMinutes minut po próbie, która ją włączyła. */
    public function isLocked(string $email, string $ipAddress, int $maxFailures, int $lockMinutes, int $windowMinutes): bool
    {
        $statement = $this->database->prepare(
            'SELECT COUNT(*) >= :max_failures AND MAX(attempted_at) > NOW() - make_interval(mins => :lock_minutes)
             FROM login_attempts
             WHERE email = :email
               AND ip_address = :ip_address
               AND attempted_at > NOW() - make_interval(mins => :window_minutes)'
        );
        $statement->execute([
            'max_failures' => $maxFailures,
            'lock_minutes' => $lockMinutes,
            'email' => $email,
            'ip_address' => $ipAddress,
            'window_minutes' => $windowMinutes,
        ]);

        return (bool) $statement->fetchColumn();
    }

    /* Po poprawnym logowaniu licznik startuje od zera. */
    public function clear(string $email, string $ipAddress): void
    {
        $statement = $this->database->prepare(
            'DELETE FROM login_attempts WHERE email = :email AND ip_address = :ip_address'
        );
        $statement->execute(['email' => $email, 'ip_address' => $ipAddress]);
    }
}
