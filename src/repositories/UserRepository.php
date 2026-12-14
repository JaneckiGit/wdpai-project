<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;
use DateTimeImmutable;
use PDO;

final class UserRepository
{
    // Wspólny początek zapytań; EXISTS sprawdza, czy konto ma wniosek o rolę gospodarza bez decyzji.
    private const SELECT = "SELECT id, first_name, last_name, email, is_host, is_admin, blocked_at, last_seen_at,
            EXISTS (SELECT 1 FROM host_applications WHERE user_id = users.id AND status = 'pending') AS has_pending_application
         FROM users";

    public function __construct(private PDO $database)
    {
    }

    /**
     * Tabela w panelu administratora: konta bez administratorów (ich nie blokuje się z panelu),
     * zawężone do gospodarzy albo zablokowanych i do frazy w imieniu, nazwisku lub e-mailu.
     *
     * @return list<User>
     */
    public function findForAdmin(bool $onlyHosts, bool $onlyBlocked, string $query): array
    {
        $statement = $this->database->prepare(
            self::SELECT . "
             WHERE NOT is_admin
               AND (NOT :only_hosts OR is_host)
               AND (NOT :only_blocked OR blocked_at IS NOT NULL)
               AND concat_ws(' ', first_name, last_name, email) ILIKE :pattern
             ORDER BY last_seen_at DESC NULLS LAST"
        );
        // Wartości logiczne trzeba oznaczyć PARAM_BOOL – inaczej PDO wysłałoby false jako pusty napis.
        $statement->bindValue(':only_hosts', $onlyHosts, PDO::PARAM_BOOL);
        $statement->bindValue(':only_blocked', $onlyBlocked, PDO::PARAM_BOOL);
        // % i _ mają w ILIKE specjalne znaczenie, więc w szukanej frazie poprzedzamy je ukośnikiem.
        $statement->bindValue(':pattern', '%' . addcslashes($query, '%_\\') . '%');
        $statement->execute();

        $users = [];
        foreach ($statement->fetchAll() as $row) {
            $users[] = $this->mapRowToUser($row);
        }

        return $users;
    }

    /**
     * Lista kont dla API panelu użytkowników (Laboratorium 11) – dane gotowe do JSON, bez hasła i hasha.
     * Baza nie ma kolumn name, role i is_blocked z instrukcji: SELECT składa je z imienia i nazwiska,
     * is_host i blocked_at. Do pól z instrukcji dochodzą hasPendingApplication (wniosek o rolę gospodarza
     * bez decyzji) i lastSeenAt (ostatnie logowanie), które panel pokazuje przy koncie.
     * Filtry z UserFilterForm zawężają listę do gospodarzy albo zablokowanych i do frazy w imieniu, nazwisku
     * lub e-mailu. Administratorów nie ma na liście, bo nie blokuje się ich ani nie usuwa z panelu.
     *
     * @return list<array<string, int|string|bool|null>>
     */
    public function findAllForAdmin(bool $onlyHosts, bool $onlyBlocked, string $query): array
    {
        $statement = $this->database->prepare(
            "SELECT id,
                    first_name || ' ' || last_name AS name,
                    email,
                    CASE WHEN is_host THEN 'host' ELSE 'user' END AS role,
                    blocked_at IS NOT NULL AS is_blocked,
                    EXISTS (SELECT 1 FROM host_applications WHERE user_id = users.id AND status = 'pending') AS has_pending_application,
                    last_seen_at
             FROM users
             WHERE NOT is_admin
               AND (NOT :only_hosts OR is_host)
               AND (NOT :only_blocked OR blocked_at IS NOT NULL)
               AND concat_ws(' ', first_name, last_name, email) ILIKE :pattern
             ORDER BY id ASC"
        );
        // Wartości logiczne trzeba oznaczyć PARAM_BOOL – inaczej PDO wysłałoby false jako pusty napis.
        $statement->bindValue(':only_hosts', $onlyHosts, PDO::PARAM_BOOL);
        $statement->bindValue(':only_blocked', $onlyBlocked, PDO::PARAM_BOOL);
        // % i _ mają w ILIKE specjalne znaczenie, więc w szukanej frazie poprzedzamy je ukośnikiem.
        $statement->bindValue(':pattern', '%' . addcslashes($query, '%_\\') . '%');
        $statement->execute();

        $users = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $users[] = [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'email' => (string) $row['email'],
                'role' => (string) $row['role'],
                'isBlocked' => $row['is_blocked'] === true
                    || $row['is_blocked'] === 't'
                    || $row['is_blocked'] === '1',
                'hasPendingApplication' => $row['has_pending_application'] === true
                    || $row['has_pending_application'] === 't'
                    || $row['has_pending_application'] === '1',
                // Czas w formacie ISO 8601 (np. 2026-12-14T09:40:00+01:00) – sformatuje go JavaScript.
                'lastSeenAt' => $row['last_seen_at'] === null
                    ? null
                    : (new DateTimeImmutable((string) $row['last_seen_at']))->format(DATE_ATOM),
            ];
        }

        return $users;
    }

    /*
     * Blokada z API (Laboratorium 11). Zamiast is_blocked z instrukcji zapisujemy czas blokady w blocked_at;
     * COALESCE zostawia czas pierwszej blokady, gdy konto już jest zablokowane. False – brak takiego konta
     * (albo to administrator), więc kontroler odpowie 404.
     */
    public function setBlocked(int $id, bool $isBlocked): bool
    {
        $statement = $this->database->prepare(
            'UPDATE users
             SET blocked_at = CASE WHEN :is_blocked THEN COALESCE(blocked_at, CURRENT_TIMESTAMP) ELSE NULL END
             WHERE id = :id AND NOT is_admin'
        );
        $statement->bindValue('id', $id, PDO::PARAM_INT);
        $statement->bindValue('is_blocked', $isBlocked, PDO::PARAM_BOOL);
        $statement->execute();

        return $statement->rowCount() === 1;
    }

    public function find(int $id): ?User
    {
        $statement = $this->database->prepare(
            self::SELECT . ' WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToUser($row);
    }

    /* E-mail porównujemy bez wielkości liter – tak działa unikalny indeks users_email_unique na LOWER(email). */
    public function findByEmail(string $email): ?User
    {
        $statement = $this->database->prepare(
            self::SELECT . ' WHERE LOWER(email) = LOWER(:email)'
        );
        $statement->execute(['email' => $email]);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToUser($row);
    }

    /* Nowe konto z rejestracji (najemca); hasło przychodzi już jako wynik password_hash(). */
    public function create(string $firstName, string $lastName, string $email, string $passwordHash): int
    {
        $statement = $this->database->prepare(
            'INSERT INTO users (first_name, last_name, email, password_hash)
             VALUES (:first_name, :last_name, :email, :password_hash)
             RETURNING id'
        );
        $statement->execute([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        return (int) $statement->fetchColumn();
    }

    /* Hash hasła tylko do sprawdzenia przez password_verify() – nie trafia do modelu User, który dostają widoki. */
    public function findPasswordHash(int $id): ?string
    {
        $statement = $this->database->prepare(
            'SELECT password_hash FROM users WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        $passwordHash = $statement->fetchColumn();

        return $passwordHash === false ? null : (string) $passwordHash;
    }

    /* Nowe hasło z „Zmień hasło” – przychodzi już jako wynik password_hash(). */
    public function updatePasswordHash(int $id, string $passwordHash): void
    {
        $statement = $this->database->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE id = :id'
        );
        $statement->execute(['password_hash' => $passwordHash, 'id' => $id]);
    }

    /* Usunięcie konta („Usuń konto” i API administratora); ON DELETE CASCADE w bazie usuwa razem z nim jego wnioski,
       rezerwacje i lokale (a z lokalami ich cele, udogodnienia, okna i prośby o rezerwację). Konta administratora
       nie da się usunąć. False – nie ma takiego konta, więc API odpowie 404 (Laboratorium 11). */
    public function delete(int $id): bool
    {
        $statement = $this->database->prepare(
            'DELETE FROM users WHERE id = :id AND NOT is_admin'
        );
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    /* Ostatnia aktywność konta w panelu administratora – zapisywana przy logowaniu. */
    public function markSeen(int $id): void
    {
        $statement = $this->database->prepare(
            'UPDATE users SET last_seen_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
    }

    /* Administrator zmienia tylko rolę gospodarza i blokadę; dane konta zmieni jego właściciel (Laboratorium 9). */
    public function update(User $user): void
    {
        $statement = $this->database->prepare(
            'UPDATE users
             SET is_host = :is_host,
                 blocked_at = :blocked_at
             WHERE id = :id'
        );
        $statement->bindValue(':is_host', $user->isHost(), PDO::PARAM_BOOL);
        $statement->bindValue(':blocked_at', $user->getBlockedAt()?->format(DATE_ATOM));
        $statement->bindValue(':id', $user->getId(), PDO::PARAM_INT);
        $statement->execute();
    }

    /** @param array<string, mixed> $row */
    private function mapRowToUser(array $row): User
    {
        return new User(
            (int) $row['id'],
            (string) $row['first_name'],
            (string) $row['last_name'],
            (string) $row['email'],
            (bool) $row['is_host'],
            (bool) $row['is_admin'],
            $row['blocked_at'] === null ? null : new DateTimeImmutable((string) $row['blocked_at']),
            $row['last_seen_at'] === null ? null : new DateTimeImmutable((string) $row['last_seen_at']),
            (bool) $row['has_pending_application'],
        );
    }
}
