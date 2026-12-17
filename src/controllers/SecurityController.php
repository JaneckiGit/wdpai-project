<?php

declare(strict_types=1);

namespace App\Controller;

use App\AllowMethods;
use App\Form\LoginForm;
use App\Form\RegisterForm;
use App\Model\User;
use App\Repository\LoginAttemptRepository;
use App\Repository\UserRepository;
use App\Service\MailService;
use PDOException;
use RuntimeException;
use Throwable;

final class SecurityController extends AppController
{
    private const EXPIRED_FORM_MESSAGE = 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.';

    // Kod SQLSTATE naruszenia unikalności w PostgreSQL (tu: indeks users_email_unique).
    private const UNIQUE_VIOLATION = '23505';

    // Security Bingo A4 i E5: po 3 nieudanych próbach (liczonych z ostatnich 15 minut) formularz logowania
    // dla tego e-maila i adresu IP odpowiada 429 przez 5 minut.
    private const MAX_FAILED_LOGINS = 3;
    private const LOGIN_LOCK_MINUTES = 5;
    // Publiczna, bo to samo okno sprząta zadanie CRON bin/cleanup-login-attempts.php (Laboratorium 13).
    public const FAILED_LOGIN_WINDOW_MINUTES = 15;

    // Security Bingo B1: hash losowego tekstu z password_hash(…, PASSWORD_DEFAULT) z tym samym kosztem (10) co hashe
    // kont. Dla nieznanego e-maila hasło jest sprawdzane z nim, więc odpowiedź nie przychodzi szybciej niż dla konta.
    private const DUMMY_PASSWORD_HASH = '$2y$10$1xmWi0edWtlIFwNh9fw3nuTrJZfSmDOb/FG.q91Lf9kUWrySeAyYK';

    private const LOGIN_STATUS_MESSAGES = [
        'registered' => 'Jeśli ten adres nie miał jeszcze konta, zostało założone. Wysłaliśmy wiadomość na podany adres – zaloguj się e-mailem i hasłem.',
        'account-deleted' => 'Konto zostało usunięte.',
    ];

    private UserRepository $users;
    private LoginAttemptRepository $loginAttempts;

    // Laboratorium 13: serwis pocztowy przychodzi z public/index.php (Routing::controllerFactory()).
    public function __construct(private MailService $mailer)
    {
        $this->users = UserRepository::getInstance($this->database());
        $this->loginAttempts = new LoginAttemptRepository($this->database());
    }

    // Security Bingo A2: GET tylko wyświetla formularz, a dane logowania przyjmuje wyłącznie POST.
    #[AllowMethods(['GET', 'POST'])]
    public function login(): void
    {
        $this->requireHttps();

        // Zalogowany nie potrzebuje formularza logowania.
        if ($this->currentUser() !== null) {
            $this->redirect('/venues');
        }

        $form = new LoginForm($this->isPost() ? $_POST : []);
        $errors = $this->isPost() ? $this->attemptLogin($form) : [];

        $form->forgetPasswords();

        $this->render('login', [
            'pageTitle' => 'Logowanie – PoGodzinach',
            'stylesheet' => 'login',
            'form' => $form,
            'errors' => $errors,
            'statusMessage' => $this->statusMessage(self::LOGIN_STATUS_MESSAGES),
            // Laboratorium 13: wartość z adresu porównujemy tylko z 'failed' (zamknięta lista), a szczegóły błędu SMTP
            // zostają w logu. Komunikat jest ten sam dla nowego i zajętego adresu (Security Bingo C4).
            'mailFailed' => ($_GET['status'] ?? null) === 'registered' && ($_GET['mail'] ?? null) === 'failed',
        ]);
    }

    #[AllowMethods(['GET', 'POST'])]
    public function register(): void
    {
        $this->requireHttps();

        // Zalogowany ma już konto.
        if ($this->currentUser() !== null) {
            $this->redirect('/venues');
        }

        $form = new RegisterForm($this->isPost() ? $_POST : []);
        $errors = $this->isPost() ? $this->attemptRegistration($form) : [];

        $form->forgetPasswords();

        $this->render('register', [
            'pageTitle' => 'Rejestracja – PoGodzinach',
            'stylesheet' => 'login',
            'form' => $form,
            'errors' => $errors,
        ]);
    }

    #[AllowMethods(['POST'])]
    public function logout(): void
    {
        $token = $this->postedCsrfToken();

        if (!$this->isCsrfTokenValid($token)) {
            http_response_code(403);
            exit('Invalid CSRF token');
        }

        $this->endSession();
        $this->redirect('/login');
    }

    /* Security Bingo E1 (Laboratorium 12): kod z instrukcji, ale zamiast die() strona błędu, jak radzi jej komentarz.
       nginx przekierowuje zwykłe HTTP na HTTPS, a to sprawdzenie chroni hasło także przy innej konfiguracji serwera. */
    private function requireHttps(): void
    {
        if (empty($_SERVER['HTTPS'])) {
            $this->denyAccess('Wymagane HTTPS', 'Logowanie i rejestracja działają tylko przez szyfrowane połączenie HTTPS.');
        }
    }

    /* Sprawdza token i formularz, a potem blokadę i hasło (verifyCredentials()). Po sukcesie zapisuje konto w sesji
       i przekierowuje do Odkrywaj, a inaczej ustawia status odpowiedzi i zwraca komunikaty do wyświetlenia
       nad formularzem. */
    private function attemptLogin(LoginForm $form): array
    {
        if (!$this->isCsrfTokenValid($this->postedCsrfToken())) {
            http_response_code(403);
            return [self::EXPIRED_FORM_MESSAGE];
        }

        if (!$form->isValid()) {
            http_response_code(422);
            return $form->errors();
        }

        // Blokada, hasło i zapis nieudanej próby idą w jednej transakcji z blokadą tej pary e-mail + IP (jak blokada
        // lokalu przy rezerwacji): równoległe żądania czekają na siebie, więc każde widzi próby zapisane przez
        // poprzednie i nawet wiele żądań wysłanych naraz nie sprawdzi więcej niż 3 haseł.
        $database = $this->database();
        $database->beginTransaction();

        try {
            $this->loginAttempts->lock($form->email, $_SERVER['REMOTE_ADDR']);
            $user = $this->verifyCredentials($form, $form->email, $_SERVER['REMOTE_ADDR']);
            $database->commit();
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }

            throw $exception;
        }

        if (!$user instanceof User) {
            return $user;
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

    /* Konto dla poprawnego e-maila i hasła albo komunikaty błędu (status odpowiedzi jest już ustawiony). */
    private function verifyCredentials(LoginForm $form, string $email, string $ipAddress): User|array
    {
        // Blokada sprawdzana przed hasłem, więc w czasie blokady nie da się dalej zgadywać.
        if ($this->loginAttempts->isLocked($email, $ipAddress, self::MAX_FAILED_LOGINS, self::LOGIN_LOCK_MINUTES, self::FAILED_LOGIN_WINDOW_MINUTES)) {
            // Próba w czasie blokady trafia do logu, ale nie do tabeli – inaczej każda przedłużałaby blokadę.
            error_log("Locked login for $email from IP " . $_SERVER['REMOTE_ADDR']);
            http_response_code(429);
            return ['Zbyt wiele nieudanych prób logowania. Spróbuj ponownie za ' . self::LOGIN_LOCK_MINUTES . ' minut.'];
        }

        $user = $this->users->findByEmail($email);
        $passwordHash = $user === null ? null : $this->users->findPasswordHash($user->getId());

        // Security Bingo B1: password_verify() działa także dla nieznanego e-maila (na stałym hashu), więc ani komunikat,
        // ani czas odpowiedzi nie zdradzają, czy konto z tym adresem istnieje.
        $passwordMatches = password_verify($form->password(), $passwordHash ?? self::DUMMY_PASSWORD_HASH);

        if ($user === null || $passwordHash === null || !$passwordMatches) {
            $this->loginAttempts->recordFailure($email, $ipAddress);
            // Security Bingo E5: wpis do logu kontenera (docker compose logs php) z e-mailem i adresem IP, nigdy z hasłem.
            error_log("Failed login for $email from IP " . $_SERVER['REMOTE_ADDR']);
            http_response_code(422);
            return ['Nieprawidłowy e-mail lub hasło.'];
        }

        // O blokadzie mówimy dopiero po poprawnym haśle, więc ten komunikat też nie zdradza konta obcej osobie.
        if ($user->isBlocked()) {
            http_response_code(403);
            return ['To konto jest zablokowane przez administratora.'];
        }

        $this->loginAttempts->clear($email, $ipAddress);

        return $user;
    }

    /* Sprawdza token i formularz, zapisuje konto najemcy, jeśli adres jest wolny, i przekierowuje na logowanie; inaczej
       ustawia status odpowiedzi i zwraca komunikaty do wyświetlenia nad formularzem. */
    private function attemptRegistration(RegisterForm $form): array
    {
        if (!$this->isCsrfTokenValid($this->postedCsrfToken())) {
            http_response_code(403);
            return [self::EXPIRED_FORM_MESSAGE];
        }

        if (!$form->isValid()) {
            http_response_code(422);
            return $form->errors();
        }

        // Hash liczony zawsze, także dla zajętego adresu, więc ta odpowiedź nie przychodzi wyraźnie szybciej.
        $passwordHash = password_hash($form->password(), PASSWORD_DEFAULT);

        // Security Bingo C4 (Laboratorium 12): sprawdzamy, czy e-mail jest już w bazie, ale zajęty adres kończy się
        // tym samym przekierowaniem i komunikatem co nowe konto, więc odpowiedź nie zdradza, czy konto istnieje.
        $created = $this->users->findByEmail($form->email) === null && $this->createAccount($form, $passwordHash);

        // Laboratorium 13: konto jest już zapisane, więc błąd poczty go nie cofa. Nowe konto dostaje wiadomość
        // powitalną, a zajęty adres – wiadomość, że konto już istnieje; w obu przypadkach wysyłka trwa podobnie,
        // a status w adresie (mail=sent albo mail=failed) nie mówi, która to była wiadomość.
        try {
            if ($created) {
                $this->mailer->sendWelcomeEmail($form->email, $form->firstName . ' ' . $form->lastName);
            } else {
                $this->mailer->sendAccountExistsEmail($form->email);
            }

            $mailStatus = 'sent';
        } catch (RuntimeException $exception) {
            error_log($exception->getMessage());
            $mailStatus = 'failed';
        }

        $this->redirect('/login?status=registered&mail=' . $mailStatus);
    }

    /* Zapis konta; false, gdy ten adres zajęło w tej samej chwili inne żądanie (oba przeszły sprawdzenie
       findByEmail()) – unikalny indeks users_email_unique odrzuca wtedy drugi zapis i adres traktujemy jak zajęty. */
    private function createAccount(RegisterForm $form, #[\SensitiveParameter] string $passwordHash): bool
    {
        try {
            $this->users->create($form->firstName, $form->lastName, $form->email, $passwordHash);

            return true;
        } catch (PDOException $exception) {
            if ($exception->getCode() !== self::UNIQUE_VIOLATION) {
                throw $exception;
            }

            return false;
        }
    }
}
