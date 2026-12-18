<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\ChangePasswordForm;
use App\Form\DeleteAccountForm;
use App\Model\User;
use App\Repository\UserRepository;

/* Strony z menu konta: zmiana hasła i usunięcie konta. Obie wymagają aktualnego hasła sprawdzanego w bazie. */
final class AccountController extends AppController
{
    private const PASSWORD_STATUS_MESSAGES = [
        'changed' => 'status.password_changed',
    ];

    private UserRepository $users;

    public function __construct()
    {
        $this->users = UserRepository::getInstance($this->database());
    }

    public function password(): void
    {
        $user = $this->loggedInUser();
        $this->requireCsrfToken();

        $form = new ChangePasswordForm($this->isPost() ? $_POST : []);

        if ($this->isPost()) {
            if ($form->isValid()) {
                if ($this->passwordMatches($user, $form->currentPassword())) {
                    $this->users->updatePasswordHash($user->getId(), password_hash($form->newPassword(), PASSWORD_DEFAULT));
                    // Zmiana hasła zmienia poziom zaufania jak logowanie, więc identyfikator sesji też jest wymieniany.
                    session_regenerate_id(true);
                    $this->redirect('/account/password?status=changed');
                }

                $form->rejectCurrentPassword();
            }

            http_response_code(422);
        }

        $form->forgetPasswords();

        $this->render('account-password', [
            'pageTitle' => $this->t('account.change_password') . ' – PoGodzinach',
            'activeNav' => '',
            'form' => $form,
            'errors' => $form->errors(),
            'statusMessage' => $this->statusMessage(self::PASSWORD_STATUS_MESSAGES),
        ]);
    }

    public function delete(): void
    {
        $user = $this->loggedInUser();

        // Administratora nie usuwa się z aplikacji – bez niego nikt nie zatwierdzi wniosków ani lokali.
        if ($user->isAdmin()) {
            $this->denyAccess($this->t('error.forbidden_title'), $this->t('error.admin_delete'));
        }

        $this->requireCsrfToken();

        $form = new DeleteAccountForm($this->isPost() ? $_POST : []);

        if ($this->isPost()) {
            if ($form->isValid()) {
                if ($this->passwordMatches($user, $form->password())) {
                    $this->users->delete($user->getId());
                    $this->endSession();
                    $this->redirect('/login?status=account-deleted');
                }

                $form->rejectPassword();
            }

            http_response_code(422);
        }

        $form->forgetPasswords();

        $this->render('account-delete', [
            'pageTitle' => $this->t('account.delete') . ' – PoGodzinach',
            'activeNav' => '',
            'form' => $form,
            'errors' => $form->errors(),
        ]);
    }

    /* Hasło porównane z hashem z bazy przez password_verify() – hasła nie odszyfrowujemy ani nie hashujemy ponownie.
       #[\SensitiveParameter] (Security Bingo A3): gdy w środku poleci wyjątek, np. z bazy, ślad stosu w logu pokaże
       zamiast hasła obiekt SensitiveParameterValue. */
    private function passwordMatches(User $user, #[\SensitiveParameter] string $password): bool
    {
        $passwordHash = $this->users->findPasswordHash($user->getId());

        return $passwordHash !== null && password_verify($password, $passwordHash);
    }
}
