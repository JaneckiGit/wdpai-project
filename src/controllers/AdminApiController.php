<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\HostApplicationRepository;
use App\Repository\VenueRepository;
use JsonException;

/*
 * Endpointy JSON Panelu administratora (Laboratorium 11): decyzje o wnioskach o rolę gospodarza i o lokalach
 * czekających na akceptację, wysyłane przez fetch() bez przeładowania strony. Budowa jak block() w UserApiController.
 */
final class AdminApiController extends AppController
{
    private HostApplicationRepository $applications;
    private VenueRepository $venues;

    public function __construct()
    {
        $this->applications = new HostApplicationRepository($this->database());
        $this->venues = new VenueRepository($this->database());
    }

    public function decideApplication(int $id): never
    {
        $this->requireAdminApi();
        $this->requireValidCsrfToken();

        $decision = $this->readDecision(['approve', 'reject']);
        $decided = $decision === 'approve'
            ? $this->applications->approve($id)
            : $this->applications->reject($id);

        if (!$decided) {
            $this->json(
                ['error' => 'Wniosek nie istnieje albo ma już decyzję.'],
                404,
            );
        }

        $this->json([
            'data' => [
                'id' => $id,
                'status' => $decision === 'approve' ? 'approved' : 'rejected',
            ],
        ]);
    }

    public function decideVenue(int $id): never
    {
        $this->requireAdminApi();
        $this->requireValidCsrfToken();

        $decision = $this->readDecision(['publish', 'reject']);
        $status = $decision === 'publish' ? 'published' : 'rejected';

        if (!$this->venues->decidePending($id, $status)) {
            $this->json(
                ['error' => 'Lokal nie istnieje albo nie czeka już na akceptację.'],
                404,
            );
        }

        $this->json([
            'data' => [
                'id' => $id,
                'status' => $status,
            ],
        ]);
    }

    /*
     * Pole decision z JSON-a w body: niepoprawny JSON daje 400, a wartość spoza listy – 422 (jak isBlocked w block()).
     *
     * @param list<string> $allowed
     */
    private function readDecision(array $allowed): string
    {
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

        $decision = is_array($payload) ? ($payload['decision'] ?? null) : null;

        if (!in_array($decision, $allowed, true)) {
            $this->json(
                ['error' => 'Pole decision musi mieć wartość ' . implode(' albo ', $allowed) . '.'],
                422,
            );
        }

        return $decision;
    }

    // Kopia metody z UserApiController (Laboratorium 11): gość i konto bez roli administratora dostają 403 w JSON.
    private function requireAdminApi(): void
    {
        if ($this->currentUser()?->isAdmin() !== true) {
            $this->json(['error' => 'Brak dostępu.'], 403);
        }
    }

    // Kopia metody z UserApiController (Laboratorium 11) – token z nagłówka X-CSRF-Token zamiast pola formularza.
    private function requireValidCsrfToken(): void
    {
        $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

        if (!$this->isCsrfTokenValid($token)) {
            $this->json(['error' => 'Niepoprawny token CSRF.'], 403);
        }
    }
}
