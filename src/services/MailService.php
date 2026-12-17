<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

require_once dirname(__DIR__, 2) . '/config.php';

/*
Laboratorium 13: wysyłka poczty przez SMTP bez biblioteki – kod z instrukcji z nazwą projektu zamiast LATO2026.
Serwis otwiera gniazdo do serwera SMTP (lokalnie Mailpit), po każdym poleceniu sprawdza kod odpowiedzi i przy błędzie
rzuca RuntimeException, którą kontroler zapisuje w logu. Kontroler nie zna poleceń SMTP.
*/
final class MailService
{
    public function sendWelcomeEmail(string $to, string $fullName): void
    {
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Nieprawidłowy adres odbiorcy.');
        }

        $safeName = str_replace(["\r", "\n"], ' ', trim($fullName));
        $subject = 'Witaj w PoGodzinach';
        $body = "Cześć {$safeName},\r\n\r\n"
            . "Twoje konto zostało utworzone.\r\n"
            . "To jest testowy e-mail wysłany lokalnie do Mailpit.\r\n\r\n"
            . "Pozdrawiamy,\r\n"
            . "Zespół PoGodzinach";

        $this->send($to, $subject, $body);
    }

    /* Security Bingo C4 (Laboratorium 12): rejestracja na zajęty adres kończy się tym samym komunikatem co nowe konto,
       a właściciel adresu dostaje tę wiadomość zamiast powitalnej – tak jak w komunikacie z instrukcji („wysłaliśmy
       instrukcje na email”). Wiadomość nie zawiera danych konta, a link prowadzi pod adres z konfiguracji (APP_URL). */
    public function sendAccountExistsEmail(string $to): void
    {
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Nieprawidłowy adres odbiorcy.');
        }

        $subject = 'Masz już konto w PoGodzinach';
        $body = "Cześć,\r\n\r\n"
            . "ktoś – być może Ty – próbował założyć konto PoGodzinach na ten adres e-mail, ale konto z tym adresem już istnieje.\r\n"
            . 'Zaloguj się: ' . APP_URL . "/login\r\n\r\n"
            . "Jeśli to nie Ty, zignoruj tę wiadomość – Twoje konto i hasło się nie zmieniły.\r\n\r\n"
            . "Pozdrawiamy,\r\n"
            . "Zespół PoGodzinach";

        $this->send($to, $subject, $body);
    }

    /* Zadanie CRON (Laboratorium 13): prośba o rezerwację wygasła, bo gospodarz nie odpowiedział w 24 h albo termin
       już się zaczął. Nazwa lokalu pochodzi od gospodarza, więc znaki nowej linii są z niej usuwane jak z imienia. */
    public function sendRequestExpiredEmail(
        string $to,
        string $firstName,
        string $venueName,
        string $date,
        int $startHour,
        int $endHour,
    ): void {
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Nieprawidłowy adres odbiorcy.');
        }

        $safeName = str_replace(["\r", "\n"], ' ', trim($firstName));
        $safeVenue = str_replace(["\r", "\n"], ' ', trim($venueName));
        $term = sprintf('%s, %02d:00–%02d:00', $date, $startHour, $endHour);
        $subject = 'Twoja prośba o rezerwację wygasła';
        $body = "Cześć {$safeName},\r\n\r\n"
            . "gospodarz lokalu „{$safeVenue}” nie odpowiedział na Twoją prośbę o rezerwację na {$term} w ciągu 24 godzin"
            . " albo termin już się zaczął, więc prośba wygasła, a miejsca zostały zwolnione.\r\n"
            . 'Możesz wybrać inny termin albo lokal: ' . APP_URL . "/venues\r\n\r\n"
            . "Pozdrawiamy,\r\n"
            . "Zespół PoGodzinach";

        $this->send($to, $subject, $body);
    }

    private function send(string $to, string $subject, string $body): void
    {
        $errorCode = 0;
        $errorMessage = '';
        $socket = @fsockopen(
            MAIL_HOST,
            MAIL_PORT,
            $errorCode,
            $errorMessage,
            10,
        );

        if ($socket === false) {
            throw new RuntimeException(
                "Połączenie SMTP nie powiodło się: {$errorMessage} ({$errorCode})."
            );
        }

        stream_set_timeout($socket, 10);

        try {
            $this->expect($socket, [220]);
            $this->command($socket, "EHLO pogodzinach.local\r\n", [250]);
            $this->command(
                $socket,
                'MAIL FROM:<' . MAIL_FROM . ">\r\n",
                [250],
            );
            $this->command($socket, "RCPT TO:<{$to}>\r\n", [250, 251]);
            $this->command($socket, "DATA\r\n", [354]);

            $encodedFromName = $this->encodeHeader(MAIL_FROM_NAME);
            $encodedSubject = $this->encodeHeader($subject);
            $safeBody = preg_replace('/^\./m', '..', $body) ?? $body;
            $message = "From: {$encodedFromName} <" . MAIL_FROM . ">\r\n"
                . "To: <{$to}>\r\n"
                . "Subject: {$encodedSubject}\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: 8bit\r\n"
                . "\r\n"
                . $safeBody
                . "\r\n.\r\n";

            $this->command($socket, $message, [250]);
            $this->command($socket, "QUIT\r\n", [221]);
        } finally {
            fclose($socket);
        }
    }

    /** @param list<int> $expectedCodes */
    private function command($socket, string $command, array $expectedCodes): void
    {
        if (fwrite($socket, $command) === false) {
            throw new RuntimeException('Nie udało się wysłać polecenia SMTP.');
        }

        $this->expect($socket, $expectedCodes);
    }

    /** @param list<int> $expectedCodes */
    private function expect($socket, array $expectedCodes): void
    {
        $response = '';

        do {
            $line = fgets($socket, 512);
            if ($line === false) {
                throw new RuntimeException('Serwer SMTP przerwał połączenie.');
            }

            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');

        $code = (int) substr($line, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException(
                'Serwer SMTP odrzucił polecenie: ' . trim($response)
            );
        }
    }

    private function encodeHeader(string $value): string
    {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}
