# PoGodzinach

Wynajem lokali na godziny – kawiarni, barów i pracowni w czasie, gdy stoją puste. Projekt na *Wstęp do Projektowania Aplikacji Internetowych* (Politechnika Krakowska).

**Wersja online:** https://83-168-91-161.sslip.io

## Opis problemu

Lokale przez dużą część dnia stoją puste (bar rano, kawiarnia wieczorem), a wiele osób szuka miejsca na kilka godzin – do pracy, na spotkanie, sesję zdjęciową albo kameralne wydarzenie. Gospodarz udostępnia lokal w wybranych godzinach, a najemca rezerwuje go na tyle, ile potrzebuje. Płatności są symulowane.

| Rola | Co może |
|---|---|
| Najemca | Przegląda lokale (rolki i mapa), filtruje, wysyła i anuluje prośby o rezerwację |
| Gospodarz | Dodaje i edytuje lokale (zdjęcia, rolka, okna dostępności, ceny), akceptuje lub odrzuca prośby |
| Administrator | Zatwierdza wnioski o rolę gospodarza i lokale, blokuje i usuwa konta, odbiera rolę gospodarza |

Każde nowe konto jest najemcą; rolę gospodarza nadaje administrator po wniosku „Zostań gospodarzem”. Role są sprawdzane w bazie przy każdym żądaniu.

## Funkcje

- **Odkrywaj** – mapa Mapbox z cenami i karty lokali; rolki wideo grają, gdy karta jest na ekranie (dźwięk włącza przycisk); filtry celu, trybu i wyszukiwarka.
- **Tryby rezerwacji** – „Miejsca do pracy” (cena za miejsce) albo „Na wyłączność” (cały lokal).
- **Rezerwacja** – wybór dnia, godzin i miejsc z podglądem wolnych miejsc; prośba przez Fetch API; gospodarz ma 24 h na decyzję, potem CRON oznacza ją jako wygasłą.
- **Panele** – gospodarza (prośby, lokale), administratora (wnioski, lokale, użytkownicy).
- **Konto** – rejestracja z e-mailem powitalnym, logowanie, zmiana hasła, usunięcie konta.
- **Interfejs** – telefon, tablet i komputer; motyw jasny i ciemny; język polski i angielski.

Prototyp: [Figma](https://www.figma.com/design/6hGVw8Jx7AhhGAp2oGK4uL).

## Zrzuty ekranu

Działająca aplikacja z danymi demo – telefon (375 px, motyw ciemny) i komputer (1440 px, motyw jasny).

| Logowanie | Odkrywaj | Lokal | Panel gospodarza | Użytkownicy (admin) |
|---|---|---|---|---|
| ![Logowanie na telefonie](docs/screenshots/mobile-1-login.png) | ![Odkrywaj na telefonie](docs/screenshots/mobile-2-odkrywaj.png) | ![Strona lokalu na telefonie](docs/screenshots/mobile-3-lokal.png) | ![Panel gospodarza na telefonie](docs/screenshots/mobile-4-panel-gospodarza.png) | ![Panel użytkowników na telefonie](docs/screenshots/mobile-5-uzytkownicy.png) |

| | |
|---|---|
| ![Logowanie na komputerze](docs/screenshots/desktop-1-login.png) Logowanie | ![Odkrywaj na komputerze](docs/screenshots/desktop-2-odkrywaj.png) Odkrywaj: mapa i rolki |
| ![Strona lokalu na komputerze](docs/screenshots/desktop-3-lokal.png) Lokal z panelem rezerwacji | ![Panel gospodarza na komputerze](docs/screenshots/desktop-4-panel-gospodarza.png) Panel gospodarza |
| ![Panel użytkowników na komputerze](docs/screenshots/desktop-5-uzytkownicy.png) Użytkownicy (administrator) | |

## Konta demo

Hasło do wszystkich: `Demo1234`.

| Rola | E-mail |
|---|---|
| Administrator | `admin@example.com` |
| Gospodarz | `piotr.nowak@example.com` |
| Najemca | `marta.zielinska@example.com` |
| Najemca z oczekującym wnioskiem | `anna.kowalska@example.com` |
| Konto zablokowane | `adam.nowicki@example.com` |

## Tech stack

PHP 8.3 (PHP-FPM, MVC bez frameworka) · PostgreSQL 17 · Nginx · Docker Compose · Mailpit · Mapbox GL JS · PHPUnit 12 · Caddy (produkcja).

## Uruchomienie

Wymagania: Docker Desktop (Compose v2) i Git.

```bash
git clone https://github.com/JaneckiGit/wdpai-project.git
cd wdpai-project
cp .env.example .env
docker compose up --build -d
```

- Aplikacja: https://localhost:8443 (certyfikat samopodpisany – zaakceptuj ostrzeżenie przeglądarki).
- Pusta baza przy pierwszym starcie wykonuje skrypty z `database/` (schemat + dane demo).
- Mapa wymaga tokenu Mapbox (`MAPBOX_TOKEN` w `.env`), bez niego jest komunikat.
- Odtworzenie bazy od zera (usuwa dane): `docker compose down -v && docker compose up -d`.
- Nowy skrypt na istniejącej bazie:

```bash
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < database/NN-nazwa.sql
```

### Usługi

| Usługa | Adres | Rola |
|---|---|---|
| `server` (Nginx) | https://localhost:8443 (HTTP 8080 → HTTPS) | Aplikacja |
| `php` (PHP-FPM) | `php:9000` | Kod PHP |
| `db` (PostgreSQL) | `localhost:5433` | Baza |
| `pgadmin-wdpai` | http://localhost:5050 | Podgląd bazy (serwer: host `db`, port `5432`) |
| `mailpit` | http://localhost:8025 | Skrzynka testowa |
| `cron` | – | Zadania cykliczne |

### Zmienne środowiskowe (`.env`)

| Zmienne | Do czego |
|---|---|
| `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` | Baza danych |
| `APP_PORT`, `APP_HTTPS_PORT`, `POSTGRES_PORT`, `PGADMIN_PORT`, `MAILPIT_PORT` | Porty na komputerze |
| `APP_URL` | Adres aplikacji w linkach w e-mailach |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM`, `MAIL_FROM_NAME` | Serwer SMTP (domyślnie Mailpit) |
| `MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Prawdziwy SMTP na produkcji (STARTTLS + logowanie) |
| `MAPBOX_TOKEN`, `MAPBOX_STYLE` | Mapa i wyszukiwanie adresu |
| `PGADMIN_DEFAULT_EMAIL`, `PGADMIN_DEFAULT_PASSWORD` | Logowanie do pgAdmin |
| `DOMAIN`, `HTTP_PORT`, `HTTPS_PORT` | Produkcja (Caddy) |

## Architektura

MVC bez frameworka, jeden punkt wejścia (Front Controller).

```
przeglądarka → Nginx → public/index.php → Routing → Kontroler → Formularz (walidacja)
                                                        ↓
                                     Repozytorium (SQL, PDO) → PostgreSQL
                                                        ↓
                                     Model → Widok (layout.html.php + szablon) → HTML / JSON
```

| Warstwa | Gdzie | Odpowiedzialność |
|---|---|---|
| Router | `src/Routing.php`, `src/AllowMethods.php` | Dopasowanie metody i adresu, `{id}` tylko cyfry, 404 / 405 |
| Kontrolery | `src/controllers/` | Dane dla widoku, sesja, role, CSRF; `*ApiController` zwracają JSON |
| Formularze | `src/forms/` | Walidacja danych od użytkownika (422 przy błędach) |
| Repozytoria | `src/repositories/` | Cały SQL, tylko `prepare()` / `execute()` |
| Modele | `src/models/` | Dane jednego rekordu, bez SQL |
| Serwisy | `src/services/` | Poczta SMTP, zapis zdjęć i rolek, odczyt MP4 |
| Widoki | `public/views/` | HTML; wspólny `layout.html.php` i `partials/` |
| Skrypty | `public/js/` | Fetch API, walidacja, mapa, rolki, motyw |

Klasy ładuje autoloader Composera (PSR-4, namespace `App\…`).

## Baza danych

Skrypty w `database/` wykonują się po kolei na pustej bazie: `01`–`07` schemat, `08` dane demo, `09`–`14` późniejsze zmiany schematu. Projekt według przepisu z wykładu: dane atomowe (osobne pola adresu i imienia/nazwiska), 3NF (firma po NIP-ie w osobnej tabeli, nazwy w słownikach), klucze obce z `ON DELETE CASCADE` dla danych zależnych i `RESTRICT` dla słowników.

```mermaid
erDiagram
    USERS ||--o{ VENUES : "jest gospodarzem"
    USERS ||--o{ HOST_APPLICATIONS : "składa"
    COMPANIES ||--o{ HOST_APPLICATIONS : "jest firmą we wniosku"
    VENUE_TYPES |o--o{ VENUES : "określa typ"
    VENUE_TYPES ||--o{ HOST_APPLICATIONS : "określa typ lokalu"
    VENUES ||--o{ VENUE_PURPOSES : "pozwala na"
    PURPOSES ||--o{ VENUE_PURPOSES : "jest celem"
    VENUES ||--o{ VENUE_AMENITIES : "ma"
    AMENITIES ||--o{ VENUE_AMENITIES : "jest udogodnieniem"
    VENUES ||--o{ AVAILABILITY_WINDOWS : "udostępnia"
    VENUES ||--o{ VENUE_PHOTOS : "ma zdjęcia"
    AVAILABILITY_WINDOWS ||--o{ WINDOW_DAYS : "obejmuje"
    VENUES ||--o{ RESERVATIONS : "jest rezerwowany"
    PURPOSES ||--o{ RESERVATIONS : "jest celem"
    USERS ||--o{ RESERVATIONS : "rezerwuje"

    USERS {
        bigint id PK
        varchar first_name
        varchar last_name
        varchar email UK "unikalny bez względu na wielkość liter"
        varchar password_hash
        timestamp created_at
        boolean is_host
        boolean is_admin
        timestamptz blocked_at "NULL = konto aktywne"
        timestamptz last_seen_at
    }
    VENUE_TYPES {
        varchar code PK "np. cafe"
        varchar name UK "np. Kawiarnia"
        smallint sort_order "kolejność na stronach"
    }
    PURPOSES {
        varchar code PK "work | meetings | shoots | events"
        varchar name UK
        smallint sort_order "kolejność na stronach"
    }
    AMENITIES {
        varchar code PK "wifi | sockets | daylight | projector | coffee"
        varchar name UK
        smallint sort_order "kolejność na stronach"
    }
    COMPANIES {
        char nip PK "10 cyfr"
        varchar name
    }
    HOST_APPLICATIONS {
        bigint id PK
        bigint user_id FK
        varchar phone
        char company_nip FK
        varchar venue_name
        varchar venue_type FK
        varchar street
        varchar building_number
        varchar unit_number "nieobowiązkowy"
        char postal_code "00-000"
        varchar city
        text message
        varchar status "pending | approved | rejected"
        timestamptz created_at
        timestamptz decided_at
    }
    VENUES {
        bigint id PK
        bigint host_id FK
        varchar name
        varchar type FK "NULL tylko w szkicu"
        varchar street
        varchar building_number
        varchar unit_number "nieobowiązkowy"
        char postal_code "00-000"
        varchar city
        varchar district "nieobowiązkowa"
        numeric latitude
        numeric longitude
        text description
        varchar entry_mode "staff | key"
        text entry_instructions
        varchar status "draft | pending | published | rejected"
        varchar reel_path UK "rolka: ścieżka pliku w storage/reels/, NULL = bez rolki"
        timestamptz created_at
        timestamptz updated_at "ustawia wyzwalacz"
    }
    VENUE_PURPOSES {
        bigint venue_id PK, FK
        varchar purpose PK, FK
    }
    VENUE_AMENITIES {
        bigint venue_id PK, FK
        varchar amenity PK, FK
        varchar note "dopisek gospodarza"
    }
    AVAILABILITY_WINDOWS {
        bigint id PK
        bigint venue_id FK
        varchar mode "seats | exclusive"
        smallint start_hour
        smallint end_hour
        smallint capacity "miejsca albo osoby"
        numeric price "za godzinę"
        smallint min_hours
    }
    WINDOW_DAYS {
        bigint window_id PK, FK
        smallint weekday PK "1 = poniedziałek … 7 = niedziela"
    }
    RESERVATIONS {
        bigint id PK
        bigint venue_id FK
        bigint user_id FK "najemca"
        varchar mode "seats | exclusive"
        varchar purpose FK
        date reservation_date
        smallint start_hour
        smallint end_hour
        smallint seats "tylko w trybie seats"
        varchar status "pending | accepted | rejected | cancelled | expired"
        timestamptz created_at
        timestamptz updated_at "ustawia wyzwalacz"
    }
    LOGIN_ATTEMPTS {
        bigint id PK
        varchar email "bez klucza obcego"
        inet ip_address
        timestamptz attempted_at
    }
    VENUE_PHOTOS {
        bigint id PK
        bigint venue_id FK
        varchar path UK "tylko ścieżka pliku, np. /uploads/venues/….jpg"
        smallint position "najniższa = okładka"
        timestamptz created_at
    }
```

- **Transakcje** – zapis lokalu (lokal, cele, okna, dni), wniosek z firmą, zatwierdzenie wniosku (wniosek + rola), odebranie roli gospodarza (rola, lokale, prośby).
- **Blokady** – prośba o rezerwację blokuje wiersz lokalu (`FOR UPDATE`), więc dwie prośby naraz nie zajmą tych samych miejsc; logowanie blokuje parę e-mail + IP (`pg_advisory_xact_lock`).
- **Wyzwalacz** `set_updated_at()` ustawia `updated_at` w `reservations` i `venues`.

**Eksport:** `database/export/pogodzinach.sql` (`pg_dump`: schemat + dane demo, bez prawdziwych danych). Import do nowej bazy:

```bash
docker compose exec db sh -c 'createdb -U "$POSTGRES_USER" import_check'
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d import_check' < database/export/pogodzinach.sql
```

## Routing

| Metoda | Adres | Akcja |
|---|---|---|
| GET | `/` | przekierowanie do `/venues` |
| GET, POST | `/login`, `/register` | logowanie, rejestracja |
| POST | `/logout`, `/language` | wylogowanie, zmiana języka |
| GET | `/venues`, `/venues/{id}` | Odkrywaj (`?q=&purpose=&mode=`), strona lokalu |
| GET | `/venues/{id}/reel` | rolka MP4 (`Range` → 206) |
| GET | `/reservations` | Moje rezerwacje |
| GET | `/host` | Panel gospodarza |
| GET, POST | `/host/apply`, `/host/venues/new`, `/host/venues/{id}/edit` | wniosek, nowy lokal, edycja |
| GET | `/admin`, `/admin/users` | Panel administratora, użytkownicy |
| POST | `/admin/users/{id}/revoke-host` | odebranie roli gospodarza |
| GET, POST | `/account/password`, `/account/delete` | zmiana hasła, usunięcie konta |
| GET | `/terms`, `/contact` | strony „w przygotowaniu” |
| GET | `/api/users` | lista kont (JSON, `?q=&group=`) |
| PATCH | `/api/users/{id}/block` | blokada konta |
| DELETE | `/api/users/{id}` | usunięcie konta (204) |
| POST | `/api/host/requests/{id}` | decyzja gospodarza |
| POST | `/api/admin/applications/{id}`, `/api/admin/venues/{id}` | decyzje administratora |
| POST | `/api/venues/{id}/reservations` | prośba o rezerwację (201) |
| POST | `/api/reservations/{id}/cancel` | anulowanie rezerwacji |

Endpointy `/api/…` wymagają tokenu CSRF w nagłówku `X-CSRF-Token`.

**Kody odpowiedzi:** 303 po poprawnym formularzu · 400 złe parametry lub JSON · 403 brak roli lub tokenu CSRF · 404 nieznany adres lub zasób · 405 zła metoda (nagłówek `Allow`) · 409 konflikt stanu · 422 błędy walidacji · 429 limit logowań · 500 błąd serwera bez szczegółów.

```bash
curl -ik https://localhost:8443/venues/abc      # 404
curl -ik -X PUT https://localhost:8443/login    # 405
```

## Raport WCAG

Lighthouse (Chrome DevTools), 18.12.2026, strona Odkrywaj na https://83-168-91-161.sslip.io.

| Urządzenie | Dostępność | Wynik |
|---|---|---|
| Telefon | **100** | ![Lighthouse telefon](docs/wcag/lighthouse-mobile.png) |
| Komputer | **96** | ![Lighthouse komputer](docs/wcag/lighthouse-desktop.png) |

Naprawione problemy:

| Problem | Poprawka |
|---|---|
| Obrys fokusu miał na tle kontrast 1,7:1 | Pełny kolor marki – 4,4:1 (`--color-focus`) |
| Ramki pól słabo widoczne | Ciemniejszy kolor ramek – co najmniej 3:1 |
| Przyciski z samą ikoną bez nazwy | `aria-label` (motyw, rolki, dźwięk, blokada, kosz, logowanie na telefonie) |
| Komunikaty Fetch niewidoczne dla czytnika ekranu | Akapity `role="status"` |
| Błędy formularzy tylko kolorem | Tekst błędu przy polu, `aria-invalid` i `aria-describedby` |
| Lighthouse „target-size” (komputer): link „Kontakt” w stopce miał 16 px wysokości | Linki stopki mają co najmniej 24 px (WCAG 2.5.8) |

Ręcznie sprawdzone: obsługa klawiaturą (Tab, Enter, Esc w menu konta), widoczny fokus, `alt` przy zdjęciach, etykiety pól, oba motywy.

## Bezpieczeństwo (Security Bingo)

| Pole | Zabezpieczenie | Gdzie |
|---|---|---|
| A1 | Zapytania tylko przez `prepare()` / `execute()` | repozytoria |
| B1 | Ten sam komunikat i czas odpowiedzi dla złego e-maila i hasła | `SecurityController::verifyCredentials()` |
| C1 | Walidacja e-maila `FILTER_VALIDATE_EMAIL` | `Form::requireEmail()` |
| D1 | `UserRepository` jako singleton | `UserRepository::getInstance()` |
| E1 | Tylko HTTPS (HTTP → 301) | `docker/nginx/`, `requireHttps()` |
| A2 | Logowanie/rejestracja tylko `POST`, inna metoda → 405 | `#[AllowMethods]`, `Routing` |
| B2, C2 | Token CSRF (`hash_equals()`) | `partials/csrf-field.html.php`, `AppController` |
| D2 | Limity długości (e-mail 100, hasło 72 bajty) | `Form`, `RegisterForm` |
| E2 | `password_hash()` / `password_verify()` | `SecurityController`, `AccountController` |
| A3 | Hasło nie trafia do logów (`#[\SensitiveParameter]`) | `Form`, `UserRepository` |
| B3 | `session_regenerate_id(true)` po logowaniu | `SecurityController::attemptLogin()` |
| C3, D3, E3 | Ciasteczko sesji `HttpOnly`, `Secure`, `SameSite=Lax` | `public/index.php` |
| A4 | Po 3 nieudanych próbach blokada na 5 min (429) | `LoginAttemptRepository` |
| B4 | Hasło min. 8 znaków | `Form::requireNewPassword()` |
| C4 | Zajęty e-mail nie zdradza, że konto istnieje | `SecurityController::attemptRegistration()` |
| D4 | `htmlspecialchars()` w widokach | widoki |
| E4 | Bez stack trace (`display_errors=Off`), `/views/` → 404 | `error_reporting.ini`, `nginx.conf` |
| A5 | Poprawne kody HTTP | sekcja „Routing” |
| B5 | Hasło nie wraca do formularza | `forgetPasswords()` |
| C5 | Bez `SELECT *`, model `User` bez hasha | `UserRepository` |
| D5 | Wylogowanie niszczy sesję | `AppController::endSession()` |
| E5 | Nieudane logowania w logu (e-mail + IP) | `verifyCredentials()` |

## E-mail i CRON

- **E-mail** (`MailService`, SMTP bez biblioteki): powitanie po rejestracji, „konto już istnieje” dla zajętego adresu, informacja o wygasłej prośbie. Lokalnie trafia do Mailpita (http://localhost:8025), na produkcji do prawdziwych skrzynek przez SMTP z `MAIL_ENCRYPTION=starttls`.
- **CRON** (usługa `cron`, harmonogram w `docker/cron/crontab`):

| Zadanie | Kiedy | Co robi |
|---|---|---|
| `bin/expire-requests.php` | co 15 min | Prośby bez decyzji po 24 h → „Wygasła” + e-mail do najemcy |
| `bin/cleanup-login-attempts.php` | codziennie 3:30 | Czyści stare próby logowania |

```bash
docker compose exec cron php bin/expire-requests.php
```

## Pliki: zdjęcia i rolki

- **Zdjęcia** – do 5 plików JPG/PNG po 5 MB; typ sprawdzany z zawartości (`finfo`, `getimagesize()`), losowa nazwa, w bazie tylko ścieżka; Nginx nie wykonuje PHP w `/uploads/`.
- **Rolki** – MP4 do 60 s i 50 MB, pionowe (sprawdza `Mp4Inspector`); leżą poza `public/` i są podawane przez PHP z obsługą `Range` (206), więc film gra bez pobierania całości.

## Testy

```bash
docker compose exec php composer install
docker compose exec -e XDEBUG_MODE=off php vendor/bin/phpunit
```

Wynik: `OK (40 tests, …)`. Testy (bez bazy): `RegisterForm`, `AvailabilityWindowForm`, `Routing` (404/405, `{id}`), `Mp4Inspector`, zgodność katalogów tłumaczeń PL/EN.

## Tłumaczenia

Przycisk „EN” / „PL” zapisuje ciasteczko `lang`. Teksty są w `translations/pl.php` i `en.php`, `src/Translator.php` je wybiera, a skrypty dostają klucze `js.*` przez `public/js/i18n.js`. Treści od użytkowników i e-maile nie są tłumaczone.

## Wdrożenie (VPS)

Działa na https://83-168-91-161.sslip.io (VPS z Ubuntu 24.04).

```
Internet → Caddy :443 (Let's Encrypt) → Nginx :80 → PHP-FPM → PostgreSQL
```

`compose.production.yaml` (Caddy, Nginx, PHP, CRON, baza, Mailpit), `Caddyfile`, `docker/nginx/nginx.production.conf`, `docker/php/conf.d/production.ini` (bez Xdebuga, OPcache). Publiczne są tylko porty 80 i 443.

```bash
cd /srv/apps && git clone https://github.com/JaneckiGit/wdpai-project.git app && cd app
cp .env.example .env && nano .env    # DOMAIN, POSTGRES_PASSWORD, MAPBOX_TOKEN, MAIL_*
docker compose -f compose.production.yaml up -d --build
```

Aktualizacja: `git pull --ff-only && docker compose -f compose.production.yaml up -d --build`.

## Różnice względem konfiguracji z laboratorium

Kod z instrukcji jest przeniesiony 1:1; odstępstwa:

| Lab | Odstępstwo | Powód |
|---|---|---|
| 1 | `php` startuje przez `composer dump-autoload && exec php-fpm`; `.dockerignore` | `vendor/` nie jest w repo; `.env` nie może trafić do obrazu |
| 1 | Ollama zakomentowana, bez `gpus: all` | Brak GPU w Docker Desktop na macOS, za mało RAM |
| 1 | `php` dostaje `MAPBOX_*` z `.env` | Token poza repozytorium |
| 3, 5 | Pełny kolor fokusu i ciemniejsze ramki pól | Kontrast WCAG (≥ 3:1) |
| 5 | Wspólny `layout.html.php`, ikony Font Awesome, `?v=` przy plikach | Wymaga go motyw z instrukcji; cache przeglądarki |
| 6 | Xdebug na `php:8.3-fpm-alpine` (`$PHPIZE_DEPS`) | Obraz projektu, nie Debian z artykułu |
| 6, 9 | Formularze jako klasy w `src/forms/`, błędy → 422 | Instrukcja nie podaje kodu formularzy |
| 7 | Tabela `reservations` zamiast `projects`, pełny schemat aplikacji | Temat projektu |
| 7 | `config.php` czyta `POSTGRES_*` z env (`define()`) | Bez haseł w kodzie |
| 7 | Skrypty startowe z `database/`, `healthcheck` bazy | Baza gotowa po `docker compose up` |
| 9 | `first_name` i `last_name` zamiast `name` | Dane atomowe |
| 9 | Hash czyta osobne `findPasswordHash()` | Model `User` trafia do widoków |
| 9 | Blokada kont, role z bazy przy każdym żądaniu | Wymagania projektu |
| 10 | Lista błędów przez `createElement()` / `textContent` zamiast `innerHTML` | Ochrona przed XSS |
| 11 | Bez kolumn `role` / `is_blocked` – są `is_host`, `is_admin`, `blocked_at` | Bez duplikowania danych |
| 11 | Decyzje gospodarza/administratora i rezerwacje też przez Fetch API (`POST`) | Rozszerzenie wzorca z instrukcji |
| 12 | Licznik prób logowania w tabeli `login_attempts` zamiast zmiennej i `sleep()` | Zmienna znika po żądaniu, `sleep()` blokuje PHP-FPM |
| 12 | Strona 403 zamiast `die()`; certyfikat tworzony przy budowaniu obrazu Nginx | Klucz prywatny poza repo |
| 12 | `SameSite=Lax` zamiast `Strict` | Wejście z linku nie wylogowuje |
| 13 | `MAIL_*` z env zamiast stałych | Kryterium: konfiguracja poczty z env |
| 13 | CRON, upload i rolki – własne rozwiązanie | Materiały nie podają kodu |
| 13 | Nginx: `client_max_body_size 80m`, `/uploads/` bez PHP | Upload zdjęć i rolek |
| 14 | Testy PHPUnit, eksport bazy, tłumaczenia – własne | Materiały opisują tylko wdrożenie |
| 14 | Produkcja z usługami `db`, `cron`, `mailpit`; Nginx z `HTTPS on` i IP z `X-Forwarded-For`; `.gitkeep` w `vendor/`, `public/uploads/`, `storage/` | Aplikacja potrzebuje bazy i CRON; kod zamontowany tylko do odczytu |

## Znane ograniczenia

- Panel rezerwacji pokazuje godziny tylko z pierwszego okna każdego trybu.
- Formularz lokalu nie zbiera dzielnicy ani udogodnień.
- Brak rolek „Nagrane tutaj” od najemców.
- Zdjęcia i rolki nie są przekodowywane ani zmniejszane; po usunięciu konta pliki zostają na dysku.
- E-mail jest wysyłany w trakcie żądania (bez kolejki) i nie potwierdza adresu.
- Limit logowań liczy parę e-mail + IP (bez CAPTCHA).

## Struktura projektu

```
bin/            skrypty CRON
database/       skrypty SQL (01–14) i export/pogodzinach.sql
docker/         obrazy i konfiguracja: nginx, php, db, cron
public/         index.php, css/, js/, images/, views/ (+ partials/)
src/            Routing, Database, Translator, controllers/, forms/, models/, repositories/, services/
tests/          testy PHPUnit
translations/   pl.php, en.php
```

## Autorzy

- Mateusz Janecki – całość projektu
