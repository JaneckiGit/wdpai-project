<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Model\User;
use App\Repository\UserRepository;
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

        // Strona zalogowanego konta nie zostaje w pamięci przeglądarki, więc po wylogowaniu „Wstecz” jej nie pokaże.
        if ($variables['currentUser'] !== null) {
            header('Cache-Control: no-store');
        }

        // Pusta aktywna zakładka, gdy kontroler jej nie poda (np. strona 404 albo błędu), i token CSRF sesji
        // dla formularzy, także dla przycisku wylogowania w nagłówku.
        extract($variables + ['activeNav' => '', 'csrfToken' => $this->csrfToken()], EXTR_SKIP);

        // Widok trafia do bufora, a wspólny layout wstawia go do <body> jako $content.
        ob_start();
        require $templatePath;
        $content = ob_get_clean();

        require dirname(__DIR__, 2) . '/public/views/layout.html.php';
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

        $this->currentUser ??= (new UserRepository($this->database()))->find((int) $_SESSION['user_id']);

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

        return is_string($status) ? ($messages[$status] ?? null) : null;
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
}
