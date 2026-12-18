<?php

declare(strict_types=1);

use App\Controller\AccountController;
use App\Controller\AdminApiController;
use App\Controller\AdminController;
use App\Controller\DefaultController;
use App\Controller\HostController;
use App\Controller\HostRequestApiController;
use App\Controller\LanguageController;
use App\Controller\ReservationApiController;
use App\Controller\ReelController;
use App\Controller\ReservationController;
use App\Controller\SecurityController;
use App\Controller\UserApiController;
use App\Controller\VenueController;
use App\Routing;
use App\Service\MailService;

require_once dirname(__DIR__) . '/vendor/autoload.php';

// Szczegóły błędów trafiają do logu kontenera (docker compose logs php), a nie do przeglądarki.
ini_set('display_errors', '0');
date_default_timezone_set('Europe/Warsaw');

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if ((error_reporting() & $severity) === 0) {
        return false;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Sesja startuje w jednym miejscu, przed routingiem i przed wysłaniem HTML (Laboratorium 9).
// Security Bingo D3 (Laboratorium 12): aplikacja działa tylko przez HTTPS (nginx przekierowuje zwykłe HTTP),
// więc ciasteczko sesji ma zawsze flagę Secure i przeglądarka nie wyśle go niezaszyfrowanym połączeniem.
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$routing = new Routing();

// Laboratorium 13: konfiguracja obiektów na brzegu aplikacji – kontroler logowania dostaje gotowy serwis pocztowy,
// a nie tworzy go w register(). Repozytoria kontroler bierze dalej z jednego połączenia z bazą na żądanie (AppController).
$routing->controllerFactory(
    SecurityController::class,
    static fn (): SecurityController => new SecurityController(new MailService()),
);

$routing->get('/', DefaultController::class, 'index');
$routing->get('/terms', DefaultController::class, 'terms');
$routing->get('/contact', DefaultController::class, 'contact');
$routing->get('/account/password', AccountController::class, 'password');
$routing->post('/account/password', AccountController::class, 'password');
$routing->get('/account/delete', AccountController::class, 'delete');
$routing->post('/account/delete', AccountController::class, 'delete');
$routing->get('/login', SecurityController::class, 'login');
$routing->post('/login', SecurityController::class, 'login');
$routing->get('/register', SecurityController::class, 'register');
$routing->post('/register', SecurityController::class, 'register');
$routing->post('/logout', SecurityController::class, 'logout');
$routing->post('/language', LanguageController::class, 'change');
$routing->get('/venues', VenueController::class, 'index');
$routing->get('/venues/{id}', VenueController::class, 'show');
$routing->get('/venues/{id}/reel', ReelController::class, 'stream');
$routing->get('/reservations', ReservationController::class, 'index');
$routing->get('/host', HostController::class, 'dashboard');
$routing->get('/host/apply', HostController::class, 'apply');
$routing->post('/host/apply', HostController::class, 'apply');
$routing->get('/host/venues/new', HostController::class, 'addVenue');
$routing->post('/host/venues/new', HostController::class, 'addVenue');
$routing->get('/host/venues/{id}/edit', HostController::class, 'editVenue');
$routing->post('/host/venues/{id}/edit', HostController::class, 'editVenue');
$routing->get('/admin', AdminController::class, 'dashboard');
$routing->get('/admin/users', AdminController::class, 'users');
$routing->post('/admin/users/{id}/revoke-host', AdminController::class, 'revokeHost');
$routing->get('/api/users', UserApiController::class, 'index');
$routing->patch('/api/users/{id}/block', UserApiController::class, 'block');
$routing->delete('/api/users/{id}', UserApiController::class, 'delete');
$routing->post('/api/host/requests/{id}', HostRequestApiController::class, 'decide');
$routing->post('/api/admin/applications/{id}', AdminApiController::class, 'decideApplication');
$routing->post('/api/admin/venues/{id}', AdminApiController::class, 'decideVenue');
$routing->post('/api/venues/{id}/reservations', ReservationApiController::class, 'create');
$routing->post('/api/reservations/{id}/cancel', ReservationApiController::class, 'cancel');

try {
    $routeFound = $routing->dispatch(
        $_SERVER['REQUEST_METHOD'],
        $_SERVER['REQUEST_URI'],
    );

    if (!$routeFound && $routing->allowedMethods() !== []) {
        (new DefaultController())->methodNotAllowed($routing->allowedMethods());
    } elseif (!$routeFound) {
        http_response_code(404);
        (new DefaultController())->notFound();
    }
} catch (Throwable $exception) {
    error_log((string) $exception);

    // Usuwa niedokończony widok z bufora, żeby na stronie błędu nie został jego fragment.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    // Żądanie fetch() do /api/… dostaje błąd w JSON jak inne odpowiedzi API (Laboratorium 11), a skrypt strony pokazuje
    // jego treść. Szczegóły wyjątku (np. treść zapytania SQL) trafiają tylko do logu.
    if (str_starts_with((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/api/')) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => App\Translator::getInstance()->get('api.server_error')], JSON_UNESCAPED_UNICODE);
        exit;
    }

    (new DefaultController())->serverError();
}
