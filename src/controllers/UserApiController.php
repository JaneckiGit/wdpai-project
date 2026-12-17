<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\UserFilterForm;
use App\Repository\UserRepository;
use JsonException;

/* Endpointy JSON panelu użytkowników (Laboratorium 11): lista z filtrami, blokada i usunięcie konta – bez widoku PHP. */
final class UserApiController extends AppController
{
    private UserRepository $users;

    public function __construct()
    {
        $this->users = UserRepository::getInstance($this->database());
    }

    public function index(): never
    {
        $this->requireAdminApi();

        // Wyszukiwanie i grupa z adresu (?q=…&group=…) – te same reguły co w UserFilterForm; błędny filtr daje 400.
        $form = new UserFilterForm($_GET);

        if (!$form->isValid()) {
            $this->json(['error' => implode(' ', $form->errors())], 400);
        }

        $this->json(['data' => $this->users->findAllForAdmin(
            $form->group === 'hosts',
            $form->group === 'blocked',
            $form->query,
        )]);
    }

    public function delete(int $id): never
    {
        $this->requireAdminApi();
        $this->requireValidCsrfToken();

        if ($id === (int) ($_SESSION['user_id'] ?? 0)) {
            $this->json(
                ['error' => 'Nie możesz usunąć własnego konta.'],
                422,
            );
        }

        if (!$this->users->delete($id)) {
            $this->json(['error' => 'Użytkownik nie istnieje.'], 404);
        }

        $this->noContent();
    }

    public function block(int $id): never
    {
        $this->requireAdminApi();
        $this->requireValidCsrfToken();

        if ($id === (int) ($_SESSION['user_id'] ?? 0)) {
            $this->json(
                ['error' => 'Nie możesz zablokować własnego konta.'],
                422,
            );
        }

        try {
            $payload = json_decode(
                file_get_contents('php://input') ?: '',
                true,
                512,
                JSON_THROW_ON_ERROR,
            );
        } catch (JsonException) {
            $this->json(['error' => 'Niepoprawny JSON.'], 400);
        }

        if (!is_array($payload)
            || !array_key_exists('isBlocked', $payload)
            || !is_bool($payload['isBlocked'])
        ) {
            $this->json(
                ['error' => 'Pole isBlocked musi być typu boolean.'],
                422,
            );
        }

        if (!$this->users->setBlocked($id, $payload['isBlocked'])) {
            $this->json(['error' => 'Użytkownik nie istnieje.'], 404);
        }

        $this->json([
            'data' => [
                'id' => $id,
                'isBlocked' => $payload['isBlocked'],
            ],
        ]);
    }

    /*
     * Rola z konta w bazie, wczytanego przy każdym żądaniu (currentUser()), a nie z $_SESSION['user_role'] z instrukcji –
     * odebrana rola albo blokada działa od razu. Gość i konto bez roli dostają 403 w JSON, a nie przekierowanie na logowanie.
     */
    private function requireAdminApi(): void
    {
        if ($this->currentUser()?->isAdmin() !== true) {
            $this->json(['error' => 'Brak dostępu.'], 403);
        }
    }

    private function requireValidCsrfToken(): void
    {
        $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

        if (!$this->isCsrfTokenValid($token)) {
            $this->json(['error' => 'Niepoprawny token CSRF.'], 403);
        }
    }
}
