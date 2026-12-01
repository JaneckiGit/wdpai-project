<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\ReservationForm;
use App\Form\VenueFilterForm;
use App\Model\Occupancy;
use App\Model\Reservation;
use App\Model\Venue;
use App\Repository\DictionaryRepository;
use App\Repository\ReservationRepository;
use App\Repository\VenueRepository;
use DateTimeImmutable;

final class VenueController extends AppController
{
    private const VENUE_STATUS_MESSAGES = [
        'request-sent' => 'Prośba o rezerwację wysłana. Gospodarz ma 24 h na odpowiedź – status sprawdzisz w „Moich rezerwacjach”.',
    ];

    private VenueRepository $venues;
    private ReservationRepository $reservations;
    private DictionaryRepository $dictionaries;

    public function __construct()
    {
        $this->venues = new VenueRepository($this->database());
        $this->reservations = new ReservationRepository($this->database());
        $this->dictionaries = new DictionaryRepository($this->database());
    }

    public function index(): void
    {
        $purposeNames = $this->dictionaries->purposes();
        $form = new VenueFilterForm($_GET, array_keys($purposeNames));
        $isValid = $form->isValid();

        if (!$isValid) {
            http_response_code(400);
        }

        $this->render('venues', [
            'pageTitle' => 'Odkrywaj – PoGodzinach',
            'stylesheet' => 'venues',
            'activeNav' => 'venues',
            'form' => $form,
            'errors' => $form->errors(),
            'searchQuery' => $form->query,
            'purposeNames' => $purposeNames,
            'venues' => $isValid ? $this->venues->findPublished($form->purpose, $form->mode, $form->query) : [],
            'mapbox' => $this->mapbox(),
        ]);
    }

    public function show(int $id): void
    {
        $venue = $this->findPublishedVenue($id);

        if ($venue === null) {
            $this->renderVenueNotFound();
            return;
        }

        $occupancy = $this->findOccupancy($id);
        $this->renderVenue($venue, $occupancy, new ReservationForm($venue, $occupancy));
    }

    /*
     * Sprawdzenie wolnych miejsc i zapis prośby idą w jednej transakcji z blokadą lokalu. Bez niej dwie prośby
     * wysłane w tej samej chwili sprawdziłyby zajętość, zanim którakolwiek się zapisze, i obie zajęłyby te same miejsca.
     */
    public function requestReservation(int $id): void
    {
        // Lokale przegląda każdy, ale prośbę o rezerwację wysyła tylko zalogowane konto.
        $user = $this->loggedInUser();
        $this->requireCsrfToken();
        $venue = $this->findPublishedVenue($id);

        if ($venue === null) {
            $this->renderVenueNotFound();
            return;
        }

        $database = $this->database();
        $database->beginTransaction();

        try {
            // Zajętość czytamy dopiero po blokadzie – wtedy widać już prośbę, na którą czekaliśmy.
            $this->venues->lockForReservation($id);
            $occupancy = $this->findOccupancy($id);
            $form = new ReservationForm($venue, $occupancy, $_POST);

            if ($form->isValid()) {
                // Zaznaczone godziny idą jedna po drugiej, np. [18, 19, 20], więc rezerwacja kończy się o 21:00.
                $this->reservations->save(new Reservation(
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
                ));
                $database->commit();
                $this->redirect('/venues/' . $id . '?status=request-sent');
            }

            $database->rollBack();
        } catch (\Throwable $exception) {
            $database->rollBack();
            throw $exception;
        }

        http_response_code(422);
        $this->renderVenue($venue, $occupancy, $form);
    }

    /* Odkrywaj i strona lokalu pokazują tylko lokale opublikowane – szkic albo lokal w weryfikacji daje 404. */
    private function findPublishedVenue(int $id): ?Venue
    {
        $venue = $this->venues->find($id);

        return $venue !== null && $venue->isPublished() ? $venue : null;
    }

    /* Zajętość lokalu w dniach, które można zarezerwować (dziś i 6 kolejnych). */
    private function findOccupancy(int $venueId): Occupancy
    {
        $days = ReservationForm::bookableDays();

        return $this->reservations->findOccupancy($venueId, $days[0], $days[count($days) - 1]);
    }

    private function renderVenue(Venue $venue, Occupancy $occupancy, ReservationForm $form): void
    {
        $this->render('venue', [
            'pageTitle' => $venue->getName() . ' – PoGodzinach',
            'stylesheet' => 'venue',
            'activeNav' => 'venues',
            'venue' => $venue,
            'purposeNames' => $this->dictionaries->purposes(),
            'amenityNames' => $this->dictionaries->amenities(),
            'days' => ReservationForm::bookableDays(),
            'occupancy' => $occupancy,
            'form' => $form,
            'errors' => $form->errors(),
            'statusMessage' => $this->statusMessage(self::VENUE_STATUS_MESSAGES),
        ]);
    }

    private function renderVenueNotFound(): void
    {
        $this->renderError(404, 'Nie znaleziono lokalu', 'Taki lokal nie istnieje.');
    }
}
