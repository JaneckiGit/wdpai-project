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
// Adres aplikacji do linków w e-mailach – z konfiguracji, a nie z nagłówka Host żądania, który ustawia klient.
define('APP_URL', rtrim((string) (getenv('APP_URL') ?: 'https://localhost:8443'), '/'));
