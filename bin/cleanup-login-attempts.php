<?php

declare(strict_types=1);

/*
Zadanie CRON (Laboratorium 13): raz na dobę usuwa nieudane próby logowania starsze niż 15 minut – okno, w którym
SecurityController liczy próby do blokady (Security Bingo A4). Starsze wiersze nie wpływają już na blokadę, a bez
sprzątania tabela login_attempts rosłaby bez końca. Odporne na ponowienie: drugie uruchomienie nie ma czego usunąć.
Ręcznie: docker compose exec cron php bin/cleanup-login-attempts.php
*/

use App\Controller\SecurityController;
use App\Database;
use App\Repository\LoginAttemptRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set('Europe/Warsaw');

try {
    $deleted = (new LoginAttemptRepository((new Database())->connect()))->deleteOlderThan(
        SecurityController::FAILED_LOGIN_WINDOW_MINUTES,
    );
} catch (Throwable $exception) {
    echo '[' . date('Y-m-d H:i:s') . '] cleanup-login-attempts: BŁĄD ' . $exception->getMessage() . PHP_EOL;
    exit(1);
}

echo '[' . date('Y-m-d H:i:s') . "] cleanup-login-attempts: usunięte próby: {$deleted}" . PHP_EOL;
