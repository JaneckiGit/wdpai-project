<?php

declare(strict_types=1);

namespace App\Model;

/* Zdjęcie lokalu (Laboratorium 13): w bazie tylko ścieżka pliku w adresie strony, np. /uploads/venues/3f9c….jpg. */
final class VenuePhoto
{
    public function __construct(
        private int $id,
        private int $venueId,
        private string $path,
        private int $position,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getVenueId(): int
    {
        return $this->venueId;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getPosition(): int
    {
        return $this->position;
    }
}
