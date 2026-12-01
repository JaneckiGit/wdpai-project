<?php

declare(strict_types=1);

namespace App\Form;

/* Zmiana hasła: aktualne hasło i dwa razy nowe. Hasła nigdy nie wracają do formularza. */
final class ChangePasswordForm extends Form
{
    private readonly string $currentPassword;
    private readonly string $newPassword;
    private readonly string $newPasswordConfirmation;

    public function __construct(array $input = [])
    {
        $this->currentPassword = self::text($input, 'currentPassword', false);
        $this->newPassword = self::text($input, 'newPassword', false);
        $this->newPasswordConfirmation = self::text($input, 'newPasswordConfirmation', false);
    }

    /* Hasła czyta tylko kontroler: aktualne do password_verify(), nowe do password_hash(). */
    public function currentPassword(): string
    {
        return $this->currentPassword;
    }

    public function newPassword(): string
    {
        return $this->newPassword;
    }

    /* Aktualne hasło sprawdza kontroler z hashem z bazy, a formularz pokazuje błąd przy tym polu. */
    public function rejectCurrentPassword(): void
    {
        $this->addError('currentPassword', 'Aktualne hasło jest nieprawidłowe.');
    }

    protected function validate(): void
    {
        if ($this->currentPassword === '') {
            $this->addError('currentPassword', 'Podaj aktualne hasło.');
        }

        $this->requireNewPassword('newPassword', $this->newPassword, 'newPasswordConfirmation', $this->newPasswordConfirmation);

        if ($this->currentPassword !== '' && $this->newPassword === $this->currentPassword) {
            $this->addError('newPassword', 'Nowe hasło musi być inne niż aktualne.');
        }
    }
}
