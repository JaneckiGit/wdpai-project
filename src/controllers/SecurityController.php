<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\LoginForm;
use App\Form\RegisterForm;
use App\Repository\UserRepository;

final class SecurityController extends AppController
{
    private const LOGIN_STATUS_MESSAGES = [
        'registered' => 'Formularz rejestracji jest poprawny. Konto zostanie zapisane, gdy aplikacja będzie miała bazę danych.',
        'account-deleted' => 'Formularz usunięcia konta jest poprawny. Konto zniknie, gdy konta trafią do bazy danych.',
    ];

    private UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository($this->database());
    }

    public function login(): void
    {
        // Zalogowany nie potrzebuje formularza logowania.
        if ($this->currentUser() !== null) {
            $this->redirect('/venues');
        }

        $form = new LoginForm($this->isPost() ? $_POST : []);
        $errors = $this->isPost() ? $this->attemptLogin($form) : [];

        $this->render('login', [
            'pageTitle' => 'Logowanie – PoGodzinach',
            'stylesheet' => 'login',
            'form' => $form,
            'errors' => $errors,
            'statusMessage' => $this->statusMessage(self::LOGIN_STATUS_MESSAGES),
        ]);
    }

    public function register(): void
    {
        $form = new RegisterForm($this->isPost() ? $_POST : []);

        if ($this->isPost()) {
            if ($form->isValid()) {
                // TODO: Laboratorium 9 – password_hash() i zapis konta w bazie (rola: najemca).
                $this->redirect('/login?status=registered');
            }

            http_response_code(422);
        }

        $this->render('register', [
            'pageTitle' => 'Rejestracja – PoGodzinach',
            'stylesheet' => 'login',
            'form' => $form,
            'errors' => $form->errors(),
        ]);
    }

    public function logout(): void
    {
        $token = (string) ($_POST['csrfToken'] ?? '');

        if (!$this->isCsrfTokenValid($token)) {
            http_response_code(403);
            exit('Invalid CSRF token');
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
        $this->redirect('/login');
    }

    /* Sprawdza token, formularz i hasło. Po sukcesie zapisuje konto w sesji i przekierowuje do Odkrywaj,
       a inaczej ustawia status odpowiedzi i zwraca komunikaty do wyświetlenia nad formularzem. */
    private function attemptLogin(LoginForm $form): array
    {
        if (!$this->isCsrfTokenValid((string) ($_POST['csrfToken'] ?? ''))) {
            http_response_code(403);
            return ['Formularz wygasł. Odśwież stronę i spróbuj ponownie.'];
        }

        if (!$form->isValid()) {
            http_response_code(422);
            return $form->errors();
        }

        $user = $this->users->findByEmail($form->email);
        $passwordHash = $user === null ? null : $this->users->findPasswordHash($user->getId());

        // Jeden ogólny komunikat nie zdradza, czy konto z tym adresem istnieje.
        if ($user === null || $passwordHash === null || !password_verify($form->password(), $passwordHash)) {
            http_response_code(422);
            return ['Nieprawidłowy e-mail lub hasło.'];
        }

        // O blokadzie mówimy dopiero po poprawnym haśle, więc ten komunikat też nie zdradza konta obcej osobie.
        if ($user->isBlocked()) {
            http_response_code(403);
            return ['To konto jest zablokowane przez administratora.'];
        }

        // Nowy identyfikator sesji po zalogowaniu (stara sesja jest usuwana) chroni przed session fixation.
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['user_email'] = $user->getEmail();
        $_SESSION['user_name'] = $user->getFullName();
        $_SESSION['logged_in_at'] = time();

        $this->users->markSeen($user->getId());
        $this->redirect('/venues');
    }
}
