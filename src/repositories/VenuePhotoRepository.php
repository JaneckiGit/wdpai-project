<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\VenuePhoto;
use PDO;

/* Zdjęcia lokali (Laboratorium 13). Repozytorium zna tylko ścieżki – pliki na dysku zapisuje i usuwa PhotoStorage. */
final class VenuePhotoRepository
{
    public function __construct(private PDO $database)
    {
    }

    /** @return list<VenuePhoto> zdjęcia lokalu, od okładki */
    public function findByVenue(int $venueId): array
    {
        $statement = $this->database->prepare(
            'SELECT id, venue_id, path, position FROM venue_photos WHERE venue_id = :venue_id ORDER BY position, id'
        );
        $statement->execute(['venue_id' => $venueId]);

        return array_map(
            static fn (array $row): VenuePhoto => new VenuePhoto(
                (int) $row['id'],
                (int) $row['venue_id'],
                (string) $row['path'],
                (int) $row['position'],
            ),
            $statement->fetchAll(),
        );
    }

    /**
     * Zmiana zdjęć z formularza lokalu w jednej transakcji: usuwa wybrane zdjęcia tego lokalu i dopisuje nowe ścieżki
     * na koniec. Warunek venue_id w DELETE sprawia, że numer cudzego zdjęcia nic nie usunie. Zwraca ścieżki usuniętych
     * wierszy, żeby kontroler skasował ich pliki dopiero po udanym zapisie w bazie.
     *
     * @param int[] $removeIds
     * @param string[] $newPaths
     * @return list<string>
     */
    public function replace(int $venueId, array $removeIds, array $newPaths): array
    {
        $this->database->beginTransaction();

        try {
            $removed = [];
            $delete = $this->database->prepare(
                'DELETE FROM venue_photos WHERE id = :id AND venue_id = :venue_id RETURNING path'
            );
            foreach ($removeIds as $id) {
                $delete->execute(['id' => $id, 'venue_id' => $venueId]);
                $path = $delete->fetchColumn();

                if ($path !== false) {
                    $removed[] = (string) $path;
                }
            }

            $insert = $this->database->prepare(
                'INSERT INTO venue_photos (venue_id, path, position)
                 SELECT :venue_id, :path, COALESCE(MAX(position), 0) + 1 FROM venue_photos WHERE venue_id = :venue_id'
            );
            foreach ($newPaths as $path) {
                $insert->execute(['venue_id' => $venueId, 'path' => $path]);
            }

            $this->database->commit();
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }

        return $removed;
    }
}
