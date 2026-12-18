<?php

declare(strict_types=1);

namespace App\Form;

/* Zmiana hasła: aktualne hasło i dwa razy nowe. Hasła nigdy nie wracają do formularza. */
final class ChangePasswordForm extends Form
{
    private string $currentPassword;
    private string $newPassword;
    private string $newPasswordConfirmation;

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
        $this->addError('currentPassword', $this->t('validation.current_password_wrong'));
    }

    public function forgetPasswords(): void
    {
        $this->currentPassword = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
    }

    protected function validate(): void
    {
        $this->requirePassword('currentPassword', $this->currentPassword, $this->t('validation.current_password_required'));
        $this->requireNewPassword('newPassword', $this->newPassword, 'newPasswordConfirmation', $this->newPasswordConfirmation);

        if ($this->currentPassword !== '' && $this->newPassword === $this->currentPassword) {
            $this->addError('newPassword', $this->t('validation.new_password_same'));
        }
    }
}
