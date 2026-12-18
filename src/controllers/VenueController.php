<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\ReservationForm;
use App\Form\VenueFilterForm;
use App\Repository\DictionaryRepository;
use App\Repository\ReservationRepository;
use App\Repository\VenuePhotoRepository;
use App\Repository\VenueRepository;

final class VenueController extends AppController
{
    private VenueRepository $venues;
    private ReservationRepository $reservations;
    private DictionaryRepository $dictionaries;
    private VenuePhotoRepository $photos;

    public function __construct()
    {
        $this->venues = new VenueRepository($this->database());
        $this->reservations = new ReservationRepository($this->database());
        $this->dictionaries = new DictionaryRepository($this->database());
        $this->photos = new VenuePhotoRepository($this->database());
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
            'pageTitle' => $this->t('nav.discover') . ' – PoGodzinach',
            'stylesheet' => 'venues',
            'activeNav' => 'venues',
            'scripts' => ['/js/reels.js'],
            'form' => $form,
            'errors' => $form->errors(),
            'searchQuery' => $form->query,
            'purposeNames' => $purposeNames,
            'venues' => $isValid ? $this->venues->findPublished($form->purpose, $form->mode, $form->query) : [],
            'mapbox' => $this->mapbox(),
        ]);
    }

    /*
     * Strona lokalu z panelem rezerwacji. Prośbę wysyła reservation.js przez fetch() do POST /api/venues/{id}/reservations
     * (ReservationApiController, Laboratorium 11), więc ta akcja tylko wyświetla stronę.
     */
    public function show(int $id): void
    {
        $venue = $this->venues->find($id);

        // Odkrywaj i strona lokalu pokazują tylko lokale opublikowane – szkic albo lokal w weryfikacji daje 404.
        if ($venue === null || !$venue->isPublished()) {
            $this->renderError(404, $this->t('error.venue_not_found_title'), $this->t('error.venue_not_found'));
            return;
        }

        // Zajętość lokalu w dniach, które można zarezerwować (dziś i 6 kolejnych).
        $days = ReservationForm::bookableDays();
        $occupancy = $this->reservations->findOccupancy($id, $days[0], $days[count($days) - 1]);

        $this->render('venue', [
            'pageTitle' => $venue->getName() . ' – PoGodzinach',
            'stylesheet' => 'venue',
            'activeNav' => 'venues',
            'scripts' => ['/js/reservation.js'],
            'venue' => $venue,
            'photos' => $this->photos->findByVenue($id),
            'purposeNames' => $this->dictionaries->purposes(),
            'amenityNames' => $this->dictionaries->amenities(),
            'days' => $days,
            'occupancy' => $occupancy,
            'form' => new ReservationForm($venue, $occupancy),
        ]);
    }
}
