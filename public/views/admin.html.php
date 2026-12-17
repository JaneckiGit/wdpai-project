<?php
$purposeIcons = require __DIR__ . '/partials/purposes.php';
$initials = require __DIR__ . '/partials/initials.php';
$relativeTime = require __DIR__ . '/partials/relative-time.php';
$price = require __DIR__ . '/partials/price.php';
?>
<?php require __DIR__ . '/partials/header.html.php'; ?>

<main class="page stack admin">
    <h1>Panel administratora</h1>

    <!-- Zatwierdź, Opublikuj i Odrzuć wysyła public/js/decisions.js: POST /api/admin/applications/{id}
         i POST /api/admin/venues/{id} przez fetch() (Laboratorium 11). -->
    <section
        class="card panel"
        aria-labelledby="applications-heading"
        data-decisions
        data-endpoint="/api/admin/applications"
        data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        data-message-approve="Wniosek zatwierdzony – użytkownik ma teraz panel gospodarza."
        data-message-reject="Wniosek odrzucony."
    >
        <h2 id="applications-heading" tabindex="-1">Wnioski o rolę gospodarza <span class="count" data-decisions-count><?= count($applications) ?></span></h2>
        <p class="muted">Po zatwierdzeniu użytkownik dostaje panel gospodarza.</p>

        <p class="muted fetch-status" data-decisions-status role="status" aria-live="polite"></p>

        <p class="muted" data-decisions-empty<?= $applications === [] ? '' : ' hidden' ?>>Brak wniosków do decyzji.</p>

        <?php if ($applications !== []): ?>
            <noscript>
                <p class="muted">Zatwierdzanie i odrzucanie wniosków wymaga włączonego JavaScriptu.</p>
            </noscript>
        <?php endif; ?>

        <ul data-decisions-list>
            <?php foreach ($applications as $application): ?>
                <li class="list-item" data-id="<?= $application->getId() ?>">
                    <?php $hoursWaiting = $application->getHoursWaiting(); ?>
                    <span class="initials" aria-hidden="true"><?= htmlspecialchars($initials($application->getApplicantName())) ?></span>
                    <div>
                        <h3><?= htmlspecialchars($application->getApplicantName()) ?></h3>
                        <p class="muted"><?= htmlspecialchars($application->getEmail()) ?> · konto „Szukam przestrzeni”</p>
                    </div>
                    <span class="badge <?= $hoursWaiting >= 24 ? 'badge--warning' : 'badge--muted' ?>">
                        <i class="fa-regular fa-clock" aria-hidden="true"></i>
                        <?= $hoursWaiting >= 24 ? 'czeka ' . $hoursWaiting . ' h · ' : 'wysłany ' ?><?= $relativeTime($application->getCreatedAt()) ?>
                    </span>

                    <dl class="list-item__row application">
                        <div><dt>Telefon</dt><dd><?= htmlspecialchars($application->getPhone()) ?></dd></div>
                        <div><dt>Firma</dt><dd><?= htmlspecialchars($application->getCompanyName()) ?> <span class="muted">NIP <?= $application->getFormattedNip() ?></span></dd></div>
                        <div><dt>Lokal</dt><dd><?= htmlspecialchars($application->getVenueName()) ?> <span class="muted"><?= htmlspecialchars($application->getAddress() . ' · ' . $venueTypes[$application->getVenueType()]) ?></span></dd></div>
                    </dl>
                    <p class="list-item__row">„<?= htmlspecialchars($application->getMessage()) ?>”</p>

                    <div class="list-item__row actions actions--end">
                        <button class="button button--outline" type="button" data-decision="reject">Odrzuć</button>
                        <button class="button" type="button" data-decision="approve"><i class="fa-solid fa-check" aria-hidden="true"></i> Zatwierdź</button>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section
        class="stack admin__section"
        aria-labelledby="venues-heading"
        data-decisions
        data-endpoint="/api/admin/venues"
        data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        data-message-publish="Lokal opublikowany – pojawi się w Odkrywaj."
        data-message-reject="Lokal odrzucony."
    >
        <h2 class="section-title" id="venues-heading" tabindex="-1">Lokale do akceptacji <span class="count" data-decisions-count><?= count($pendingVenues) ?></span></h2>

        <p class="muted fetch-status" data-decisions-status role="status" aria-live="polite"></p>

        <p class="muted" data-decisions-empty<?= $pendingVenues === [] ? '' : ' hidden' ?>>Brak lokali czekających na akceptację.</p>

        <?php if ($pendingVenues !== []): ?>
            <noscript>
                <p class="muted">Publikowanie i odrzucanie lokali wymaga włączonego JavaScriptu.</p>
            </noscript>
        <?php endif; ?>

        <ul class="pending-venues" data-decisions-list>
            <?php foreach ($pendingVenues as $venue): ?>
                <?php $windows = $venue->getWindowsByMode(); ?>
                <li class="card pending-venue<?= $venue->hasReel() ? ' pending-venue--reel' : '' ?>" data-id="<?= $venue->getId() ?>">
                    <?php if ($venue->hasReel()): ?>
                        <!-- Laboratorium 13: administrator ogląda rolkę przed publikacją lokalu. -->
                        <video src="<?= htmlspecialchars((string) $venue->getReelUrl()) ?>" controls playsinline preload="metadata"
                            poster="<?= htmlspecialchars($venue->getCoverPhoto() ?? '/images/login-hero.svg') ?>" aria-label="Rolka lokalu <?= htmlspecialchars($venue->getName()) ?>"></video>
                    <?php else: ?>
                        <img src="<?= htmlspecialchars($venue->getCoverPhoto() ?? '/images/login-hero.svg') ?>" alt="">
                    <?php endif; ?>
                    <div>
                        <h3><?= htmlspecialchars($venue->getName()) ?></h3>
                        <span class="badge badge--muted"><?= $relativeTime($venue->getCreatedAt()) ?></span>
                        <p class="muted"><?= htmlspecialchars(implode(' · ', array_filter([$venue->getHostName(), $venue->getStreetAddress(), $venue->getDistrict()]))) ?></p>
                        <p class="pending-venue__tags">
                            <?php foreach ($venue->getPurposes() as $purpose): ?>
                                <span class="chip chip--small"><i class="fa-solid <?= $purposeIcons[$purpose][0] ?? 'fa-circle' ?>" aria-hidden="true"></i> <?= htmlspecialchars($purposeNames[$purpose]) ?></span>
                            <?php endforeach; ?>
                        </p>
                        <p class="pending-venue__tags">
                            <?php if (isset($windows['seats'])): ?>
                                <span class="badge badge--seats"><i class="fa-solid fa-laptop" aria-hidden="true"></i> Miejsca do pracy · <?= $windows['seats']->getCapacity() ?> × <?= $price($windows['seats']->getPrice()) ?> zł/h</span>
                            <?php endif; ?>
                            <?php if (isset($windows['exclusive'])): ?>
                                <span class="badge badge--exclusive"><i class="fa-solid fa-key" aria-hidden="true"></i> Na wyłączność · <?= $price($windows['exclusive']->getPrice()) ?> zł/h</span>
                                <span class="muted">do <?= $windows['exclusive']->getCapacity() ?> osób</span>
                            <?php endif; ?>
                        </p>
                        <div class="actions">
                            <button class="button button--outline" type="button" data-decision="reject">Odrzuć</button>
                            <button class="button" type="button" data-decision="publish"><i class="fa-solid fa-check" aria-hidden="true"></i> Opublikuj</button>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</main>

<?php require __DIR__ . '/partials/footer.html.php'; ?>
