<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\ReservationForm;
use App\Model\Reservation;
use App\Model\User;
use App\Repository\ReservationRepository;
use App\Repository\VenueRepository;
use DateTimeImmutable;
use JsonException;

/*
 * Endpointy JSON najemcy (Laboratorium 11): prośba o rezerwację ze strony lokalu i anulowanie rezerwacji
 * w „Moich rezerwacjach” przez fetch() bez przeładowania strony. Budowa jak decide() w HostRequestApiController:
 * token w nagłówku X-CSRF-Token, JSON w body, błędy w JSON.
 */
final class ReservationApiController extends AppController
{
    private VenueRepository $venues;
    private ReservationRepository $reservations;

    public function __construct()
    {
        $this->venues = new VenueRepository($this->database());
        $this->reservations = new ReservationRepository($this->database());
    }

    /*
     * Body to pola formularza rezerwacji, np. {"mode": "seats", "purpose": "work", "date": "2026-12-18",
     * "hours": ["18", "19"], "seats": "2"}. Sprawdzenie wolnych miejsc i zapis prośby idą w jednej transakcji
     * z blokadą lokalu. Bez niej dwie prośby wysłane w tej samej chwili sprawdziłyby zajętość, zanim którakolwiek
     * się zapisze, i obie zajęłyby te same miejsca.
     */
    public function create(int $id): never
    {
        $user = $this->requireLoggedInApi('Zaloguj się, aby rezerwować lokale.');
        $this->requireValidCsrfToken();
        $input = $this->readFormInput();
        $venue = $this->venues->find($id);

        // Odkrywaj i strona lokalu pokazują tylko lokale opublikowane – szkic albo lokal w weryfikacji daje 404.
        if ($venue === null || !$venue->isPublished()) {
            $this->json(['error' => 'Lokal nie istnieje.'], 404);
        }

        $database = $this->database();
        $database->beginTransaction();

        try {
            // Zajętość czytamy dopiero po blokadzie – wtedy widać już prośbę, na którą czekaliśmy.
            $this->venues->lockForReservation($id);
            $days = ReservationForm::bookableDays();
            $occupancy = $this->reservations->findOccupancy($id, $days[0], $days[count($days) - 1]);
            $form = new ReservationForm($venue, $occupancy, $input);
            $reservation = null;

            if ($form->isValid()) {
                // Zaznaczone godziny idą jedna po drugiej, np. [18, 19, 20], więc rezerwacja kończy się o 21:00.
                $reservation = new Reservation(
                    null,
                    $id,
                    $user->getId(),
                    $form->mode,
                    $form->purpose,
                    new DateTimeImmutable($form->date),
                    $form->hours[0],
                    $form->hours[count($form->hours) - 1] + 1,
                    $form->mode === 'seats' ? (int) $form->seats : null,
                    'pending',
                );
                $this->reservations->save($reservation);
                $database->commit();
            } else {
                $database->rollBack();
            }
        } catch (\Throwable $exception) {
            $database->rollBack();
            throw $exception;
        }

        // Odpowiedź dopiero po zamknięciu transakcji – json() kończy skrypt.
        if ($reservation === null) {
            $this->json(
                [
                    'error' => 'Popraw zaznaczone pola.',
                    // Błędy pod nazwami pól formularza, np. {"hours": "Wybierz godziny rezerwacji."}.
                    'errors' => $form->errors(),
                ],
                422,
            );
        }

        $this->json(
            [
                'data' => [
                    'id' => $reservation->getId(),
                    'status' => $reservation->getStatus(),
                ],
            ],
            201,
        );
    }

    /* Bez body – adres mówi, którą rezerwację anulować. */
    public function cancel(int $id): never
    {
        $user = $this->requireLoggedInApi('Zaloguj się ponownie, aby anulować rezerwację.');
        $this->requireValidCsrfToken();
        $reservation = $this->reservations->find($id);

        // Cudza rezerwacja wygląda jak nieistniejąca – nie zdradzamy, że taki numer jest w bazie.
        if ($reservation === null || $reservation->getUserId() !== $user->getId()) {
            $this->json(['error' => 'Rezerwacja nie istnieje.'], 404);
        }

        if (!$reservation->isCancellable()) {
            $this->json(['error' => 'Ta rezerwacja jest już odrzucona, anulowana albo wygasła.'], 409);
        }

        // Rezerwacja zostaje w bazie ze statusem „anulowana”, żeby obie strony widziały historię.
        $reservation->setStatus('cancelled');
        $this->reservations->update($reservation);

        $this->json([
            'data' => [
                'id' => $id,
                'status' => $reservation->getStatus(),
            ],
        ]);
    }

    /*
     * Gość i konto zablokowane (currentUser() zwraca wtedy null) dostają 403 w JSON, jak w tabeli kodów
     * z Laboratorium 11. Przekierowanie na logowanie z loggedInUser() nie nadaje się dla fetch(): przeglądarka
     * poszłaby za nim i dostała stronę HTML z kodem 200. Komunikat podaje akcja, bo skrypty pokazują go użytkownikowi.
     */
    private function requireLoggedInApi(string $message): User
    {
        return $this->currentUser() ?? $this->json(['error' => $message], 403);
    }

    // Kopia metody z UserApiController (Laboratorium 11) – token z nagłówka X-CSRF-Token zamiast pola formularza.
    private function requireValidCsrfToken(): void
    {
        $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

        if (!$this->isCsrfTokenValid($token)) {
            $this->json(['error' => 'Niepoprawny token CSRF.'], 403);
        }
    }

    /*
     * Body jako pola formularza. ReservationForm czyta pola tekstowe jak z $_POST, więc liczbę (np. "seats": 2)
     * zamieniamy na tekst – inaczej formularz uznałby ją za puste pole i wziął wartość domyślną.
     */
    private function readFormInput(): array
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

        if (!is_array($payload)) {
            $this->json(['error' => 'Body musi być obiektem JSON z polami formularza.'], 422);
        }

        return array_map(
            static fn (mixed $value): mixed => is_int($value) || is_float($value) ? (string) $value : $value,
            $payload,
        );
    }
}
