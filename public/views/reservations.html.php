<?php
$dayNames = require __DIR__ . '/partials/day-names.php';
// Status rezerwacji: etykieta i kolor plakietki ze wspólnych klas badge--….
$statusLabels = [
    'pending' => ['Oczekuje na akceptację', 'warning'],
    'accepted' => ['Potwierdzona', 'success'],
    'rejected' => ['Odrzucona', 'danger'],
    'cancelled' => ['Anulowana', 'muted'],
    // Laboratorium 13: prośbę bez odpowiedzi gospodarza po 24 h zamyka zadanie CRON.
    'expired' => ['Wygasła', 'muted'],
];
$hasCancellable = array_filter($reservations, static fn (App\Model\Reservation $reservation): bool => $reservation->isCancellable()) !== [];
?>
<?php require __DIR__ . '/partials/header.html.php'; ?>

<!-- Anulowanie wysyła reservations.js przez fetch() do POST /api/reservations/{id}/cancel (Laboratorium 11). -->
<main class="reservations" data-reservations data-csrf-token="<?= htmlspecialchars($csrfToken) ?>">
    <h1>Moje rezerwacje</h1>

    <p class="muted fetch-status" data-reservations-status role="status" aria-live="polite"></p>
    <?php if ($hasCancellable): ?>
        <noscript>
            <p class="muted">Anulowanie rezerwacji wymaga włączonego JavaScriptu.</p>
        </noscript>
    <?php endif; ?>

    <?php if ($reservations === []): ?>
        <p class="muted">Nie masz jeszcze rezerwacji. <a href="/venues">Znajdź lokal w Odkrywaj</a>.</p>
    <?php endif; ?>

    <ul class="reservation-list">
        <?php foreach ($reservations as $reservation): ?>
            <?php $date = $reservation->getDate(); ?>
            <li class="card reservation" data-id="<?= $reservation->getId() ?>">
                <a href="/venues/<?= $reservation->getVenueId() ?>"><?= htmlspecialchars((string) $reservation->getVenueName()) ?></a>
                <span class="muted"><?= $dayNames[(int) $date->format('N')] . ' ' . $date->format('d.m') ?>, <?= $reservation->getStartHour() ?>:00–<?= $reservation->getEndHour() ?>:00</span>
                <span class="badge badge--<?= $statusLabels[$reservation->getStatus()][1] ?>" data-status-badge><?= $statusLabels[$reservation->getStatus()][0] ?></span>
                <?php if ($reservation->isCancellable()): ?>
                    <button type="button" data-cancel>Anuluj rezerwację</button>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</main>

<?php require __DIR__ . '/partials/footer.html.php'; ?>
