<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\AvailabilityWindowForm;
use App\Form\HostApplicationForm;
use App\Form\VenueForm;
use App\Form\VenuePhotosForm;
use App\Form\VenueReelForm;
use App\Model\AvailabilityWindow;
use App\Model\HostApplication;
use App\Model\Reservation;
use App\Model\User;
use App\Model\Venue;
use App\Repository\DictionaryRepository;
use App\Repository\HostApplicationRepository;
use App\Repository\ReservationRepository;
use App\Repository\VenuePhotoRepository;
use App\Repository\VenueRepository;
use App\Service\Mp4Inspector;
use App\Service\PhotoStorage;
use App\Service\ReelStorage;

final class HostController extends AppController
{
    // Prośba bez decyzji gospodarza wygasa po tylu godzinach od wysłania.
    private const REQUEST_HOURS_TO_DECIDE = 24;

    private const DASHBOARD_STATUS_MESSAGES = [
        'venue-submitted' => 'Lokal wysłany do weryfikacji – pojawi się w Odkrywaj po akceptacji administratora.',
        'venue-draft' => 'Szkic lokalu zapisany – znajdziesz go w „Twoich lokalach”.',
    ];

    private const APPLICATION_STATUS_MESSAGES = [
        'sent' => 'Wniosek wysłany. Administrator sprawdzi go w ciągu 1 dnia roboczego – po akceptacji w zakładce „Dla gospodarzy” otworzy się Twój panel.',
    ];

    private VenueRepository $venues;
    private ReservationRepository $reservations;
    private DictionaryRepository $dictionaries;
    private HostApplicationRepository $applications;
    private VenuePhotoRepository $photos;
    private PhotoStorage $photoStorage;
    private ReelStorage $reelStorage;

    public function __construct()
    {
        $this->photos = new VenuePhotoRepository($this->database());
        $this->photoStorage = new PhotoStorage();
        $this->reelStorage = new ReelStorage();
        $this->applications = new HostApplicationRepository($this->database());
        $this->venues = new VenueRepository($this->database());
        $this->reservations = new ReservationRepository($this->database());
        $this->dictionaries = new DictionaryRepository($this->database());
    }

    public function dashboard(): void
    {
        $user = $this->requireHost();

        $venues = $this->hostVenues();
        $requests = $this->reservations->findPendingForHost($user->getId());

        $this->render('host-dashboard', [
            'pageTitle' => 'Panel gospodarza – PoGodzinach',
            'stylesheet' => 'host',
            'scripts' => ['/js/decisions.js'],
            'activeNav' => 'host',
            'requests' => array_map(fn (Reservation $reservation): array => $this->requestDetails($reservation, $venues[$reservation->getVenueId()]), $requests),
            'venues' => $venues,
            'purposeNames' => $this->dictionaries->purposes(),
            'statusMessage' => $this->statusMessage(self::DASHBOARD_STATUS_MESSAGES),
        ]);
    }

    /* Panel, lokale i prośby są tylko dla gospodarza: gość trafia na logowanie, a pozostali do wniosku o tę rolę. */
    private function requireHost(): User
    {
        $user = $this->loggedInUser();

        if (!$user->isHost()) {
            $this->redirect('/host/apply');
        }

        return $user;
    }

    /** @return array<int, Venue> lokale zalogowanego gospodarza w każdym statusie, kluczem jest id lokalu */
    private function hostVenues(): array
    {
        $venues = [];
        foreach ($this->venues->findByHost($this->loggedInUser()->getId()) as $venue) {
            $venues[$venue->getId()] = $venue;
        }

        return $venues;
    }

    /*
     * Dane prośby do widoku; kwota to miejsca × godziny × cena za miejsce albo godziny × cena za cały lokal.
     * Cenę bierzemy z okna, w którym leży termin; gdy gospodarz zmienił już okna, z pierwszego okna w tym trybie.
     */
    private function requestDetails(Reservation $reservation, Venue $venue): array
    {
        $isSeats = $reservation->getMode() === 'seats';
        $hours = $reservation->getEndHour() - $reservation->getStartHour();
        $window = $venue->findWindow($reservation->getMode(), (int) $reservation->getDate()->format('N'), $reservation->getStartHour())
            ?? $venue->getWindowsByMode()[$reservation->getMode()] ?? null;
        $price = $window?->getPrice() ?? 0.0;
        $count = $isSeats ? (int) $reservation->getSeats() : 1;
        $hoursSinceSent = intdiv(time() - $reservation->getCreatedAt()->getTimestamp(), 3600);

        return [
            'id' => $reservation->getId(),
            'guest' => (string) $reservation->getGuestName(),
            'venueName' => $venue->getName(),
            'date' => $reservation->getDate(),
            'from' => $reservation->getStartHour(),
            'to' => $reservation->getEndHour(),
            'purpose' => $reservation->getPurpose(),
            'mode' => $reservation->getMode(),
            'expiresInHours' => max(0, self::REQUEST_HOURS_TO_DECIDE - $hoursSinceSent),
            'hours' => $hours,
            'price' => $price,
            'count' => $count,
            'total' => $count * $hours * $price,
        ];
    }

    /* Wniosek o rolę gospodarza; imię, nazwisko i e-mail pochodzą z konta. */
    public function apply(): void
    {
        $user = $this->loggedInUser();

        // Gospodarz ma już panel, więc wniosku nie składa.
        if ($user->isHost()) {
            $this->redirect('/host');
        }

        $this->requireCsrfToken();
        $venueTypes = $this->dictionaries->venueTypes();
        $form = new HostApplicationForm($this->isPost() ? $_POST : [], array_keys($venueTypes));

        if ($this->isPost()) {
            // Jeden oczekujący wniosek na konto – tak samo pilnuje tego indeks host_applications_one_pending w bazie.
            if ($user->hasPendingApplication()) {
                $this->renderError(409, 'Wniosek już wysłany', 'Twój wniosek czeka na decyzję administratora.');
                return;
            }

            if ($form->isValid()) {
                $this->applications->save($this->newApplication($form));
                $this->redirect('/host/apply?status=sent');
            }

            http_response_code(422);
        }

        $this->render('host-application', [
            'pageTitle' => 'Zostań gospodarzem – PoGodzinach',
            'stylesheet' => 'host-application',
            'activeNav' => 'host',
            'scripts' => ['/js/char-count.js'],
            'venueTypes' => $venueTypes,
            'hasPendingApplication' => $user->hasPendingApplication(),
            'form' => $form,
            'errors' => $form->errors(),
            'statusMessage' => $this->statusMessage(self::APPLICATION_STATUS_MESSAGES),
        ]);
    }

    /* Nowy wniosek z poprawnego formularza; pusty numer lokalu zapisujemy jako NULL. */
    private function newApplication(HostApplicationForm $form): HostApplication
    {
        $user = $this->loggedInUser();
        $address = $form->address;

        return new HostApplication(
            null,
            $user->getId(),
            $user->getFullName(),
            $user->getEmail(),
            $form->phone,
            $form->normalizedNip(),
            $form->companyName,
            $form->venueName,
            $form->venueType,
            $address->street,
            $address->buildingNumber,
            $address->unitNumber === '' ? null : $address->unitNumber,
            $address->postalCode,
            $address->city,
            $form->message,
            'pending',
        );
    }

    public function addVenue(): void
    {
        $this->requireHost();
        $this->requireCsrfToken();

        $form = new VenueForm($this->isPost() ? $_POST : [], array_keys($this->dictionaries->venueTypes()), array_keys($this->dictionaries->purposes()));
        $photos = new VenuePhotosForm($_FILES['photos'] ?? [], $_POST, [], !$form->isDraft());
        $reel = new VenueReelForm($_FILES['reel'] ?? [], $_POST, new Mp4Inspector());

        if ($this->isPost()) {
            // Wszystkie formularze są sprawdzane zawsze, żeby gospodarz zobaczył od razu wszystkie błędy.
            $isValid = $form->isValid();
            $isValid = $photos->isValid() && $isValid;

            if ($reel->isValid() && $isValid) {
                $venue = $this->venueFromForm($form);
                $this->saveWithMedia($photos, $reel, function () use ($venue): int {
                    $this->venues->save($venue);

                    return (int) $venue->getId();
                });
                $this->redirect('/host?status=' . ($form->isDraft() ? 'venue-draft' : 'venue-submitted'));
            }

            http_response_code(422);
        }

        $this->renderVenueForm($form, $photos, $reel, 'Dodaj lokal', '/host/venues/new');
    }

    /*
     * Laboratorium 13: zapis lokalu razem ze zdjęciami i rolką. Pliki trafiają na dysk przed zapisem w bazie, bo baza
     * dostaje ich ścieżki; gdy zapis w bazie się nie uda, nowe pliki są kasowane, żeby nie zostały bez wiersza. Pliki
     * usuniętych albo zastąpionych zdjęć i rolki znikają z dysku dopiero po udanym zapisie – wcześniej lokal wciąż
     * by ich używał.
     *
     * @param callable(): int $saveVenue zapisuje lokal i zwraca jego id
     */
    private function saveWithMedia(VenuePhotosForm $photos, VenueReelForm $reel, callable $saveVenue): void
    {
        $storedPhotos = [];
        $storedReel = null;

        try {
            foreach ($photos->acceptedFiles() as $file) {
                $storedPhotos[] = $this->photoStorage->store($file['tmp_name'], $file['extension']);
            }

            if ($reel->acceptedFile() !== null) {
                $storedReel = $this->reelStorage->store($reel->acceptedFile());
            }

            $venueId = $saveVenue();
            $removedPhotos = $this->photos->replace($venueId, $photos->removeIds, $storedPhotos);
            // Nowy plik zastępuje rolkę; „Usuń rolkę” bez nowego pliku zostawia lokal bez rolki.
            $previousReel = $storedReel !== null || $reel->remove
                ? $this->venues->replaceReel($venueId, $storedReel)
                : null;
        } catch (\Throwable $exception) {
            foreach ($storedPhotos as $path) {
                $this->photoStorage->delete($path);
            }

            if ($storedReel !== null) {
                $this->reelStorage->delete($storedReel);
            }

            throw $exception;
        }

        foreach ($removedPhotos as $path) {
            $this->photoStorage->delete($path);
        }

        if ($previousReel !== null) {
            $this->reelStorage->delete($previousReel);
        }
    }

    /*
     * Edycja lokalu gospodarza w każdym statusie. „Zapisz szkic” zapisuje go jako szkic, a „Wyślij do weryfikacji” –
     * jako czekający na akceptację, także gdy był opublikowany: znika wtedy z Odkrywaj, dopóki administrator
     * nie sprawdzi zmian. Cudzy albo nieistniejący lokal daje 404.
     */
    public function editVenue(int $id): void
    {
        $user = $this->requireHost();
        $this->requireCsrfToken();
        $venue = $this->venues->find($id);

        if ($venue === null || $venue->getHostId() !== $user->getId()) {
            $this->renderError(404, 'Nie znaleziono lokalu', 'Taki lokal nie istnieje albo nie należy do Ciebie.');
            return;
        }

        $venueTypes = array_keys($this->dictionaries->venueTypes());
        $purposes = array_keys($this->dictionaries->purposes());
        $form = $this->isPost() ? new VenueForm($_POST, $venueTypes, $purposes) : VenueForm::fromVenue($venue, $venueTypes, $purposes);
        $photos = new VenuePhotosForm($_FILES['photos'] ?? [], $_POST, $this->photos->findByVenue($id), !$form->isDraft());
        $reel = new VenueReelForm($_FILES['reel'] ?? [], $_POST, new Mp4Inspector());

        if ($this->isPost()) {
            $isValid = $form->isValid();
            $isValid = $photos->isValid() && $isValid;

            if ($reel->isValid() && $isValid) {
                $this->saveWithMedia($photos, $reel, function () use ($form, $venue, $id): int {
                    $this->venues->updateDetails($this->venueFromForm($form, $venue));

                    return $id;
                });
                $this->redirect('/host?status=' . ($form->isDraft() ? 'venue-draft' : 'venue-submitted'));
            }

            http_response_code(422);
        }

        $this->renderVenueForm($form, $photos, $reel, 'Edytuj lokal', '/host/venues/' . $id . '/edit', $venue);
    }

    /* Ten sam widok formularza dla „Dodaj lokal” i edycji; różnią się nagłówkiem, adresem wysyłki i uwagą o publikacji. */
    private function renderVenueForm(VenueForm $form, VenuePhotosForm $photos, VenueReelForm $reel, string $heading, string $formAction, ?Venue $edited = null): void
    {
        $this->render('add-venue', [
            'pageTitle' => $heading . ' – PoGodzinach',
            'stylesheet' => 'add-venue',
            'activeNav' => 'host',
            // add-venue.js zostaje na końcu widoku: tworzy mapę, więc musi działać po mapbox-gl.js z CDN.
            'scripts' => ['/js/char-count.js'],
            'heading' => $heading,
            'formAction' => $formAction,
            'mapbox' => $this->mapbox(),
            'purposeNames' => $this->dictionaries->purposes(),
            'venueTypes' => $this->dictionaries->venueTypes(),
            'form' => $form,
            'errors' => $form->errors() + $photos->errors() + $reel->errors(),
            // Laboratorium 13: zapisane zdjęcia z polami „Usuń” i liczba nowych, które jeszcze można dodać.
            'savedPhotos' => $edited === null ? [] : $this->photos->findByVenue((int) $edited->getId()),
            'removePhotoIds' => $photos->removeIds,
            'photosToReselect' => $photos->hasUploads() && $this->isPost(),
            // Rolka: zapisana (odtwarzacz z polem „Usuń rolkę”) i czy po błędzie trzeba wybrać plik ponownie.
            'savedReelUrl' => $edited?->getReelUrl(),
            'removeReel' => $reel->remove,
            'reelToReselect' => $reel->hasUpload() && $this->isPost(),
            'statusMessage' => $edited !== null && $edited->isPublished()
                ? 'Ten lokal jest opublikowany. Po zapisaniu zmian wróci do weryfikacji i zniknie z Odkrywaj, dopóki administrator go nie zatwierdzi.'
                : null,
        ]);
    }

    /*
     * Lokal z poprawnego formularza: szkic albo lokal do weryfikacji (status pending). Puste pola szkicu zapisujemy
     * jako NULL. Przy edycji lokal zachowuje id, datę dodania, dzielnicę i udogodnienia – tych formularz nie zbiera.
     */
    private function venueFromForm(VenueForm $form, ?Venue $edited = null): Venue
    {
        $user = $this->loggedInUser();
        $address = $form->address;
        $orNull = static fn (string $value): ?string => $value === '' ? null : $value;

        $windows = array_map(static fn (AvailabilityWindowForm $window): AvailabilityWindow => new AvailabilityWindow(
            null,
            $window->mode,
            $window->weekdays(),
            $window->startHour(),
            $window->endHour(),
            (int) $window->capacity,
            $window->priceValue(),
            (int) $window->minHours,
        ), $form->filledWindows());

        return new Venue(
            $edited?->getId(),
            $user->getId(),
            $user->getFullName(),
            $form->name,
            $orNull($form->type),
            $orNull($address->street),
            $orNull($address->buildingNumber),
            $orNull($address->unitNumber),
            $orNull($address->postalCode),
            $orNull($address->city),
            $edited?->getDistrict(),
            (float) $form->latitude,
            (float) $form->longitude,
            $orNull($form->description),
            $form->entryMode,
            $orNull($form->entryInstructions),
            $form->isDraft() ? 'draft' : 'pending',
            $edited?->getCreatedAt(),
            $form->purposes,
            $edited?->getAmenities() ?? [],
            $windows,
        );
    }
}
