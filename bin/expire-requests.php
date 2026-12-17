<?php

declare(strict_types=1);

/*
Zadanie CRON (Laboratorium 13): co 15 minut zamyka prośby o rezerwację, na które gospodarz nie odpowiedział w 24 h
albo których termin już się zaczął – dostają status „Wygasła” i zwalniają miejsca – a najemca dostaje e-mail.
Uruchamia je usługa cron (docker/cron/crontab), ręcznie: docker compose exec cron php bin/expire-requests.php
Odporne na ponowienie: wygasają tylko prośby wciąż oczekujące, więc drugie uruchomienie nic już nie zmienia,
a e-mail idzie tylko raz. Błąd wysyłki trafia do logu i nie cofa zmiany statusu.
*/

use App\Database;
use App\Repository\ReservationRepository;
use App\Service\MailService;

require dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set('Europe/Warsaw');

const RESPONSE_HOURS = 24;

function logLine(string $message): void
{
    echo '[' . date('Y-m-d H:i:s') . '] expire-requests: ' . $message . PHP_EOL;
}

try {
    $reservations = new ReservationRepository((new Database())->connect());
    $expired = $reservations->expirePending(RESPONSE_HOURS);
} catch (Throwable $exception) {
    logLine('BŁĄD ' . $exception->getMessage());
    exit(1);
}

logLine('wygasłe prośby: ' . count($expired) . ($expired === [] ? '' : ' (id ' . implode(', ', array_column($expired, 'id')) . ')'));

$mailer = new MailService();
$failed = 0;

foreach ($expired as $request) {
    try {
        $mailer->sendRequestExpiredEmail(
            $request['email'],
            $request['first_name'],
            $request['venue_name'],
            (new DateTimeImmutable($request['reservation_date']))->format('d.m.Y'),
            $request['start_hour'],
            $request['end_hour'],
        );
    } catch (RuntimeException $exception) {
        $failed++;
        logLine("e-mail o prośbie {$request['id']} nie został wysłany: " . $exception->getMessage());
    }
}

if ($expired !== []) {
    logLine('wysłane e-maile: ' . (count($expired) - $failed) . ', błędy: ' . $failed);
}
