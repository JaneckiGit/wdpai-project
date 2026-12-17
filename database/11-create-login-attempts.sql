-- Security Bingo A4 i E5 (Laboratorium 12): nieudane próby logowania. Licznik w bazie, a nie w sesji, bo nowa sesja
-- (usunięte ciasteczko) nie może go wyzerować. Hasła nie zapisujemy.
-- Bez klucza obcego do users: próba na nieistniejący e-mail liczy się tak samo, więc blokada nie zdradza, czy konto istnieje.
CREATE TABLE login_attempts (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    ip_address INET NOT NULL,
    attempted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Indeks pod liczenie ostatnich prób jednego e-maila z jednego adresu IP.
CREATE INDEX login_attempts_email_ip_idx ON login_attempts (email, ip_address, attempted_at);
