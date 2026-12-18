<?php

declare(strict_types=1);

namespace App\Form;

use App\Translator;

/*
Formularz przechowuje dane wpisane przez użytkownika i sprawdza je po stronie serwera.
Podklasa opisuje swoje pola i reguły w validate(), a wspólne reguły są tutaj.
*/
abstract class Form
{
    protected const MODES = ['seats', 'exclusive'];
    protected const MIN_PASSWORD_LENGTH = 8;

    // Security Bingo D2 (Laboratorium 12): górne limity długości chronią przed bardzo długim wejściem. Jak w instrukcji
    // liczymy bajty przez strlen(). Nowy e-mail (rejestracja): 100 jak w instrukcji. Nowe hasło: 72 bajty, bo bcrypt
    // (PASSWORD_DEFAULT) bierze tylko 72 pierwsze bajty i resztę pomija bez ostrzeżenia. E-mail i hasło podawane do
    // sprawdzenia (logowanie, aktualne hasło) mają większe limity – e-mail jak kolumna users.email – żeby nie odciąć
    // kont założonych przed tą zmianą z dłuższym adresem albo hasłem.
    protected const MAX_EMAIL_LENGTH = 100;
    protected const MAX_STORED_EMAIL_LENGTH = 255;
    protected const MAX_NEW_PASSWORD_BYTES = 72;
    protected const MAX_PASSWORD_BYTES = 255;

    /** @var array<string, string> pole => komunikat błędu */
    private array $errors = [];

    public function isValid(): bool
    {
        $this->errors = [];
        $this->validate();

        return $this->errors === [];
    }

    /* Laboratorium 14: komunikat błędu w języku wybranym przez użytkownika (katalogi w translations/). */
    protected function t(string $key, array $params = []): string
    {
        return Translator::getInstance()->get($key, $params);
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    /* Atrybuty pola dla czytników ekranu: czy jest błędne i który tekst je opisuje (podpowiedź, lista błędów). */
    public function invalidAttributes(string $field, string $hintId = ''): string
    {
        if (!isset($this->errors[$field])) {
            return $hintId === '' ? '' : 'aria-describedby="' . $hintId . '"';
        }

        return 'aria-invalid="true" aria-describedby="' . trim($hintId . ' form-errors') . '"';
    }

    /* Security Bingo B5 (Laboratorium 12): hasła z formularza są potrzebne tylko kontrolerowi (password_verify(),
       password_hash()), więc przed render() kontroler je czyści i obiekt formularza trafia do widoku bez nich.
       Formularze z hasłami nadpisują tę metodę; pozostałe nie mają czego czyścić. */
    public function forgetPasswords(): void
    {
    }

    abstract protected function validate(): void;

    protected function addError(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }

    /* Tablica zamiast tekstu (np. email[]=x w żądaniu) jest traktowana jak puste pole. */
    /* Błędy formularza podrzędnego (adres, okno dostępności) stają się błędami tego formularza, np. „windows.0.from”. */
    protected function addErrorsFrom(Form $child, string $fieldPrefix = '', string $messagePrefix = ''): void
    {
        foreach ($child->errors() as $field => $message) {
            $this->addError($fieldPrefix . $field, $messagePrefix . $message);
        }
    }

    protected static function text(array $input, string $key, bool $trim = true): string
    {
        $value = $input[$key] ?? '';

        if (!is_string($value)) {
            return '';
        }

        return $trim ? trim($value) : $value;
    }

    /* Nie używamy ?:, bo tekst "0" też jest dla niego pusty i liczba 0 zniknęłaby przed walidacją. */
    protected static function textOr(array $input, string $key, string $default): string
    {
        $value = self::text($input, $key);

        return $value === '' ? $default : $value;
    }

    protected function requireChoice(string $field, string $value, array $allowed, string $message): void
    {
        if (!in_array($value, $allowed, true)) {
            $this->addError($field, $message);
        }
    }

    protected function requireMaxLength(string $field, string $value, int $max, string $message): void
    {
        if (mb_strlen($value) > $max) {
            $this->addError($field, $message);
        }
    }

    /* Tekst bez śmieci: poprawne UTF-8 i bez znaków sterujących (np. bajtu NUL). Takiego tekstu przeglądarka nie wyśle,
       ale ręcznie złożone żądanie może – i wtedy baza odrzuca zapis błędem. Przy rejestracji strona 500 tylko dla
       wolnego adresu zdradzałaby, czy konto istnieje (Security Bingo C4), więc to błąd formularza, zanim kontroler
       zajrzy do bazy. */
    protected function requirePlainText(string $field, string $value, string $message): void
    {
        if (!mb_check_encoding($value, 'UTF-8') || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            $this->addError($field, $message);
        }
    }

    protected function requireMaxBytes(string $field, string $value, int $max, string $message): void
    {
        if (strlen($value) > $max) {
            $this->addError($field, $message);
        }
    }

    protected function requireEmail(string $field, string $value, int $maxLength = self::MAX_EMAIL_LENGTH): void
    {
        $this->requireMaxBytes($field, $value, $maxLength, $this->t('validation.email_max', ['max' => $maxLength]));

        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, $this->t('validation.email'));
        }
    }

    /* Hasło do sprawdzenia z hashem w bazie (logowanie, aktualne hasło): niepuste i nie dłuższe niż limit. */
    protected function requirePassword(string $field, #[\SensitiveParameter] string $password, string $missingMessage): void
    {
        if ($password === '') {
            $this->addError($field, $missingMessage);
        }

        $this->requireMaxBytes($field, $password, self::MAX_PASSWORD_BYTES, $this->t('validation.password_too_long'));
    }

    /* Nowe hasło przy rejestracji i zmianie hasła: co najmniej 8 znaków, najwyżej 72 bajty i takie samo powtórzenie.
       #[\SensitiveParameter] (Security Bingo A3): hasło nie trafi do śladu stosu w logu, gdyby tu poleciał wyjątek. */
    protected function requireNewPassword(
        string $field,
        #[\SensitiveParameter] string $password,
        string $confirmationField,
        #[\SensitiveParameter] string $confirmation,
    ): void
    {
        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $this->addError($field, $this->t('validation.password_min', ['min' => self::MIN_PASSWORD_LENGTH]));
        }

        $this->requireMaxBytes($field, $password, self::MAX_NEW_PASSWORD_BYTES, $this->t('validation.password_max_bytes', ['max' => self::MAX_NEW_PASSWORD_BYTES]));

        // password_hash() z bcrypt odrzuca bajt NUL wyjątkiem, więc taki znak to błąd formularza, a nie strona 500.
        if (str_contains($password, "\0")) {
            $this->addError($field, $this->t('validation.password_char'));
        }

        if ($password !== $confirmation) {
            $this->addError($confirmationField, $this->t('validation.password_mismatch'));
        }
    }

    protected function requirePositiveInt(string $field, string $value, string $message): void
    {
        if (!ctype_digit($value) || (int) $value < 1) {
            $this->addError($field, $message);
        }
    }

    protected function requireHourRange(string $fromField, string $from, string $toField, string $to): void
    {
        if (!self::isFullHour($from)) {
            $this->addError($fromField, $this->t('validation.start_hour'));
        }

        if (!self::isFullHour($to)) {
            $this->addError($toField, $this->t('validation.end_hour'));
        }

        if (self::isFullHour($from) && self::isFullHour($to) && self::hour($from) >= self::hour($to)) {
            $this->addError($toField, $this->t('validation.end_after_start'));
        }
    }

    protected static function isFullHour(string $time): bool
    {
        return preg_match('/^([01]\d|2[0-3]):00$/', $time) === 1;
    }

    protected static function hour(string $time): int
    {
        return (int) substr($time, 0, 2);
    }

    /* Format Y-m-d sprawdzany w obie strony, bo createFromFormat zamienia np. 31 lutego na marzec. */
    protected static function parseDate(string $date): ?\DateTimeImmutable
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date ? $parsed : null;
    }
}
