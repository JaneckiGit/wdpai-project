<?php

declare(strict_types=1);

namespace App\Form;

/* Usunięcie konta wymaga hasła i potwierdzenia, że użytkownik rozumie skutki. */
final class DeleteAccountForm extends Form
{
    public readonly bool $confirmed;
    private string $password;

    public function __construct(array $input = [])
    {
        $this->password = self::text($input, 'password', false);
        $this->confirmed = self::text($input, 'confirmed') === '1';
    }

    /* Hasło czyta tylko kontroler do password_verify(). */
    public function password(): string
    {
        return $this->password;
    }

    /* Hasło sprawdza kontroler z hashem z bazy, a formularz pokazuje błąd przy tym polu. */
    public function rejectPassword(): void
    {
        $this->addError('password', $this->t('validation.password_wrong'));
    }

    public function forgetPasswords(): void
    {
        $this->password = '';
    }

    protected function validate(): void
    {
        $this->requirePassword('password', $this->password, $this->t('validation.current_password_required'));

        if (!$this->confirmed) {
            $this->addError('confirmed', $this->t('validation.delete_confirm'));
        }
    }
}
