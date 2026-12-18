<?php

declare(strict_types=1);

namespace App\Form;

/*
 * Pola jak w rejestracji z Laboratorium 9, z dwiema zmianami: imię i nazwisko to dwa pola, bo tabela users
 * przechowuje je w osobnych kolumnach (dane atomowe), i doszła zgoda na regulamin. Limity długości są takie
 * jak kolumny w bazie, więc za długi tekst daje błąd formularza zamiast błędu zapisu; e-mail ma limit 100 znaków
 * z Laboratorium 12 (Security Bingo D2), krótszy niż kolumna.
 */
final class RegisterForm extends Form
{
    private const MAX_NAME_LENGTH = 60;

    public readonly string $firstName;
    public readonly string $lastName;
    public readonly string $email;
    public readonly bool $termsAccepted;
    private string $password;
    private string $passwordConfirmation;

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

    public function forgetPasswords(): void
    {
        $this->password = '';
        $this->passwordConfirmation = '';
    }

    protected function validate(): void
    {
        if ($this->firstName === '') {
            $this->addError('firstName', $this->t('validation.first_name_required'));
        }

        if ($this->lastName === '') {
            $this->addError('lastName', $this->t('validation.last_name_required'));
        }

        $this->requirePlainText('firstName', $this->firstName, $this->t('validation.first_name_chars'));
        $this->requirePlainText('lastName', $this->lastName, $this->t('validation.last_name_chars'));
        $this->requireMaxLength('firstName', $this->firstName, self::MAX_NAME_LENGTH, $this->t('validation.first_name_max', ['max' => self::MAX_NAME_LENGTH]));
        $this->requireMaxLength('lastName', $this->lastName, self::MAX_NAME_LENGTH, $this->t('validation.last_name_max', ['max' => self::MAX_NAME_LENGTH]));
        $this->requireEmail('email', $this->email);
        $this->requireNewPassword('password', $this->password, 'passwordConfirmation', $this->passwordConfirmation);

        if (!$this->termsAccepted) {
            $this->addError('terms', $this->t('validation.terms'));
        }
    }
}
