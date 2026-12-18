<?php

declare(strict_types=1);

namespace App\Form;

final class LoginForm extends Form
{
    public readonly string $email;
    private string $password;

    public function __construct(array $input = [])
    {
        $this->email = mb_strtolower(self::text($input, 'email'));
        $this->password = self::text($input, 'password', false);
    }

    /* Hasło czyta tylko kontroler do password_verify(); widok nigdy go nie wypisuje. */
    public function password(): string
    {
        return $this->password;
    }

    public function forgetPasswords(): void
    {
        $this->password = '';
    }

    protected function validate(): void
    {
        $this->requireEmail('email', $this->email, self::MAX_STORED_EMAIL_LENGTH);
        $this->requirePassword('password', $this->password, $this->t('validation.password_required'));
    }
}
