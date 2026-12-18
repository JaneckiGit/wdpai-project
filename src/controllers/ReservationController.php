<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\ReservationRepository;

final class ReservationController extends AppController
{
    private ReservationRepository $reservations;

    public function __construct()
    {
        $this->reservations = new ReservationRepository($this->database());
    }

    /* Anulowanie idzie przez fetch() do POST /api/reservations/{id}/cancel (ReservationApiController, Laboratorium 11). */
    public function index(): void
    {
        $this->render('reservations', [
            'pageTitle' => $this->t('nav.my_reservations') . ' – PoGodzinach',
            'stylesheet' => 'reservations',
            'activeNav' => 'reservations',
            'reservations' => $this->reservations->findByUser($this->loggedInUser()->getId()),
            'scripts' => ['/js/reservations.js'],
        ]);
    }
}
