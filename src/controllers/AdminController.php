<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\UserFilterForm;
use App\Model\User;
use App\Repository\DictionaryRepository;
use App\Repository\HostApplicationRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use App\Repository\VenueRepository;

final class AdminController extends AppController
{
    private const APPLICATION_DECISIONS = ['approve', 'reject'];
    private const VENUE_DECISIONS = ['publish', 'reject'];
    private const USER_ACTIONS = ['block', 'unblock', 'revoke-host'];

    private const STATUS_MESSAGES = [
        'application-approve' => 'Wniosek zatwierdzony – użytkownik ma teraz panel gospodarza.',
        'application-reject' => 'Wniosek odrzucony.',
        'venue-publish' => 'Lokal opublikowany – pojawi się w Odkrywaj.',
        'venue-reject' => 'Lokal odrzucony.',
    ];

    // Akcje na kontach przekierowują do tabeli użytkowników (#users), więc ich komunikat pokazuje się przy tabeli.
    private const USER_STATUS_MESSAGES = [
        'user-block' => 'Użytkownik zablokowany.',
        'user-unblock' => 'Użytkownik odblokowany.',
        'user-revoke-host' => 'Rola gospodarza odebrana. Lokale tego konta zniknęły z Odkrywaj, a prośby czekające na jego decyzję zostały odrzucone.',
    ];

    private UserRepository $users;
    private HostApplicationRepository $applications;
    private VenueRepository $venues;
    private ReservationRepository $reservations;
    private DictionaryRepository $dictionaries;

    public function __construct()
    {
        $this->users = new UserRepository($this->database());
        $this->applications = new HostApplicationRepository($this->database());
        $this->venues = new VenueRepository($this->database());
        $this->reservations = new ReservationRepository($this->database());
        $this->dictionaries = new DictionaryRepository($this->database());
    }

    public function dashboard(): void
    {
        $this->requireAdmin();

        $form = new UserFilterForm($_GET);
        $isValid = $form->isValid();

        if (!$isValid) {
            http_response_code(400);
        }

        $this->render('admin', [
            'pageTitle' => 'Panel administratora – PoGodzinach',
            'stylesheet' => 'admin',
            'activeNav' => '',
            'applications' => $this->applications->findPending(),
            'pendingVenues' => $this->venues->findByStatus('pending'),
            'purposeNames' => $this->dictionaries->purposes(),
            'venueTypes' => $this->dictionaries->venueTypes(),
            'users' => $isValid ? $this->users->findForAdmin($form->group === 'hosts', $form->group === 'blocked', $form->query) : [],
            'groups' => UserFilterForm::GROUPS,
            'form' => $form,
            'errors' => $form->errors(),
            'statusMessage' => $this->statusMessage(self::STATUS_MESSAGES),
            'userStatusMessage' => $this->statusMessage(self::USER_STATUS_MESSAGES),
        ]);
    }

    /* Panel użytkowników (Laboratorium 11): sam szkielet strony – listę pobiera users.js z GET /api/users. */
    public function users(): void
    {
        $this->requireAdmin();

        $this->render('admin-users', [
            'pageTitle' => 'Użytkownicy – PoGodzinach',
            'csrfToken' => $this->csrfToken(),
            'stylesheet' => 'users',
            'scripts' => ['/js/users.js'],
            'groups' => UserFilterForm::GROUPS,
            'statusMessage' => $this->statusMessage(self::USER_STATUS_MESSAGES),
        ]);
    }

    /* Odebranie roli gospodarza – formularz POST z wiersza panelu użytkowników; po zmianie strona się przeładowuje. */
    public function revokeHost(int $id): void
    {
        $this->requireAdmin();
        $this->requireCsrfToken();

        $user = $this->users->find($id);

        // Konta administratorów nie ma na liście, więc akcja na nim wygląda jak na nieistniejącym.
        if ($user === null || $user->isAdmin()) {
            $this->renderError(404, 'Nie znaleziono użytkownika', 'Użytkownik o podanym numerze nie istnieje.');
            return;
        }

        if (!$user->isHost()) {
            $this->renderError(409, 'Nie można wykonać tej akcji', 'To konto nie ma roli gospodarza.');
            return;
        }

        $user->revokeHostRole();
        $this->saveRevokedHost($user);
        $this->redirect('/admin/users?status=user-revoke-host');
    }

    public function decideApplication(int $id): void
    {
        $this->requireAdmin();
        $this->requireCsrfToken();

        $decision = $_POST['decision'] ?? null;

        if (!in_array($decision, self::APPLICATION_DECISIONS, true)) {
            $this->renderError(400, 'Nieprawidłowe żądanie', 'Nie rozpoznano decyzji dla tego wniosku.');
            return;
        }

        $application = $this->applications->find($id);

        if ($application === null || !$application->isPending()) {
            $this->renderError(404, 'Nie znaleziono wniosku', 'Wniosek o podanym numerze nie istnieje albo ma już decyzję.');
            return;
        }

        if ($decision === 'approve') {
            $this->applications->approve($application);
        } else {
            $this->applications->reject($application);
        }

        $this->redirect('/admin?status=application-' . $decision);
    }

    public function decideVenue(int $id): void
    {
        $this->requireAdmin();
        $this->requireCsrfToken();

        $decision = $_POST['decision'] ?? null;

        if (!in_array($decision, self::VENUE_DECISIONS, true)) {
            $this->renderError(400, 'Nieprawidłowe żądanie', 'Nie rozpoznano decyzji dla tego lokalu.');
            return;
        }

        $venue = $this->venues->find($id);

        if ($venue === null || $venue->getStatus() !== 'pending') {
            $this->renderError(404, 'Nie znaleziono lokalu', 'Lokal o podanym numerze nie czeka na akceptację.');
            return;
        }

        $venue->setStatus($decision === 'publish' ? 'published' : 'rejected');
        $this->venues->update($venue);
        $this->redirect('/admin?status=venue-' . $decision);
    }

    /* Blokada, odblokowanie albo odebranie roli gospodarza; akcja musi pasować do obecnego stanu konta. */
    public function updateUser(int $id): void
    {
        $this->requireAdmin();
        $this->requireCsrfToken();

        $action = $_POST['action'] ?? null;

        if (!in_array($action, self::USER_ACTIONS, true)) {
            $this->renderError(400, 'Nieprawidłowe żądanie', 'Nie rozpoznano akcji dla tego użytkownika.');
            return;
        }

        $user = $this->users->find($id);

        // Konta administratorów nie ma w tabeli panelu, więc akcja na nim wygląda jak na nieistniejącym.
        if ($user === null || $user->isAdmin()) {
            $this->renderError(404, 'Nie znaleziono użytkownika', 'Użytkownik o podanym numerze nie istnieje.');
            return;
        }

        $isAllowed = match ($action) {
            'block' => !$user->isBlocked(),
            'unblock' => $user->isBlocked(),
            'revoke-host' => $user->isHost(),
        };

        if (!$isAllowed) {
            $this->renderError(409, 'Nie można wykonać tej akcji', 'Konto jest już w tym stanie albo nie ma roli gospodarza.');
            return;
        }

        match ($action) {
            'block' => $user->block(),
            'unblock' => $user->unblock(),
            'revoke-host' => $user->revokeHostRole(),
        };

        if ($action === 'revoke-host') {
            $this->saveRevokedHost($user);
        } else {
            $this->users->update($user);
        }

        $this->redirect('/admin?status=user-' . $action . '#users');
    }

    /* Panel i jego decyzje są tylko dla administratora: gość trafia na logowanie, a zalogowany bez tej roli dostaje 403. */
    private function requireAdmin(): void
    {
        if (!$this->loggedInUser()->isAdmin()) {
            $this->denyAccess('Brak dostępu', 'Ta strona jest tylko dla administratora.');
        }
    }

    /*
     * Odebranie roli gospodarza zmienia trzy tabele: konto traci rolę (users), jego opublikowane i czekające lokale
     * dostają status „odrzucony” (venues), a prośby czekające na jego decyzję – „odrzucona” (reservations).
     * Jedna transakcja: gdy któryś UPDATE się nie uda, rollBack() cofa pozostałe, więc nie zostanie konto bez roli
     * z lokalami, które dalej są w Odkrywaj i przyjmują prośby.
     */
    private function saveRevokedHost(User $user): void
    {
        $database = $this->database();
        $database->beginTransaction();

        try {
            $this->users->update($user);
            $this->venues->rejectByHost($user->getId());
            $this->reservations->rejectPendingForHost($user->getId());
            $database->commit();
        } catch (\Throwable $exception) {
            $database->rollBack();
            throw $exception;
        }
    }
}
