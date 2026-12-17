<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Repository\ReservationRepository;
use JsonException;

/*
 * Endpoint JSON panelu gospodarza (Laboratorium 11): akceptacja albo odrzucenie prośby o rezerwację przez fetch()
 * bez przeładowania strony. Budowa jak block() w UserApiController: token w nagłówku, JSON w body, błędy w JSON.
 */
final class HostRequestApiController extends AppController
{
    // Decyzja z body żądania i status rezerwacji, który zapisuje.
    private const DECISIONS = [
        'accept' => 'accepted',
        'reject' => 'rejected',
    ];

    private ReservationRepository $reservations;

    public function __construct()
    {
        $this->reservations = new ReservationRepository($this->database());
    }

    public function decide(int $id): never
    {
        $host = $this->requireHostApi();
        $this->requireValidCsrfToken();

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

        if (!is_string($decision) || !isset(self::DECISIONS[$decision])) {
            $this->json(
                ['error' => 'Pole decision musi mieć wartość accept albo reject.'],
                422,
            );
        }

        $status = self::DECISIONS[$decision];

        if (!$this->reservations->decidePendingForHost($id, $host->getId(), $status)) {
            $this->json(
                ['error' => 'Prośba o rezerwację nie istnieje, ma już decyzję albo wygasła.'],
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
     * Gość, konto bez roli gospodarza i konto zablokowane dostają 403 w JSON. Przekierowanie na logowanie
     * z requireHost() nie nadaje się dla fetch(): przeglądarka poszłaby za nim i dostała stronę HTML z kodem 200.
     */
    private function requireHostApi(): User
    {
        $user = $this->currentUser();

        if ($user === null || !$user->isHost()) {
            $this->json(['error' => 'Brak dostępu.'], 403);
        }

        return $user;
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
