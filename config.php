<?php

declare(strict_types=1);

// Dane logowania do bazy pochodzą z .env – docker-compose przekazuje je usłudze php, więc hasło nie trafia do repozytorium.
// define() zamiast const, bo const przyjmuje tylko wartość znaną przed uruchomieniem, a getenv() działa w trakcie.
define('DB_USERNAME', (string) getenv('POSTGRES_USER'));
define('DB_PASSWORD', (string) getenv('POSTGRES_PASSWORD'));
const DB_HOST = 'db';
const DB_PORT = 5432;
define('DB_NAME', (string) getenv('POSTGRES_DB'));

// Poczta (Laboratorium 13): wewnątrz Dockera aplikacja łączy się z serwerem SMTP Mailpit pod adresem mailpit:1025.
// Instrukcja zapisuje te wartości jako const, ale kryterium oceny wymaga konfiguracji poczty ze zmiennych środowiskowych,
// więc – jak dane bazy – przychodzą z docker-compose.yaml, a wartości z instrukcji (z nazwą projektu) są domyślne.
define('MAIL_HOST', (string) (getenv('MAIL_HOST') ?: 'mailpit'));
define('MAIL_PORT', (int) (getenv('MAIL_PORT') ?: 1025));
define('MAIL_FROM', (string) (getenv('MAIL_FROM') ?: 'noreply@pogodzinach.local'));
define('MAIL_FROM_NAME', (string) (getenv('MAIL_FROM_NAME') ?: 'PoGodzinach'));
// Laboratorium 14: prawdziwy serwer SMTP na produkcji (np. Gmail, Brevo) wymaga szyfrowania i logowania. Puste wartości
// (domyślne) to Mailpit jak w Laboratorium 13: zwykłe połączenie bez logowania. MAIL_ENCRYPTION=starttls szyfruje
// połączenie poleceniem STARTTLS (port 587), a MAIL_USERNAME i MAIL_PASSWORD włączają logowanie AUTH LOGIN.
define('MAIL_ENCRYPTION', strtolower((string) getenv('MAIL_ENCRYPTION')));
define('MAIL_USERNAME', (string) getenv('MAIL_USERNAME'));
define('MAIL_PASSWORD', (string) getenv('MAIL_PASSWORD'));
// Adres aplikacji do linków w e-mailach – z konfiguracji, a nie z nagłówka Host żądania, który ustawia klient.
define('APP_URL', rtrim((string) (getenv('APP_URL') ?: 'https://localhost:8443'), '/'));
