<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\HostApplication;
use DateTimeImmutable;
use PDO;

final class HostApplicationRepository
{
    // Imię, nazwisko i e-mail wnioskodawcy są na koncie (JOIN users), a nazwa firmy – w tabeli companies (JOIN po NIP-ie).
    private const SELECT = "SELECT host_applications.id, host_applications.user_id,
            users.first_name || ' ' || users.last_name AS applicant_name, users.email, host_applications.phone,
            host_applications.company_nip, companies.name AS company_name, host_applications.venue_name,
            host_applications.venue_type, host_applications.street, host_applications.building_number,
            host_applications.unit_number, host_applications.postal_code, host_applications.city,
            host_applications.message, host_applications.status, host_applications.created_at
         FROM host_applications
         JOIN users ON users.id = host_applications.user_id
         JOIN companies ON companies.nip = host_applications.company_nip";

    public function __construct(private PDO $database)
    {
    }

    /** @return list<HostApplication> wnioski czekające na decyzję administratora, od najstarszego */
    public function findPending(): array
    {
        $statement = $this->database->query(
            self::SELECT . " WHERE host_applications.status = 'pending' ORDER BY host_applications.created_at"
        );

        $applications = [];
        foreach ($statement->fetchAll() as $row) {
            $applications[] = $this->mapRowToApplication($row);
        }

        return $applications;
    }

    /*
     * Wniosek zapisuje też firmę: jej nazwa zależy od NIP-u, więc jest w osobnej tabeli companies. Gdy firma o tym NIP-ie
     * już jest, ON CONFLICT ... DO UPDATE zapisuje nazwę z nowego wniosku (np. poprawioną) zamiast tworzyć drugi wiersz.
     * Firma i wniosek to dwie tabele, więc oba INSERT-y idą w jednej transakcji.
     */
    public function save(HostApplication $application): void
    {
        $this->database->beginTransaction();

        try {
            $company = $this->database->prepare(
                'INSERT INTO companies (nip, name)
                 VALUES (:nip, :name)
                 ON CONFLICT (nip) DO UPDATE SET name = EXCLUDED.name'
            );
            $company->execute([
                'nip' => $application->getCompanyNip(),
                'name' => $application->getCompanyName(),
            ]);

            $statement = $this->database->prepare(
                'INSERT INTO host_applications (user_id, phone, company_nip, venue_name, venue_type,
                     street, building_number, unit_number, postal_code, city, message)
                 VALUES (:user_id, :phone, :company_nip, :venue_name, :venue_type,
                     :street, :building_number, :unit_number, :postal_code, :city, :message)
                 RETURNING id'
            );
            $statement->execute([
                'user_id' => $application->getUserId(),
                'phone' => $application->getPhone(),
                'company_nip' => $application->getCompanyNip(),
                'venue_name' => $application->getVenueName(),
                'venue_type' => $application->getVenueType(),
                'street' => $application->getStreet(),
                'building_number' => $application->getBuildingNumber(),
                'unit_number' => $application->getUnitNumber(),
                'postal_code' => $application->getPostalCode(),
                'city' => $application->getCity(),
                'message' => $application->getMessage(),
            ]);
            $application->setId((int) $statement->fetchColumn());

            $this->database->commit();
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    /*
     * Zatwierdzenie zmienia dwie tabele: status wniosku i rolę gospodarza na koncie. Obie zmiany idą w jednej transakcji –
     * gdy druga się nie uda, rollBack() cofa pierwszą, więc nie powstanie zatwierdzony wniosek bez roli gospodarza.
     * false: wniosku nie ma albo ma już decyzję (decide() nie zmienił wiersza), więc rola się nie zmienia.
     */
    public function approve(int $id): bool
    {
        $this->database->beginTransaction();

        try {
            $userId = $this->decide($id, 'approved');

            if ($userId === null) {
                $this->database->rollBack();
                return false;
            }

            $statement = $this->database->prepare(
                'UPDATE users SET is_host = TRUE WHERE id = :id'
            );
            $statement->execute(['id' => $userId]);

            $this->database->commit();
            return true;
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    public function reject(int $id): bool
    {
        return $this->decide($id, 'rejected') !== null;
    }

    /*
     * Decyzja administratora (POST /api/admin/applications/{id}): jedno zapytanie zmienia tylko wniosek, który czeka
     * na decyzję, i zwraca konto wnioskodawcy (RETURNING). null – wniosek nieistniejący albo już rozstrzygnięty,
     * także gdy dwóch administratorów kliknęło w tej samej chwili.
     */
    private function decide(int $id, string $status): ?int
    {
        $statement = $this->database->prepare(
            "UPDATE host_applications
             SET status = :status,
                 decided_at = CURRENT_TIMESTAMP
             WHERE id = :id
               AND status = 'pending'
             RETURNING user_id"
        );
        $statement->execute(['id' => $id, 'status' => $status]);

        $userId = $statement->fetchColumn();

        return $userId === false ? null : (int) $userId;
    }

    /** @param array<string, mixed> $row */
    private function mapRowToApplication(array $row): HostApplication
    {
        return new HostApplication(
            (int) $row['id'],
            (int) $row['user_id'],
            (string) $row['applicant_name'],
            (string) $row['email'],
            (string) $row['phone'],
            (string) $row['company_nip'],
            (string) $row['company_name'],
            (string) $row['venue_name'],
            (string) $row['venue_type'],
            (string) $row['street'],
            (string) $row['building_number'],
            $row['unit_number'],
            (string) $row['postal_code'],
            (string) $row['city'],
            (string) $row['message'],
            (string) $row['status'],
            new DateTimeImmutable((string) $row['created_at']),
        );
    }
}
