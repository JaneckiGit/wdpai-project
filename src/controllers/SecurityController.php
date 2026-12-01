<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\LoginForm;
use App\Form\RegisterForm;
use App\Repository\UserRepository;
use PDOException;

final class SecurityController extends AppController
{
    private const EXPIRED_FORM_MESSAGE = 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.';

    // Kod SQLSTATE naruszenia unikalności w PostgreSQL (tu: indeks users_email_unique).
    private const UNIQUE_VIOLATION = '23505';

    private const LOGIN_STATUS_MESSAGES = [
        'registered' => 'Konto założone. Zaloguj się e-mailem i hasłem.',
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
        // Zalogowany ma już konto.
        if ($this->currentUser() !== null) {
            $this->redirect('/venues');
        }

        $form = new RegisterForm($this->isPost() ? $_POST : []);
        $errors = $this->isPost() ? $this->attemptRegistration($form) : [];

        $this->render('register', [
            'pageTitle' => 'Rejestracja – PoGodzinach',
            'stylesheet' => 'login',
            'form' => $form,
            'errors' => $errors,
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
            return [self::EXPIRED_FORM_MESSAGE];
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

    /* Sprawdza token i formularz, zapisuje konto najemcy i przekierowuje na logowanie; inaczej ustawia status
       odpowiedzi i zwraca komunikaty do wyświetlenia nad formularzem. */
    private function attemptRegistration(RegisterForm $form): array
    {
        if (!$this->isCsrfTokenValid((string) ($_POST['csrfToken'] ?? ''))) {
            http_response_code(403);
            return [self::EXPIRED_FORM_MESSAGE];
        }

        if (!$form->isValid()) {
            http_response_code(422);
            return $form->errors();
        }

        if ($this->users->findByEmail($form->email) !== null || !$this->createAccount($form)) {
            $form->rejectTakenEmail();
            http_response_code(422);
            return $form->errors();
        }

        $this->redirect('/login?status=registered');
    }

    /* Zapis konta; false, gdy ten adres zajęło w tej samej chwili inne żądanie. Oba mogły przejść sprawdzenie
       findByEmail(), więc ostatnią linią obrony jest unikalny indeks users_email_unique w bazie. */
    private function createAccount(RegisterForm $form): bool
    {
        try {
            $this->users->create(
                $form->firstName,
                $form->lastName,
                $form->email,
                password_hash($form->password(), PASSWORD_DEFAULT),
            );
        } catch (PDOException $exception) {
            if ($exception->getCode() !== self::UNIQUE_VIOLATION) {
                throw $exception;
            }

            return false;
        }

        return true;
    }
}
