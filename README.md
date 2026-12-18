# PoGodzinach

**PoGodzinach** to aplikacja webowa do wynajmu lokali na godziny w czasie, gdy stoją puste albo są zamknięte – kawiarni, barów, restauracji i pracowni. Projekt na przedmiot *Wstęp do Projektowania Aplikacji Internetowych* (Politechnika Krakowska).

## Opis problemu

Wiele lokali przez dużą część dnia stoi pustych: bar rano, kawiarnia wieczorem, pracownia w dni wolne. Właściciel płaci za tę przestrzeń, ale w tych godzinach nic na niej nie zarabia. Jednocześnie wiele osób szuka miejsca na kilka godzin – do pracy zdalnej, na spotkanie lub szkolenie, sesję zdjęciową lub nagranie albo kameralne wydarzenie – a coworkingi i sale konferencyjne są drogie, mało klimatyczne albo wynajmowane na cały dzień.

PoGodzinach łączy obie strony: gospodarz udostępnia lokal w wybranych godzinach, a najemca rezerwuje go na tyle, ile potrzebuje.

## Role

| Rola | Możliwości |
|---|---|
| Najemca | Przegląda lokale w formie rolek i na mapie, filtruje je po celu, terminie i cenie, wysyła prośbę o rezerwację, po wizycie dodaje rolkę „Nagrane tutaj” |
| Gospodarz | Dodaje lokale, ustala okna dostępności, tryby i ceny, minimalny czas rezerwacji i sposób wejścia, akceptuje lub odrzuca prośby o rezerwację |
| Administrator | Zatwierdza wnioski o rolę gospodarza i lokale przed publikacją, odbiera rolę gospodarza, blokuje i usuwa konta, moderuje rolki dodane przez gospodarzy i najemców |

Każde nowe konto jest kontem najemcy. Rolę gospodarza konto dostaje, gdy administrator zatwierdzi jego wniosek „Zostań gospodarzem”, a konto administratora pochodzi z danych demonstracyjnych. Role są zapisane w bazie i sprawdzane przy każdym żądaniu, więc odebranie roli albo blokada konta działa od razu.

## Planowane funkcje

| Obszar | Opis |
|---|---|
| Odkrywanie | Pionowe rolki lokali zsynchronizowane z mapą, na której pinezki pokazują ceny; lokale z rolką są wyżej w wynikach |
| Tryby rezerwacji | Gospodarz ustala dla każdego okna dostępności tryb: „Na wyłączność” (cały lokal, stawka za godzinę) albo „Miejsca do pracy” (N miejsc, cena za miejsce za godzinę) |
| Cele | Praca, spotkania i szkolenia, sesje foto i wideo, kameralne wydarzenia – gospodarz zaznacza, na co pozwala, a najemca wybiera cel rezerwacji |
| Okna dostępności | Dni, godziny, tryb, liczba miejsc i cena; okna tego samego lokalu nie mogą się nakładać; minimalny czas rezerwacji ustala gospodarz (domyślnie 2 h) |
| Rezerwacja | Każda rezerwacja, także pojedynczego miejsca, jest prośbą, którą gospodarz akceptuje w ciągu 24 h; do tego czasu termin jest zablokowany, a prośby bez odpowiedzi po 24 h zadanie CRON automatycznie oznacza jako wygasłe i zwalnia ich miejsca |
| Wejście do lokalu | Gospodarz wybiera dla lokalu: pracownik na miejscu albo przekazanie klucza z instrukcją widoczną po akceptacji |
| Interfejs | Wersje na telefon, tablet i komputer, tryb jasny i ciemny, język polski i angielski |

Płatności są symulowane – aplikacja wylicza kwotę rezerwacji, ale nie obsługuje płatności online.

## Prototyp

Klikalny prototyp w Figmie: [PoGodzinach – prototyp](https://www.figma.com/design/6hGVw8Jx7AhhGAp2oGK4uL) (podgląd interakcji: przycisk *Present*).

Siedem widoków, każdy w wersji na komputer (1440 px) i na telefon (390 px):

| Widok | Zawartość |
|---|---|
| Logowanie | E-mail i hasło, formularz z komunikatem błędu |
| Rejestracja | Imię i nazwisko, e-mail, hasło z powtórzeniem, zgoda na regulamin; konto startuje jako „Szukam przestrzeni”, rolę gospodarza nadaje administrator po wniosku |
| Odkrywaj | Rolki lokali i mapa z cenami, filtry celu, trybu, terminu, liczby osób i ceny |
| Lokal i rezerwacja | Opis lokalu, dozwolone cele, oferta, udogodnienia, sposób wejścia i formularz prośby o rezerwację z podsumowaniem kwoty |
| Panel gospodarza | Prośby o rezerwację do akceptacji, lokale gospodarza i przycisk „Dodaj lokal” |
| Dodaj lokal | Formularz w krokach: dane, cele, zdjęcia, rolka, okna dostępności z walidacją nakładania się, wejście do lokalu |
| Panel administratora | Wnioski o rolę gospodarza, lokale do akceptacji, tabela kont z blokadą i odebraniem roli gospodarza |

## Stan implementacji

Aplikacja działa na danych z PostgreSQL, z logowaniem, rolami i walidacją formularzy (Laboratoria 1–10), a panel użytkowników, decyzje gospodarza i administratora oraz prośby o rezerwację i ich anulowanie pobierają i wysyłają dane przez Fetch API bez przeładowania strony, tak jak mapa w formularzu lokalu, która szuka wpisanego adresu (Laboratorium 11). Aplikacja działa tylko przez HTTPS, a logowanie i rejestracja mają wszystkie 25 zabezpieczeń z planszy Security Bingo (Laboratorium 12, sekcja „Bezpieczeństwo (Security Bingo)”). Co robi każda strona:

| Obszar | Co robi |
|---|---|
| Strona główna | Adres `/` przekierowuje do Odkrywaj |
| Logowanie | E-mail i hasło z tokenem CSRF; konto z bazy, hasło sprawdzane przez `password_verify()`, jeden komunikat „Nieprawidłowy e-mail lub hasło.” bez względu na to, czy konto istnieje; zablokowane konto się nie zaloguje (komunikat dopiero po poprawnym haśle); po 3 nieudanych próbach dla tego samego e-maila i adresu IP formularz przez 5 minut odpowiada 429 (także przy wielu żądaniach wysłanych naraz), a każda nieudana i zablokowana próba trafia do logu z e-mailem i IP (bez hasła); po zalogowaniu nowy identyfikator sesji i przekierowanie do Odkrywaj, a zalogowany, który otworzy `/login`, wraca do Odkrywaj (sekcja „Logowanie i sesja”) |
| Rejestracja | Imię, nazwisko, e-mail, hasło z powtórzeniem i zgoda na regulamin, z tokenem CSRF i walidacją po stronie serwera jak w Laboratorium 9; konto zapisuje się w bazie jako najemca z hasłem z `password_hash()`; zajęty adres (bez względu na wielkość liter) nie tworzy drugiego konta, ale kończy się tym samym przekierowaniem i komunikatem co nowe konto, więc formularz nie zdradza, czy konto istnieje (Laboratorium 12) – także gdy dwa żądania przyjdą w tej samej chwili (unikalny indeks w bazie); po wysłaniu nowe konto dostaje e-mail powitalny, a zajęty adres – e-mail, że konto już istnieje (Laboratorium 13, sekcja „E-mail (Mailpit)”), i przekierowanie na logowanie z komunikatem „Jeśli ten adres nie miał jeszcze konta, zostało założone. Wysłaliśmy wiadomość…”, a gdy wysyłka się nie uda – z ostrzeżeniem bez szczegółów błędu; zalogowany, który otworzy `/register`, wraca do Odkrywaj |
| Odkrywaj | Opublikowane lokale z bazy na mapie Mapbox (pinezki z ceną w wybranym trybie) obok kolumny kart; filtry celu (ze słownika celów) i trybu jako linki (`?purpose=…&mode=…`) oraz fraza z wyszukiwarki w nagłówku (nazwa, dzielnica, ulica, miasto) – filtrowanie robi zapytanie SQL; na telefonie przełącznik „Rolki / Mapa”; od Laboratorium 13 lokale z rolką są pierwsze, a ich karta zamiast okładki pokazuje rolkę, która gra bez dźwięku, gdy karta jest na ekranie (`reels.js`) |
| Moje rezerwacje | Tylko dla zalogowanego (gość trafia na logowanie): rezerwacje tego konta z bazy (nazwa lokalu z JOIN-a, termin, status: oczekuje, potwierdzona, odrzucona, anulowana, wygasła); „Anuluj rezerwację” przy oczekującej lub potwierdzonej wysyła `POST /api/reservations/{id}/cancel` przez Fetch API (`reservations.js`, Laboratorium 11) i bez przeładowania strony zmienia plakietkę na „Anulowana”; cudzej rezerwacji nie da się anulować (404) |
| Lokal i rezerwacja | Opublikowany lokal z bazy: ścieżka, adres, rolka albo okładka i miniatury zdjęć gospodarza (od Laboratorium 13; bez rolki i zdjęć – ilustracja), gospodarz, opis, cele, oferta (wszystkie okna dostępności z dniami, godzinami i ceną), udogodnienia z dopiskiem gospodarza (sekcji nie ma, gdy lokal nie ma udogodnień), sposób wejścia; panel rezerwacji jak w prototypie: tryb, cel, 7 kafelków dni i lista godzin z okna gospodarza, liczba miejsc z przyciskami −/+ i podsumowanie kwoty (`reservation.js`); po wyborze dnia przy każdej godzinie widać wolne miejsca liczone z zapisanych próśb (oczekujących i potwierdzonych – odrzucone i anulowane zwalniają miejsca), zajęte godziny i w pełni zajęte dni są wyłączone, dziś także godziny, które już się zaczęły („minęła”, a dzień po końcu okna – „minęło”), zaznaczony zakres godzin nie przechodzi przez zajętą, a liczba miejsc nie przekroczy wolnych w wybranych godzinach; serwer sprawdza to samo (zajęte godziny albo za dużo miejsc dają 422) w jednej transakcji z blokadą lokalu, więc dwie prośby wysłane w tej samej chwili nie zajmą tych samych miejsc; prośbę wysyła `reservation.js` przez Fetch API (`POST /api/venues/{id}/reservations`, Laboratorium 11): błędy z serwera (422) pojawiają się na tej samej liście co błędy walidacji w przeglądarce, gość dostaje komunikat, że musi się zalogować, a po zapisie panel pokazuje potwierdzenie z linkiem do Moich rezerwacji; poprawna prośba zapisuje się w bazie jako oczekująca na koncie bieżącego użytkownika; nieznane id albo lokal nieopublikowany dają 404 |
| Panel gospodarza | Tylko dla zalogowanego gospodarza – gość trafia na logowanie, a pozostali do wniosku o rolę (rola z konta w bazie, sprawdzana przy każdym żądaniu, także przy decyzji o prośbie – wtedy gość i inne konto dostają 403 w JSON). Powitanie gospodarza i przycisk „Dodaj lokal”; oczekujące prośby w lokalach gospodarza (lista przewijana w karcie) z imieniem i nazwiskiem najemcy, terminem, czasem do wygaśnięcia (24 h od wysłania), celem, trybem i kwotą liczoną z ceny okna; Akceptuj / Odrzuć wysyłają decyzję przez Fetch API (`POST /api/host/requests/{id}`, `decisions.js`) bez przeładowania strony: na czas żądania przyciski są wyłączone, a komunikat pokazuje „Zapisywanie decyzji…”, po sukcesie prośba znika z listy, licznik maleje i pojawia się komunikat, a po błędzie (np. prośba ma już decyzję albo brak sieci) wiersz zostaje i komunikat jest czerwony; bez JavaScriptu karta pokazuje notkę, że decyzje go wymagają; kafelki wszystkich lokali gospodarza ze statusem (szkic, czeka na weryfikację, opublikowany, odrzucony) i cenami trybów – do strony lokalu prowadzi nazwa tylko opublikowanych, a „Edytuj” przy każdym kafelku otwiera edycję lokalu |
| Zostań gospodarzem | Adres `/host/apply` (tylko dla zalogowanego konta, które nie jest gospodarzem): wniosek w czterech kartach – dane kontaktowe (imię, nazwisko i e-mail z konta tylko do odczytu, telefon), firma z NIP-em, pierwszy lokal (nazwa, typ ze słownika, adres w osobnych polach: ulica, numer budynku, numer lokalu, kod pocztowy, miasto), opis z licznikiem znaków – zgoda na regulamin i karta „Jak to działa”; poprawny wniosek zapisuje się w bazie razem z firmą (jedna transakcja) i trafia do panelu administratora; konto z oczekującym wnioskiem widzi „Wniosek czeka na decyzję”, a ponowne wysłanie daje 409 |
| Dodaj lokal | Adres `/host/venues/new` (tylko dla gospodarza): formularz według prototypu – kroki po lewej (po wysłaniu „!” przy sekcji z błędem i „✓” przy pozostałych), nazwa, typ ze słownika, adres w osobnych polach (ulica, numer budynku, numer lokalu, kod pocztowy, miasto) i mapa Mapbox, która po wpisaniu adresu przesuwa się na niego (geokodowanie Mapbox przez Fetch API, z komunikatem pod mapą), z pinezką do przeciągnięcia albo ustawienia kliknięciem (współrzędne trafiają do formularza), opis z licznikiem znaków, karty celów ze słownika, zdjęcia (od Laboratorium 13: do 5 plików JPG/PNG po 5 MB zapisywanych na serwerze, przy edycji miniatury z polem „Usuń”; „Wyślij do weryfikacji” wymaga co najmniej jednego zdjęcia), rolka (od Laboratorium 13, opcjonalna: pionowy film MP4 do 60 s i 50 MB; przy edycji odtwarzacz z polem „Usuń rolkę”, a nowy plik zastępuje starą rolkę), tabela okien dostępności z przyciskami „Dodaj okno” i usuwania, sposób wejścia, pasek z przyciskami; walidacja wykrywa nakładające się okna i pilnuje limitów kolumn (cena większa od zera, najwyżej 1000 miejsc, kod 00-000); „Wyślij do weryfikacji” zapisuje lokal ze statusem „czeka na weryfikację”, a „Zapisz szkic” – szkic z samą nazwą i tym, co już wpisano; lokal, cele, okna i dni okien zapisują się w jednej transakcji |
| Edycja lokalu | Adres `/host/venues/{id}/edit` (tylko własny lokal gospodarza – cudzy albo nieistniejący daje 404): ten sam formularz co „Dodaj lokal”, wypełniony danymi z bazy (adres, pinezka, opis, cele, okna z dniami i godzinami, sposób wejścia); „Zapisz szkic” zapisuje lokal jako szkic, a „Wyślij do weryfikacji” – jako czekający na akceptację, także gdy był opublikowany: znika wtedy z Odkrywaj, dopóki administrator nie sprawdzi zmian (uwaga nad formularzem); lokal, cele, okna i dni okien zapisują się w jednej transakcji; dzielnica i udogodnienia zostają bez zmian (formularz ich jeszcze nie zbiera) |
| Panel administratora | Adres `/admin` tylko dla administratora (link w jego menu konta; gość trafia na logowanie, a inne konto dostaje 403 – przy wysłaniu decyzji w JSON): wnioski o rolę gospodarza z bazy (wnioskodawca z konta, firma po NIP-ie, lokal z typem i adresem, czas oczekiwania) i lokale czekające na akceptację; Zatwierdź / Odrzuć przy wniosku i Opublikuj / Odrzuć przy lokalu wysyłają decyzję przez Fetch API (`POST /api/admin/applications/{id}`, `POST /api/admin/venues/{id}`, `decisions.js`) bez przeładowania strony, ze stanem zapisywania, sukcesu i błędu jak w Panelu gospodarza; zatwierdzenie wniosku zapisuje status wniosku i rolę gospodarza w jednej transakcji, a decyzja o wniosku lub lokalu, który ma już decyzję (np. z drugiej karty), kończy się czerwonym komunikatem z błędem 404; bez JavaScriptu karty pokazują notkę, że decyzje go wymagają |
| Użytkownicy | Adres `/admin/users` tylko dla administratora (link „Użytkownicy” w jego menu konta; gość trafia na logowanie, a inne konto dostaje 403): lista kont bez administratorów pobierana przez Fetch API z `GET /api/users` (`users.js`, Laboratorium 11) – imię i nazwisko, e-mail, plakietki roli (Najemca, Gospodarz) i statusu (Zablokowane, Wniosek w toku, Aktywne) oraz data ostatniego logowania; wyszukiwarka (po Enter) i przyciski grup (Wszyscy, Gospodarze, Zablokowani) pobierają listę na nowo z parametrami `q` i `group` bez przeładowania strony, a „Odśwież” – z tymi samymi filtrami; kłódka blokuje albo odblokowuje konto (`PATCH /api/users/{id}/block`, zmienia się tylko ten wiersz), a kosz po potwierdzeniu usuwa konto (`DELETE /api/users/{id}`) razem z jego rezerwacjami, wnioskami i lokalami, także z rezerwacjami innych osób w tych lokalach; „Odbierz rolę gospodarza” to zwykły formularz `POST` – w jednej transakcji opublikowane i czekające lokale gospodarza dostają status „odrzucony”, a prośby czekające na jego decyzję – „odrzucona”; wynik i błąd (np. brak połączenia z serwerem) pokazuje komunikat nad listą, a wiersze zostają na miejscu |
| Konto | Strony z menu konta, obie tylko dla zalogowanego i obie z aktualnym hasłem sprawdzanym przez `password_verify()` (złe hasło – błąd przy polu i 422). „Zmień hasło” (`/account/password`): nowe hasło od 8 znaków do 72 bajtów, inne niż aktualne, ze zgodnym powtórzeniem, zapisywane jako `password_hash()`; po zmianie nowy identyfikator sesji i komunikat. „Usuń konto” (`/account/delete`): hasło i potwierdzenie; konto znika z bazy razem z wnioskami, rezerwacjami i lokalami (z prośbami o rezerwację w nich – `ON DELETE CASCADE`), sesja kończy się jak przy wylogowaniu, a strona logowania pokazuje komunikat „Konto zostało usunięte.”; administrator nie ma tej pozycji w menu, a adres daje mu 403, bo bez administratora nikt nie zatwierdzi wniosków ani lokali. „Wyloguj się” wysyła `POST /logout` z tokenem CSRF – dane sesji, jej ciasteczko i sesja na serwerze są usuwane, a przeglądarka wraca do logowania |
| Regulamin, Kontakt | Strony z linków w stopce i formularzach (`/terms`, `/contact`) z informacją na środku, że są w przygotowaniu |
| Obsługa błędów | Kontrolowane odpowiedzi 400, 403, 404, 405, 409, 422, 429 i 500 (sekcja „Formularze i obsługa błędów”) |

Widoki to semantyczny HTML. W pełni ostylowane są widoki Logowanie, Rejestracja, Odkrywaj, Lokal i rezerwacja, Moje rezerwacje, Panel gospodarza, Zostań gospodarzem, Dodaj lokal, Panel administratora, Użytkownicy, Zmień hasło, Usuń konto, Regulamin i Kontakt, a także wspólny nagłówek z nawigacją i menu konta i stopka (opis w sekcji „Style CSS”), pozostałe widoki mają tylko style bazowe (kolory, fonty, linki, fokus). Na każdej stronie działa motyw jasny i ciemny (Laboratorium 5, sekcja „Motyw jasny i ciemny”). Wszystkie dane w widokach pochodzą z PostgreSQL (Laboratorium 7, sekcja „Baza danych”): lokale, okna, konta, rezerwacje, wnioski i nazwy ze słowników. Formularze są sprawdzane po stronie serwera; każdy formularz, który zmienia dane, jest sprawdzany także w przeglądarce, zanim zostanie wysłany (Laboratorium 10, sekcja „Formularze i obsługa błędów”), a pola wyszukiwania nie przyjmą frazy dłuższej niż 100 znaków. Zapisywane są rezerwacje, decyzje gospodarza i administratora (także blokada i usunięcie konta z panelu użytkowników), nowe lokale, zmiany w lokalach i wnioski o rolę gospodarza. Bieżącym użytkownikiem jest konto zalogowane formularzem logowania (Laboratorium 9, sekcja „Logowanie i sesja”); nowe konta zapisuje rejestracja, a strony konta zmieniają hasło i usuwają konto. Prototyp ma jedno pole „Adres” i jedno „Imię i nazwisko” – formularze mają osobne pola adresu oraz imienia i nazwiska, bo tak przechowuje je baza (dane atomowe). Link „Nie pamiętasz hasła?” z prototypu nie jest pokazywany na stronie logowania, dopóki nie ma resetu hasła – reset wymaga wysyłki e-maili (Laboratorium 13). Pliki z formularza „Dodaj lokal” nie są jeszcze zapisywane (Laboratorium 13). Każdy formularz `POST` ma token CSRF (Laboratorium 9), a całą aplikację serwuje HTTPS (Laboratorium 12). Regulamin i Kontakt to strony „w trakcie przygotowania”. Przełącznika języka jeszcze nie ma.

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 (PHP-FPM, Composer 2) |
| Baza danych | PostgreSQL 17, pgAdmin 4 |
| Serwer HTTP | Nginx |
| Poczta (dev) | Mailpit |
| Konteneryzacja | Docker Compose |

## Szybki start

Wymagania: Docker Desktop (z Docker Compose v2) i Git.

```bash
git clone https://github.com/JaneckiGit/wdpai-project.git
cd wdpai-project
cp .env.example .env   # następnie ustaw własne hasła w .env
docker compose up --build -d
```

Aplikacja działa pod `https://localhost:8443` (port z `APP_HTTPS_PORT`), a `http://localhost:8080` (`APP_PORT`) tylko przekierowuje na HTTPS (Laboratorium 12). Certyfikat jest samopodpisany – tworzy go obraz Nginx przy budowaniu – więc przy pierwszym wejściu przeglądarka ostrzega o niezaufanym połączeniu i trzeba je zaakceptować (np. w Chrome „Zaawansowane” → „Przejdź do localhost”). Projekt uruchomiony przed Laboratorium 12 potrzebuje `docker compose up --build -d`, bo zmienił się obraz Nginx.

Przy pierwszym starcie z pustą bazą kontener `db` wykonuje po kolei skrypty z `database/` – tworzy tabele i wgrywa dane demonstracyjne (sekcja „Baza danych”). Dane zostają potem w wolumenie `pg-data`, także po `docker compose down`. Skrypty startowe działają tylko na pustej bazie, więc gdy wolumen `pg-data` powstał wcześniej, nowe skrypty trzeba wykonać ręcznie (polecenie bierze nazwę użytkownika i bazy ze zmiennych kontenera `db`). Pętla poniżej dotyczy bazy, w której jest tylko tabela rezerwacji ze skryptu `01`; jeśli wolumen ma już tabele ze starszej wersji schematu, prościej odtworzyć bazę od zera (`docker compose down -v`, potem `docker compose up -d` – usuwa dane bazy):

```bash
for f in database/0[2-9]-*.sql database/1[0-9]-*.sql; do docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < "$f"; done
```

Baza utworzona przed krokiem „strony czytają z bazy” (skrypty 01–08) potrzebuje tylko dwóch nowych skryptów – kolejności słowników i najemcy rezerwacji; wcześniejsze rezerwacje dostają konto demo:

```bash
for f in database/09-*.sql database/10-*.sql; do docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < "$f"; done
```

Baza sprzed Laboratorium 12 potrzebuje tylko skryptu z tabelą nieudanych logowań – bez niej logowanie kończy się błędem 500:

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < database/11-create-login-attempts.sql
```

Baza sprzed Laboratorium 13 potrzebuje skryptu ze statusem „Wygasła” – bez niego zadanie CRON co 15 minut zapisuje w logu błąd ograniczenia `reservations_status_check`:

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < database/12-add-reservation-expired.sql
```

Baza sprzed zdjęć lokali (Laboratorium 13) potrzebuje tabeli `venue_photos` – bez niej Odkrywaj i strony lokali kończą się błędem 500:

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < database/13-create-venue-photos.sql
```

Baza sprzed rolek wideo (Laboratorium 13) potrzebuje kolumny `venues.reel_path` – bez niej strony z lokalami kończą się błędem 500:

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < database/14-add-venue-reel.sql
```

Jeśli wolumen `pg-data` powstał wcześniej z innym hasłem, PostgreSQL pomija inicjalizację, a strony z rezerwacjami kończą się błędem 500 (`password authentication failed` w `docker compose logs php`) – wtedy `docker compose down -v` (usuwa dane bazy) i ponowny start, który wykona wszystkie skrypty od nowa.

Katalog `vendor/` nie jest w repozytorium. Kontener `php` przy każdym starcie wykonuje `composer dump-autoload` (`command` w `docker-compose.yaml`) i dopiero potem uruchamia `php-fpm`, więc po sklonowaniu wystarczy `docker compose up` – bez tego kroku aplikacja kończyłaby się błędem `Fatal error` (brak `vendor/autoload.php`). Aplikacja nie ma zależności z Packagist – jedyną jest PHPUnit w `require-dev`, instalowany tylko do testów (sekcja „Testy”) – więc start nie potrzebuje internetu.

Bez pliku `.env` zmienne `POSTGRES_*` i `PGADMIN_*` są puste (Docker Compose pokazuje tylko ostrzeżenia), więc baza i pgAdmin nie wystartują.

**Konta demo** – każde konto z `database/08-demo-data.sql` ma hasło `Demo1234` (w bazie zapisany jest tylko hash z `password_hash()`). Do pokazania ról wystarczą trzy:

| Rola | E-mail | Co widzi po zalogowaniu |
|---|---|---|
| Administrator | `admin@example.com` | Panel administratora (link w menu konta) – wnioski i lokale do akceptacji; Użytkownicy – konta |
| Gospodarz | `piotr.nowak@example.com` | Panel gospodarza z prośbami i lokalami, Dodaj lokal, edycja lokalu |
| Najemca | `marta.zielinska@example.com` | Odkrywaj, prośby o rezerwację, Moje rezerwacje, wniosek „Zostań gospodarzem” |

Konto `adam.nowicki@example.com` jest zablokowane, więc się nie zaloguje. Pozostałe konta są w sekcji „Baza danych”.

**Mapa (Mapbox)** – mapa w Odkrywaj potrzebuje publicznego tokenu Mapbox (`pk.…`). Wpisz go w `.env` jako `MAPBOX_TOKEN`, a w `MAPBOX_STYLE` adres stylu z Mapbox Studio (domyślnie `mapbox://styles/mapbox/light-v11`), potem `docker compose up -d php`. Token jest widoczny w przeglądarce, więc w panelu Mapbox ogranicz go do adresów aplikacji (*URL restrictions*) – od Laboratorium 12 to `https://localhost:8443`, więc lista ograniczeń musi go zawierać. Ten sam token obsługuje wyszukiwanie adresu na mapie w formularzu lokalu (Geocoding API v6). Bez tokenu w miejscu mapy jest komunikat.

## Usługi

| Usługa | Adres na komputerze | Adres w sieci Dockera | Opis |
|---|---|---|---|
| `server` (Nginx) | https://localhost:8443 (http://localhost:8080 przekierowuje na HTTPS) | `server:443` | Aplikacja |
| `php` (PHP-FPM) | – | `php:9000` | Wykonuje kod PHP przekazany przez Nginx |
| `db` (PostgreSQL) | `localhost:5433` | `db:5432` | Baza danych |
| `pgadmin-wdpai` | http://localhost:5050 | – | Przeglądanie bazy |
| `cron` | – | – | Zadania CRON (Laboratorium 13): wygaszanie próśb bez odpowiedzi i sprzątanie prób logowania; wynik w `docker compose logs cron` |
| `mailpit` | http://localhost:8025 | SMTP: `mailpit:1025` | Skrzynka przechwytująca maile z aplikacji (e-mail po rejestracji, Laboratorium 13) – poczta nie wychodzi do internetu |

Porty po stronie komputera można zmienić w `.env` (`APP_PORT`, `APP_HTTPS_PORT`, `POSTGRES_PORT`, `PGADMIN_PORT`, `MAILPIT_PORT`).

**pgAdmin** – zaloguj się danymi `PGADMIN_DEFAULT_EMAIL` / `PGADMIN_DEFAULT_PASSWORD` z `.env`, a następnie dodaj serwer: host `db`, port `5432` (port wewnątrz sieci Dockera, nie 5433), baza, użytkownik i hasło z `POSTGRES_*`.

**Skrypty startowe bazy** – pliki `*.sql` z `database/` są wykonywane po kolei (według numeru w nazwie) przy starcie kontenera z pustą bazą.

**Ollama** – usługa jest zakomentowana w `docker-compose.yaml` (patrz „Różnice względem konfiguracji z laboratorium”). Aby ją włączyć, usuń znaki `#` z bloku `ollama` i z wolumenu `ollama_data`, a następnie uruchom `docker compose up -d`. API będzie dostępne pod http://localhost:11434. Docker Desktop na macOS nie udostępnia kontenerom GPU, więc modele działają na CPU; na Linux/Windows z kartą NVIDIA można dodać `gpus: all`.

Przydatne polecenia:

| Polecenie | Zastosowanie |
|---|---|
| `docker compose ps` | Stan usług |
| `docker compose logs -f` | Logi wszystkich kontenerów na żywo |
| `docker compose exec php php -v` | Wersja PHP w kontenerze |
| `docker compose exec php php -m` | Lista modułów PHP |
| `docker compose exec php composer install` | Instaluje PHPUnit do `vendor/` według `composer.lock` – raz przed pierwszym uruchomieniem testów (potrzebny internet) |
| `docker compose exec -e XDEBUG_MODE=off php vendor/bin/phpunit` | Uruchamia testy jednostkowe (sekcja „Testy”) |
| `docker compose exec php composer dump-autoload` | Generuje autoloader Composera ponownie – po zmianie sekcji `autoload` w `composer.json` (przy starcie kontenera `php` dzieje się to samo) |
| `docker compose build --no-cache` | Przebudowa obrazów bez cache |
| `docker compose down` | Zatrzymanie i usunięcie kontenerów oraz sieci (dane bazy zostają w wolumenie `pg-data`; `down -v` usuwa także je) |
| `docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"'` | Konsola `psql` w bazie aplikacji, np. `\d reservations` albo `SELECT * FROM reservations;` |

## Architektura (MVC)

Aplikacja ma jeden punkt wejścia – `public/index.php` (Front Controller). Nginx przekazuje do niego każdy adres, który nie jest istniejącym plikiem (`try_files $uri $uri/ /index.php?$query_string`).

Przepływ żądania:

1. `public/index.php` rejestruje trasy w obiekcie `Routing` i przekazuje mu metodę HTTP oraz adres żądania.
2. `Routing::dispatch()` porównuje adres z listą tras (białą listą). Ścieżka trasy jest zamieniana na wyrażenie regularne, np. `/venues/{id}` → `~^/venues/(?P<id>\d+)$~`, więc `{id}` przyjmuje tylko cyfry.
3. Dla pierwszej pasującej trasy router tworzy obiekt kontrolera i wywołuje jego akcję, przekazując parametry z adresu (`/venues/2` → `VenueController::show(2)`).
4. Kontroler wywołuje odziedziczoną z `AppController` metodę `render()`, która udostępnia dane widokowi jako zmienne (`extract()`), wykonuje szablon z `public/views/` do bufora (`ob_start()` / `ob_get_clean()`) i wstawia wynik jako `$content` do wspólnego dokumentu `public/views/layout.html.php`. Layout zawiera `<head>`, arkusze stylów, przełącznik motywu i skrypty, więc widoki opisują już tylko treść strony.
5. Gdy żadna trasa nie pasuje, `index.php` ustawia status 404 i wyświetla widok `not-found`. Gdy adres pasuje do trasy, ale metoda nie (np. `PUT /login`), albo akcja ma nad sobą adnotację `#[AllowMethods]` bez tej metody, odpowiedź to 405 z nagłówkiem `Allow` (Laboratorium 12) – router sprawdza adnotację, zanim utworzy kontroler.

Klasy nie są ładowane ręcznie przez `require_once`. `index.php` wczytuje tylko `vendor/autoload.php` (a `src/Database.php` – plik ze stałymi `config.php`, który nie jest klasą), a autoloader Composera odnajduje plik klasy przy jej pierwszym użyciu, według reguł PSR-4 z `composer.json`:

| Namespace | Katalog | Przykład |
|---|---|---|
| `App\Controller\` | `src/controllers/` | `App\Controller\VenueController` → `src/controllers/VenueController.php` |
| `App\Form\` | `src/forms/` | `App\Form\LoginForm` → `src/forms/LoginForm.php` |
| `App\Model\` | `src/models/` | `App\Model\Reservation` → `src/models/Reservation.php` |
| `App\Repository\` | `src/repositories/` | `App\Repository\ReservationRepository` → `src/repositories/ReservationRepository.php` |
| `App\Service\` | `src/services/` | `App\Service\MailService` → `src/services/MailService.php`, `App\Service\PhotoStorage`, `ReelStorage`, `Mp4Inspector` (Laboratorium 13) |
| `App\` | `src/` | `App\Routing` → `src/Routing.php`, `App\Database` → `src/Database.php` |

Bardziej szczegółowe reguły (np. `App\Controller\`, `App\Model\`) mają pierwszeństwo – katalogi zapisane małymi literami potrzebują ich, bo sama reguła `App\` szukałaby np. `src/Model/`. Nowa klasa jest odnajdywana bez zmian w `index.php`, jeśli jej namespace i nazwa pliku odpowiadają tym regułom.

| Element | Plik | Odpowiedzialność |
|---|---|---|
| Front Controller | `public/index.php` | Konfiguracja błędów i strefy czasowej, start sesji z bezpiecznym ciasteczkiem (Laboratorium 9), rejestracja tras, uruchomienie routera, obsługa 404 i 500 |
| Router | `src/Routing.php`, `src/AllowMethods.php` | Dopasowanie metody (`get()`, `post()`, a od Laboratorium 11 także `patch()` i `delete()`) i adresu do kontrolera i akcji; atrybut `#[AllowMethods]` nad akcją ogranicza jej metody HTTP, a znany adres z inną metodą dostaje 405 (Laboratorium 12); kontroler z zależnościami tworzy funkcja z `public/index.php` przekazana przez `controllerFactory()` (Laboratorium 13), a pozostałe router tworzy przez `new` |
| Kontroler bazowy | `src/controllers/AppController.php` | Wspólne renderowanie widoków i stron błędów, `isPost()`, `redirect()`, komunikaty statusu; odpowiedzi API z Laboratorium 11: `json()` (kod, nagłówek `Content-Type: application/json` i treść) i `noContent()` (204 bez treści); jedno połączenie z bazą na żądanie (`database()`); sesja z Laboratorium 9: `requireLogin()`, `csrfToken()`, `isCsrfTokenValid()`, `requireCsrfToken()` (strona 403 dla `POST` bez poprawnego tokenu), `postedCsrfToken()`, `denyAccess()` (strona 403 i koniec żądania), `endSession()` (koniec sesji przy wylogowaniu i usunięciu konta), `currentUser()` (konto z `$_SESSION['user_id']` wczytane z bazy albo `null` dla gościa) i `loggedInUser()` (to samo konto dla stron wymagających logowania – gościa przekierowuje na `/login`); każdy widok dostaje `$currentUser` (nagłówek, menu konta, powitanie w panelu) i `$csrfToken`; strona błędu serwera dostaje `null`, bo nie może zależeć od bazy, która mogła zawieść |
| Kontrolery | `src/controllers/*Controller.php` | Wybór widoku i danych dla danej trasy, koordynacja formularza i przekierowania; `UserApiController`, `HostRequestApiController`, `AdminApiController` i `ReservationApiController` nie renderują widoku, tylko odpowiadają JSON-em (endpointy `/api/users`, `/api/host/requests/{id}`, `/api/admin/applications/{id}`, `/api/admin/venues/{id}`, `/api/venues/{id}/reservations` i `/api/reservations/{id}/cancel`) |
| Formularze | `src/forms/*Form.php` | Dane wpisane przez użytkownika i reguły ich walidacji |
| Połączenie z bazą | `config.php`, `src/Database.php` | Dane połączenia (ze zmiennych środowiskowych) i utworzenie obiektu PDO z wyjątkami, wynikami jako tablice asocjacyjne i natywnymi prepared statements |
| Repozytoria | `src/repositories/*Repository.php` | Cały SQL danej tabeli i zamiana wierszy na modele |
| Serwisy | `src/services/*.php` | Laboratorium 13: `MailService` – wysyłka poczty przez SMTP (kontroler nie zna poleceń SMTP), `PhotoStorage` i `ReelStorage` – zapis i usuwanie plików zdjęć i rolek pod losową nazwą, `Mp4Inspector` – długość i wymiary filmu MP4 |
| Modele | `src/models/*.php` | Dane jednego rekordu z typami; nie znają PDO ani SQL |
| Layout | `public/views/layout.html.php` | Wspólny dokument HTML: `<head>`, skrypt motywu, arkusze stylów (opcjonalny arkusz widoku ze zmiennej `$stylesheet`), `form-validation.js` z `defer`, skrypty strony z tablicy `$scripts` przekazanej przez kontroler (w `<head>` z `defer`, Laboratorium 11), przełącznik motywu, `theme.js` |
| Widoki | `public/views/*.html.php` | Semantyczny HTML z danymi od kontrolera |
| Wspólne fragmenty widoków | `public/views/partials/` | Dołączane do widoków przez `require`. Fragmenty HTML (`*.html.php`): nagłówek z nawigacją i menu konta (`header`), lewa kolumna logowania i rejestracji (`auth-hero`), stopka (`footer`), lista błędów formularza (`form-errors`), ukryte pole tokenu CSRF (`csrf-field`), komunikat statusu (`status-message`), pola adresu w „Dodaj lokal” i „Zostań gospodarzem” (`address-fields`) oraz plakietki trybów z ceną (`offer-badges`). Pliki `*.php` zwracają dane albo funkcję: ikony i przykłady celów (`purposes.php` – nazwy celów są w bazie), ikony udogodnień (`amenities.php`), skróty dni tygodnia (`day-names.php`), dni okna jako tekst (`day-range.php`), cena bez zbędnych zer (`price.php`), czas zdarzenia, np. „dziś 9:40” (`relative-time.php`), i inicjały do kółek z osobą (`initials.php`) |
| Autoloader | `composer.json`, `vendor/autoload.php` | Wczytywanie plików klas na podstawie namespace |

Nagłówek i stopka są wspólne dla wielu widoków, więc nie są kopiowane do każdego szablonu. Widok dołącza je instrukcją `<?php require __DIR__ . '/partials/header.html.php'; ?>`. Dołączony plik ma dostęp do tych samych zmiennych co widok, dlatego nagłówek korzysta ze zmiennej `$activeNav` przekazanej z kontrolera (albo pustej wartości domyślnej z `render()`) i oznacza bieżącą pozycję menu atrybutem `aria-current="page"`. Przełącznik motywu nie należy do nagłówka – layout dodaje go na każdej stronie jako pływający przycisk `.theme-toggle`.

## Baza danych

PostgreSQL 17 działa w usłudze `db`, a PHP łączy się z nią przez PDO (`pdo_pgsql`) pod nazwą hosta `db`. Schemat i dane demonstracyjne tworzą numerowane skrypty z `database/`, wykonywane po kolei przy pierwszym starcie z pustą bazą (jak migracje – każda zmiana schematu to kolejny plik):

| Skrypt | Zawartość |
|---|---|
| `01-create-reservations.sql` | Prośby o rezerwację (Laboratorium 7) |
| `02-create-updated-at-trigger.sql` | Funkcja `set_updated_at()` i wyzwalacz na `reservations` |
| `03-create-users.sql` | Konta – kolumny z Laboratorium 9 (z imieniem i nazwiskiem w osobnych kolumnach) oraz role i stan konta |
| `04-create-dictionaries.sql` | Słowniki: typy lokali, cele, udogodnienia (razem z ich wartościami) |
| `05-create-venues.sql` | Lokale, ich cele, udogodnienia, okna dostępności i dni okien |
| `06-create-host-applications.sql` | Firmy (po NIP-ie) i wnioski o rolę gospodarza |
| `07-link-reservations.sql` | Klucze obce rezerwacji do lokali i słownika celów |
| `08-demo-data.sql` | Dane demonstracyjne (10 kont, 5 lokali, okna, 3 firmy i 3 wnioski) |
| `09-add-dictionary-order.sql` | Kolejność pozycji słowników na stronach (`sort_order`) |
| `10-add-reservation-user.sql` | Najemca rezerwacji (`user_id`, klucz obcy do `users`); wcześniejsze rezerwacje dostają konto demo |
| `11-create-login-attempts.sql` | Nieudane próby logowania (e-mail, adres IP, czas) do limitu prób – Security Bingo A4 i E5 (Laboratorium 12) |
| `12-add-reservation-expired.sql` | Status rezerwacji `expired` („Wygasła”) dla próśb zamkniętych przez zadanie CRON (Laboratorium 13) |
| `13-create-venue-photos.sql` | Zdjęcia lokali: ścieżka pliku i pozycja (najniższa to okładka) – Laboratorium 13 |
| `14-add-venue-reel.sql` | Kolumna `venues.reel_path` – ścieżka pliku rolki wideo lokalu (Laboratorium 13) |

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

### Projekt bazy krok po kroku (przepis z wykładu)

1. **Zakres danych.** Baza przechowuje: konta (imię, nazwisko, e-mail, hash hasła, role najemcy, gospodarza i administratora, blokadę, ostatnią aktywność); lokale (nazwę, typ, adres, dzielnicę, położenie na mapie, opis, sposób wejścia, status weryfikacji, gospodarza); dozwolone cele i udogodnienia lokalu z dopiskiem gospodarza; okna dostępności (dni, godziny, tryb, liczbę miejsc albo osób, cenę za godzinę, minimalny czas); rezerwacje (lokal, tryb, cel, dzień, godziny, liczbę miejsc, status); wnioski o rolę gospodarza (telefon, firmę z NIP-em, pierwszy lokal, opis, status, datę decyzji); nieudane próby logowania (e-mail, adres IP, czas – Laboratorium 12).
2. **Grupowanie obiektów.** Każdy obiekt ma własną tabelę: `users`, `venues`, `availability_windows`, `reservations`, `host_applications`, `companies`, `login_attempts` (nieudane logowania, Laboratorium 12), a stałe listy wartości – słowniki `venue_types`, `purposes`, `amenities`. Związki wiele-do-wielu (lokal – cel, lokal – udogodnienie) i dni okna to tabele łączące `venue_purposes`, `venue_amenities`, `window_days`.
3. **Klucz główny.** Każda tabela go ma: obiekty – liczbowe `id` nadawane przez bazę (`GENERATED ALWAYS AS IDENTITY`, w `users` `BIGSERIAL` z Laboratorium 9); słowniki – kod używany w aplikacji (`code`); firmy – NIP, który jednoznacznie je wskazuje; tabele łączące – klucz złożony z obu kolumn, np. `(venue_id, purpose)`, więc ten sam cel nie trafi do lokalu dwa razy. Dopisek udogodnienia (`note`) zależy od całego klucza `(venue_id, amenity)`, a nie od jego części.
4. **Dane atomowe.** Adres to osobne kolumny `street`, `building_number`, `unit_number`, `postal_code`, `city` (plus nieobowiązkowa `district`), imię i nazwisko to `first_name` i `last_name` (w instrukcji Laboratorium 9 jest jedna kolumna `name`), a dni okna, cele i udogodnienia są osobnymi wierszami zamiast listy w jednej kolumnie.
5. **Zależności przechodnie.** Nazwa firmy zależy od NIP-u, a nie od wniosku, więc jest w tabeli `companies`, a wniosek wskazuje firmę kolumną `company_nip`. Imię i nazwisko wnioskodawcy oraz gospodarza lokalu są tylko w `users` (wniosek i lokal przechowują `user_id` / `host_id`). Nazwy typów, celów i udogodnień są w słownikach, a ceny w oknach dostępności, bo gospodarz może mieć kilka okien w jednym trybie z różnymi cenami. Kwoty rezerwacji nie są zapisywane – wynikają z godzin, liczby miejsc i ceny okna.
6. **Relacje między tabelami.** Kolumny wskazujące na inne tabele mają klucze obce z przemyślanym zachowaniem:
   - `ON DELETE CASCADE` – dane, które bez rodzica nie mają sensu: usunięcie konta (strona „Usuń konto”) usuwa jego lokale, wnioski i rezerwacje, a przez lokale – ich cele, udogodnienia, okna, dni okien i prośby o rezerwację innych osób (strona to zapowiada);
   - `ON DELETE RESTRICT` – słowniki i firmy: nie da się usunąć typu, celu, udogodnienia ani firmy, na które wskazuje jakiś wiersz;
   - `ON UPDATE CASCADE` – przy słownikach i firmach: zmiana kodu albo poprawiony NIP przechodzą do wszystkich wierszy, które na nie wskazują. Przy liczbowych `id` `ON UPDATE` zostaje domyślne, bo identyfikatory nadaje baza i się nie zmieniają.

   `reservations` z Laboratorium 7 dostaje klucze obce do `venues` i `purposes` osobnym skryptem `07`, bo powstała przed tymi tabelami, a klucz do najemcy (`user_id`, `ON DELETE CASCADE`) – skryptem `10`, razem z kodem, który zapisuje rezerwację na konto. `login_attempts` (skrypt `11`) nie ma klucza obcego do `users`: liczy także próby na adresy, dla których nie ma konta, a zapisany e-mail jest wpisanym tekstem, nie odwołaniem do konta.

**Ograniczenia.** `CHECK` pilnują wartości, którymi steruje kod (tryby, statusy, dni 1–7, godziny, dodatnie ceny i liczby miejsc, kod pocztowy `00-000`, NIP z 10 cyfr, minimalny czas nie dłuższy niż okno) – np. `INSERT` ze statusem `'expired'` baza odrzuca błędem `reservations_status_check`, a cel spoza słownika – błędem klucza obcego `reservations_purpose_fkey`. `venues_complete_check` pozwala zapisać szkic z samą nazwą, ale lokal wysłany do weryfikacji musi mieć typ, adres, położenie i opis. Unikalny indeks `users_email_unique` (z Laboratorium 9) blokuje dwa konta z tym samym e-mailem niezależnie od wielkości liter, a częściowy indeks `host_applications_one_pending` – drugi oczekujący wniosek tej samej osoby. Indeksy na `status` i kluczach obcych przyspieszają filtry list i złączenia (np. oczekujące prośby, lokale do akceptacji).

**Wyzwalacz.** `set_updated_at()` ustawia `updated_at` przy każdym `UPDATE` tabel `reservations` i `venues`, także wtedy, gdy wiersz zmienia ktoś poza aplikacją (np. w pgAdmin albo `psql`) albo zapytanie zapomni o tej kolumnie. `ReservationRepository::update()` nadal ustawia `updated_at = CURRENT_TIMESTAMP` jak `ProjectRepository` z instrukcji Laboratorium 7 – wyzwalacz daje ten sam wynik, więc te dwa mechanizmy się nie gryzą.

**Dane demonstracyjne.** `08-demo-data.sql` tworzy fikcyjne konta, trzy opublikowane lokale (id 1–3, te same co w dotychczasowych adresach), dwa lokale czekające na akceptację, ich okna dostępności, trzy firmy i trzy wnioski o rolę gospodarza. Wartości słowników są w `04-create-dictionaries.sql`, bo aplikacja potrzebuje ich także bez danych demo. Wszystkie konta demo mają hasło `Demo1234` (w bazie tylko hash z `password_hash()`; logowanie opisuje sekcja „Logowanie i sesja”):

| Konto | Rola |
|---|---|
| `admin@example.com` | Administrator |
| `piotr.nowak@example.com` | Gospodarz: Bar Lampion, Kawiarnia Ziarno, Piwnica Lampion (czeka na akceptację) |
| `tomasz.wrona@example.com` | Gospodarz: Kawiarnia Pod Zegarem |
| `marta.zielinska@example.com` | Najemca |
| `anna.kowalska@example.com` | Najemca z oczekującym wnioskiem o rolę gospodarza |
| `adam.nowicki@example.com` | Konto zablokowane |

**Transakcje.** Pięć operacji zmieniają kilka tabel naraz, więc idą między `beginTransaction()` a `commit()`, a przy błędzie `rollBack()` cofa wszystko:

| Operacja | Metoda | Tabele |
|---|---|---|
| Zapis nowego lokalu | `VenueRepository::save()` | `venues`, `venue_purposes`, `availability_windows`, `window_days` |
| Zapis zmian lokalu | `VenueRepository::updateDetails()` | `venues` (`UPDATE`), `venue_purposes` i `availability_windows` (`DELETE` starych wierszy, `INSERT` nowych; dni okien usuwa `ON DELETE CASCADE`), `window_days` |
| Zapis wniosku o rolę gospodarza | `HostApplicationRepository::save()` | `companies` (`INSERT … ON CONFLICT (nip) DO UPDATE` – firma o tym NIP-ie dostaje nazwę z nowego wniosku), `host_applications` |
| Zatwierdzenie wniosku | `HostApplicationRepository::approve()` | `host_applications` (tylko oczekujący wniosek, `RETURNING user_id`), `users` |
| Odebranie roli gospodarza | `AdminController::saveRevokedHost()` | `users` (rola), `venues` (opublikowane i czekające lokale → „odrzucony”, `VenueRepository::rejectByHost()`), `reservations` (prośby czekające na decyzję → „odrzucona”, `ReservationRepository::rejectPendingForHost()`) |

Odebranie roli gospodarza bez transakcji mogłoby zostawić konto bez roli, którego lokale dalej są w Odkrywaj i przyjmują prośby, na które nikt nie odpowie (były gospodarz nie ma już panelu). Potwierdzone rezerwacje, szkice i lokale odrzucone wcześniej zostają bez zmian. Sprawdzone tak jak zatwierdzenie: wyzwalacz, który na chwilę blokował zmianę rezerwacji, kończył akcję błędem 500, a konto zachowało rolę, lokal został „czeka na weryfikację”, a prośba „oczekuje”; po usunięciu wyzwalacza wszystkie trzy zmiany zapisały się razem.

Zatwierdzenie wniosku o rolę gospodarza zmienia dwie tabele: status wniosku (`host_applications`) i rolę konta (`users.is_host`). `HostApplicationRepository::approve()` wykonuje oba `UPDATE` między `beginTransaction()` a `commit()`; gdy drugi się nie uda, `rollBack()` cofa pierwszy, więc nie powstanie zatwierdzony wniosek bez roli gospodarza (sprawdzone wyzwalaczem, który na chwilę blokował zmianę konta – wniosek został „oczekujący”). Pierwszy `UPDATE` zmienia tylko wniosek, który czeka na decyzję (`WHERE status = 'pending'`), i zwraca konto wnioskodawcy (`RETURNING user_id`); gdy wniosek ma już decyzję, `approve()` cofa transakcję i zwraca `false`, więc rola się nie zmienia, a API odpowiada 404.

Wszystkie strony czytają dane z tabel z diagramu i zapisują do nich formularze. Zapis lokalu sprawdzono tak samo jak zatwierdzenie: wyzwalacz blokujący `window_days` kończy zapis błędem 500, a w bazie nie zostaje lokal bez okien.

**Blokada przy rezerwacji.** Prośba o rezerwację zmienia jedną tabelę, ale też idzie w transakcji – z innego powodu: najpierw trzeba sprawdzić wolne miejsca, a dopiero potem zapisać prośbę. Gdyby dwie osoby wysłały prośbę o te same miejsca w tej samej chwili, obie mogłyby sprawdzić zajętość, zanim którakolwiek się zapisze, i obie by przeszły. Dlatego `ReservationApiController::create()` otwiera transakcję, blokuje wiersz lokalu (`VenueRepository::lockForReservation()`, `SELECT … FOR UPDATE`), dopiero wtedy czyta zajętość (`ReservationRepository::findOccupancy()`), sprawdza formularz i zapisuje prośbę. Druga prośba do tego samego lokalu czeka na blokadzie do `commit()` pierwszej i widzi już zajęte miejsca. Sprawdzone na dwa sposoby: prośba wysłana, gdy `psql` trzymał blokadę lokalu i zajmował ostatnie miejsca, czekała na `COMMIT` i dostała 422; z dwóch próśb o ostatnie miejsca wysłanych równocześnie jedna dostała 201, druga 422.

| Operacja | Metoda | Tabele |
|---|---|---|
| Prośba o rezerwację | `ReservationApiController::create()` | `venues` (blokada wiersza `FOR UPDATE`), `reservations` (odczyt zajętości i `INSERT`) |
| Logowanie | `SecurityController::attemptLogin()` | `login_attempts` (blokada pary e-mail + IP przez `pg_advisory_xact_lock()`, odczyt prób, `INSERT` albo `DELETE`), `users` (odczyt konta) |

**Blokada przy logowaniu (Laboratorium 12).** Limit prób logowania ma ten sam problem co rezerwacja: najpierw trzeba policzyć nieudane próby, a dopiero potem sprawdzić hasło i zapisać porażkę. Bez blokady kilka żądań wysłanych naraz widziało ten sam stan licznika i każde sprawdzało hasło (12 żądań naraz: 4 hasła zamiast 3). Dla e-maila, który nie ma konta, nie ma wiersza do `FOR UPDATE`, więc `attemptLogin()` otwiera transakcję i blokuje samą parę e-mail + IP (`LoginAttemptRepository::lock()`, `SELECT pg_advisory_xact_lock(hashtext(…))`); blokada znika przy `commit()`. Sprawdzone: z 12 żądań ze złym hasłem wysłanych równocześnie 3 dostały 422, a 9 – 429.

Statusy zmieniają akcje aplikacji:

| Akcja | Trasa | Status |
|---|---|---|
| Najemca wysyła prośbę ze strony lokalu | `POST /api/venues/{id}/reservations` (Fetch API) | nowa rezerwacja `pending` |
| Gospodarz akceptuje albo odrzuca prośbę w swoim lokalu | `POST /api/host/requests/{id}` (Fetch API) | `pending` → `accepted` / `rejected` jednym `UPDATE` z warunkiem na status i właściciela lokalu |
| Najemca anuluje rezerwację | `POST /api/reservations/{id}/cancel` (Fetch API) | `pending` / `accepted` → `cancelled` |
| Gospodarz nie odpowiedział w 24 h albo termin już się zaczął | zadanie CRON `bin/expire-requests.php` co 15 minut (Laboratorium 13) | `pending` → `expired` jednym `UPDATE … WHERE status = 'pending'` |

Przepływ od żądania do danych: przeglądarka → `public/index.php` i router → kontroler → repozytorium → PDO → PostgreSQL → wiersz tablicy (`FETCH_ASSOC`) → model → kontroler i widok, który korzysta z getterów modelu. Repozytoria i modele:

| Repozytorium | Model | Zapytania |
|---|---|---|
| `VenueRepository` | `Venue`, `AvailabilityWindow` | lokale z gospodarzem (`JOIN users`) i kodami celów (`string_agg`), okna z dniami, udogodnienia z dopiskiem; filtry Odkrywaj (`EXISTS`, `ILIKE`); lokale gospodarza i lokale w danym statusie; decyzja administratora tylko o lokalu czekającym na akceptację (`decidePending()`); blokada wiersza lokalu na czas zapisu prośby (`FOR UPDATE`); odrzucenie lokali gospodarza, któremu odebrano rolę; zamiana rolki lokalu (`replaceReel()` zwraca ścieżkę poprzedniej, żeby kontroler skasował jej plik po zapisie) i lokale z rolką na początku Odkrywaj (Laboratorium 13) |
| `VenuePhotoRepository` | `VenuePhoto` | zdjęcia lokalu od okładki; usunięcie wybranych zdjęć tego lokalu i dopisanie nowych ścieżek na koniec w jednej transakcji (Laboratorium 13) |
| `ReservationRepository` | `Reservation`, `Occupancy` | CRUD z Laboratorium 7 z nazwą lokalu i najemcy (`JOIN venues`, `JOIN users`); rezerwacje konta; oczekujące prośby w lokalach gospodarza i decyzja o jednej z nich (`decidePendingForHost()` – jeden `UPDATE`); zajętość lokalu w najbliższych 7 dniach – `generate_series` rozpisuje rezerwację na godziny, a `SUM` i `bool_or` z `GROUP BY` dają zajęte miejsca i wynajem na wyłączność w każdej godzinie; odrzucenie próśb czekających na decyzję gospodarza, któremu odebrano rolę (`IN` z podzapytaniem o jego lokale) |
| `UserRepository` | `User` | jedna instancja na żądanie (`getInstance()`, singleton z Laboratorium 12); konto po e-mailu (bez wielkości liter), lista kont dla `GET /api/users` z frazą i grupą (`findAllForAdmin()`), blokada (`setBlocked()`), usunięcie konta, odebranie roli gospodarza (`update()`) |
| `HostApplicationRepository` | `HostApplication` | oczekujące wnioski z kontem i firmą (`JOIN users`, `JOIN companies`), decyzje tylko o oczekujących wnioskach (`WHERE status = 'pending'`, zatwierdzenie w transakcji) |
| `DictionaryRepository` | – | słowniki jako tablice kod => nazwa w kolejności `sort_order` (`FETCH_KEY_PAIR`) |
| `LoginAttemptRepository` | – | blokada pary e-mail + IP do końca transakcji (`lock()`, `pg_advisory_xact_lock`), nieudane logowanie (`recordFailure()`), blokada formularza (`isLocked()` – co najmniej 3 próby dla pary e-mail + IP w ostatnich 15 minutach, ostatnia mniej niż 5 minut temu), wyczyszczenie prób po udanym logowaniu (`clear()`) |

Kontroler tworzy repozytoria w konstruktorze ze wspólnym połączeniem z `AppController::database()` (jedno `new Database()` na żądanie); `UserRepository` jest singletonem (Laboratorium 12) – kontrolery i `currentUser()` biorą go przez `UserRepository::getInstance()`, więc w jednym żądaniu jest jeden obiekt; repozytorium wykonuje SQL wyłącznie przez `prepare()` i `execute()` z parametrami (`query()` tylko dla stałego zapytania bez danych z zewnątrz), więc dane użytkownika nie stają się częścią składni zapytania. Błąd połączenia kończy się stroną 500, a szczegóły trafiają do logu.

### Eksport bazy do pliku .sql

Kryterium 12 (materiały Laboratorium 14 opisują tylko wdrożenie, więc eksport to własne rozwiązanie): `database/export/pogodzinach.sql` to zrzut całej bazy (`pg_dump`) po wykonaniu skryptów 01–14 na pustej bazie: schemat (tabele, klucze, ograniczenia, indeksy, funkcja i wyzwalacze `set_updated_at`) oraz dane demonstracyjne. W pliku nie ma prawdziwych danych osobowych ani sekretów. Konta demo są fikcyjne (adresy `@example.com`), a hasło `Demo1234` jest zapisane tylko jako hash. Tabele `reservations`, `login_attempts` i `venue_photos` są puste. Plik leży w podkatalogu, więc kontener `db` nie wykonuje go przy starcie (bierze tylko pliki z samego `database/`).

Import do pustej bazy (stos z `docker compose up` działa; `import_check` to przykładowa nazwa nowej bazy):

```bash
docker compose exec db sh -c 'createdb -U "$POSTGRES_USER" import_check'
```

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d import_check' < database/export/pogodzinach.sql
```

Plik trzeba wczytać przez `psql`. Pierwszy i ostatni wiersz to polecenia `\restrict` / `\unrestrict`, które `pg_dump` od PostgreSQL 17.6 dopisuje dla bezpieczeństwa – zna je tylko `psql`, więc okno zapytań w pgAdminie ich nie przyjmie.

Odtworzenie eksportu po zmianie schematu (nowy skrypt w `database/`). Polecenie zrzuca bazę, z której korzysta aplikacja, więc najpierw trzeba ją odtworzyć ze skryptów (`docker compose down -v`, a potem `docker compose up -d` – usuwa wszystkie dane bazy). Inaczej do pliku trafią rezerwacje i konta założone podczas testów:

```bash
docker compose exec -T db sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" --no-owner --no-privileges' > database/export/pogodzinach.sql
```

`--no-owner` i `--no-privileges` pomijają właściciela i uprawnienia, więc plik da się wczytać jako dowolny użytkownik bazy.

## Routing

| Metoda | Adres | Kontroler i akcja | Widok |
|---|---|---|---|
| GET | `/` | `DefaultController::index` | przekierowanie do `/venues` |
| GET | `/terms` | `DefaultController::terms` | `in-progress` (Regulamin – w przygotowaniu) |
| GET | `/contact` | `DefaultController::contact` | `in-progress` (Kontakt – w przygotowaniu) |
| GET, POST | `/account/password` | `AccountController::password` | `account-password` (Zmień hasło) |
| GET, POST | `/account/delete` | `AccountController::delete` | `account-delete` (Usuń konto) |
| GET, POST | `/login` | `SecurityController::login` | `login` albo przekierowanie do `/venues` |
| GET, POST | `/register` | `SecurityController::register` | `register` |
| POST | `/logout` | `SecurityController::logout` | przekierowanie do `/login` albo 403 (brak tokenu CSRF) |
| POST | `/language` | `LanguageController::change` | ciasteczko `lang` i przekierowanie na tę samą stronę; 422 (nieznany język) albo 403 (brak tokenu CSRF) |
| GET | `/venues` | `VenueController::index` | `venues` (Odkrywaj) |
| GET | `/venues/{id}` (`id` – tylko cyfry) | `VenueController::show` | `venue` (Lokal i rezerwacja) |
| GET | `/venues/{id}/reel` | `ReelController::stream` | plik MP4 rolki (200, a z nagłówkiem `Range` – 206 albo 416) albo `error` (404) – Laboratorium 13 |
| GET | `/reservations` | `ReservationController::index` | `reservations` (Moje rezerwacje) |
| GET | `/admin` | `AdminController::dashboard` | `admin` (Panel administratora) albo `error` (403) |
| GET | `/admin/users` | `AdminController::users` | `admin-users` (Użytkownicy) albo `error` (403) |
| POST | `/admin/users/{id}/revoke-host` | `AdminController::revokeHost` | przekierowanie do `/admin/users` albo `error` (403, 404, 409) |
| GET | `/host` | `HostController::dashboard` | `host-dashboard` (Panel gospodarza) |
| GET, POST | `/host/apply` | `HostController::apply` | `host-application` (Zostań gospodarzem) |
| GET, POST | `/host/venues/new` | `HostController::addVenue` | `add-venue` (Dodaj lokal) |
| GET, POST | `/host/venues/{id}/edit` | `HostController::editVenue` | `add-venue` (Edytuj lokal) albo `error` (404) |
| GET | `/api/users` | `UserApiController::index` | JSON: lista kont bez administratorów (200) albo `{"error": …}` (400, 403) |
| PATCH | `/api/users/{id}/block` | `UserApiController::block` | JSON z nowym stanem blokady (200) albo błąd (400, 403, 404, 422) |
| DELETE | `/api/users/{id}` | `UserApiController::delete` | 204 bez treści albo JSON z błędem (403, 404, 422) |
| POST | `/api/host/requests/{id}` | `HostRequestApiController::decide` | JSON z nowym statusem prośby (200) albo błąd (400, 403, 404, 422) |
| POST | `/api/admin/applications/{id}` | `AdminApiController::decideApplication` | JSON z nowym statusem wniosku (200) albo błąd (400, 403, 404, 422) |
| POST | `/api/admin/venues/{id}` | `AdminApiController::decideVenue` | JSON z nowym statusem lokalu (200) albo błąd (400, 403, 404, 422) |
| POST | `/api/venues/{id}/reservations` | `ReservationApiController::create` | JSON z nową prośbą (201) albo błąd (400, 403, 404, 422 z błędami pól w `errors`) |
| POST | `/api/reservations/{id}/cancel` | `ReservationApiController::cancel` | JSON z nowym statusem rezerwacji (200) albo błąd (403, 404, 409) |
| – | znany adres z inną metodą, np. `PUT /login`, `GET /logout` | `DefaultController::methodNotAllowed` (status 405, nagłówek `Allow`) | `error` |
| – | każdy inny adres | `DefaultController::notFound` (status 404) | `not-found` |

Parametry zapytania (query parameters):

| Adres | Parametry | Znaczenie |
|---|---|---|
| `/venues` | `q`, `purpose`, `mode` | Wyszukiwanie i filtry, np. `/venues?q=Kazimierz&purpose=meetings`; niepoprawne wartości dają status 400 i listę błędów |
| `/api/users` | `q`, `group` | Wyszukiwanie użytkowników po imieniu, nazwisku lub e-mailu i grupa (`all`, `hosts`, `blocked`), np. `/api/users?q=nowak&group=hosts`; nieznana grupa albo fraza dłuższa niż 100 znaków daje status 400 z błędem w JSON |
| `/host`, `/host/apply`, `/admin/users`, `/account/password`, `/login` | `status` | Komunikat po przekierowaniu, wybierany z listy dozwolonych; nieznana wartość jest ignorowana |

Sprawdzenie z terminala (`-k` przyjmuje samopodpisany certyfikat z Laboratorium 12):

```bash
curl -ik https://localhost:8443/venues/2
```

```bash
curl -ik https://localhost:8443/venues/abc
```

```bash
curl -ik "https://localhost:8443/venues?purpose=zzz"
```

```bash
curl -ik -X PUT https://localhost:8443/login
```

Drugi adres zwraca 404, bo `{id}` przyjmuje tylko cyfry. Pierwszy wyświetla widok lokalu, a panel rezerwacji wysyła prośbę przez Fetch API na `/api/venues/2/reservations`. Trzeci zwraca 400, bo cel spoza listy jest błędem. Lokal o id, którego nie ma w bazie (np. `/venues/99`), albo lokal jeszcze nieopublikowany (np. `/venues/4` z danych demo – czeka na akceptację) też zwraca 404. Czwarte zwraca 405 z nagłówkiem `Allow: GET, POST`, bo logowanie nie przyjmuje `PUT`.

Endpointy `/api/users` (Laboratorium 11) zwracają JSON zamiast widoku – korzysta z nich strona `/admin/users` przez `users.js`. Są tylko dla administratora (gość i inne konto dostają 403 w JSON, a nie przekierowanie), a `PATCH` i `DELETE` wymagają tokenu CSRF w nagłówku `X-CSRF-Token`. Lista ma pola z instrukcji (`id`, `name`, `email`, `role`, `isBlocked`) i dwa dodatkowe: `hasPendingApplication` (konto ma wniosek o rolę gospodarza czekający na decyzję) i `lastSeenAt` (czas ostatniego logowania w formacie ISO 8601 albo `null`); niepoprawne `q` albo `group` dają 400. Ciało `PATCH` to `{"isBlocked": true}` albo `false`; własnego konta nie da się zablokować ani usunąć (422), a konto administratora i nieistniejące dają 404. Sprawdzenie z terminala (identyfikator sesji z ciasteczka `PHPSESSID` zalogowanego administratora, token z ukrytego pola `csrfToken` dowolnej strony – obu nie zapisuj w repozytorium):

```bash
curl -ik -H 'Accept: application/json' -b 'PHPSESSID=IDENTYFIKATOR_SESJI' https://localhost:8443/api/users
```

```bash
curl -ik -X PATCH -H 'Content-Type: application/json' -H 'X-CSRF-Token: TOKEN_Z_WIDOKU' -b 'PHPSESSID=IDENTYFIKATOR_SESJI' -d '{"isBlocked": true}' https://localhost:8443/api/users/9/block
```

`POST /api/host/requests/{id}` (też Laboratorium 11) przyjmuje decyzję gospodarza o prośbie o rezerwację – korzysta z niego Panel gospodarza przez `decisions.js`. Ciało to `{"decision": "accept"}` albo `"reject"`, a token CSRF idzie w nagłówku `X-CSRF-Token`. Odpowiedź 200 ma `id` i nowy status (`accepted` albo `rejected`). Gość, najemca i administrator dostają 403 w JSON, ciało, które nie jest JSON-em – 400, inna decyzja – 422, a prośba nieistniejąca, z cudzego lokalu albo już z decyzją – 404. Sprawdzenie z terminala (sesja i token zalogowanego gospodarza, np. `piotr.nowak@example.com`; id oczekującej prośby z jego panelu):

```bash
curl -ik -X POST -H 'Content-Type: application/json' -H 'X-CSRF-Token: TOKEN_Z_WIDOKU' -b 'PHPSESSID=IDENTYFIKATOR_SESJI' -d '{"decision": "accept"}' https://localhost:8443/api/host/requests/1
```

`POST /api/admin/applications/{id}` i `POST /api/admin/venues/{id}` przyjmują decyzję administratora – korzysta z nich Panel administratora przez ten sam `decisions.js`. Ciało to `{"decision": "approve"}` albo `"reject"` dla wniosku i `{"decision": "publish"}` albo `"reject"` dla lokalu, token idzie w nagłówku `X-CSRF-Token`, a odpowiedź 200 ma `id` i nowy status (`approved` / `rejected` albo `published` / `rejected`). Gość, najemca i gospodarz dostają 403 w JSON, ciało, które nie jest JSON-em – 400, inna decyzja – 422, a wniosek lub lokal nieistniejący albo z decyzją – 404. Sprawdzenie z terminala (sesja i token administratora `admin@example.com`; id wniosku z jego panelu):

```bash
curl -ik -X POST -H 'Content-Type: application/json' -H 'X-CSRF-Token: TOKEN_Z_WIDOKU' -b 'PHPSESSID=IDENTYFIKATOR_SESJI' -d '{"decision": "approve"}' https://localhost:8443/api/admin/applications/1
```

`POST /api/venues/{id}/reservations` i `POST /api/reservations/{id}/cancel` obsługują najemcę – korzystają z nich panel rezerwacji na stronie lokalu (`reservation.js`) i Moje rezerwacje (`reservations.js`). Ciało prośby to pola formularza rezerwacji, np. `{"mode": "seats", "purpose": "work", "date": "2026-12-18", "hours": ["18", "19"], "seats": "2"}` (liczby zamiast tekstu też są przyjmowane), a token idzie w nagłówku `X-CSRF-Token`. Poprawna prośba daje 201 z `id` i statusem `pending`, błędne pola – 422 z `error` i obiektem `errors` (komunikat pod nazwą pola, np. `"hours"`), ciało, które nie jest JSON-em – 400, a lokal nieistniejący albo nieopublikowany – 404. Anulowanie nie ma ciała; odpowiedź 200 ma `id` i status `cancelled`, rezerwacja nieistniejąca albo cudza daje 404, a odrzucona lub już anulowana – 409. Gość dostaje w obu 403 w JSON. Sprawdzenie z terminala (sesja i token zalogowanego najemcy, np. `marta.zielinska@example.com`; w `date` dzień od wtorku do piątku z najbliższego tygodnia – wtedy lokal 2 ma miejsca od 18:00; w adresie anulowania `id` z odpowiedzi 201):

```bash
curl -ik -X POST -H 'Content-Type: application/json' -H 'X-CSRF-Token: TOKEN_Z_WIDOKU' -b 'PHPSESSID=IDENTYFIKATOR_SESJI' -d '{"mode": "seats", "purpose": "work", "date": "RRRR-MM-DD", "hours": ["18", "19"], "seats": "2"}' https://localhost:8443/api/venues/2/reservations
```

```bash
curl -ik -X POST -H 'X-CSRF-Token: TOKEN_Z_WIDOKU' -b 'PHPSESSID=IDENTYFIKATOR_SESJI' https://localhost:8443/api/reservations/ID_Z_ODPOWIEDZI/cancel
```

## Formularze i obsługa błędów

Przepływ formularza (wzorzec Post/Redirect/Get):

1. Router kieruje `POST` do akcji kontrolera, a ta tworzy obiekt formularza z danych `$_POST`.
2. `isValid()` uruchamia reguły z klasy formularza.
3. Dane poprawne: `redirect()` odsyła status 303 na inny adres, więc odświeżenie strony nie wyśle formularza drugi raz. Komunikat pokazuje parametr `status`.
4. Dane błędne: status 422 i ten sam widok z listą błędów, czerwonymi ramkami pól (`aria-invalid`) i zachowanymi wartościami. Hasło nigdy nie wraca do formularza – kontroler czyści hasła w obiekcie formularza (`forgetPasswords()`) przed `render()`, więc widok ich w ogóle nie dostaje (Laboratorium 12).

Wyjątek to panel rezerwacji: wysyła prośbę przez Fetch API (Laboratorium 11), więc zamiast przekierowania 303 i widoku z błędami dostaje JSON – 201 albo 422 z błędami pól, które `reservation.js` pokazuje na tej samej liście `.form-errors` i tymi samymi czerwonymi ramkami.

**Walidacja w przeglądarce (Laboratorium 10).** Formularz z atrybutem `data-validate` sprawdza `public/js/form-validation.js`, zanim trafi do serwera – logowanie, rejestracja, „Zmień hasło”, „Usuń konto”, „Zostań gospodarzem”, „Dodaj lokal”, edycja lokalu i panel rezerwacji:

- reguły pochodzą z atrybutów pól, które i tak opisują formularz (`required`, `minlength`, `maxlength`, `type="email"`, `pattern`, `min`, `max`, `step`), odczytywanych przez Constraint Validation API (`field.validity`); komunikat dla `pattern` i `step` jest w atrybucie `title` pola (np. „Podaj kod pocztowy w formacie 00-000.”); reguły bez odpowiednika w HTML mają własne atrybuty: `data-match` (powtórzenie hasła musi być takie samo jak pole o tym `id`), `data-differs` (nowe hasło musi być inne niż aktualne), `data-max-bytes` (nowe hasło najwyżej 72 bajty UTF-8 liczone przez `TextEncoder`, jak `strlen()` na serwerze – Laboratorium 12) i `data-required-group` (z pól wyboru o tej samej nazwie trzeba zaznaczyć co najmniej jedno – „Dozwolone cele”, dzień rezerwacji – albo co najmniej `data-min-checked` – godziny rezerwacji, tyle, ile wymaga okno gospodarza; dla pól plików `data-max-files` i `data-max-file-bytes` – liczba i rozmiar wybranych zdjęć lokalu, Laboratorium 13; liczą się tylko pola, które formularz wyśle, więc ukryty tryb rezerwacji jest pomijany); `data-field-label` zastępuje etykietę, gdy ta zawiera coś więcej niż nazwę pola (licznik miejsc w panelu rezerwacji);
- wiersz z `data-item-label` dodaje do komunikatów swój numer liczony przy każdym sprawdzeniu, np. „Okno 2: Uzupełnij pole „Od”.” – okna można dodawać i usuwać, a `add-venue.js` po każdej zmianie wysyła zdarzenie `change`, więc lista błędów od razu się przelicza;
- przeglądarka nigdy nie jest surowsza od serwera: wzorce telefonu (`\+?[\d \-]{9,19}`), NIP-u (10 cyfr z dowolnymi myślnikami i spacjami) i kodu pocztowego są takie jak w `HostApplicationForm` i `AddressForm`, cena ma `max="99999"` jak `AvailabilityWindowForm`; reguły zależne od kilku pól – koniec okna po jego początku, nakładające się okna, minimum godzin krótsze niż okno, instrukcja wejścia przy przekazaniu klucza i liczba cyfr telefonu – sprawdza tylko serwer;
- zdarzenie `submit`: przy błędach skrypt zatrzymuje wysłanie (`preventDefault()`), pokazuje listę `.form-errors` w tym samym miejscu i stylu co lista z serwera, oznacza pola `aria-invalid` i przenosi kursor do pierwszego błędnego pola;
- zdarzenia `input` i `change`: po pierwszej próbie wysłania lista zmienia się razem z wpisywanym tekstem i zaznaczeniami – poprawione pole traci czerwoną ramkę, a jego komunikat znika; sprawdzenie jest odłożone przez `setTimeout()`, aż swoje zrobią inne skrypty strony (np. `reservation.js` zaznacza cały zakres godzin między dwiema klikniętymi);
- komunikat z serwera, którego przeglądarka nie zna (np. złe hasło, blokada po nieudanych próbach logowania, „Formularz wygasł…”), zostaje widoczny do następnej próby wysłania; w panelu rezerwacji błędy z odpowiedzi 422 znikają przy pierwszej zmianie, bo formularz był już raz wysłany i lista przelicza się na bieżąco;
- „Zapisz szkic” (`formnovalidate`) omija walidację tak samo jak bez JavaScriptu;
- formularze wyszukiwania (nagłówek, panel użytkowników) nie mają miejsca na listę błędów, więc ich jedyna reguła – fraza do 100 znaków jak w `VenueFilterForm` i `UserFilterForm` – to `maxlength="100"`, które nie pozwala wpisać dłuższej frazy; cel i tryb w Odkrywaj to linki, a nie pola;
- skrypt wyłącza dymki przeglądarki dopiero przy starcie (`form.noValidate = true`), więc bez JavaScriptu działa zwykła walidacja HTML, a serwer zawsze sprawdza wszystko sam – walidację w przeglądarce da się ominąć.

| Klasa | Formularz | Najważniejsze reguły |
|---|---|---|
| `Form` | Klasa abstrakcyjna | Wspólne reguły: poprawny e-mail (do 100 znaków, przy logowaniu do 255), tekst bez znaków sterujących i błędnego UTF-8, hasło do sprawdzenia (niepuste, do 255 bajtów – logowanie, aktualne hasło), nowe hasło (od 8 znaków do 72 bajtów, bez bajtu NUL, zgodne powtórzenie – rejestracja i zmiana hasła; limity w bajtach liczy `strlen()` jak w Laboratorium 12), wybór z listy, długość tekstu, dodatnia liczba, zakres pełnych godzin, poprawna data; odporność na tablice zamiast tekstu (`email[]=x`) |
| `LoginForm` | Logowanie | Poprawny e-mail do 255 znaków (długość kolumny, żeby nie odciąć kont założonych przed limitem 100), niepuste hasło do 255 bajtów |
| `RegisterForm` | Rejestracja | Niepuste imię i nazwisko (każde najwyżej 60 znaków), poprawny e-mail do 100 znaków, hasło od 8 znaków do 72 bajtów, zgodne powtórzenie hasła, zaakceptowany regulamin; zajęty e-mail sprawdza kontroler w bazie i kończy rejestrację tym samym przekierowaniem co nowe konto |
| `ReservationForm` | Prośba o rezerwację | Tryb, w którym gospodarz ma okno, cel dozwolony w lokalu, dzień z najbliższych 7 dni i z dni okna, co najmniej tyle godzin, ile wymaga okno (domyślnie 2), idących jedna po drugiej, niezajętych przez inne prośby, a dziś – takich, które jeszcze się nie zaczęły (`firstBookableHour()`: o 14:20 pierwsza wolna to 15:00, strefa `Europe/Warsaw` z `public/index.php`); w trybie „Miejsca do pracy” co najmniej 1 miejsce i nie więcej, niż jest wolnych w każdej wybranej godzinie (`Occupancy`) |
| `HostApplicationForm` | Zostań gospodarzem | Nazwa firmy, nazwa lokalu, opis (niepuste, z limitem długości), telefon z co najmniej 9 cyframi i najwyżej 20 znakami, NIP z 10 cyfr (myślniki i spacje są usuwane przed zapisem), typ lokalu ze słownika, adres (`AddressForm`), zaakceptowany regulamin; imię i nazwisko pochodzą z konta |
| `VenueForm` | Dodaj lokal, edycja lokalu | `fromVenue()` wypełnia formularz edycji zapisanym lokalem. Szkic wymaga tylko nazwy, ale to, co wpisano, musi być poprawne (np. adres wpisany częściowo trzeba uzupełnić, puste wiersze okien są pomijane). Wysłanie do weryfikacji: typ ze słownika, adres, współrzędne pinezki (liczby w zakresie szerokości i długości geograficznej), opis, co najmniej jeden cel ze słownika, poprawne okna, instrukcja wejścia przy przekazaniu klucza |
| `AddressForm` | Adres (część `VenueForm` i `HostApplicationForm`) | Ulica, numer budynku i miasto niepuste, numer lokalu nieobowiązkowy, kod pocztowy `00-000`, długości jak kolumny w bazie; błędy trafiają do formularza nadrzędnego pod tymi samymi nazwami pól |
| `AvailabilityWindowForm` | Okno dostępności | Dni, godziny, tryb, liczba miejsc 1–1000, cena większa od zera (także z przecinkiem, np. 15,50), minimum godzin nie dłuższe niż okno; `overlaps()` wykrywa okna o wspólnym dniu i przecinających się godzinach; `weekdays()` zamienia wybór dni (pon–pt, pon–sob, pon–nd, pon–czw, wt–pt, sob–nd albo jeden dzień) na wiersze `window_days`, a `inputFrom()` robi odwrotnie przy edycji |
| `VenueFilterForm` | Filtry w Odkrywaj (GET) | Fraza do 100 znaków, cel i tryb z listy (domyślnie praca i miejsce do pracy) |
| `UserFilterForm` | Filtry listy użytkowników (`GET /api/users`) | Fraza do 100 znaków, grupa z listy (domyślnie wszyscy) |
| `ChangePasswordForm` | Zmień hasło | Niepuste aktualne hasło do 255 bajtów, nowe hasło od 8 znaków do 72 bajtów i inne niż aktualne, zgodne powtórzenie; zgodność aktualnego hasła z bazą sprawdza kontroler (`rejectCurrentPassword()` dodaje błąd przy polu) |
| `DeleteAccountForm` | Usuń konto | Niepuste hasło do 255 bajtów, zaznaczone potwierdzenie; zgodność hasła z bazą sprawdza kontroler (`rejectPassword()`) |

| Status | Kiedy |
|---|---|
| 303 | Poprawny formularz – przekierowanie (`redirect()`); gość na stronie wymagającej logowania – przekierowanie na `/login` |
| 400 | Niepoprawne filtry w adresie strony albo w zapytaniu `GET /api/users`, ciało `PATCH /api/users/{id}/block`, `POST /api/host/requests/{id}`, decyzji administratora (`POST /api/admin/…`) albo prośby o rezerwację (`POST /api/venues/{id}/reservations`), które nie jest JSON-em (wszystkie poza filtrami w adresie strony – błąd w JSON) |
| 403 | Formularz `POST` wysłany bez poprawnego tokenu CSRF, logowanie i rejestracja przez HTTP z pominięciem przekierowania Nginx (strona „Wymagane HTTPS”), logowanie na zablokowane konto, panel administratora, panel użytkowników i odebranie roli gospodarza wysłane z konta bez roli administratora, `/api/users` i decyzje administratora (`POST /api/admin/applications/{id}`, `POST /api/admin/venues/{id}`) wysłane przez gościa albo konto bez tej roli, `POST /api/host/requests/{id}` wysłane przez gościa albo konto bez roli gospodarza, prośba o rezerwację i anulowanie rezerwacji (`POST /api/venues/{id}/reservations`, `POST /api/reservations/{id}/cancel`) wysłane przez gościa, żądania API (`PATCH`, `DELETE`, `POST`) bez tokenu w nagłówku `X-CSRF-Token` (błąd w JSON), strona „Usuń konto” otwarta przez administratora |
| 404 | Nieznany adres, identyfikator niebędący liczbą, nieistniejący albo nieopublikowany lokal, nieistniejąca lub cudza rezerwacja, prośba z cudzego lokalu albo już z decyzją, wniosek nieistniejący albo już z decyzją, lokal, który nie czeka na akceptację, nieistniejący użytkownik albo administrator |
| 405 | Znany adres wywołany inną metodą, np. `PUT /login` albo `GET /logout` (strona błędu z nagłówkiem `Allow`, Laboratorium 12) |
| 409 | Anulowanie rezerwacji odrzuconej albo już anulowanej (błąd w JSON); ponowny wniosek o rolę gospodarza, gdy poprzedni czeka na decyzję; odebranie roli gospodarza kontu, które jej nie ma |
| 422 | Błędne dane w formularzu `POST`, w tym zły e-mail lub hasło przy logowaniu i złe aktualne hasło przy zmianie hasła lub usuwaniu konta; w `/api/users` – `isBlocked` inne niż `true` albo `false` oraz próba zablokowania albo usunięcia własnego konta; w `POST /api/host/requests/{id}` – `decision` inne niż `accept` albo `reject`, a w decyzjach administratora – inne niż `approve` (wniosek) lub `publish` (lokal) albo `reject`; w `POST /api/venues/{id}/reservations` – błędne pola prośby (np. zajęte godziny, za dużo miejsc, dzień spoza najbliższego tygodnia) z komunikatami w `errors` albo ciało JSON, które nie jest obiektem (błąd w JSON) |
| 429 | Logowanie po 3 nieudanych próbach dla tego samego e-maila i adresu IP – przez 5 minut, także z poprawnym hasłem (Laboratorium 12) |
| 500 | Nieoczekiwany błąd, np. brak połączenia z bazą – strona bez szczegółów technicznych; żądanie do `/api/…` dostaje zamiast strony JSON `{"error": "Błąd serwera. Spróbuj ponownie za chwilę."}` |

Błędy wykonania: `public/index.php` wyłącza `display_errors` (od Laboratorium 12 to samo robi dla całego PHP `docker/php/conf.d/error_reporting.ini`) i zamienia ostrzeżenia PHP na wyjątki, a blok `try/catch` wokół routera zapisuje wyjątek w logu (`docker compose logs php`), czyści bufor z niedokończonym widokiem i pokazuje stronę 500 (adresy `/api/…` dostają błąd 500 w JSON).

Strony 404 i błędów (`not-found`, `error`) mają wspólny nagłówek z nawigacją i stopkę, więc z każdej z nich można przejść do innej części aplikacji. Kontroler nie musi przekazywać im `$activeNav` – `render()` podaje pustą wartość, gdy jej brakuje, i żadna zakładka nie jest wtedy oznaczona jako bieżąca.

Dane wyświetlane z powrotem w HTML przechodzą przez `htmlspecialchars()`, więc wpisany kod (np. `<script>`) jest pokazywany jako tekst.

## Logowanie i sesja

Przepływ logowania (Laboratorium 9):

```text
przeglądarka → POST https://…/login → public/index.php (start sesji) → Routing (#[AllowMethods]) → SecurityController::login()
  → HTTPS? → LoginForm (walidacja) → LoginAttemptRepository::isLocked()
  → UserRepository::findByEmail() i findPasswordHash() → password_verify()
  → session_regenerate_id(true) + $_SESSION → przekierowanie 303 do /venues
```

- **Sesja** startuje w jednym miejscu – w `public/index.php`, przed routingiem. Ciasteczko `PHPSESSID` jest sesyjne (`lifetime` 0, znika po zamknięciu przeglądarki), ma `HttpOnly`, `SameSite=Lax` i zawsze `Secure` (Laboratorium 12 – aplikacja działa tylko przez HTTPS). Zawiera tylko identyfikator; dane są na serwerze w `$_SESSION`: `user_id`, `user_email`, `user_name`, `logged_in_at` i `csrf_token`.
- **Uwierzytelnianie** (kim jesteś?): rejestracja zapisuje w bazie tylko wynik `password_hash($password, PASSWORD_DEFAULT)` (kolumna `password_hash`, 255 znaków, żeby zmieścił się także hash po zmianie domyślnego algorytmu), a logowanie sprawdza hasło przez `password_verify()`. Nieznany e-mail i złe hasło dają ten sam komunikat, a dla nieznanego e-maila `password_verify()` działa na stałym hashu, więc ani komunikat, ani czas odpowiedzi nie zdradzają, czy konto istnieje. Po 3 nieudanych próbach dla tego samego e-maila i adresu IP formularz przez 5 minut odpowiada 429 („Zbyt wiele nieudanych prób logowania…”), także przy poprawnym haśle i także przy wielu żądaniach wysłanych naraz (opis „Blokada przy logowaniu”); każda nieudana próba trafia do logu (`Failed login for … from IP …`), a próba w czasie blokady jako `Locked login for … from IP …`, zawsze bez hasła (Laboratorium 12). Po zalogowaniu identyfikator sesji jest wymieniany (`session_regenerate_id(true)`), co chroni przed przejęciem sesji ustawionej wcześniej (session fixation).
- **Autoryzacja** (co wolno?): każda chroniona akcja sprawdza sesję i rolę z bazy na serwerze, także przy `POST` – samo ukrycie linku nie wystarcza. Zablokowane konto nie zaloguje się, a jeśli było zalogowane, `currentUser()` przy następnym żądaniu czyści jego sesję.
- **CSRF**: `csrfToken()` tworzy jeden losowy token na sesję (`random_bytes(32)`), widoki dostają go jako `$csrfToken`, a `partials/csrf-field.html.php` wstawia go jako ukryte pole. Token ma każdy formularz `POST`, a serwer porównuje go z tokenem sesji przez `hash_equals()`. Bez poprawnego tokenu logowanie i rejestracja pokazują formularz z komunikatem „Formularz wygasł…”, wylogowanie kończy się tekstem z instrukcji, a pozostałe akcje – stroną 403 z tym samym komunikatem (`requireCsrfToken()` na początku każdej akcji formularza przyjmującej `POST`, po sprawdzeniu logowania i roli, więc gość nadal trafia na logowanie). We wszystkich tych przypadkach status to 403. Token przysłany jako tablica (`csrfToken[]=x`) jest traktowany jak pusty. Żądania `fetch()` z Laboratorium 11 (`PATCH` i `DELETE` w `/api/users`, `POST /api/host/requests/{id}`, `POST /api/admin/applications/{id}`, `POST /api/admin/venues/{id}`, `POST /api/venues/{id}/reservations`, `POST /api/reservations/{id}/cancel`) wysyłają ten sam token w nagłówku `X-CSRF-Token` z atrybutu `data-csrf-token` widoku; bez niego endpoint odpowiada 403 w JSON.
- **Unikalny e-mail**: rejestracja najpierw szuka konta przez `findByEmail()`, a gdy dwa żądania z tym samym adresem przejdą to sprawdzenie w tej samej chwili, drugi `INSERT` zatrzymuje unikalny indeks `users_email_unique` na `LOWER(email)` – kontroler łapie `PDOException` z kodem `23505` i kończy rejestrację tym samym przekierowaniem co dla nowego konta zamiast strony 500.
- **Zmiana hasła i usunięcie konta** zaczynają się od aktualnego hasła sprawdzanego przez `password_verify()` z hashem z bazy. Nowe hasło zapisuje się jako `password_hash()`, a identyfikator sesji jest wymieniany jak po zalogowaniu. Usunięte konto traci sesję tak samo jak przy wylogowaniu; jego inne sesje (np. w drugiej przeglądarce) wygasają przy następnym żądaniu, bo `currentUser()` nie znajdzie konta w bazie.
- **Wylogowanie** (`POST /logout` – przycisk w menu konta jest formularzem, a nie linkiem) czyści `$_SESSION`, usuwa ciasteczko i sesję na serwerze (`session_destroy()`). Każda strona z sesją ma nagłówek `Cache-Control: no-store, no-cache, must-revalidate`, który PHP wysyła sam przy `session_start()` (domyślne ustawienie `session.cache_limiter = nocache`), więc „Wstecz” po wylogowaniu nie pokaże strony konta z pamięci przeglądarki – strona jest pobierana od nowa i przekierowuje na logowanie.
- Przy logowaniu zapisuje się `last_seen_at`, czyli „Ostatnie logowanie” na liście w panelu użytkowników.

| Strony | Gość | Zalogowany najemca | Gospodarz | Administrator |
|---|---|---|---|---|
| Odkrywaj, strona lokalu, logowanie, rejestracja, Regulamin, Kontakt | tak | tak | tak | tak |
| Moje rezerwacje, Zmień hasło | 303 na `/login` | tak | tak | tak |
| Prośba o rezerwację i anulowanie (`POST /api/venues/{id}/reservations`, `POST /api/reservations/{id}/cancel`) | 403 (JSON) | tak | tak | tak |
| Usuń konto | 303 na `/login` | tak | tak | 403 |
| Zostań gospodarzem | 303 na `/login` | tak | 303 na `/host` | tak |
| Panel gospodarza, Dodaj lokal, edycja lokalu | 303 na `/login` | 303 na `/host/apply` | tak | 303 na `/host/apply` |
| Panel administratora, Użytkownicy, odebranie roli gospodarza | 303 na `/login` | 403 | 403 | tak |
| Endpointy `/api/users` | 403 (JSON) | 403 (JSON) | 403 (JSON) | tak |
| Decyzja o prośbie (`POST /api/host/requests/{id}`) | 403 (JSON) | 403 (JSON) | tak (prośby w swoich lokalach) | 403 (JSON) |
| Decyzje administratora (`POST /api/admin/applications/{id}`, `POST /api/admin/venues/{id}`) | 403 (JSON) | 403 (JSON) | 403 (JSON) | tak |

## Bezpieczeństwo (Security Bingo)

Laboratorium 12 to plansza 25 zabezpieczeń logowania i rejestracji (kolumny A–E, wiersze 1–5). Każde pole ma kod z części „Wyjaśnienie” instrukcji; odstępstwa opisuje sekcja „Różnice względem konfiguracji z laboratorium”.

| Pole | Zabezpieczenie | Gdzie w kodzie |
|---|---|---|
| A1 | SQL injection: zapytania tylko przez `prepare()` i `execute()` z parametrami | wszystkie repozytoria, np. `UserRepository::findByEmail()` |
| B1 | Nieznany e-mail i złe hasło dają ten sam komunikat „Nieprawidłowy e-mail lub hasło.”, a dla nieznanego e-maila `password_verify()` sprawdza hasło ze stałym hashem, więc czas odpowiedzi też jest podobny | `SecurityController::verifyCredentials()` |
| C1 | Format e-maila sprawdzany na serwerze przez `filter_var(…, FILTER_VALIDATE_EMAIL)` | `Form::requireEmail()` (logowanie i rejestracja) |
| D1 | `UserRepository` jako singleton: jedna instancja na żądanie z `getInstance()`, konstruktor prywatny | `UserRepository::getInstance()` |
| E1 | Tylko HTTPS: Nginx na porcie 443 z certyfikatem samopodpisanym, HTTP dostaje 301 na HTTPS; logowanie i rejestracja bez HTTPS pokazują stronę błędu 403 | `docker/nginx/`, `SecurityController::requireHttps()` |
| A2 | Logowanie i rejestracja przyjmują dane tylko w `POST`, a `GET` renderuje widok; adnotacja `#[AllowMethods]` nad akcją – inna metoda dostaje 405 z nagłówkiem `Allow` | `src/AllowMethods.php`, `Routing::dispatch()`, `SecurityController` |
| B2 | Token CSRF w formularzu logowania, porównywany przez `hash_equals()` | `partials/csrf-field.html.php`, `AppController::isCsrfTokenValid()` |
| C2 | Token CSRF w formularzu rejestracji | jak B2 |
| D2 | Limit długości wejścia przez `strlen()`: e-mail w rejestracji do 100 znaków (przy logowaniu do 255 – długość kolumny), nowe hasło do 72 bajtów (tyle czyta bcrypt), hasło do sprawdzenia do 255 bajtów; imię i nazwisko do 60 znaków liczonych przez `mb_strlen()`. Pola e-maila, imienia, nazwiska i nowego hasła mają `maxlength`, a nowe hasło także `data-max-bytes="72"` sprawdzane w przeglądarce przez `TextEncoder` | `Form::requireMaxBytes()`, `RegisterForm`, `form-validation.js` |
| E2 | Hasła tylko jako hash z `password_hash()` (bcrypt), sprawdzane przez `password_verify()` | `SecurityController`, `AccountController` |
| A3 | Hasła nie trafiają do logów: wpis o nieudanym logowaniu ma tylko e-mail i IP, a parametry z hasłem i hashem mają `#[\SensitiveParameter]`, więc ślad stosu wyjątku pokazuje zamiast nich `Object(SensitiveParameterValue)` | `Form`, `AccountController::passwordMatches()`, `UserRepository::create()` |
| B3 | Nowy identyfikator sesji po zalogowaniu i zmianie hasła: `session_regenerate_id(true)` | `SecurityController::attemptLogin()`, `AccountController::password()` |
| C3 | Ciasteczko sesji z flagą `HttpOnly` | `public/index.php` (`session_set_cookie_params()`) |
| D3 | Ciasteczko sesji z flagą `Secure` – zawsze, bo aplikacja działa tylko przez HTTPS | `public/index.php` |
| E3 | Ciasteczko sesji z `SameSite=Lax` | `public/index.php` |
| A4 | Limit prób logowania: po 3 nieudanych próbach dla tego samego e-maila i adresu IP formularz przez 5 minut odpowiada 429 (liczą się próby z ostatnich 15 minut, zapisane w tabeli `login_attempts`); udane logowanie czyści licznik; sprawdzenie i zapis próby idą w transakcji z blokadą pary e-mail + IP, więc równoległe żądania nie sprawdzą więcej haseł | `LoginAttemptRepository`, `SecurityController::attemptLogin()` |
| B4 | Nowe hasło ma co najmniej 8 znaków (rejestracja i zmiana hasła) | `Form::requireNewPassword()` |
| C4 | Rejestracja sprawdza, czy e-mail jest w bazie, ale zajęty adres kończy się tym samym przekierowaniem i komunikatem co nowe konto, a właściciel adresu dostaje e-mail, że konto już istnieje (od Laboratorium 13; status wysyłki w adresie jest taki sam dla obu przypadków); imię i nazwisko z błędnym UTF-8 albo znakami sterującymi dostają błąd formularza, zanim kontroler zajrzy do bazy (inaczej zapis nowego konta kończyłby się stroną 500 tylko dla wolnego adresu) | `SecurityController::attemptRegistration()` |
| D4 | Dane w widokach przechodzą przez `htmlspecialchars()` (ochrona przed XSS) | wszystkie widoki |
| E4 | Bez stack trace dla użytkownika: `display_errors=Off` i `log_errors=On` w konfiguracji PHP oraz `ini_set('display_errors', '0')`; błąd to strona 500 bez szczegółów, a bezpośredni adres szablonu (`/views/…`, także `/Views/…`) – 404 | `docker/php/conf.d/error_reporting.ini`, `public/index.php`, `docker/nginx/nginx.conf` |
| A5 | Sensowne kody HTTP: 303, 400, 403, 404, 405, 409, 422, 429, 500 | tabela w sekcji „Formularze i obsługa błędów” |
| B5 | Hasło nie trafia do widoku: kontroler czyści hasła w obiekcie formularza (`forgetPasswords()`) przed `render()` | `SecurityController`, `AccountController` |
| C5 | Z bazy tylko potrzebne kolumny, bez `SELECT *`; model `User` nie ma hasha – hash czyta osobne zapytanie `findPasswordHash()` | `UserRepository` |
| D5 | Wylogowanie niszczy sesję: czyści `$_SESSION`, usuwa ciasteczko i wywołuje `session_destroy()` | `AppController::endSession()` |
| E5 | Każda nieudana próba logowania trafia do logu: `error_log("Failed login for $email from IP " . $_SERVER['REMOTE_ADDR'])`, a próba w czasie blokady jako `Locked login for …`, bez hasła (`docker compose logs php`) | `SecurityController::verifyCredentials()` |

Sprawdzenie z terminala: pierwsze polecenie dostaje 301 z adresem HTTPS, drugie – 405 z nagłówkiem `Allow: POST`.

```bash
curl -i http://localhost:8080/login
```

```bash
curl -ik https://localhost:8443/logout
```

Blokadę logowania widać w przeglądarce: po trzech próbach ze złym hasłem czwarta, nawet z poprawnym, kończy się komunikatem „Zbyt wiele nieudanych prób logowania…” (status 429), a `docker compose logs php` pokazuje trzy wpisy `Failed login for … from IP …` i jeden `Locked login for … from IP …`.

## E-mail (Mailpit)

Laboratorium 13: po rejestracji aplikacja wysyła e-mail przez SMTP. Lokalnie odbiera go Mailpit (usługa `mailpit` w `docker-compose.yaml`), więc wiadomość nie wychodzi do internetu i można używać dowolnych testowych adresów.

```
formularz rejestracji
    → SecurityController
    → UserRepository → PostgreSQL
    → MailService → SMTP mailpit:1025
    → skrzynka Mailpit → http://localhost:8025
```

- `src/services/MailService.php` (kod z instrukcji) otwiera gniazdo `fsockopen()` do `MAIL_HOST:MAIL_PORT`, wysyła kolejno `EHLO`, `MAIL FROM`, `RCPT TO`, `DATA`, wiadomość i `QUIT`, a po każdym poleceniu sprawdza kod odpowiedzi (`expect()` czyta też wieloliniową odpowiedź po `EHLO`). Kod spoza listy oczekiwanych, zerwane połączenie albo brak serwera kończą się `RuntimeException`. Temat i nadawca są kodowane `=?UTF-8?B?…?=` (polskie znaki), treść ma `Content-Type: text/plain; charset=UTF-8`, a kropka na początku linii jest podwajana (dot-stuffing).
- Konfiguracja pochodzi ze zmiennych środowiskowych (`MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM`, `MAIL_FROM_NAME`, `APP_URL` w `.env.example` i `docker-compose.yaml`), odczytywanych w `config.php`; bez nich obowiązują wartości lokalne (`mailpit`, `1025`, `noreply@pogodzinach.local`, `PoGodzinach`, `https://localhost:8443`).
- Laboratorium 14 (prawdziwy SMTP na produkcji): `MAIL_ENCRYPTION=starttls` szyfruje połączenie poleceniem `STARTTLS` (`stream_socket_enable_crypto()`, z weryfikacją certyfikatu dla nazwy z `MAIL_HOST`) i powtarza `EHLO`, a `MAIL_USERNAME` z `MAIL_PASSWORD` dodają logowanie `AUTH LOGIN`. Login bez szyfrowania jest odrzucany (`RuntimeException`), żeby hasło nie poszło otwartym tekstem. Puste zmienne (domyślnie) to zachowanie z Laboratorium 13 – Mailpit bez szyfrowania i logowania. Sprawdzone: wysyłka do Mailpita, `STARTTLS` i `AUTH` na `smtp.gmail.com:587` (z błędnym hasłem serwer odpowiada `535`, czyli szyfrowanie i logowanie działają), odrzucenie certyfikatu wystawionego na inną nazwę.
- `SecurityController` dostaje gotowy `MailService` w konstruktorze: tworzy go `public/index.php` i przekazuje routerowi przez `controllerFactory()`, więc kontroler nie zna poleceń SMTP.
- Konto jest zapisywane przed wysyłką, więc błąd poczty go nie cofa. Nowe konto dostaje wiadomość „Witaj w PoGodzinach” z imieniem i nazwiskiem, a zajęty adres – „Masz już konto w PoGodzinach” z linkiem do logowania pod `APP_URL` (Security Bingo C4: wysyłka trwa tyle samo, a status jest wspólny). Przekierowanie ma `mail=sent` albo `mail=failed`; strona logowania porównuje wartość tylko z `failed` i wtedy pokazuje ostrzeżenie bez szczegółów, a pełny błąd SMTP trafia do `docker compose logs php`.

Sprawdzenie (kroki 10–11 instrukcji):

1. Zarejestruj konto z nowym adresem: przekierowanie na `/login?status=registered&mail=sent`, a w http://localhost:8025 wiadomość „Witaj w PoGodzinach” – w zakładce źródła (Raw) nagłówki `From`, `To`, `Subject` i `Content-Type`.
2. Zarejestruj się na adres istniejącego konta (np. `anna.kowalska@example.com`): ten sam komunikat, a w Mailpit „Masz już konto w PoGodzinach”.
3. `docker compose stop mailpit` i rejestracja z kolejnym adresem: konto jest w bazie (można się zalogować), adres kończy się `mail=failed`, strona pokazuje ostrzeżenie, a `docker compose logs php` – „Połączenie SMTP nie powiodło się…”. Na koniec `docker compose start mailpit`.

## Zdjęcia lokali (upload)

Laboratorium 13, kryterium 34: gospodarz wgrywa zdjęcia w formularzu „Dodaj lokal” i przy edycji lokalu (`enctype="multipart/form-data"`, pole `photos[]` z `multiple`). Pliki leżą w `public/uploads/venues/` (poza repozytorium, `.gitignore`), a tabela `venue_photos` przechowuje tylko ich ścieżki.

| Sprawdzenie | Gdzie |
|---|---|
| Kod błędu uploadu i `is_uploaded_file()` – plik przyszedł w tym żądaniu | `VenuePhotosForm` |
| Rozmiar do 5 MB na plik (własny limit, niezależny od 512M w PHP) | `VenuePhotosForm`, w przeglądarce `data-max-file-bytes` |
| Do 5 zdjęć na lokal razem z zapisanymi, a przy wysyłce do weryfikacji co najmniej jedno | `VenuePhotosForm`, w przeglądarce `data-max-files` |
| Rozszerzenie nazwy z listy: `.jpg`, `.jpeg`, `.png` | `VenuePhotosForm` |
| Prawdziwy typ MIME z zawartości pliku (`finfo`), nie z nagłówka od przeglądarki, i jego zgodność z rozszerzeniem | `VenuePhotosForm` |
| Plik jest obrazem (`getimagesize()`) o bokach do 8000 px | `VenuePhotosForm` |
| Unikalna nazwa: 32 losowe znaki szesnastkowe (`random_bytes(16)`) + rozszerzenie z typu pliku; nazwa od użytkownika nie trafia na dysk ani do bazy | `PhotoStorage::store()` |
| W bazie tylko ścieżka, np. `/uploads/venues/3f9c….jpg` | `VenuePhotoRepository` |
| Nginx podaje `/uploads/` jako pliki statyczne (`location ~* ^/uploads/` przed regułą `\.php$`, bez względu na wielkość liter), więc nawet plik `.php` w tym katalogu nie zostałby wykonany; nagłówek `X-Content-Type-Options: nosniff` | `docker/nginx/nginx.conf` |
| Limit żądania 80 MB (`client_max_body_size`, z miejscem na rolkę do 50 MB) – większe żądanie dostaje 413 od Nginx | `docker/nginx/nginx.conf` |

- Każdy odrzucony plik ma własny komunikat na liście błędów formularza (np. „Plik „x.jpg” nie jest zdjęciem JPG ani PNG.”). Przeglądarka nie pamięta wybranych plików po błędzie 422, więc formularz prosi o ponowny wybór.
- Zapis (`HostController::saveWithPhotos()`): pliki trafiają na dysk przed zapisem w bazie; gdy zapis w bazie się nie uda, nowe pliki są kasowane. Pliki usuniętych zdjęć znikają z dysku dopiero po udanym zapisie. Numer zdjęcia do usunięcia musi należeć do edytowanego lokalu.
- Okładka (zdjęcie z najniższą pozycją) pojawia się w kartach Odkrywaj, w panelu gospodarza i w panelu administratora, a strona lokalu pokazuje okładkę i miniatury pozostałych zdjęć. Lokal bez zdjęć (np. dane demo) pokazuje ilustrację.

## Rolki wideo (streaming)

Laboratorium 13: gospodarz może dodać do lokalu jedną pionową rolkę MP4 w kroku „Rolka” formularza lokalu. Administrator widzi ją w panelu i zatwierdza razem z lokalem – zmiana rolki, jak każda zmiana lokalu, wraca do weryfikacji przez „Wyślij do weryfikacji”.

| Sprawdzenie przy wgrywaniu | Gdzie |
|---|---|
| Kod błędu uploadu, `is_uploaded_file()`, rozmiar do 50 MB (w przeglądarce `data-max-file-bytes`) | `VenueReelForm` |
| Rozszerzenie `.mp4` i prawdziwy typ `video/mp4` z zawartości pliku (`finfo`) | `VenueReelForm` |
| Długość do 60 s i pionowy kadr (wysokość większa od szerokości) odczytane z pliku MP4 – pudełka `moov/mvhd` (czas) i `moov/trak/tkhd` (wymiary i macierz obrotu: film z telefonu nagrany pionowo bywa zapisany jako poziomy z obrotem o 90°) | `Mp4Inspector` – bez ffmpeg ani innych programów |
| Unikalna nazwa z `random_bytes(16)`, w bazie tylko ścieżka (`venues.reel_path`) | `ReelStorage`, `VenueRepository::replaceReel()` |

Plik leży w `storage/reels/`, poza katalogiem `public/` (i poza repozytorium), więc Nginx go nie poda – przeglądarka dostaje rolkę tylko przez `GET /venues/{id}/reel` (`ReelController::stream()`):

- **dostęp**: rolkę opublikowanego lokalu może obejrzeć każdy; lokalu w szkicu albo w weryfikacji – tylko jego gospodarz i administrator (inni dostają 404, jak przy nieistniejącym lokalu);
- **streaming z `Range`** (RFC 9110): przeglądarka prosi o kawałek pliku (`Range: bytes=0-`), a serwer odpowiada `206 Partial Content` z `Content-Range` – film zaczyna grać przed pobraniem całości, a przewinięcie pobiera tylko potrzebny fragment; obsługiwane są postacie `bytes=a-b`, `bytes=a-` i `bytes=-n`, zakres poza plikiem daje `416`, a brak nagłówka albo kilka zakresów naraz – cały plik z `200`;
- plik jest wysyłany kawałkami po 256 KB (`fread()` + `flush()`), bez wczytywania całego filmu do pamięci; `session_write_close()` zwalnia sesję, żeby inne żądania tej osoby nie czekały do końca filmu; Nginx buforuje odpowiedź (domyślne `fastcgi_buffering`), więc proces PHP-FPM kończy pracę od razu, a widz z wolnym łączem pobiera film już od Nginx – bez buforowania sześć wolnych pobrań zajęło w teście wszystkie 5 procesów PHP i `/login` przestał odpowiadać;
- nagłówki: `Accept-Ranges: bytes`, `Content-Type: video/mp4`, `X-Content-Type-Options: nosniff`, a `Cache-Control` publiczny tylko dla opublikowanego lokalu;
- w adresie jest `?v=` z fragmentem nazwy pliku, więc po zmianie rolki przeglądarka nie odtworzy starej z pamięci podręcznej.

Gdzie widać rolkę: strona lokalu (odtwarzacz z kontrolkami w kadrze 9:16, okładka jako `poster`, wszystkie zdjęcia jako miniatury pod spodem), karty Odkrywaj (`reels.js`: film bez dźwięku gra tylko wtedy, gdy co najmniej połowa karty jest na ekranie – `IntersectionObserver`; `preload="none"`, więc nic się nie pobiera przed odtworzeniem; przy ustawieniu „ogranicz ruch” zostaje okładka), panel administratora i edycja lokalu. Lokale z rolką są pierwsze w Odkrywaj (`ORDER BY (venues.reel_path IS NULL), venues.id`).

Sprawdzenie ręczne, gdy opublikowany lokal 2 ma rolkę (bez logowania, bo rolka opublikowanego lokalu jest publiczna):

```bash
curl -sk -o /dev/null -D - -H 'Range: bytes=0-99' https://localhost:8443/venues/2/reel
```

Dla opublikowanego lokalu odpowiedź to `206 Partial Content` z `Content-Range: bytes 0-99/…`.

## Zadania CRON

Laboratorium 13: zadania wykonywane według harmonogramu, bez żądania użytkownika. Uruchamia je usługa `cron` – kontener z tego samego obrazu co `php` (ten sam kod przez wolumen `.:/app`, te same rozszerzenia), w którym zamiast PHP-FPM działa `crond` z Alpine. Harmonogram jest w `docker/cron/crontab`, a skrypty w `bin/`.

| Zadanie | Kiedy | Co robi |
|---|---|---|
| `bin/expire-requests.php` | co 15 minut | Prośby `pending` złożone co najmniej 24 h temu albo z terminem, który już się zaczął (czas w Europe/Warsaw), dostają status `expired` („Wygasła”) i przestają zajmować miejsca; najemca dostaje e-mail „Twoja prośba o rezerwację wygasła” z lokalem, terminem i linkiem do Odkrywaj |
| `bin/cleanup-login-attempts.php` | codziennie o 3:30 UTC | Usuwa nieudane próby logowania starsze niż 15 minut – okno, w którym `SecurityController` liczy próby do blokady (`SecurityController::FAILED_LOGIN_WINDOW_MINUTES`) |

- **Odporność na ponowienie** – wygaszanie to jedno `UPDATE … WHERE status = 'pending' … RETURNING` (`ReservationRepository::expirePending()`): ponowne albo równoległe uruchomienie nie znajdzie już tych samych próśb, więc e-mail idzie tylko raz, a decyzja gospodarza w tej samej chwili wygrywa albo przegrywa w całości. Sprzątanie usuwa tylko wiersze, których już nie ma po pierwszym przebiegu.
- **Log** – każde uruchomienie dopisuje do logu kontenera linię z czasem, nazwą zadania i liczbą zmian, np. `[2026-12-17 23:40:35] expire-requests: wygasłe prośby: 2 (id 1, 2)`; błąd bazy kończy skrypt kodem 1 z linią `BŁĄD …`, a nieudany e-mail jest zapisany z numerem prośby i nie cofa zmiany statusu.
- **Zmienne środowiskowe** – `crond` przekazuje zadaniom zmienne kontenera, więc usługa `cron` dostaje w `docker-compose.yaml` te same dane bazy i poczty co `php`, a skrypty czytają je przez `config.php` jak aplikacja.
- Po wygaśnięciu gospodarz dostaje na próbę decyzji 404 („…ma już decyzję albo wygasła”), a najemca na próbę anulowania 409.

Sprawdzenie:

```bash
docker compose logs -f cron
```

```bash
docker compose exec cron php bin/expire-requests.php
```

Ręczne uruchomienie od razu wygasza prośby, które spełniają warunek; drugie uruchomienie pokazuje `wygasłe prośby: 0`. Żeby zobaczyć wygaszanie na świeżej prośbie, można ją postarzyć w `psql`: `UPDATE reservations SET created_at = NOW() - INTERVAL '25 hours' WHERE id = …;`, a wiadomość do najemcy pojawi się w http://localhost:8025.

## Testy

Laboratorium 14, kryterium 31: testy jednostkowe PHPUnit 12 w katalogu `tests/` (namespace `App\Tests`, `autoload-dev` w `composer.json`). Nie łączą się z bazą, siecią ani Mailpitem, więc są izolowane i dają ten sam wynik przy każdym uruchomieniu. Każda klasa ma przypadki poprawne i błędne.

Uruchomienie (stos z `docker compose up` działa):

```bash
docker compose exec php composer install
```

```bash
docker compose exec -e XDEBUG_MODE=off php vendor/bin/phpunit
```

`composer install` jest potrzebny raz – pobiera PHPUnit w wersji z `composer.lock`. `XDEBUG_MODE=off` wyłącza Xdebug na czas testów, bo inaczej przy każdym uruchomieniu wypisuje ostrzeżenie o braku połączenia z IDE. Oczekiwany wynik: `OK (40 tests, 594 assertions)` (liczba asercji rośnie z katalogiem tłumaczeń – test porównuje parametry każdego klucza).

| Klasa testów | Co sprawdza |
|---|---|
| `tests/Form/RegisterFormTest.php` | Poprawne dane przechodzą, a e-mail jest zamieniany na małe litery; odrzucane są: pusty i błędny e-mail, e-mail wysłany jako tablica, hasło krótsze niż 8 znaków i dłuższe niż 72 bajty (polska litera = 2 bajty), różne hasła, brak zgody na regulamin, znak sterujący w imieniu – każdy z dokładnym komunikatem; `forgetPasswords()` czyści hasło przed widokiem |
| `tests/Form/AvailabilityWindowFormTest.php` | Poprawne okno (dni, godziny, cena z przecinkiem); odrzucane: koniec przed początkiem, niepełna godzina, cena 0, z trzema miejscami po przecinku i nieliczbowa, minimum dłuższe niż okno, nieznany zestaw dni; nakładanie się okien (wspólny dzień i przecinające się godziny) i brak nakładania (okna stykające się, inne dni) |
| `tests/RoutingTest.php` | Trasa statyczna, adres z parametrami zapytania, parametr `{id}` przekazany jako `int`, `/venues/abc` i nieznany adres bez trasy (404), zła metoda z listą dozwolonych (405), `#[AllowMethods]` blokuje akcję, zanim powstanie kontroler, fabryka kontrolera z `public/index.php` – na kontrolerze testowym, bez bazy |
| `tests/TranslationCatalogTest.php` | Te same klucze i parametry w `translations/pl.php` i `en.php`, wstawianie parametrów, polska odmiana przez liczbę, powrót do polskiego dla nieznanego języka (sekcja „Tłumaczenia”) |
| `tests/Service/Mp4InspectorTest.php` | Długość i wymiary pionowego filmu, zamiana wymiarów filmu z obrotem o 90° (telefon), `moov` na końcu pliku; nieczytelne: długość 0 (MP4 pofragmentowany), plik bez ścieżki wideo, plik tekstowy, brak pliku – pliki MP4 test składa sam z pudełek (`pack()`), bez prawdziwego filmu |

Czego testy jednostkowe nie obejmują: repozytoriów i kontrolerów, które wymagają bazy (sprawdzane ręcznie na osobnym stosie `-p wdpai-test`, opisanym przy kolejnych laboratoriach), oraz ścieżki zapisu wgranych plików – `is_uploaded_file()` zwraca `false` poza prawdziwym żądaniem HTTP.

## Tłumaczenia (PL / EN)

Laboratorium 14, kryterium 30. Interfejs działa po polsku (domyślnie) i po angielsku. Przycisk „EN” / „PL” obok przycisku motywu przełącza język na każdej stronie. Materiały laboratorium nie podają kodu tłumaczeń, więc rozwiązanie jest własne – bez frameworka i bez nowych zależności.

| Element | Plik | Działanie |
|---|---|---|
| Katalogi tekstów | `translations/pl.php`, `translations/en.php` | Tablice klucz => tekst, np. `'nav.discover' => 'Odkrywaj'`. Parametry w klamrach: `'validation.password_min' => 'Hasło musi mieć co najmniej {min} znaków.'` |
| Tłumacz | `src/Translator.php` | `get('klucz', ['min' => 8])` daje tekst w wybranym języku; `choice('seats.count', 3)` odmienia przez liczbę (`.one` / `.few` / `.many` – „1 miejsce”, „3 miejsca”, „5 miejsc”; angielski ma dwie formy). Brakujący klucz zwraca sam klucz, więc od razu widać, czego brakuje |
| Wybór języka | `src/controllers/LanguageController.php`, trasa `POST /language` | Formularz z tokenem CSRF zapisuje ciasteczko `lang` (rok, `Secure`, `HttpOnly`, `SameSite=Lax`) i wraca na tę samą stronę. Przyjmuje tylko `pl` albo `en` (inny język – 422), a powrót tylko na ścieżkę tej aplikacji, więc nie da się nim przekierować na obcą stronę. Wartość ciasteczka spoza listy jest pomijana i nigdy nie trafia do ścieżki pliku |
| Widoki | `AppController::render()` | Widok dostaje `$t('klucz')` (tekst już zabezpieczony przez `htmlspecialchars()`), `$tc()` do odmiany i `$language` do `<html lang>` |
| Formularze i kontrolery | `Form::t()`, `AppController::t()` | Komunikaty walidacji, tytuły stron, komunikaty statusu, strony błędów i odpowiedzi API (`{"error": "…"}`) są w wybranym języku |
| Słowniki z bazy | `DictionaryRepository` | Nazwy celów, typów lokali i udogodnień są w bazie po polsku; w innym języku bierze je z katalogu po kodzie (`dict.purposes.work`), a kod bez tłumaczenia zostaje z nazwą z bazy – baza się nie zmienia |
| Skrypty | `public/js/i18n.js` | Layout wstawia klucze `js.*` z tego samego katalogu jako JSON w `<script id="i18n">`, a skrypty biorą je przez `t('js.required', { label })` – walidacja w przeglądarce, panel rezerwacji, panel użytkowników, komunikaty Fetch API. Kwoty i daty formatuje `Intl` w języku strony |

Test `tests/TranslationCatalogTest.php` sprawdza, że oba katalogi mają te same klucze i te same parametry, że parametry są wstawiane, że polska odmiana wybiera dobrą formę (1, 3, 12, 22) i że nieznany język wraca do polskiego. Komunikaty sprawdzane przez dotychczasowe testy formularzy są nadal po polsku, bo bez ciasteczka obowiązuje język domyślny.

Czego tłumaczenia nie obejmują: treści wpisanych przez użytkowników (nazwy i opisy lokali, notatki udogodnień, wnioski), wiadomości e-mail (powitanie, „konto już istnieje”, wygaśnięcie prośby – zadanie CRON nie zna języka odbiorcy, bo nie jest on zapisany w bazie) i komentarzy w kodzie.

## Style CSS

| Plik | Zawartość |
|---|---|
| `public/css/style.css` | Zmienne CSS (tokeny projektu w wariancie jasnym i ciemnym), `box-sizing`, typografia, linki, fokus oraz wspólne komponenty: logo, przycisk, pola formularza z podpowiedzią, pole wyboru (checkbox), pole opisu (textarea) z licznikiem znaków (`.field__count`), karty sekcji formularza z numerem i siatka pól (`.form-section`, `.form-grid`), niższe pola w formularzach aplikacji (`.app-form`), przycisk drugorzędny (`.button--secondary`) i przycisk akcji nieodwracalnej (`.button--danger`), przycisk przygaszony na czas żądania (`.button:disabled`), ścieżka (`.breadcrumbs`), karta (`.card`), plakietka celu (`.chip`) i plakietka trybu lub statusu (`.badge`), kontener strony (`.page`, wąski `.page--narrow`) i strona z krótkim komunikatem – „w trakcie przygotowania”, 404 i błąd (`.message-page`), kolumna z odstępem (`.stack`), szary podpis (`.muted`), kwadrat z ikoną (`.icon-tile`) kółko z inicjałami (`.initials`), wybrany filtr (`.chip[aria-current]` dla linków, `.chip[aria-pressed="true"]` dla przycisków), plakietki statusu (`.badge--success`, `--warning`, `--danger`, `--muted`), karta z listą i licznikiem (`.panel`, `.count`, `.list-item`), komunikat żądania `fetch()` z czerwonym błędem (`.fetch-status`, `.is-error`; w karcie z odstępem od listy; `scroll-margin-top` na przewinięcie po błędzie), przyciski decyzji (`.actions`, do prawej `.actions--end`, `.button--outline`) i pole wyszukiwania (`.search`) używane w kilku widokach, pola liczb bez strzałek w formularzach aplikacji, nagłówek z nawigacją (na telefonie dolny pasek) i menu konta pod avatarem (atrybut `popover` – otwieranie i zamykanie bez JavaScriptu; „Wyloguj się” to przycisk formularza wyglądający jak link), stopka, przełącznik motywu, klasa `visually-hidden` |
| `public/css/login.css` | Układ widoków Logowanie i Rejestracja (dołączany przez layout, gdy kontroler przekaże `'stylesheet' => 'login'`) |
| `public/css/venues.css` | Układ widoku Odkrywaj: pasek celu i trybu, mapa, karty lokali, przełącznik „Rolki / Mapa” na telefonie |
| `public/css/venue.css` | Widok Lokal i rezerwacja według prototypu: rolka i „Nagrane tutaj”, karta gospodarza, cele, karty ofert z plakietkami, udogodnienia, wejście i panel rezerwacji: przełącznik trybu, kafelki dni i lista godzin (ukryte pola radio i checkbox, wybór wyróżnia `:has(:checked)`), licznik miejsc i podsumowanie, komunikat `fetch()` przy przycisku (pusty nie dokłada odstępu) i potwierdzenie po wysłaniu prośby; na telefonie jedna kolumna, od 1024 px panel obok treści (`position: sticky`), od 1280 px trzy kolumny |
| `public/css/add-venue.css` | Widok Dodaj lokal według prototypu: kroki ze stanami, karty sekcji z numerami, karty wyboru (`:has(:checked)`), pola plików w ramce, tabela okien z jednostkami pól (miejsc / osób zależnie od trybu, `zł/h`, `h`), pasek z przyciskami przyklejony od 768 px |
| `public/css/reservations.css` | Lista kart w Moich rezerwacjach i kolory statusów; odstęp komunikatu `fetch()` pod nagłówkiem i przygaszony przycisk anulowania na czas żądania |
| `public/css/host.css` | Panel gospodarza: powitanie, dwie kolumny, przewijana lista próśb (od 1024 px z cienkim paskiem przewijania), karty lokali z miniaturami, nazwą opublikowanego lokalu jako linkiem i linkiem „Edytuj” |
| `public/css/admin.css` | Panel administratora: szare pole z danymi wniosku, kafelki lokali do akceptacji; pusty komunikat `fetch()` nie dokłada odstępu pod nagłówkiem lokali |
| `public/css/users.css` | Panel użytkowników: nagłówek z przyciskiem „Odśwież”, wyszukiwarka obok przycisków grup, lista kart kont (`.user-row`) z plakietkami i okrągłymi przyciskami ikon (`.user-action`: kłódka w ramce, czerwony kosz, przygaszone w czasie żądania – `:disabled`); kolory ze zmiennych motywu; na telefonie „Odbierz rolę gospodarza” zajmuje całą linię, a długi e-mail się zawija |
| `public/css/host-application.css` | Zostań gospodarzem: formularz w kartach sekcji obok karty „Jak to działa” (od 1024 px przyklejonej przy przewijaniu), pole e-maila tylko do odczytu |
| `public/js/theme.js` | Przełączanie i zapamiętywanie motywu |
| `public/js/form-validation.js` | Walidacja formularzy z `data-validate` w przeglądarce (opis w sekcji „Formularze i obsługa błędów”): funkcje `messageFor()` (komunikat jednego pola), `optionsWord()` (odmiana „opcja” po liczebniku), `itemPrefix()` (numer okna w komunikacie), `formErrors()`, `markFields()` (`aria-invalid`), `renderErrors()` (lista przez `textContent`) i `enableValidation()` (zdarzenia `submit`, `input`, `change`) |
| `public/js/map.js` | Mapa Mapbox: pinezki z ceną z atrybutu `data-venues`, wbudowane przyciski przybliżania i lokalizacji, wyróżnienie pinezki lokalu z karty widocznej w kolumnie (`IntersectionObserver`), przeliczenie rozmiaru po pokazaniu mapy na telefonie (`ResizeObserver`) |
| `public/js/reservation.js` | Panel rezerwacji: przy zmianie trybu pokazuje jego dni i godziny, a pola drugiego trybu wyłącza (`disabled`), więc formularz ich nie wysyła; po wyborze dnia pokazuje przy godzinach wolne miejsca z atrybutu `data-free` dnia (serwer wpisuje je przy renderowaniu) i wyłącza zajęte godziny oraz – dziś – te przed `data-first-hour`, które już się zaczęły; zaznacza godziny między pierwszą a ostatnią wybraną, chyba że po drodze jest zajęta; ogranicza liczbę miejsc do wolnych w wybranych godzinach, obsługuje −/+ (ze zdarzeniem `change`, więc po próbie wysłania walidacja przelicza się także po tych przyciskach) i liczy kwotę. Dołączany przez `$scripts`. Wysyła prośbę przez `fetch()` (Laboratorium 11): po walidacji z `form-validation.js` bierze pola z `FormData` (tylko pola wybranego trybu) i wysyła je jako JSON z tokenem w nagłówku `X-CSRF-Token`; na czas żądania przycisk jest wyłączony i ma `aria-busy` (formularz nie, bo zajęty element mógłby wstrzymać ogłoszenie komunikatu), a akapit `role="status"` pokazuje „Wysyłanie prośby…”; błędy pól z odpowiedzi 422 pokazuje funkcjami `renderErrors()` i `markFields()` z `form-validation.js` i przenosi kursor do pierwszego błędnego pola, inne błędy (403, 404, 500, brak sieci) – na czerwono nad przyciskiem; po 201 chowa formularz i pokazuje potwierdzenie, a „Wyślij kolejną prośbę” przeładowuje stronę. Serwer i tak sprawdza dane w `ReservationForm` |
| `public/js/add-venue.js` | Dodaj lokal: „Dodaj okno” (kopia pierwszego wiersza) i usuwanie okien z numerowaniem pól `windows[0]`, `windows[1]`… i zdarzeniem `change` dla walidacji, mapa Mapbox z pinezką do przeciągnięcia albo przestawienia kliknięciem w mapę, która zapisuje współrzędne w ukrytych polach; `showAddressOnMap()` po zmianie (`change`) pola adresu – gdy są ulica, numer i miasto – pyta przez `fetch()` geokodowanie Mapbox (`GET /search/geocode/v6/forward` z parametrami z `URLSearchParams`) i przesuwa mapę na wynik (`flyTo()`), bez ruszania pinezki; wynik, brak adresu albo błąd sieci trafia do akapitu `role="status"` pod mapą, a odpowiedź na starszy adres jest pomijana |
| `public/js/users.js` | Panel użytkowników (Laboratorium 11, dołączany przez `$scripts`): `loadUsers()` pobiera listę z `GET /api/users` z frazą i grupą (`URLSearchParams`), `renderUsers()` i `createUserRow()` budują wiersze przez `createElement()` i `textContent`, `toggleBlocked()` wysyła `PATCH` z `{"isBlocked": …}`, `deleteUser()` po `confirm()` wysyła `DELETE`; token CSRF w nagłówku `X-CSRF-Token` z atrybutu `data-csrf-token`; `readError()` czyta komunikat z JSON-a błędu; komunikaty trafiają do akapitu `role="status"` (czytnik ekranu je odczyta), a licznik `latestRequest` pilnuje, żeby starsza odpowiedź nie nadpisała nowszej |
| `public/js/decisions.js` | Decyzje w Panelu gospodarza i Panelu administratora (Laboratorium 11, dołączany przez `$scripts`): obsługuje każdy blok `[data-decisions]` na stronie, a adres API, token CSRF i komunikaty po decyzji (`data-message-accept`, `data-message-approve`, `data-message-publish`, `data-message-reject`) bierze z jego atrybutów; jeden nasłuch kliknięć na liście; `decide()` wyłącza przyciski pozycji, ustawia `aria-busy` i komunikat „Zapisywanie decyzji…”, wysyła `POST` na `{adres}/{id}` z `{"decision": …}` i tokenem w nagłówku `X-CSRF-Token`, a po poprawnej odpowiedzi usuwa pozycję, zmniejsza licznik, przy ostatniej pokazuje komunikat o pustej liście i przenosi fokus na nagłówek listy; drugie kliknięcie podwójnego kliknięcia (`event.detail`) jest pomijane; błąd z API (`readError()`) albo polski tekst zastępczy trafia do akapitu `role="status"` na czerwono (`.fetch-status.is-error`), a przyciski wracają i strona przewija się do komunikatu, gdy jest poza ekranem |
| `public/js/reservations.js` | Moje rezerwacje (Laboratorium 11, dołączany przez `$scripts`): jeden nasłuch kliknięć na liście; `cancel()` wyłącza przycisk, ustawia `aria-busy` i komunikat „Anulowanie rezerwacji…”, wysyła `POST /api/reservations/{id}/cancel` z tokenem w nagłówku `X-CSRF-Token`, a po poprawnej odpowiedzi zmienia plakietkę na „Anulowana”, usuwa przycisk i przenosi fokus na link lokalu w karcie; po 409 (rezerwację odrzucono albo anulowano już wcześniej, np. w innej karcie) też usuwa przycisk, bo kolejna próba się nie uda; błąd z API albo polski tekst zastępczy trafia na czerwono do akapitu `role="status"` pod nagłówkiem, a strona przewija się do niego, gdy jest poza ekranem |
| `public/js/char-count.js` | Licznik znaków pod polem z atrybutem `data-counter` (opis w Dodaj lokal i we wniosku o rolę gospodarza), dołączany przez `$scripts` |
| `public/images/login-hero.svg` | Ilustracja z prototypu w lewej kolumnie logowania; także obraz zastępczy lokalu bez zdjęć (Odkrywaj, strona lokalu, panele) i avatar (twarz Anny wycięta przez `background-position`) |

Kolory, fonty, odstępy i zaokrąglenia są zapisane raz w `:root` jako zmienne nazwane według roli (np. `--color-primary`, `--color-muted`, `--space-2`, `--radius`), a reguły odwołują się do nich przez `var()`. Wartości pochodzą z prototypu: kolor marki `#B4532A`, tekst `#1C1917`, tło `#F4EFE9`, nagłówki w kroju Newsreader, tekst w Inter (oba z Google Fonts).

Widoki Logowanie i Rejestracja mają wspólną lewą kolumnę z ilustracją (`partials/auth-hero.html.php`) i są zbudowane mobile first – reguły bez media query opisują telefon, a szersze ekrany je rozszerzają:

| Szerokość | Układ |
|---|---|
| poniżej 64rem (1024 px) | Jedna kolumna: ilustracja jako baner z hasłem, pod nią formularz |
| od 64rem (1024 px) | Dwie kolumny strony (Grid z `grid-template-areas`): ilustracja z hasłem, opisem i celami po lewej, formularz i stopka po prawej |

Stany interfejsu: `:hover` dla linków, przycisku i pól; `:focus-visible` z obrysem 3 px w kolorze marki dla linków, przycisków i pól. Pole regulaminu to systemowy checkbox w kolorze marki (`accent-color`).

Sprawdzone w przeglądarce na szerokościach 360, 768 i 1440 px – bez poziomego przewijania.

## Motyw jasny i ciemny

Motyw to dane: atrybut `data-theme="light"` albo `data-theme="dark"` na `<html>` wybiera zestaw wartości tych samych zmiennych CSS. Komponenty używają tylko ról (`var(--color-surface)`, `var(--color-text)` …), a blok `html[data-theme="dark"]` w `style.css` podmienia ich wartości. Nie ma osobnego arkusza dla ciemnego motywu.

Kolejność wyboru motywu:

1. zapisany wybór użytkownika – `localStorage`, klucz `theme`, wartość `light` albo `dark`;
2. jeśli zapisu nie ma – ustawienie systemu (`prefers-color-scheme`); strona reaguje też na jego zmianę w trakcie oglądania.

| Element | Plik | Działanie |
|---|---|---|
| Skrypt w `<head>` | `public/views/layout.html.php` | Ustawia `data-theme` przed pierwszym arkuszem stylów, więc strona nie miga jasnym motywem przed ciemnym (brak FOUC) |
| Przełącznik | `public/views/layout.html.php`, `.theme-toggle` w `style.css` | Element `<button>` obsługiwany myszą i klawiaturą (Tab, Enter, Spacja); `aria-label` i `aria-pressed` opisują stan, ikona (Font Awesome) pokazuje działanie: księżyc włącza ciemny, słońce jasny |
| Logika | `public/js/theme.js` | Przełącza motyw, zapisuje wybór, synchronizuje przycisk i podąża za systemem, dopóki nie ma zapisu |

Kolor marki, przyciski, logo i ilustracja logowania są takie same w obu motywach. Powrót do ustawienia systemowego (np. przy testach): w konsoli przeglądarki `localStorage.removeItem('theme'); location.reload();`.

Sprawdzone w przeglądarce: start w motywie systemowym bez zapisu, zapis po kliknięciu, zachowanie wyboru po przejściu na inną stronę i po odświeżeniu, obsługa klawiaturą, brak nadpisania zapisanego wyboru przez zmianę motywu systemu.

Kontrast par kolorów (WCAG 2.1, wymagane 4,5:1 dla tekstu i 3:1 dla obrysu fokusu i ramek pól):

| Para | Jasny | Ciemny |
|---|---|---|
| Tekst na tle | 15,3:1 | 16,2:1 |
| Tekst pomocniczy na tle | 6,7:1 | 8,6:1 |
| Tekst pomocniczy na karcie | 7,2:1 | 7,5:1 |
| Link na tle | 6,2:1 | 7,7:1 |
| Komunikat błędu na tle błędu | 5,7:1 | 8,3:1 |
| Obrys fokusu na tle | 4,4:1 | 7,7:1 |
| Ramka pola na tle | 3,3:1 | 5,0:1 |
| Biały tekst na przycisku | 5,0:1 | 5,0:1 |

## Konfiguracja PHP

Obraz PHP zawiera moduły `pdo_pgsql`, `pgsql`, `gd` (z JPEG), `zip`, `bcmath`, `opcache`, `xdebug` oraz Composer 2. Limity uploadu w PHP: `upload_max_filesize` i `post_max_size` = 512M, `max_file_uploads` = 20 (plik `conf.d/mealplanner.ini`).

**Xdebug (Laboratorium 6)** – debugowanie krok po kroku zamiast `var_dump()`. Ustawienia są w `docker/php/conf.d/xdebug.ini` (`mode=develop,debug`, `client_host=host.docker.internal`, `start_with_request=yes`), a `docker/php/conf.d/error_reporting.ini` ustawia `error_reporting=E_ALL`, a od Laboratorium 12 także `display_errors=Off` i `log_errors=On` (błędy tylko w `docker compose logs php`). Oba pliki są podpięte jako wolumeny usługi `php`, więc po ich zmianie wystarczy `docker compose restart php` (`up -d` nie uruchamia kontenera od nowa, gdy zmienił się tylko podpięty plik). Przy każdym żądaniu Xdebug łączy się z edytorem na porcie 9003:

- PhpStorm: *Settings → PHP → Debug* (port 9003), włącz nasłuchiwanie ikoną słuchawki na pasku narzędzi, a przy pierwszym połączeniu zmapuj katalog projektu na `/app`;
- VS Code: rozszerzenie *PHP Debug* i w `.vscode/launch.json` konfiguracja `{ "name": "Xdebug", "type": "php", "request": "launch", "port": 9003, "pathMappings": { "/app": "${workspaceFolder}" } }`.

Ustaw breakpoint i odśwież stronę – edytor zatrzyma wykonanie w tym miejscu. Gdy edytor nie nasłuchuje, strona działa normalnie, a w `docker compose logs php` przy każdym żądaniu pojawia się wpis `Could not connect to debugging client`. `docker compose exec php php -v` pokazuje `with Xdebug v3…`, a `xdebug_info();` w kodzie wyświetla diagnostykę połączenia.

## Wdrożenie (VPS)

Laboratorium 14, kryterium 36. Konfiguracja produkcyjna jest osobna – `docker-compose.yaml` do pracy lokalnej się nie zmienia.

```
Internet → Caddy :443 (Let's Encrypt) → Nginx :80 → PHP-FPM :9000 → PostgreSQL :5432
```

| Plik | Rola |
|---|---|
| `compose.production.yaml` | Usługi `proxy` (Caddy), `server`, `php`, `cron`, `db`, `mailpit` z `restart: unless-stopped`. Publikowane są tylko porty 80 i 443 Caddy; baza, Mailpit i Nginx są tylko w sieci `app-network`. Kod jest zamontowany tylko do odczytu, a zapisywalne są wolumeny: `vendor`, `uploads` (zdjęcia), `reels` (rolki), `pg-data` i dane Caddy |
| `Caddyfile` | Domena z `.env` (`DOMAIN`), automatyczny certyfikat HTTPS i przekierowanie z HTTP, kompresja, limit żądania 80 MB jak w Nginx |
| `docker/nginx/nginx.production.conf` | Te same reguły co `nginx.conf` (blokada `/views/`, `/uploads/` bez PHP, ukryte pliki), ale tylko port 80. Przekazuje PHP `HTTPS=on`, bo połączenie szyfruje Caddy, i bierze adres IP gościa z `X-Forwarded-For` (blokada logowania z Laboratorium 12) |
| `docker/php/conf.d/production.ini` | Xdebug wyłączony, OPcache bez sprawdzania zmian plików, `expose_php=Off` |

Kroki na serwerze (Ubuntu 24.04, użytkownik `deploy`, Docker Engine z repozytorium Dockera, UFW z portami 22, 80 i 443 – jak w instrukcji laboratorium):

1. Rekord DNS `A` domeny (np. `app.twoja-domena.pl`) wskazuje na publiczny IPv4 serwera (`dig +short app.twoja-domena.pl`).
2. Pobranie projektu i ustawienie sekretów:

```bash
cd /srv/apps && git clone https://github.com/JaneckiGit/wdpai-project.git app && cd app
```

```bash
cp .env.example .env && nano .env
```

W `.env`: `DOMAIN`, silne `POSTGRES_PASSWORD`, opcjonalnie `MAPBOX_TOKEN` (w panelu Mapbox ograniczony do adresu domeny). `git check-ignore .env` potwierdza, że plik nie trafi do repozytorium.

3. Start i obserwacja:

```bash
docker compose -f compose.production.yaml up -d --build
```

```bash
docker compose -f compose.production.yaml ps
```

```bash
docker compose -f compose.production.yaml logs -f --tail=100
```

4. Sprawdzenie z własnego komputera: `curl -I https://app.twoja-domena.pl/login` (200, certyfikat Let's Encrypt).

Aktualizacja: backup bazy (`docker compose -f compose.production.yaml exec db pg_dump -U wdpai wdpai > backup.sql`), potem `git pull --ff-only` i ponownie `up -d --build`. Skrypty z `database/` wykonują się tylko na pustym wolumenie, więc nowy skrypt schematu uruchamia się ręcznie przez `psql`, po backupie.

Poczta: e-maile trafiają do prawdziwych skrzynek przez zewnętrzny serwer SMTP ustawiony w `.env` na serwerze (sekcja „E-mail” – prawdziwy SMTP). Przykład dla Gmaila, z hasłem aplikacji wygenerowanym w ustawieniach konta Google (Bezpieczeństwo → Weryfikacja dwuetapowa → Hasła do aplikacji; zwykłe hasło nie zadziała):

```
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_ENCRYPTION=starttls
MAIL_USERNAME=twoj.adres@gmail.com
MAIL_PASSWORD=hasło-aplikacji
MAIL_FROM=twoj.adres@gmail.com
```

Po zmianie `.env`: `docker compose -f compose.production.yaml up -d`. Bez tych zmiennych poczta zostaje w Mailpicie w sieci Dockera (panel nie jest publikowany do Internetu; podgląd: `ports: ["127.0.0.1:8025:8025"]` w usłudze `mailpit` i tunel `ssh -L 8025:localhost:8025 deploy@ADRES_SERWERA`).

Lokalny test konfiguracji (bez VPS): w `.env` `DOMAIN=localhost`, `HTTP_PORT=8180`, `HTTPS_PORT=8543`, potem `docker compose -p wdpai-prod -f compose.production.yaml up -d --build` i https://localhost:8543 (certyfikat z lokalnego CA Caddy, przeglądarka ostrzeże). Osobna nazwa projektu `-p` nie rusza lokalnej bazy.

## Różnice względem konfiguracji z laboratorium

Pliki `docker-compose.yaml`, `docker/php/Dockerfile` i `docker/nginx/*` są zgodne z instrukcjami z laboratorium, z siedmioma wyjątkami:

- usługa `php` ma `command: sh -c "composer dump-autoload && exec php-fpm"` – wolumen `.:/app` przykrywa katalog `/app` z obrazu, a `vendor/` nie jest w repozytorium, więc bez tego świeżo sklonowany projekt kończył się błędem o brakującym `vendor/autoload.php`; `exec` sprawia, że `php-fpm` zostaje głównym procesem kontenera (dostaje sygnał zatrzymania od `docker compose stop`); dodatkowo `.dockerignore` nie wpuszcza do obrazów `.env`, `.git` i `vendor/` (instrukcja go nie przewiduje, a `COPY . .` kopiowało hasła z `.env` do obrazu PHP);
- z usługi `ollama` usunięto `gpus: all`, bo Docker Desktop na macOS zwraca błąd `could not select device driver "" with capabilities: [[gpu]]` i kontener nie startuje;
- usługa `php` dostaje `MAPBOX_TOKEN` i `MAPBOX_STYLE` z `.env` (`environment`, jak `db` dostaje `POSTGRES_*`); PHP odczytuje je przez `getenv()`, więc token nie trafia do repozytorium;
- usługa `ollama` i wolumen `ollama_data` są zakomentowane – uruchamianie modeli językowych w kontenerze (na CPU) wymaga kilku GB pamięci RAM, a Docker ma na tym komputerze do dyspozycji 7,7 GB. Usługa została dodana i uruchomiona zgodnie z zadaniem, a następnie wyłączona;
- usługa `server` ma od Laboratorium 12 drugi port (`${APP_HTTPS_PORT:-8443}:443`) i zmienną `APP_HTTPS_PORT`, a `docker/nginx/` – certyfikat i serwer HTTPS (opis przy Laboratorium 12 niżej);
- od Laboratorium 13 jest usługa `cron` (opis przy Laboratorium 13 niżej);
- `docker/nginx/nginx.conf` ma od Laboratorium 13 `client_max_body_size 80m` (domyślny 1 MB nie pozwalał wgrać zdjęcia ani rolki) i blok `location ~* ^/uploads/` dla wgranych plików (sekcja „Zdjęcia lokali (upload)”).

`docker/db/Dockerfile` (`FROM postgres:17-alpine`) jest wymagany przez `docker-compose.yaml`, ale instrukcja nie podaje jego treści.

Xdebug z Laboratorium 6 jest dodany 1:1 według artykułu podlinkowanego w materiałach: `pecl install xdebug` i `docker-php-ext-enable xdebug` w `docker/php/Dockerfile`, pliki `xdebug.ini` i `error_reporting.ini` z artykułu w `docker/php/conf.d/` (do `error_reporting.ini` doszły w Laboratorium 12 `display_errors=Off` i `log_errors=On`) i te same dwa wolumeny w usłudze `php`. Różnice wynikają z obrazu projektu: artykuł używa `php:7.4-fpm` (Debian), a projekt `php:8.3-fpm-alpine`, w którym `pecl` potrzebuje narzędzi kompilacji (`$PHPIZE_DEPS`, `linux-headers`) – są instalowane tylko na czas instalacji i usuwane w tym samym kroku `RUN`. Kod jest w kontenerze w `/app` zamiast `/var/www/html`, dlatego edytor potrzebuje mapowania ścieżek. Artykuł opisuje PhpStorm; konfiguracja VS Code jest w sekcji „Konfiguracja PHP”, bo katalog `.vscode/` jest w `.gitignore`.

Szkielet MVC (`src/Routing.php`, `src/controllers/`, `public/views/`, `public/index.php`) i sekcja `autoload` w `composer.json` są zgodne 1:1 z instrukcjami z Laboratorium 2 (`autoload-dev` i `require-dev` z PHPUnit doszły w Laboratorium 14), z wyjątkiem zmian wymaganych przez wspólny layout z Laboratorium 5 (opisanych niżej). Composer jest w obrazie PHP od Laboratorium 1, a `.gitignore` już zawierał wpis `vendor/`, który obejmuje `/vendor/` z instrukcji.

Kontrolery `SecurityController`, `VenueController` i `HostController`, widoki PoGodzinach i katalog `public/views/partials/` powstały w ramach zadań 2 i 3 z Laboratorium 2 (własny kontroler, trasy, szablony widoków z prototypu). Pliki z instrukcji nie zostały zmienione – w `public/index.php` doszły tylko nowe trasy i instrukcje `use`. Wyjątkiem jest widok `not-found.html.php`: zadanie 4 z Laboratorium 4 wymaga nawigacji dołączanej do każdego widoku, więc dostał wspólny nagłówek, stopkę i klasy układu strony z komunikatem; jego treść (nagłówek „404”, zdanie i link na stronę główną) jest taka sama jak w instrukcji. Nazwy `SecurityController` i `login.html.php` są takie same jak w Laboratorium 9, w którym powstaje logowanie.

Style z Laboratorium 3 korzystają z przykładów z instrukcji (zmienne w `:root`, `box-sizing`, typografia, linki, `:focus-visible`, Flexbox i Grid, `min()`, `clamp()`, media query `min-width: 48rem`) z wartościami z prototypu. Świadome różnice:

- obrys fokusu ma pełny kolor marki zamiast `color-mix(in srgb, var(--color-brand) 45%, white)` – jaśniejszy kolor miał na kremowym tle kontrast tylko 1,7:1, a pełny ma 4,4:1;
- linki po najechaniu zmieniają kolor na ciemniejszy (jak w prototypie) zamiast `opacity: 0.8`;
- ramki pól formularza są ciemniejsze niż w prototypie (`#8A837C`), żeby pole było widoczne na tle z kontrastem co najmniej 3:1;
- oprócz breakpointu 48rem jest drugi, 64rem, bo dwie kolumny logowania potrzebują więcej miejsca.

Motyw z Laboratorium 5 korzysta 1:1 z kodu instrukcji: skrypt w `<head>`, znaczniki i style przełącznika `.theme-toggle`, `public/js/theme.js` oraz nazwy tokenów (`--color-bg`, `--color-primary`, `--color-focus`, `--shadow-soft` … – tokeny z Laboratorium 3 zostały do nich przemianowane). Świadome różnice:

- instrukcja zakłada wspólny `public/views/layout.html.php` z `<?= $content ?>`, którego projekt wcześniej nie miał – powstał, a `AppController::render()` buforuje widok i dołącza layout; widoki z Laboratorium 2 straciły przez to własne `<!doctype>`, `<head>` i `<body>` (treść bez zmian);
- przełącznik używa ikon Font Awesome (`fa-moon`, `fa-sun`), więc layout dołącza Font Awesome 6.7.2 z cdnjs;
- wartości tokenów pochodzą z palety PoGodzinach, nie z projektu referencyjnego; `--color-focus` jest pełnym kolorem zamiast koloru z 35% krycia (ten miał na tle kontrast poniżej 3:1), a `--color-primary` jest taki sam w obu motywach, bo biały tekst na `#B4532A` ma 5:1;
- ogólnej reguły `button { background: var(--color-primary) }` z kroku 4 nie dodano – przyciski są stylowane klasami (`.button`, `.theme-toggle`), a reguła zmieniłaby też np. przycisk wyszukiwarki;
- przełącznik ma `position: fixed` (wariant z instrukcji) na wszystkich stronach – nagłówek zostawia mu miejsce z prawej strony.
- layout dołącza `style.css`, arkusz widoku i `theme.js` z czasem zmiany pliku w adresie (`?v=…`, `filemtime()`), bo bez tego przeglądarka po zmianie CSS potrafi długo używać starej wersji z pamięci podręcznej (np. przycisk „Wyloguj się” wyglądał jak domyślny przycisk systemowy).

Materiały Laboratorium 6 omawiają podstawy PHP i programowanie obiektowe, ale nie zawierają kodu formularzy, więc jego struktura (`src/forms/`, klasa abstrakcyjna `Form`, stałe klas, dziedziczenie) jest własnym rozwiązaniem. Elementy z późniejszych instrukcji użyte wcześniej, żeby nie zmieniać ich potem:

- `isPost()` i `redirect()` w `AppController` oraz wzorzec jednej akcji dla `GET` i `POST` są 1:1 z Laboratorium 9;
- wylogowanie miało trasę `POST /logout`, akcję `SecurityController::logout()` i przycisk w formularzu z Laboratorium 9, zanim powstała sesja; token CSRF i czyszczenie sesji doszły razem z resztą Laboratorium 9 (opis niżej);
- rejestracja ma pola i reguły z Laboratorium 9 (`email`, `password`, `passwordConfirmation`, hasło co najmniej 8 znaków), sprawdzane w klasie `RegisterForm` zamiast w kontrolerze; doszła zgoda na regulamin z projektu interfejsu, a zamiast `name` są dwa pola (opis niżej);
- lista błędów w `partials/form-errors.html.php` powstała z bloku z Laboratorium 9, a klasa `auth-form__errors` jest zastąpiona wspólną `form-errors`, bo lista działa w każdym formularzu;
- błędy walidacji dostają status 422, podczas gdy kod z Laboratorium 9 zwraca wtedy domyślne 200;
- katalog `src/forms/` i wpis w `composer.json` naśladują konwencję `src/models/` i `src/repositories/` z Laboratorium 7.

Laboratorium 7 jest wykonane na tabeli `reservations` zamiast `projects`, a potem rozszerzone na cały schemat aplikacji (konta, słowniki, lokale z celami, udogodnieniami i oknami, firmy i wnioski – skrypty 02–08, zaprojektowane według przepisu z wykładu: zakres danych, grupowanie, klucz główny, dane atomowe, zależności przechodnie, relacje) z diagramem ERD jako blok Mermaid `erDiagram` zamiast ramki z instrukcji – przykład z projektami został usunięty razem z kodem z Laboratorium 2, a rezerwacje mają w aplikacji działające akcje dla wszystkich statusów. Jak w instrukcji są: `src/Database.php` (1:1), skrypty w `database/` (polecenie `psql` z instrukcji nadal działa), typy i ograniczenia tabeli (`GENERATED ALWAYS AS IDENTITY`, `NOT NULL`, nazwane `CHECK`, `TIMESTAMPTZ` z `DEFAULT CURRENT_TIMESTAMP`), model z konstruktorem i getterami, metody repozytorium (`findAll`, `find`, `save` z `RETURNING id`, `update`, `delete`, `mapRowTo…`) oraz wpisy `App\Model\` i `App\Repository\` w `composer.json`. Świadome różnice:

- `config.php` czyta użytkownika, hasło i nazwę bazy ze zmiennych `POSTGRES_*` (z `.env`, przekazanych usłudze `php` w `docker-compose.yaml`) zamiast stałych `'docker'` – instrukcja sama zaleca to dla prawdziwej aplikacji, a `.env` z Laboratorium 1 ma już te wartości. Wartości ze zmiennych wymagają `define()`, bo `const` przyjmuje tylko wyrażenia znane przed uruchomieniem; `DB_HOST` i `DB_PORT` zostały stałymi z instrukcji;
- usługa `db` zostaje z Laboratorium 1 (obraz z `docker/db/Dockerfile`, port 5433, dane z `.env`); z bloku z Laboratorium 7 doszły wolumen na dane (podpięty zadeklarowany już `pg-data` zamiast nowego `postgres_data`) i `healthcheck` z `pg_isready` dla użytkownika i bazy z `.env`; katalog skryptów startowych (`/docker-entrypoint-initdb.d`) wskazuje na `database/` zamiast pustego `docker/db/` z Laboratorium 1, żeby `docker compose up` na pustej bazie od razu tworzył schemat i dane demonstracyjne zamiast ręcznego uruchamiania skryptu z kroku 4;
- repozytorium tworzy kontroler w konstruktorze, jak w Laboratorium 9 (`$this->users`), a nie `index.php` (krok 10) – router tworzy kontrolery bez argumentów; `UserRepository` od Laboratorium 12 przez `getInstance()`;
- repozytorium ma dodatkowo `findByStatus()` dla panelu gospodarza, a listę kolumn odczytu trzyma raz w stałej `SELECT` zamiast w każdej metodzie; `update()` zmienia tylko status, bo aplikacja nie edytuje innych pól wysłanej prośby; `delete()` jest zgodnie z zadaniem 5 (CRUD), ale aplikacja go nie wywołuje – anulowanie zmienia status, żeby historia rezerwacji została;
- model `Reservation` ma obok `setId()` z instrukcji `setStatus()`, bo anulowanie zmienia status przed `update()`; akceptacja i odrzucenie (Laboratorium 11) zmieniają status jednym `UPDATE` w `decidePendingForHost()`;
- tabela ma jeden dodatkowy indeks (`status`, filtr panelu gospodarza) zamiast dwóch – żadne zapytanie nie sortuje po `created_at`;
- `venue_id` i `purpose` dostają klucze obce dopiero w skrypcie `07` (tabela z instrukcji powstaje przed lokalami i słownikiem celów, a `CHECK` z listą celów zastępuje klucz obcy do słownika), a `user_id` – w skrypcie `10`, który wcześniejszym rezerwacjom przypisał konto Piotra Nowaka (przed logowaniem aplikacja działała jako to konto);
- poza `ReservationRepository` z instrukcji ten sam wzorzec (stała `SELECT`, `prepare()` / `execute()`, `mapRowTo…()` z `FETCH_ASSOC`, model z konstruktorem i getterami) mają repozytoria lokali, kont, wniosków i słowników; zapytania odczytu łączą tabele `JOIN`-ami, żeby widok dostał np. nazwę lokalu i imię najemcy w jednym zapytaniu;
- tabela `users` z Laboratorium 9 ma `first_name` i `last_name` zamiast jednej kolumny `name` (dane atomowe z przepisu); dlatego rejestracja ma dwa pola, `firstName` i `lastName`, zamiast jednego `name`;
- skrypt testowy z kroku 11 (`var_dump`) nie trafił do repozytorium – zapis i odczyt sprawdzono formularzami aplikacji i w `psql`;
- tabela `users` ma kolumny i unikalny indeks e-maila 1:1 z Laboratorium 9 (`BIGSERIAL`, `TIMESTAMP`), a dodane kolumny (`is_host`, `is_admin`, `blocked_at`, `last_seen_at`) używają `TIMESTAMPTZ` jak reszta schematu; tabela powstała wcześniej niż logowanie, bo lokale, rezerwacje i wnioski potrzebują właściciela.

Laboratorium 8 (mapowanie wyników zapytań na obiekty) nie ma listy zadań. Repozytoria mapują wiersze ręcznie, jak pierwszy przykład z instrukcji: `FETCH_ASSOC` daje tablicę, a metoda `mapRowTo…()` tworzy z niej model przez konstruktor; widoki korzystają tylko z getterów. Modele to encje w rozumieniu instrukcji (mają `id`, zmieniają status). `FETCH_CLASS` nie jest używany – omija konstruktor i wymaga publicznych właściwości, a modele mają prywatne, typowane pola. Przykład „obiekt = dane + logika” z instrukcji to w projekcie `Occupancy`: `ReservationRepository::findOccupancy()` zamienia wiersze zapytania o zajęte godziny na obiekt, a jego metody `freeSeats()` i `freeSeatsInHours()` liczą wolne miejsca – z tej samej logiki korzysta walidacja w `ReservationForm` i widok strony lokalu.

Laboratorium 9 (logowanie i sesja) jest przeniesione 1:1 w tych miejscach: blok sesji w `public/index.php` (od Laboratorium 12 `'secure' => true` zamiast `$isHttps` – Security Bingo D3), metody `requireLogin()`, `csrfToken()` i `isCsrfTokenValid()` w `AppController`, ukryte pole tokenu (`partials/csrf-field.html.php`), klucze `$_SESSION` z `session_regenerate_id(true)` oraz akcja `logout()`; z akcji `register()` – kolejność kroków (token, walidacja, sprawdzenie e-maila, `password_hash()`, `create()` z `RETURNING id`, przekierowanie na logowanie – od Laboratorium 12 hash jest liczony przed sprawdzeniem e-maila, opis niżej) i komunikaty błędów; tabela `users`, trasy, `isPost()` i `redirect()` były już wcześniej. Świadome różnice:

- logowanie i rejestracja przechodzą przez `LoginForm` i `RegisterForm` (walidacja i 422 jak w pozostałych formularzach) zamiast zmiennych z `$_POST` w kontrolerze; zły e-mail lub hasło dają 422 zamiast 200 (zajęty adres – od Laboratorium 12 przekierowanie jak przy nowym koncie), a brak tokenu – 403 jak w instrukcji;
- `UserRepository::create()` przyjmuje imię i nazwisko osobno (kolumny `first_name`, `last_name`); naruszenie unikalnego indeksu przy zapisie kontroler łapie i kończy rejestrację jak dla zajętego adresu – instrukcja zaleca obsłużyć je jako wyjątek z bazy, ale nie podaje kodu;
- `findByEmail()` z Laboratorium 7 zwraca model `User` bez hasha, a hash czyta osobna metoda `findPasswordHash()` – model trafia do każdego widoku, więc nie powinien nieść hasha;
- po zalogowaniu przekierowanie prowadzi do `/venues` (Odkrywaj) zamiast `/projects`, a `user_name` w sesji to imię i nazwisko z dwóch kolumn;
- zablokowane konto nie zaloguje się (403 z komunikatem po poprawnym haśle), a `currentUser()` usuwa z sesji konto zablokowane albo usunięte w trakcie sesji – instrukcja nie ma blokady kont;
- obok `requireLogin()` z instrukcji jest `loggedInUser()`, które po `requireLogin()` zwraca model konta (albo przekierowuje na logowanie, gdy konto straciło sesję); role sprawdzają `requireHost()` w `HostController` (przekierowanie do wniosku) i `requireAdmin()` w `AdminController` (403) – instrukcja zostawia role na kolejne etapy;
- poza logowaniem, rejestracją i wylogowaniem token sprawdza jedna metoda `requireCsrfToken()` wywoływana na początku każdej akcji formularza przyjmującej `POST` (6 akcji) i kończąca żądanie stroną 403, zamiast powtarzania warunku z instrukcji w każdej z nich (endpointy `POST` z Laboratorium 11 – `/api/host/requests/{id}`, `/api/admin/…`, `/api/venues/{id}/reservations` i `/api/reservations/{id}/cancel` – sprawdzają token z nagłówka `X-CSRF-Token` w `requireValidCsrfToken()` i odpowiadają 403 w JSON);
- token z formularza czyta `postedCsrfToken()` zamiast `(string) ($_POST['csrfToken'] ?? '')` z instrukcji – tablica w żądaniu (`csrfToken[]=x`) dawała przy rzutowaniu ostrzeżenie, które `index.php` zamienia na stronę 500;
- kod kończenia sesji z `logout()` (czyszczenie `$_SESSION`, usunięcie ciasteczka, `session_destroy()`) jest w `AppController::endSession()`, bo korzysta z niego też usunięcie konta; `logout()` wywołuje go po sprawdzeniu tokenu, więc kroki wylogowania się nie zmieniły;
- zmiany hasła i usunięcia konta instrukcja nie opisuje – używają tych samych funkcji co logowanie i rejestracja (`password_verify()` dla aktualnego hasła, `password_hash()` dla nowego, `session_regenerate_id(true)` po zmianie hasła); konta administratora nie da się usunąć;
- `$csrfToken` dostaje każdy widok z `render()` (instrukcja pozwala przekazać go do layoutu z kontrolera), bo przycisk wylogowania jest w nagłówku na każdej stronie;
- zalogowany, który otworzy `/login` albo `/register`, wraca do Odkrywaj, a przy logowaniu zapisuje się `last_seen_at` (ostatnie logowanie w panelu użytkowników) – instrukcja tego nie ma.

Laboratorium 10 (JavaScript – podstawy) nie zawiera kodu do przeniesienia ani listy zadań – omawia dołączanie skryptów, `querySelector`, `getElementById`, zdarzenia (`submit`, `change`, `focus`, `blur` …) i atrybut `defer`. Zgodnie z instrukcją `form-validation.js` leży w `public/js` i jest dołączany w `<head>` z `defer`, więc działa dopiero po wczytaniu całego HTML. Różnice:

- skrypty stron `add-venue.js` i `map.js` zostają na końcu swoich widoków z `defer`, bo muszą się wykonać po `mapbox-gl.js` z CDN, i są wczytywane tylko na stronach, które ich potrzebują; `theme.js` zostaje na końcu `<body>` jak w Laboratorium 5; `reservation.js` i `char-count.js` przeszły w Laboratorium 11 do `$scripts` w `<head>` razem z `users.js`, `decisions.js` i `reservations.js` (opis niżej);
- zamiast `innerHTML` z instrukcji lista błędów powstaje z `createElement()` i `textContent`, żeby tekst nigdy nie stał się kodem HTML;
- reguła `:hover` pól miała większą szczegółowość niż `[aria-invalid="true"]`, więc błędne pole po najechaniu myszą traciło czerwoną ramkę – reguła błędu obejmuje teraz także `:hover`.

Laboratorium 11 (Fetch API) – część backendowa jest przeniesiona 1:1: metody `patch()` i `delete()` w `Routing`, `json()` i `noContent()` w `AppController`, trzy trasy `/api/users` oraz `UserApiController` z instrukcji (kody odpowiedzi, zakaz zablokowania i usunięcia własnego konta, odczyt JSON z `php://input`, token CSRF z nagłówka `X-CSRF-Token`). Ze strony panelu przeniesione są: akcja `users()` i trasa `GET /admin/users`, szkielet widoku `admin-users` z atrybutami `data-users-panel`, `data-endpoint` i `data-csrf-token`, pętla `$scripts` w layoucie, `users.js` (funkcje `createIcon()`, `createActionButton()`, `createUserRow()`, `renderUsers()`, `readError()`, `loadUsers()`, `deleteUser()`, `toggleBlocked()`, jeden nasłuch kliknięć na liście) i `users.css`. Różnice backendu wynikają ze schematu bazy z wcześniejszych laboratoriów:

- krok 3 (kolumny `role` i `is_blocked`, `$_SESSION['user_role']`) nie został wykonany – tabela `users` ma już `is_admin`, `is_host` i `blocked_at`, a druga kopia tych samych informacji groziłaby niezgodnością danych; pola `name`, `role` (`user` albo `host`) i `isBlocked` z kontraktu JSON składa `SELECT` w `UserRepository::findAllForAdmin()` z `first_name`, `last_name`, `is_host` i `blocked_at`, a mapowanie wierszy na tablicę jest z instrukcji (filtry, `prepare()` i dwa dodatkowe pola opisuje lista różnic strony panelu niżej);
- `setBlocked()` zapisuje czas blokady w `blocked_at` zamiast `is_blocked` (`COALESCE` zostawia czas pierwszej blokady), a `delete()` to istniejąca metoda z usuwania konta, która zwraca teraz `bool` jak w instrukcji; obie pomijają konta administratorów (`AND NOT is_admin`), więc – jak w dotychczasowym panelu – administratora nie ma na liście, a próba jego blokady lub usunięcia daje 404;
- `requireAdminApi()` sprawdza rolę konta wczytanego z bazy przy każdym żądaniu (`currentUser()`), a nie rolę zapisaną w sesji przy logowaniu – odebranie roli albo blokada działa od razu, a gość dostaje 403 w JSON zamiast przekierowania na logowanie;
- kontroler bierze połączenie z `$this->database()` jak pozostałe kontrolery projektu (instrukcja dopuszcza to w kroku 7), a nie z `(new Database())->connect()`;
- blokadę przy logowaniu z kroku 3 projekt miał już od Laboratorium 9 (403 po poprawnym haśle).

Różnice strony panelu:

- `users()` sprawdza rolę przez `requireAdmin()` projektu (rola z bazy przy każdym żądaniu): gość dostaje 303 na `/login`, a inne konto wspólną stronę błędu 403 – zamiast `$_SESSION['user_role']` i widoku `forbidden` (instrukcja dopuszcza wspólny mechanizm stron błędów); kontroler przekazuje `'stylesheet' => 'users'` (jeden arkusz widoku z `?v=` jak na pozostałych stronach) zamiast `'stylesheets' => ['/css/users.css']`, tytuł strony w konwencji projektu, listę grup i komunikat statusu;
- widok ma wspólny nagłówek, stopkę i `<main class="page stack">`, komunikat statusu (po odebraniu roli gospodarza), notkę `<noscript>`, wyszukiwarkę i przyciski grup; przycisk „Odśwież” i nadtytuł mają wspólne klasy (`button button--outline`, `muted`);
- pętla `$scripts` w `<head>` przepuszcza adres przez `$asset()`, które dopisuje `?v=` z czasem zmiany pliku – przyjmuje więc tylko pliki z `public/js`; korzystają z niej `users.js`, `decisions.js`, `reservations.js` oraz przeniesione do niej `reservation.js` i `char-count.js` (`add-venue.js` i `map.js` zostają na końcu widoków, bo muszą się wykonać po `mapbox-gl.js`);
- `findAllForAdmin()` zwraca dodatkowo `hasPendingApplication` i `lastSeenAt`, żeby panel zachował status „Wniosek w toku” i datę ostatniego logowania z dawnej tabeli kont w `/admin`; przyjmuje frazę i grupę, które sprawdza istniejący `UserFilterForm` (400 w JSON), dlatego używa `prepare()` z parametrami zamiast `query()`; kolejność (`ORDER BY id`) jest z instrukcji;
- `createUserRow()` używa wspólnych klas `.card`, `.badge--*` i `.actions`; zamiast surowej roli pokazuje plakietki Najemca i Gospodarz, a zamiast „Zablokowany” – status z trzech stanów z ikoną (Zablokowane, Wniosek w toku, Aktywne) ustawiany przez `showStatus()`; dochodzą e-mail jako `.muted`, linia „Ostatnie logowanie: …” (`Intl.DateTimeFormat`, strefa `Europe/Warsaw`) i atrybuty `data-user-name` i `data-pending-application` – odpowiedź `PATCH` ma tylko `id` i `isBlocked`, więc „Wniosek w toku” po odblokowaniu `toggleBlocked()` odczytuje z wiersza;
- `loadUsers()` dopisuje do adresu frazę i grupę (`URLSearchParams`), a licznik `latestRequest` sprawia, że gdy administrator szybko kliknie dwie grupy, starsza odpowiedź nie nadpisze nowszej; wyszukiwarka (po Enter) i przyciski grup wywołują `loadUsers()`;
- po żądaniu fokus wraca na przycisk, który był wyłączony na czas żądania (`restoreFocus()`), a po usunięciu wiersza przechodzi na kosz sąsiedniego wiersza albo „Odśwież” – inaczej obsługa klawiaturą zaczynałaby się od początku strony; fokus nie jest przenoszony, gdy w czasie żądania użytkownik przeszedł do innego elementu;
- gdy w czasie blokady albo usuwania lista została pobrana na nowo (np. kliknięcie grupy), wiersz z kliknięcia nie jest już na stronie (`row.isConnected`), więc `toggleBlocked()` i `deleteUser()` pobierają listę jeszcze raz zamiast zmieniać niewidoczny wiersz;
- `confirm()` przy usuwaniu podaje imię i nazwisko i ostrzega, że z kontem znikną jego rezerwacje, wnioski i lokale, także rezerwacje innych osób w tych lokalach (`ON DELETE CASCADE`), zamiast „Czy na pewno usunąć tego użytkownika?”;
- przy błędzie sieci status pokazuje polskie teksty zastępcze z instrukcji (`messageFor()`): w wyrażeniu `error.message ?? …` z instrukcji tekst zastępczy nigdy nie jest użyty, bo błąd `fetch` zawsze ma komunikat, więc na polskiej stronie pojawiłoby się angielskie „Failed to fetch”;
- „Odbierz rolę gospodarza” (instrukcja go nie ma) zostaje formularzem `POST`, który buduje `users.js` z tokenem z `data-csrf-token`, i trafia na nową trasę `POST /admin/users/{id}/revoke-host`; dawna trasa `POST /admin/users/{id}` z blokadą i odblokowaniem zniknęła, więc blokada ma jedną drogę (`PATCH`), a `PATCH` na już zablokowanym koncie daje 200 jak w instrukcji (dawny formularz dawał 409);
- w `users.css` stałe kolory z instrukcji (`#b42318`, `#fff`, `#d9dee8`) są zmiennymi motywu (`--color-danger-text`, `--color-surface`, obramowanie z `.card`), więc panel działa też w motywie ciemnym; przyciski ikon mają tło i obramowanie ze zmiennych zamiast systemowych; `.user-row` się zawija, a blok z danymi ma `min-width: 0` (360 px); `display: flex` i odstęp akcji daje wspólna klasa `.actions`;
- wspólna reguła wybranego filtra w `style.css` obejmuje też `.chip[aria-pressed="true"]`, bo grupy są teraz przyciskami, a nie linkami.

Względem prototypu i dawnej tabeli kont w `/admin` lista użytkowników to karty zamiast tabeli, blokada to ikona kłódki zamiast przycisku „Zablokuj” / „Odblokuj” (jak w kodzie instrukcji), ostatnie logowanie ma datę zamiast „dziś 9:40”, konta są ułożone według numeru zamiast ostatniej aktywności, nie ma kółka z inicjałami, a fraza i grupa nie są zapisywane w adresie strony.

Decyzje gospodarza o prośbach (instrukcja ich nie ma) to drugi przykład z Laboratorium 11 – żądanie `POST` przez `fetch()`, które wysyła dane w JSON-ie i zmienia stan w bazie bez przeładowania strony. Zbudowane są jak blokada z instrukcji (`block()` i `toggleBlocked()`), z tymi różnicami:

- endpoint ma własny kontroler `HostRequestApiController` i trasę `POST /api/host/requests/{id}` zamiast `PATCH`, bo decyzja nie jest częściową zmianą jednego pola, tylko czynnością (akceptacja albo odrzucenie); `requireValidCsrfToken()` jest kopią metody z `UserApiController` (w instrukcji jest prywatna), a `requireHostApi()` odpowiada jak `requireAdminApi()` – 403 w JSON zamiast przekierowania z `requireHost()`, za którym `fetch()` by poszedł i dostał stronę HTML z kodem 200;
- `ReservationRepository::decidePendingForHost()` zmienia status jednym `UPDATE` z warunkiem `status = 'pending'` i lokalem tego gospodarza i zwraca, czy zmienił wiersz (`rowCount()`, jak `setBlocked()`), zamiast odczytu i zapisu modelu – druga decyzja o tej samej prośbie (np. z drugiej karty) daje 404;
- lista próśb jest nadal renderowana w PHP; JavaScript tylko wysyła decyzję i po poprawnej odpowiedzi usuwa wiersz, zmienia licznik i komunikat w akapicie `role="status"` (stan zapisywania, sukcesu i błędu); dawna trasa formularza `POST /host/requests/{id}` (`HostController::decideRequest()`) i komunikaty `?status=request-accept` / `request-reject` zniknęły, więc decyzja ma jedną drogę, a bez JavaScriptu karta pokazuje notkę `<noscript>`;
- po decyzji fokus idzie na nagłówek karty, a nie na ten sam przycisk sąsiedniego wiersza jak kosz w `deleteUser()` – tam chroni przed tym `confirm()`, a tu kolejny Enter albo drugie kliknięcie podwójnego kliknięcia zdecydowałoby o następnej prośbie, więc nasłuch pomija też kliknięcia z `event.detail` równym 2 i więcej; polskie teksty zastępcze błędów działają jak w `users.js`; przyciski wyłączone na czas żądania są przygaszone (`.button:disabled` w `style.css`, jak `.user-action:disabled` z instrukcji); reguła czerwonego komunikatu przeszła z `users.css` do `style.css` (`.fetch-status.is-error`), bo korzystają z niej obie strony.

Decyzje administratora o wnioskach o rolę gospodarza i o lokalach (instrukcja ich też nie ma) działają tak samo jak decyzje gospodarza, z tymi różnicami:

- endpointy mają kontroler `AdminApiController` z trasami `POST /api/admin/applications/{id}` i `POST /api/admin/venues/{id}` (`POST` z tego samego powodu co u gospodarza); `requireAdminApi()` i `requireValidCsrfToken()` to kopie metod z `UserApiController` (w instrukcji są prywatne), a `readDecision()` czyta pole `decision` z JSON-a (400 albo 422) w jednym miejscu dla obu akcji;
- `HostApplicationRepository::approve()` i `reject()` oraz `VenueRepository::decidePending()` zmieniają tylko oczekujący wiersz (`WHERE status = 'pending'`) i zwracają, czy go zmieniły, zamiast odczytu modelu, sprawdzenia statusu i zapisu – druga decyzja (np. z drugiej karty albo od drugiego administratora) daje 404, a zatwierdzenie nadaje rolę tylko wtedy, gdy wniosek naprawdę zmienił status (`RETURNING user_id`); przez to zniknęły nieużywane już `HostApplicationRepository::find()`, `HostApplication::isPending()`, `Venue::setStatus()` i `VenueRepository::update()`;
- dawne trasy formularzy `POST /admin/applications/{id}` i `POST /admin/venues/{id}` (`AdminController::decideApplication()` i `decideVenue()`) oraz komunikaty `?status=application-…` / `venue-…` zniknęły, więc decyzja ma jedną drogę; bez JavaScriptu karty pokazują notkę `<noscript>`;
- `host-requests.js` stał się `decisions.js`: obsługuje każdy blok `[data-decisions]` na stronie (w Panelu administratora są dwa); adres API i token już wcześniej były w `data-endpoint` i `data-csrf-token`, a komunikaty po decyzji przeszły ze stałej `messages` w skrypcie (klucze według statusu z odpowiedzi) do atrybutów `data-message-<decyzja>` bloku – jeden skrypt zamiast dwóch prawie takich samych;
- błąd trafia do jednego komunikatu nad listą, a listy w Panelu administratora (i w Panelu gospodarza na telefonie) nie mają ograniczonej wysokości, więc gdy komunikat jest poza ekranem, skrypt przewija do niego stronę (`scrollIntoView({ block: 'nearest' })`, z odstępem od krawędzi ekranu ze `scroll-margin-top` w `style.css`) – inaczej po kliknięciu niższej pozycji nic by się widocznie nie zmieniło;
- pusty akapit komunikatu zostaje w drzewie dostępności (czytnik ekranu ogłosi tekst wpisany później), więc w sekcji lokali – kolumnie `.stack` z odstępem `gap` – ujemny margines w `admin.css` kasuje drugi odstęp, jaki dokładałby pod nagłówkiem.

Prośby o rezerwację i ich anulowanie (instrukcja ich nie ma) to kolejne żądania `POST` przez `fetch()` – tym razem najemcy. Działają jak decyzje gospodarza, z tymi różnicami:

- endpointy mają kontroler `ReservationApiController` (`create()` i `cancel()`) z trasami `POST /api/venues/{id}/reservations` i `POST /api/reservations/{id}/cancel` (`POST`, bo prośba tworzy rezerwację, a anulowanie jest czynnością); `requireLoggedInApi()` odpowiada gościowi 403 w JSON jak tabela kodów z instrukcji (żądanie bez sesji – 403) zamiast przekierowania z `loggedInUser()`, a `requireValidCsrfToken()` to kolejna kopia metody z `UserApiController`;
- prośbę sprawdza ten sam `ReservationForm` co wcześniej formularz, w tej samej transakcji z blokadą lokalu; `readFormInput()` zamienia liczby z JSON-a na tekst, bo formularz czyta pola jak z `$_POST` (liczba byłaby pustym polem z wartością domyślną); odpowiedź wychodzi dopiero po `commit()` albo `rollBack()`, bo `json()` kończy skrypt; błąd 422 ma poza `error` obiekt `errors` z komunikatami pod nazwami pól, bo formularz ma kilka pól, a skrypt oznacza każde z nich;
- formularz panelu nie ma `action`, `method` ani ukrytego pola tokenu – token jest w `data-csrf-token` jak w pozostałych widokach z Fetch API; wysłanie przechwytuje nasłuch `submit` w `reservation.js`, który działa po walidacji z `form-validation.js` (pomija wysłanie, które ona zatrzymała – `event.defaultPrevented`), a błędy z serwera pokazuje jej funkcjami `renderErrors()` i `markFields()`; bez JavaScriptu przycisk tylko odświeża stronę, a panel pokazuje notkę `<noscript>`. To jedyny formularz, który nie idzie wzorcem Post/Redirect/Get z sekcji „Formularze i obsługa błędów”;
- po 201 formularz znika, a panel pokazuje potwierdzenie (wcześniej komunikat `?status=request-sent` po przekierowaniu); „Wyślij kolejną prośbę” przeładowuje stronę, żeby wolne miejsca uwzględniały wysłaną prośbę;
- przy anulowaniu karta zostaje na liście jako historia, więc `reservations.js` tylko zmienia plakietkę i usuwa przycisk, zamiast usuwać pozycję jak `decisions.js`; anulowanie zostaje odczytem modelu, `setStatus()` i `update()` z Laboratorium 7 (z 409 dla rezerwacji odrzuconej albo anulowanej – wtedy skrypt też usuwa przycisk, a nie zostawia go jak `decisions.js` po błędzie, bo ponowna próba nic nie da), a stałą `CANCELLABLE_STATUSES` z `ReservationController` zastąpiło `Reservation::isCancellable()`, bo statusy sprawdzają teraz widok i endpoint w dwóch kontrolerach;
- dawne trasy formularzy `POST /venues/{id}/reservations` (`VenueController::requestReservation()`) i `POST /reservations/{id}/cancel` (`ReservationController::cancel()`) oraz komunikaty `?status=request-sent` / `cancelled` zniknęły, więc każda akcja ma jedną drogę;
- nieoczekiwany wyjątek w żądaniu do `/api/…` kończy się w `public/index.php` odpowiedzią 500 w JSON zamiast strony HTML (wiersz 500 z tabeli kodów instrukcji: zachowaj bieżący widok i pokaż ogólny błąd), więc skrypty pokazują polski komunikat zamiast „Błąd HTTP 500.”, a szczegóły wyjątku trafiają tylko do logu.

Pinezka z adresu w formularzu lokalu (instrukcja jej nie ma) to żądanie `GET` przez `fetch()` jak lista użytkowników, ale do zewnętrznego API Mapbox, a nie do aplikacji:

- adres zapytania buduje `URLSearchParams` (fraza z pól adresu, `country=pl`, `language=pl`, `limit=1` i publiczny token z `data-token` mapy), bez tokenu CSRF – zapytanie niczego nie zmienia, a sesja aplikacji nie ma tu znaczenia;
- mapa tylko przesuwa się na znaleziony adres, a pinezkę ustawia gospodarz kliknięciem albo przeciągnięciem. Zasady Mapbox mówią, że wyników geokodowania tymczasowego (domyślnego i darmowego) nie wolno przechowywać, a współrzędne pinezki zapisują się w bazie; wyniki stałe (`permanent=true`) są płatne poza darmowym limitem;
- zapytanie idzie po zdarzeniu `change` (po skończeniu edycji pola), a nie `input` przy każdym znaku, i dopiero gdy są ulica, numer budynku i miasto; licznik zapytań pomija odpowiedź na starszy adres, która przyszłaby po nowszej; otwarcie edycji nie wysyła zapytania, więc mapa zostaje przy zapisanej pinezce;
- przy adresie znalezionym dokładnie mapa przybliża się na budynek, przy samej ulicy albo mieście pokazuje szerszą okolicę, a komunikat prosi o ustawienie pinezki ręcznie.

Laboratorium 12 (Security Bingo) – kod z części „Wyjaśnienie” jest przeniesiony 1:1 tam, gdzie pasował do projektu: `getInstance()` z `??=` (D1), `empty($_SERVER['HTTPS'])` (E1), `strlen($email) > 100` (D2), flagi `httponly`, `secure` i `samesite` w `session_set_cookie_params()` (C3, D3, E3), `ini_set('display_errors', 0)` (E4), `error_log("Failed login for $email from IP ".$_SERVER['REMOTE_ADDR'])` (E5), `session_destroy()` (D5) i `strlen($password) < 8` (B4 – jako `mb_strlen()` z Laboratorium 9, żeby polska litera liczyła się jak jeden znak). Pola A1, B1, B2, C1, C2, B3, C3, D4, E2 i C5 projekt spełniał już od Laboratoriów 7–9. Świadome różnice:

- `getInstance()` przyjmuje połączenie PDO – repozytorium od Laboratorium 9 dostaje je w konstruktorze (jedno połączenie na żądanie z `AppController::database()`); konstruktor jest prywatny, więc drugiej instancji nie da się utworzyć przez `new`, a kontrolery i `currentUser()` wołają `getInstance()` zamiast `new UserRepository(…)`;
- zamiast `die("HTTPS required")` jest strona błędu 403 z komunikatem, jak zaleca komentarz w kodzie instrukcji (`requireHttps()` w `SecurityController`); certyfikat samopodpisany (`openssl req -x509`, ważny rok, `CN=localhost` z `subjectAltName` dla `localhost` i `127.0.0.1`) tworzy `docker/nginx/Dockerfile` przy budowaniu obrazu, więc klucz prywatny nie trafia do repozytorium; `nginx.conf` jest kopiowany jako szablon (`/etc/nginx/templates/default.conf.template`), bo przekierowanie potrzebuje portu HTTPS po stronie komputera (`APP_HTTPS_PORT`, domyślnie 8443 – port 443 wymaga na macOS i Linuksie uprawnień administratora), a obraz Nginx podstawia w szablonie tylko zdefiniowane zmienne środowiskowe, więc `$host` i `$request_uri` zostają zmiennymi Nginx;
- adnotacja z A2 to atrybut PHP 8 `#[AllowMethods(['GET', 'POST'])]` (klasa `App\AllowMethods`) nad akcjami `login()`, `register()` i `logout()`, odczytywany przez `ReflectionMethod::getAttributes()` w `Routing::dispatch()`, zanim router utworzy kontroler; adres znanej trasy z inną metodą (np. `PUT /login`, `GET /logout`) dostaje 405 z nagłówkiem `Allow` zamiast dotychczasowego 404; `isGet()` / `isPost()` z przykładu to istniejący wzorzec `isPost()` z Laboratorium 9;
- licznik `$failures` z A4 jest w tabeli `login_attempts` (skrypt `11`), bo zmienna w PHP znika z końcem żądania, a licznik w sesji atakujący zeruje, usuwając ciasteczko; zamiast `sleep(2)` po 5 próbach jest blokada z opisu E5 – po 3 nieudanych próbach dla pary e-mail + IP formularz przez 5 minut odpowiada 429 (liczą się próby z ostatnich 15 minut), bo `sleep()` zajmowałby proces PHP-FPM i nie zatrzymałby równoległych żądań; licznik, hasło i zapis próby idą w transakcji z `pg_advisory_xact_lock()` dla pary e-mail + IP, a dla nieznanego e-maila hasło jest sprawdzane ze stałym hashem (B1 – równy czas odpowiedzi); próba w czasie blokady trafia do logu jako `Locked login`, ale nie do tabeli, żeby nie przedłużać blokady;
- D2 – poza e-mailem do 100 znaków limit ma też hasło: nowe do 72 bajtów, bo bcrypt bierze tylko 72 pierwsze bajty, a resztę pomija bez ostrzeżenia (polska litera zajmuje 2 bajty), a hasło do sprawdzenia (logowanie, aktualne hasło) do 255 bajtów, żeby nie odciąć kont z dłuższym hasłem sprzed tej zmiany; e-mail w rejestracji miał wcześniej limit 255 znaków (długość kolumny), a logowanie nadal go ma, żeby konto z dłuższym adresem sprzed tej zmiany mogło się zalogować; podpowiedzi przy nowym haśle mówią o bajtach, a przeglądarka liczy je przez `TextEncoder` (`data-max-bytes`); nowe hasło z bajtem NUL daje błąd formularza zamiast strony 500, bo `password_hash()` odrzuca je wyjątkiem;
- zajęty adres z C4 kończy się tym samym przekierowaniem na logowanie i tym samym komunikatem co nowe konto (wcześniej 422 z błędem przy polu e-mail); „wysłane instrukcje” z komunikatu instrukcji działają od Laboratorium 13 – właściciel zajętego adresu dostaje e-mail, że konto już istnieje, a komunikat brzmi „Jeśli ten adres nie miał jeszcze konta, zostało założone. Wysłaliśmy wiadomość na podany adres…”; hash hasła jest liczony także dla zajętego adresu, żeby odpowiedź nie przychodziła wyraźnie szybciej; nieużywana już metoda `RegisterForm::rejectTakenEmail()` zniknęła; imię i nazwisko sprawdza `Form::requirePlainText()` (poprawne UTF-8, bez znaków sterujących), bo baza odrzucała taki tekst dopiero przy zapisie nowego konta i strona 500 zdradzałaby wolny adres;
- E2 używa `PASSWORD_DEFAULT` z Laboratorium 9 zamiast `PASSWORD_BCRYPT` – w PHP 8.3 to ten sam bcrypt, a gdy PHP zmieni domyślny algorytm, nowe hashe zmienią się same (kolumna ma 255 znaków);
- E3 – `SameSite=Lax` z Laboratorium 9 zamiast `Strict` z przykładu (plansza dopuszcza oba): przy `Strict` wejście do aplikacji z linku na innej stronie wyglądałoby jak wylogowanie, a formularze i tak chroni token CSRF;
- E4 – poza `ini_set()` w `index.php` te same ustawienia (`display_errors=Off`, `log_errors=On`) są w `docker/php/conf.d/error_reporting.ini`, bo `ini_set()` działa dopiero od początku `index.php`, a nie dla błędu wcześniej ani dla pliku PHP otwartego z pominięciem `index.php`; z tego samego powodu Nginx odpowiada 404 na adresy `/views/…` (szablon otwarty bezpośrednio pokazywał ostrzeżenia ze ścieżką pliku); reguły `/views/` i `\.php$` nie rozróżniają wielkości liter (`~*`), bo system plików macOS i Windows też ich nie rozróżnia – inaczej `/Views/login.html.php` uruchamiał szablon, a `/Index.PHP` trafiał do `location /` i Nginx wysyłał kod źródłowy;
- A3 – poza tym, że `error_log()` nie dostaje hasła, parametry z hasłem i hashem mają atrybut `#[\SensitiveParameter]` (PHP 8.2), bo ślad stosu wyjątku zapisywany w logu przez `index.php` pokazuje argumenty funkcji, a krótkie hasło (do 15 znaków, np. `Demo1234`) byłoby w nim całe;
- B5 – formularz jest obiektem, który widok dostaje razem z wartościami pól i błędami, więc kontroler wywołuje przed `render()` jego metodę `forgetPasswords()`, która czyści hasła; pola haseł w formularzach straciły przez to `readonly`;
- D5 – `$_SESSION = []` z Laboratorium 9 działa tak samo jak `session_unset()` z przykładu, a `endSession()` dodatkowo usuwa ciasteczko sesji;
- A1 i B2 – parametry idą w tablicy do `execute()` (jak w Laboratorium 7) zamiast przez `bindParam()`, a token CSRF jest w polu `csrfToken`, porównywany przez `hash_equals()` (stały czas porównania) i kończy żądanie statusem 403 zamiast `die()` – oba z Laboratorium 9.

Laboratorium 13 (Mailpit) – usługa `mailpit` w `docker-compose.yaml` była już od Laboratorium 1 (ten sam obraz, port `${MAILPIT_PORT:-8025}:8025` i sieć `pg-network` co `php`), a `src/services/MailService.php`, wpis `App\Service\` w `composer.json`, wysyłka po `create()` w `try`/`catch (RuntimeException)` z `error_log()` i statusem `mail=sent|failed` oraz porównanie `mail` z zamkniętą listą są przeniesione z instrukcji. Świadome różnice:

- nazwa projektu zamiast LATO2026 (temat, stopka, `EHLO pogodzinach.local`, nadawca `noreply@pogodzinach.local`);
- stałe `MAIL_*` są w `config.php`, ale przez `define()` ze zmiennych środowiskowych zamiast `const` z wartościami – kryterium oceny wymaga konfiguracji poczty z env, a instrukcja zaleca to dla produkcji; wartości z instrukcji zostały domyślnymi;
- `MailService` ma drugą wiadomość, `sendAccountExistsEmail()`, wysyłaną na zajęty adres (Security Bingo C4 z Laboratorium 12), bo inaczej `mail=sent` pojawiałoby się tylko dla nowego konta i zdradzało, czy adres jest zajęty; link w niej pochodzi z `APP_URL`, a nie z nagłówka `Host` żądania, który ustawia klient;
- router tworzył kontroler przez `new` bez argumentów, więc – jak dopuszcza instrukcja – `public/index.php` przekazuje mu funkcję tworzącą `SecurityController` (`Routing::controllerFactory()`); konstruktor dostaje tylko `MailService`, a repozytoria kontroler bierze dalej z jednego połączenia z bazą na żądanie (`AppController::database()`), bo `UserRepository` jest singletonem z Laboratorium 12, a osobne połączenie z `index.php` dawałoby dwa połączenia w jednym żądaniu;
- przekierowanie ma `status=registered&mail=…` zamiast `registered=1&mail=…`, bo strona logowania pokazuje komunikaty statusu z listy w kontrolerze od Laboratorium 9; ostrzeżenie (`.status-message--warning`) zastępuje wtedy zwykły komunikat i nie mówi „wiadomości powitalnej”, bo zajęty adres dostaje inną wiadomość;
- e-mail powitalny ma imię i nazwisko (`$fullName` z instrukcji), bo formularz rejestracji ma oba pola.

Laboratorium 13 (CRON) – materiały wymieniają zadania CRON wśród tematów laboratorium, ale nie podają kodu, więc rozwiązanie jest własne (opis w sekcji „Zadania CRON”):

- osobna usługa `cron` z obrazu `php` zamiast crontaba na komputerze – działa tak samo na każdym komputerze z Dockerem i ma dostęp do bazy i Mailpit przez sieć `pg-network`;
- prośba, która wygasła, ma nowy status `expired` (skrypt `12-add-reservation-expired.sql`), a nie `cancelled`, bo „Anulowana” znaczy, że najemca sam zrezygnował; Moje rezerwacje pokazują plakietkę „Wygasła”, a komunikaty 404 i 409 z API wymieniają ten przypadek;
- poza 24 h od złożenia wygasa też prośba, której termin już się zaczął – gospodarz nie może już na nią sensownie odpowiedzieć;
- drugie zadanie sprząta tabelę `login_attempts` z Laboratorium 12 (wcześniej w znanych ograniczeniach).

Laboratorium 13 (upload zdjęć) – materiały wymieniają upload plików wśród tematów laboratorium, ale nie podają kodu; rozwiązanie spełnia kryterium 34 (limit rozmiaru, realny MIME, rozszerzenie, unikalna nazwa, w bazie tylko ścieżka) i jest opisane w sekcji „Zdjęcia lokali (upload)”. Laboratorium 13 (streaming wideo) – podobnie bez kodu w materiałach: rolka jest podawana przez PHP z obsługą nagłówka `Range`, a długość i kadr filmu czyta własna klasa `Mp4Inspector` zamiast ffmpeg, którego obraz PHP nie ma (sekcja „Rolki wideo (streaming)”). Rolki „Nagrane tutaj” od najemców zostają na kolejny etap.

Laboratorium 14 (testy) – materiały laboratorium opisują tylko wdrożenie, więc testy są własnym rozwiązaniem według kryterium 31: PHPUnit jako zależność deweloperska (`require-dev`, wersje w `composer.lock`). Polecenie startowe kontenera `php` zostaje `composer dump-autoload`, a nie `composer install`, żeby sam start aplikacji nadal nie potrzebował internetu.

Laboratorium 14 (wdrożenie) – `compose.production.yaml` i `Caddyfile` jak w instrukcji, z różnicami potrzebnymi tej aplikacji: usługi `db`, `cron` i `mailpit` (instrukcja ma tylko Caddy, Nginx i PHP), osobna konfiguracja Nginx bez HTTPS z `fastcgi_param HTTPS on` (inaczej logowanie odrzuca połączenie jako nieszyfrowane) i z prawdziwym IP gościa, wolumeny `vendor`, `uploads` i `reels` zamontowane w kodzie tylko do odczytu (`.:/app:ro` z instrukcji) – dlatego puste katalogi `vendor/`, `public/uploads/` i `storage/` są w repozytorium z plikiem `.gitkeep` – oraz porty Caddy z `.env` (`HTTP_PORT`, `HTTPS_PORT`, domyślnie 80 i 443) do lokalnego testu.

## Znane ograniczenia

Wynikają z konfiguracji z laboratorium, do rozwiązania w kolejnych etapach:

| Ograniczenie | Skutek | Rozwiązanie |
|---|---|---|
| Panel rezerwacji pokazuje dni, godziny i cenę z pierwszego okna każdego trybu | Gdy gospodarz ma kilka okien w jednym trybie (np. miejsca rano i wieczorem), strona lokalu wymienia je w „Ofercie”, ale panel pozwala wybrać godziny tylko z pierwszego; walidacja na serwerze sprawdza okno, które obejmuje wybrany dzień i godzinę | Godziny w panelu zależne od wybranego dnia (np. pobierane przez Fetch API) |
| Formularz lokalu nie zbiera dzielnicy ani udogodnień | Lokale dodane w aplikacji nie mają dzielnicy ani udogodnień, więc ich strona nie ma sekcji „Udogodnienia”; edycja zachowuje te, które są w bazie | Pola dzielnicy i udogodnień w formularzu „Dodaj lokal” i w edycji |
| Brak rolek „Nagrane tutaj” | Najemca nie może dodać rolki po wizycie; jest tylko rolka gospodarza | Osobny etap: upload rolki przez najemcę po potwierdzonej rezerwacji i moderacja administratora |
| Rolka nie jest przekodowywana | Film trafia do gości w oryginalnej jakości (do 50 MB) i musi mieć kodek, który przeglądarka odtworzy (np. H.264) – serwer sprawdza kontener MP4, ale nie kodek | Przekodowanie przez ffmpeg w zadaniu w tle i kilka jakości do wyboru |
| Zdjęcia są zapisywane w oryginale | Duże zdjęcie z aparatu jest wysyłane do każdego gościa w pełnym rozmiarze, a metadane (np. EXIF z lokalizacją) zostają w pliku | Zmniejszenie i ponowne zapisanie obrazu przez GD przy wgrywaniu |
| Kolejności zdjęć nie da się zmienić | Okładką jest najstarsze pozostałe zdjęcie | Przesuwanie zdjęć w formularzu |
| Usunięcie konta gospodarza zostawia pliki zdjęć i rolek | Baza usuwa lokale i wiersze `venue_photos` kaskadowo, ale pliki zostają w `public/uploads/venues/` (dostępne pod dawnym adresem) i w `storage/reels/` (bez wiersza w bazie nikt ich już nie pobierze) | Usuwanie plików w akcji usuwania konta albo zadanie CRON sprzątające pliki bez wiersza w bazie |
| Widoki leżą w katalogu publicznym `public/views/` | Nginx odpowiada na `/views/…` 404 bez względu na wielkość liter (Laboratorium 12), ale reguła dotyczy tylko tego katalogu | Przenieść widoki poza `public/` (np. do `src/views/`) |
| Skrypty `add-venue.js` i `map.js` są dołączane bez czasu zmiany w adresie | Po zmianie skryptu przeglądarka może przez jakiś czas używać starej wersji z pamięci podręcznej (pomaga twarde odświeżenie) – pozostałe skrypty i arkusze mają już `?v=…` | Oba muszą się wykonać po `mapbox-gl.js` z końca widoku, więc dla nich funkcja `$asset()` z layoutu dostępna także w widokach |
| Po błędzie 422 panel rezerwacji pokazuje zajętość z chwili wczytania strony | Gdy ktoś inny zajął w międzyczasie wybrane godziny, panel nadal pokazuje je jako wolne; serwer odrzuca prośbę z komunikatem przy godzinach albo liczbie miejsc (np. „Wolne miejsca w wybranych godzinach: 7.”) | Zwracać w odpowiedzi 422 aktualne wolne miejsca i odświeżać nimi godziny w panelu |
| Wyszukany adres tylko przesuwa mapę | Gospodarz musi sam kliknąć wejście do lokalu – pinezka nie przeskakuje na znaleziony adres, bo darmowego wyniku geokodowania Mapbox nie wolno zapisać | Płatne geokodowanie stałe Mapbox (`permanent=true`) albo usługa, której licencja pozwala zapisać wynik (np. Nominatim z OpenStreetMap, z podpisem źródła) |
| Fraza i grupa w panelu użytkowników nie są zapisywane w adresie strony | Po przeładowaniu strony albo powrocie do niej lista pokazuje znowu wszystkie konta | Zapisywać `q` i `group` w adresie (`history.replaceState()`) i czytać je przy starcie |
| Wiersz zostaje w grupie po zmianie blokady | W grupie „Zablokowani” odblokowane konto jest na liście do następnego pobrania (np. „Odśwież”) | Usuwać wiersz, który przestał pasować do wybranej grupy |
| Certyfikat HTTPS jest samopodpisany | Przeglądarka przy pierwszym wejściu ostrzega o niezaufanym połączeniu, a `curl` wymaga `-k` | Na serwerze certyfikat z zaufanego urzędu (np. Let's Encrypt); lokalnie zaufany certyfikat z `mkcert` |
| Blokada logowania liczy próby dla pary e-mail + IP | Próby z wielu adresów IP i jedno hasło sprawdzane na wielu kontach z jednego adresu nie są ograniczane; lokalnie Docker Desktop podaje aplikacji jeden adres IP dla wszystkich żądań | Dodatkowy limit dla samego adresu IP i CAPTCHA (plansza wymienia ją przy A4) |
| Zadania CRON działają tylko przy włączonym Dockerze | Gdy kontenery są zatrzymane, prośby nie wygasają; po starcie pierwsze uruchomienie (w ciągu 15 minut) nadrabia zaległe | Harmonogram poza komputerem dewelopera, np. na serwerze |
| E-mail jest wysyłany w trakcie żądania rejestracji | Przy wolnym serwerze SMTP rejestracja czeka (do 10 s na połączenie), a nieudanej wysyłki nikt nie ponawia – zostaje tylko wpis w logu | Kolejka zadań wykonywanych w tle z ponawianiem, jak radzi instrukcja |
| E-mail powitalny nie potwierdza adresu | Konto działa od razu, także z adresem, którego właściciel go nie zakładał | Jednorazowy token w linku i stan aktywacji konta |
| Żądanie `HEAD` dostaje 405 | Router porównuje metodę dokładnie, więc `HEAD /login` nie jest traktowane jak `GET` (wcześniej dawało 404) | Traktować `HEAD` jak `GET` w `Routing::dispatch()` |

## Struktura projektu

```
.
├── AGENTS.md             # zasady pracy dla agentów AI w tym repozytorium
├── config.php            # dane połączenia z bazą (ze zmiennych środowiskowych)
├── database/             # numerowane skrypty SQL: schemat (01–07), dane demo (08) i zmiany schematu (09–14), wykonywane przy starcie pustej bazy; export/pogodzinach.sql – eksport całej bazy (pg_dump)
├── docker-compose.yaml   # definicja usług (lokalnie)
├── compose.production.yaml # usługi na produkcji z Caddy (sekcja „Wdrożenie”), Caddyfile – jego konfiguracja
├── .env.example          # wzór zmiennych środowiskowych
├── .dockerignore         # pliki, które nie trafiają do obrazów (.env, .git, vendor/)
├── composer.json         # reguły autoloadingu PSR-4 i PHPUnit jako zależność deweloperska (composer.lock – zablokowane wersje)
├── phpunit.xml           # konfiguracja testów jednostkowych
├── tests/                # testy PHPUnit (App\Tests): formularze, router, odczyt MP4, katalogi tłumaczeń
├── translations/         # katalogi tekstów interfejsu: pl.php i en.php (sekcja „Tłumaczenia”)
├── bin/                  # skrypty zadań CRON (expire-requests.php, cleanup-login-attempts.php)
├── docker/
│   ├── cron/             # crontab usługi cron
│   ├── db/               # obraz PostgreSQL i skrypty startowe bazy
│   ├── nginx/            # obraz i konfiguracja Nginx (HTTPS z certyfikatem samopodpisanym tworzonym przy budowaniu obrazu)
│   └── php/              # obraz PHP-FPM z rozszerzeniami; conf.d/ – ustawienia Xdebug i raportowania błędów
├── public/               # katalog publiczny (document root Nginx)
│   ├── index.php         # Front Controller – jedyny punkt wejścia
│   ├── css/              # arkusze stylów (style.css – wspólny, login.css – logowanie i rejestracja, venues.css – Odkrywaj, venue.css – Lokal, add-venue.css – Dodaj lokal, reservations.css – Moje rezerwacje, host.css – Panel gospodarza, admin.css – Panel administratora, users.css – Użytkownicy, host-application.css – Zostań gospodarzem)
│   ├── js/               # skrypty (theme.js – motyw, form-validation.js – walidacja formularzy, map.js – mapa w Odkrywaj, reservation.js – panel rezerwacji, reservations.js – anulowanie w Moich rezerwacjach, add-venue.js – Dodaj lokal, char-count.js – licznik znaków, users.js – panel użytkowników, decisions.js – decyzje gospodarza i administratora, reels.js – odtwarzanie rolek w Odkrywaj, i18n.js – teksty skryptów w wybranym języku)
│   ├── images/           # obrazy używane w stylach
│   ├── uploads/venues/   # zdjęcia lokali wgrane przez gospodarzy (tworzony przy pierwszym uploadzie, poza repozytorium)
│   └── views/            # layout.html.php i szablony widoków (*.html.php)
├── storage/reels/        # rolki wideo lokali poza katalogiem publicznym – podaje je ReelController (tworzony przy pierwszym uploadzie, poza repozytorium)
│       └── partials/     # wspólne fragmenty widoków (nagłówek, stopka, pola formularzy) i funkcje pomocnicze
├── src/
│   ├── Routing.php       # router: trasy i dopasowanie adresów (App\Routing)
│   ├── AllowMethods.php  # atrybut #[AllowMethods] z dozwolonymi metodami HTTP akcji (App\AllowMethods)
│   ├── Database.php      # połączenie PDO z PostgreSQL (App\Database)
│   ├── Translator.php    # tłumaczenia PL / EN: wybór języka i teksty z translations/ (App\Translator)
│   ├── controllers/      # AppController i kontrolery aplikacji (App\Controller)
│   ├── forms/            # formularze i ich walidacja (App\Form)
│   ├── models/           # modele danych: Venue, VenuePhoto, AvailabilityWindow, Reservation, Occupancy, User, HostApplication (App\Model)
│   ├── repositories/     # zapytania SQL i mapowanie wierszy na modele (App\Repository)
│   └── services/         # MailService – wysyłka poczty przez SMTP, PhotoStorage i ReelStorage – pliki zdjęć i rolek, Mp4Inspector – odczyt filmu MP4 (App\Service)
└── vendor/               # autoloader Composera i PHPUnit po composer install (generowany, poza repozytorium)
```

Przepływ żądania: przeglądarka → `https://localhost:8443` (`http://localhost:8080` przekierowuje na HTTPS) → kontener `server` (Nginx, port 443) → `public/index.php` przekazany przez FastCGI do `php:9000` (PHP-FPM) → router → kontroler → widok → wygenerowany HTML wraca przez Nginx do przeglądarki.

## Zasady developmentu

- Branch dla każdej funkcji (`feature/...`, `fix/...`, `docs/...`).
- Małe, logiczne commity w konwencji `feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`.
- Zmiany trafiają do `main` przez Pull Request z opcją *Create a merge commit* (bez squashowania).
- Sekrety wyłącznie w `.env` – nigdy w repozytorium.

## Autorzy

- Mateusz Janecki – całość projektu
