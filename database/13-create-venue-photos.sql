-- Laboratorium 13: zdjęcia lokalu wgrane przez gospodarza (kryterium 34). Plik leży na dysku w public/uploads/venues/
-- pod losową nazwą, a baza przechowuje tylko jego ścieżkę w adresie strony, np. /uploads/venues/3f9c…a1.jpg.
-- Najniższa pozycja to okładka lokalu. Usunięcie lokalu usuwa wiersze jego zdjęć (ON DELETE CASCADE).
CREATE TABLE venue_photos (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    venue_id BIGINT NOT NULL REFERENCES venues (id) ON DELETE CASCADE,
    path VARCHAR(255) NOT NULL UNIQUE,
    position SMALLINT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT venue_photos_position_check CHECK (position > 0)
);

-- Indeks pod zdjęcia jednego lokalu w kolejności (okładka i galeria).
CREATE INDEX venue_photos_venue_position_idx ON venue_photos (venue_id, position);
