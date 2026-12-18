<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Model\User;
use App\Repository\UserRepository;
use App\Translator;
use PDO;

abstract class AppController
{
    private ?PDO $database = null;
    private ?User $currentUser = null;

    protected function render(string $template, array $variables = []): void
    {
        $templatePath = dirname(__DIR__, 2) . '/public/views/' . $template . '.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        // Każdy widok dostaje zalogowanego użytkownika albo null dla gościa (nagłówek, menu konta, powitanie w panelu),
        // chyba że kontroler poda go sam – strona błędu serwera podaje null, bo nie może zależeć od bazy, która mogła
        // właśnie zawieść.
        if (!array_key_exists('currentUser', $variables)) {
            $variables['currentUser'] = $this->currentUser();
        }

        // Pusta aktywna zakładka, gdy kontroler jej nie poda (np. strona 404 albo błędu), i token CSRF sesji
        // dla formularzy, także dla przycisku wylogowania w nagłówku.
        // Laboratorium 14: $t('klucz') daje tekst interfejsu w wybranym języku, już zabezpieczony przez htmlspecialchars(),
        // więc widok wypisuje go wprost przez krótki tag echo: $t('nav.discover'). $tc('seats.count', 3) odmienia przez liczbę („3 miejsca”).
        // $language trafia do <html lang> i przełącznika.
        $translator = Translator::getInstance();
        $t = static fn (string $key, array $params = []): string => htmlspecialchars($translator->get($key, $params));
        $tc = static fn (string $key, int $count, array $params = []): string => htmlspecialchars($translator->choice($key, $count, $params));
        $language = $translator->language();

        extract($variables + ['activeNav' => '', 'csrfToken' => $this->csrfToken()], EXTR_SKIP);

        // Widok trafia do bufora, a wspólny layout wstawia go do <body> jako $content.
        ob_start();
        require $templatePath;
        $content = ob_get_clean();

        require dirname(__DIR__, 2) . '/public/views/layout.html.php';
    }

    /* Tekst interfejsu w wybranym języku (bez htmlspecialchars – np. do tytułu strony, komunikatu albo JSON). */
    protected function t(string $key, array $params = []): string
    {
        return Translator::getInstance()->get($key, $params);
    }

    /* Jedno połączenie z bazą na żądanie, wspólne dla repozytoriów kontrolera i bieżącego konta. */
    protected function database(): PDO
    {
        return $this->database ??= (new Database())->connect();
    }

    /* Zalogowane konto z bazy wczytane raz na żądanie albo null dla gościa. Konto zablokowane albo usunięte w trakcie
       sesji traci ją przy następnym żądaniu, więc blokada działa od razu, a nie dopiero po wylogowaniu. */
    protected function currentUser(): ?User
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        $this->currentUser ??= UserRepository::getInstance($this->database())->find((int) $_SESSION['user_id']);

        if ($this->currentUser === null || $this->currentUser->isBlocked()) {
            $this->currentUser = null;
            $_SESSION = [];
        }

        return $this->currentUser;
    }

    /* Konto dla stron, które wymagają logowania: gość albo konto, które straciło sesję, trafia na logowanie. */
    protected function loggedInUser(): User
    {
        $this->requireLogin();

        return $this->currentUser() ?? $this->redirect('/login');
    }

    /* Token i styl mapy z .env – docker-compose przekazuje je usłudze php. */
    protected function mapbox(): array
    {
        return [
            'token' => getenv('MAPBOX_TOKEN') ?: '',
            'style' => getenv('MAPBOX_STYLE') ?: 'mapbox://styles/mapbox/light-v11',
        ];
    }

    protected function renderError(int $status, string $title, string $message, array $variables = []): void
    {
        http_response_code($status);

        $this->render('error', [
            'pageTitle' => $title,
            'status' => $status,
            'message' => $message,
        ] + $variables);
    }

    /* Komunikat wybierany z listy dozwolonych, więc tekst z adresu nigdy nie trafia na stronę. */
    protected function statusMessage(array $messages): ?string
    {
        $status = $_GET['status'] ?? null;

        // Laboratorium 14: tablica ma klucze tłumaczeń, a tekst bierzemy z katalogu w wybranym języku.
        return is_string($status) && isset($messages[$status]) ? $this->t($messages[$status]) : null;
    }

    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }

    /* Odpowiedź endpointu API (Laboratorium 11): kod i typ treści przed wysłaniem body, bez widoku PHP. */
    protected function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
        );
        exit;
    }

    /* 204 No Content – celowo bez JSON i bez tekstu. */
    protected function noContent(): never
    {
        http_response_code(204);
        exit;
    }

    protected function requireLogin(): void
    {
        if (empty($_SESSION['user_id'])) {
            $this->redirect('/login');
        }
    }

    protected function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    protected function isCsrfTokenValid(string $token): bool
    {
        return isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    /* Każde wysłanie formularza (POST) musi mieć token CSRF z sesji, inaczej kończy się stroną 403.
       Żądanie GET tylko wyświetla stronę, więc tokenu nie potrzebuje. */
    protected function requireCsrfToken(): void
    {
        if ($this->isPost() && !$this->isCsrfTokenValid($this->postedCsrfToken())) {
            $this->denyAccess($this->t('error.form_expired_title'), $this->t('error.form_expired'));
        }
    }

    /* Koniec sesji z wylogowania w Laboratorium 9: czyści dane, usuwa ciasteczko i sesję na serwerze.
       Korzysta z niego wylogowanie i usunięcie konta. */
    protected function endSession(): void
    {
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
    }

    /* Token z wysłanego formularza. Tablica zamiast tekstu (csrfToken[]=x) to pusty token – rzutowanie (string)
       dałoby ostrzeżenie „Array to string conversion”, które index.php zamienia na stronę 500. */
    protected function postedCsrfToken(): string
    {
        $token = $_POST['csrfToken'] ?? '';

        return is_string($token) ? $token : '';
    }

    /* Strona 403 i koniec żądania – reszta akcji się nie wykona. */
    protected function denyAccess(string $title, string $message): never
    {
        $this->renderError(403, $title, $message);
        exit;
    }
}
