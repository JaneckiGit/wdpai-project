<?php

declare(strict_types=1);

namespace App\Form;

/*
 * Pola jak w rejestracji z Laboratorium 9, z dwiema zmianami: imię i nazwisko to dwa pola, bo tabela users
 * przechowuje je w osobnych kolumnach (dane atomowe), i doszła zgoda na regulamin. Limity długości są takie
 * jak kolumny w bazie, więc za długi tekst daje błąd formularza zamiast błędu zapisu.
 */
final class RegisterForm extends Form
{
    private const MAX_NAME_LENGTH = 60;
    private const MAX_EMAIL_LENGTH = 255;

    public readonly string $firstName;
    public readonly string $lastName;
    public readonly string $email;
    public readonly bool $termsAccepted;
    private readonly string $password;
    private readonly string $passwordConfirmation;

    public function __construct(array $input = [])
    {
        $this->firstName = self::text($input, 'firstName');
        $this->lastName = self::text($input, 'lastName');
        $this->email = mb_strtolower(self::text($input, 'email'));
        $this->termsAccepted = self::text($input, 'terms') === '1';
        $this->password = self::text($input, 'password', false);
        $this->passwordConfirmation = self::text($input, 'passwordConfirmation', false);
    }

    /* Hasło czyta tylko kontroler do password_hash(); widok nigdy go nie wypisuje. */
    public function password(): string
    {
        return $this->password;
    }

    /* Zajęty adres sprawdza kontroler w bazie, a formularz pokazuje błąd przy polu e-mail jak każdy inny. */
    public function rejectTakenEmail(): void
    {
        $this->addError('email', 'Konto dla tego adresu już istnieje.');
    }

    protected function validate(): void
    {
        if ($this->firstName === '') {
            $this->addError('firstName', 'Podaj imię.');
        }

        if ($this->lastName === '') {
            $this->addError('lastName', 'Podaj nazwisko.');
        }

        $this->requireMaxLength('firstName', $this->firstName, self::MAX_NAME_LENGTH, 'Imię może mieć najwyżej ' . self::MAX_NAME_LENGTH . ' znaków.');
        $this->requireMaxLength('lastName', $this->lastName, self::MAX_NAME_LENGTH, 'Nazwisko może mieć najwyżej ' . self::MAX_NAME_LENGTH . ' znaków.');
        $this->requireEmail('email', $this->email);
        $this->requireMaxLength('email', $this->email, self::MAX_EMAIL_LENGTH, 'Adres e-mail może mieć najwyżej ' . self::MAX_EMAIL_LENGTH . ' znaków.');
        $this->requireNewPassword('password', $this->password, 'passwordConfirmation', $this->passwordConfirmation);

        if (!$this->termsAccepted) {
            $this->addError('terms', 'Zaakceptuj regulamin, aby założyć konto.');
        }
    }
}
