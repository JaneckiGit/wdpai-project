<?php

declare(strict_types=1);

namespace App\Controller;

use App\Translator;

/* Laboratorium 14: przełącznik języka PL / EN w każdym widoku (formularz POST z tokenem CSRF w layoucie). */
final class LanguageController extends AppController
{
    public function change(): void
    {
        $this->requireCsrfToken();

        $language = $_POST['language'] ?? null;

        if (!Translator::isSupported($language)) {
            $this->renderError(422, $this->t('error.language_title'), $this->t('error.language_message'));
            return;
        }

        // Rok w ciasteczku, tylko przez HTTPS i bez dostępu z JavaScriptu – jak ciasteczko sesji.
        setcookie(Translator::COOKIE, $language, [
            'expires' => time() + 365 * 24 * 3600,
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        $this->redirect(self::returnPath($_POST['returnTo'] ?? null));
    }

    /* Powrót na tę samą stronę. Przyjmujemy tylko ścieżkę w tej aplikacji („/…”, nie „//host”), więc formularz
       nie przekieruje na obcą stronę (open redirect). */
    private static function returnPath(mixed $path): string
    {
        if (!is_string($path) || !str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $path) === 1) {
            return '/venues';
        }

        return $path;
    }
}
