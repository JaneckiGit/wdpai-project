-- Laboratorium 13: rolka wideo gospodarza – jedna na lokal. Plik MP4 leży poza katalogiem publicznym (storage/reels/)
-- pod losową nazwą i trafia do przeglądarki tylko przez PHP (ReelController, streaming z nagłówkiem Range), a baza
-- przechowuje tylko jego ścieżkę. NULL = lokal bez rolki. Rolkę zatwierdza administrator razem z lokalem.
ALTER TABLE venues ADD COLUMN reel_path VARCHAR(255) NULL UNIQUE;
