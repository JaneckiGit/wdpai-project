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
    // Komunikat panelu użytkowników po odebraniu roli gospodarza (blokadę i usunięcie ogłasza users.js bez przeładowania).
    private const USER_STATUS_MESSAGES = [
        'user-revoke-host' => 'status.host_revoked',
    ];

    private UserRepository $users;
    private HostApplicationRepository $applications;
    private VenueRepository $venues;
    private ReservationRepository $reservations;
    private DictionaryRepository $dictionaries;

    public function __construct()
    {
        $this->users = UserRepository::getInstance($this->database());
        $this->applications = new HostApplicationRepository($this->database());
        $this->venues = new VenueRepository($this->database());
        $this->reservations = new ReservationRepository($this->database());
        $this->dictionaries = new DictionaryRepository($this->database());
    }

    public function dashboard(): void
    {
        $this->requireAdmin();

        $this->render('admin', [
            'pageTitle' => $this->t('account.admin_panel') . ' – PoGodzinach',
            'stylesheet' => 'admin',
            'scripts' => ['/js/decisions.js'],
            'activeNav' => '',
            'applications' => $this->applications->findPending(),
            'pendingVenues' => $this->venues->findByStatus('pending'),
            'purposeNames' => $this->dictionaries->purposes(),
            'venueTypes' => $this->dictionaries->venueTypes(),
        ]);
    }

    /* Panel użytkowników (Laboratorium 11): sam szkielet strony – listę pobiera users.js z GET /api/users. */
    public function users(): void
    {
        $this->requireAdmin();

        $this->render('admin-users', [
            'pageTitle' => $this->t('account.users') . ' – PoGodzinach',
            'csrfToken' => $this->csrfToken(),
            'stylesheet' => 'users',
            'scripts' => ['/js/users.js'],
            'groups' => array_map(fn (string $key): string => $this->t($key), UserFilterForm::GROUPS),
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
            $this->renderError(404, $this->t('error.user_not_found_title'), $this->t('error.user_not_found'));
            return;
        }

        if (!$user->isHost()) {
            $this->renderError(409, $this->t('error.action_title'), $this->t('error.not_host'));
            return;
        }

        $user->revokeHostRole();
        $this->saveRevokedHost($user);
        $this->redirect('/admin/users?status=user-revoke-host');
    }

    /* Panel i strona użytkowników są tylko dla administratora: gość trafia na logowanie, a zalogowany bez tej roli dostaje 403. */
    private function requireAdmin(): void
    {
        if (!$this->loggedInUser()->isAdmin()) {
            $this->denyAccess($this->t('error.forbidden_title'), $this->t('error.admin_only'));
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
