<?php
$purposeIcons = require __DIR__ . '/partials/purposes.php';
$initials = require __DIR__ . '/partials/initials.php';
$dayNames = require __DIR__ . '/partials/day-names.php';
$modes = ['seats' => [$t('mode.seats'), 'fa-laptop'], 'exclusive' => [$t('mode.exclusive'), 'fa-key']];
$money = static fn (float $amount): string => $t('money', ['amount' => number_format($amount, 2, ',', ' ')]);
$price = require __DIR__ . '/partials/price.php';
// Status lokalu: etykieta i kolor plakietki; tylko opublikowany lokal ma stronę, do której prowadzi jego nazwa.
$venueStatuses = [
    'draft' => [$t('venue_status.draft'), 'muted'],
    'pending' => [$t('venue_status.pending'), 'warning'],
    'published' => [$t('venue_status.published'), 'success'],
    'rejected' => [$t('venue_status.rejected'), 'danger'],
];
?>
<?php require __DIR__ . '/partials/header.html.php'; ?>

<main class="page host">
    <?php require __DIR__ . '/partials/status-message.html.php'; ?>

    <div class="host__header">
        <h1><?= $t('host.greeting', ['name' => $currentUser->getFirstName()]) ?></h1>
        <a class="button" href="/host/venues/new"><i class="fa-solid fa-plus" aria-hidden="true"></i> <?= $t('host.add_venue') ?></a>
    </div>

    <div class="host__columns">
        <!-- Akceptuj i Odrzuć wysyła public/js/decisions.js: POST /api/host/requests/{id} przez fetch() (Laboratorium 11). -->
        <section
            class="card panel"
            aria-labelledby="requests-heading"
            data-decisions
            data-endpoint="/api/host/requests"
            data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            data-message-accept="<?= $t('host.accepted') ?>"
            data-message-reject="<?= $t('host.rejected') ?>"
        >
            <h2 id="requests-heading" tabindex="-1"><?= $t('host.requests') ?> <span class="count" data-decisions-count><?= count($requests) ?></span></h2>

            <p class="muted fetch-status" data-decisions-status role="status" aria-live="polite"></p>

            <p class="muted" data-decisions-empty<?= $requests === [] ? '' : ' hidden' ?>><?= $t('host.no_requests') ?></p>

            <?php if ($requests !== []): ?>
                <noscript>
                    <p class="muted"><?= $t('host.noscript') ?></p>
                </noscript>
            <?php endif; ?>

            <ul class="request-list" data-decisions-list>
                <?php foreach ($requests as $request): ?>
                    <li class="list-item" data-id="<?= $request['id'] ?>">
                        <span class="initials" aria-hidden="true"><?= htmlspecialchars($initials($request['guest'])) ?></span>
                        <div>
                            <h3><?= htmlspecialchars($request['guest']) ?></h3>
                            <p class="muted"><?= htmlspecialchars($request['venueName']) ?> · <?= $dayNames[(int) $request['date']->format('N')] . ' ' . $request['date']->format('d.m') ?>, <?= $request['from'] ?>:00–<?= $request['to'] ?>:00</p>
                        </div>
                        <span class="badge <?= $request['expiresInHours'] <= 6 ? 'badge--warning' : 'badge--muted' ?>">
                            <i class="fa-regular fa-clock" aria-hidden="true"></i> <?= $t('host.expires', ['hours' => $request['expiresInHours']]) ?>
                        </span>

                        <p class="list-item__row">
                            <span class="chip chip--small"><i class="fa-solid <?= $purposeIcons[$request['purpose']][0] ?? 'fa-circle' ?>" aria-hidden="true"></i> <?= htmlspecialchars($purposeNames[$request['purpose']]) ?></span>
                            <span class="badge badge--<?= $request['mode'] ?>"><i class="fa-solid <?= $modes[$request['mode']][1] ?>" aria-hidden="true"></i> <?= $modes[$request['mode']][0] ?></span>
                            <?php if ($request['mode'] === 'seats'): ?>
                                <span class="muted">· <?= $tc('seats.count', $request['count']) ?></span>
                            <?php endif; ?>
                        </p>

                        <div class="list-item__row request__footer">
                            <p>
                                <strong><?= $money($request['total']) ?></strong>
                                <span class="muted"><?= $request['mode'] === 'seats' ? $request['count'] . ' × ' : '' ?><?= $t('host.hours_price', ['hours' => $request['hours'], 'price' => $price($request['price'])]) ?></span>
                            </p>
                            <div class="actions">
                                <button class="button button--outline" type="button" data-decision="reject"><?= $t('host.reject') ?></button>
                                <button class="button" type="button" data-decision="accept"><i class="fa-solid fa-check" aria-hidden="true"></i> <?= $t('host.accept') ?></button>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <p class="muted host__note"><?= $t('host.note') ?></p>
        </section>

        <section class="card panel" aria-labelledby="venues-heading">
            <h2 id="venues-heading"><?= $t('host.your_venues') ?></h2>

            <ul class="venue-tiles">
                <?php foreach ($venues as $venue): ?>
                    <?php [$statusLabel, $statusColor] = $venueStatuses[$venue->getStatus()]; ?>
                    <li class="card venue-tile">
                        <img src="<?= htmlspecialchars($venue->getCoverPhoto() ?? '/images/login-hero.svg') ?>" alt="">
                        <div>
                            <h3>
                                <?php if ($venue->isPublished()): ?>
                                    <a href="/venues/<?= $venue->getId() ?>"><?= htmlspecialchars($venue->getName()) ?></a>
                                <?php else: ?>
                                    <?= htmlspecialchars($venue->getName()) ?>
                                <?php endif; ?>
                            </h3>
                            <span class="badge badge--<?= $statusColor ?>"><?= $statusLabel ?></span>
                            <p class="muted"><?= htmlspecialchars(implode(' · ', array_filter([$venue->getDistrict(), $venue->getStreetAddress()]))) ?></p>
                            <ul class="offer-badges">
                                <?php require __DIR__ . '/partials/offer-badges.html.php'; ?>
                            </ul>
                            <a class="venue-tile__edit" href="/host/venues/<?= $venue->getId() ?>/edit"><i class="fa-solid fa-pen" aria-hidden="true"></i> <?= $t('host.edit') ?><span class="visually-hidden"> <?= $t('host.edit_venue', ['name' => $venue->getName()]) ?></span></a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
</main>

<?php require __DIR__ . '/partials/footer.html.php'; ?>
