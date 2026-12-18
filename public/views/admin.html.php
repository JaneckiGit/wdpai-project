<?php
$purposeIcons = require __DIR__ . '/partials/purposes.php';
$initials = require __DIR__ . '/partials/initials.php';
$relativeTime = require __DIR__ . '/partials/relative-time.php';
$price = require __DIR__ . '/partials/price.php';
?>
<?php require __DIR__ . '/partials/header.html.php'; ?>

<main class="page stack admin">
    <h1><?= $t('account.admin_panel') ?></h1>

    <!-- Zatwierdź, Opublikuj i Odrzuć wysyła public/js/decisions.js: POST /api/admin/applications/{id}
         i POST /api/admin/venues/{id} przez fetch() (Laboratorium 11). -->
    <section
        class="card panel"
        aria-labelledby="applications-heading"
        data-decisions
        data-endpoint="/api/admin/applications"
        data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        data-message-approve="<?= $t('admin.approved') ?>"
        data-message-reject="<?= $t('admin.application_rejected') ?>"
    >
        <h2 id="applications-heading" tabindex="-1"><?= $t('admin.applications') ?> <span class="count" data-decisions-count><?= count($applications) ?></span></h2>
        <p class="muted"><?= $t('admin.applications_note') ?></p>

        <p class="muted fetch-status" data-decisions-status role="status" aria-live="polite"></p>

        <p class="muted" data-decisions-empty<?= $applications === [] ? '' : ' hidden' ?>><?= $t('admin.no_applications') ?></p>

        <?php if ($applications !== []): ?>
            <noscript>
                <p class="muted"><?= $t('admin.applications_noscript') ?></p>
            </noscript>
        <?php endif; ?>

        <ul data-decisions-list>
            <?php foreach ($applications as $application): ?>
                <li class="list-item" data-id="<?= $application->getId() ?>">
                    <?php $hoursWaiting = $application->getHoursWaiting(); ?>
                    <span class="initials" aria-hidden="true"><?= htmlspecialchars($initials($application->getApplicantName())) ?></span>
                    <div>
                        <h3><?= htmlspecialchars($application->getApplicantName()) ?></h3>
                        <p class="muted"><?= htmlspecialchars($application->getEmail()) ?> · <?= $t('admin.account_type') ?></p>
                    </div>
                    <span class="badge <?= $hoursWaiting >= 24 ? 'badge--warning' : 'badge--muted' ?>">
                        <i class="fa-regular fa-clock" aria-hidden="true"></i>
                        <?= $hoursWaiting >= 24 ? $t('admin.waiting', ['hours' => $hoursWaiting, 'time' => $relativeTime($application->getCreatedAt())]) : $t('admin.sent', ['time' => $relativeTime($application->getCreatedAt())]) ?>
                    </span>

                    <dl class="list-item__row application">
                        <div><dt><?= $t('application.phone') ?></dt><dd><?= htmlspecialchars($application->getPhone()) ?></dd></div>
                        <div><dt><?= $t('application.company') ?></dt><dd><?= htmlspecialchars($application->getCompanyName()) ?> <span class="muted"><?= $t('application.nip') ?> <?= $application->getFormattedNip() ?></span></dd></div>
                        <div><dt><?= $t('application.venue') ?></dt><dd><?= htmlspecialchars($application->getVenueName()) ?> <span class="muted"><?= htmlspecialchars($application->getAddress() . ' · ' . $venueTypes[$application->getVenueType()]) ?></span></dd></div>
                    </dl>
                    <p class="list-item__row">„<?= htmlspecialchars($application->getMessage()) ?>”</p>

                    <div class="list-item__row actions actions--end">
                        <button class="button button--outline" type="button" data-decision="reject"><?= $t('host.reject') ?></button>
                        <button class="button" type="button" data-decision="approve"><i class="fa-solid fa-check" aria-hidden="true"></i> <?= $t('admin.approve') ?></button>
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
        data-message-publish="<?= $t('admin.published') ?>"
        data-message-reject="<?= $t('admin.venue_rejected') ?>"
    >
        <h2 class="section-title" id="venues-heading" tabindex="-1"><?= $t('admin.pending_venues') ?> <span class="count" data-decisions-count><?= count($pendingVenues) ?></span></h2>

        <p class="muted fetch-status" data-decisions-status role="status" aria-live="polite"></p>

        <p class="muted" data-decisions-empty<?= $pendingVenues === [] ? '' : ' hidden' ?>><?= $t('admin.no_venues') ?></p>

        <?php if ($pendingVenues !== []): ?>
            <noscript>
                <p class="muted"><?= $t('admin.venues_noscript') ?></p>
            </noscript>
        <?php endif; ?>

        <ul class="pending-venues" data-decisions-list>
            <?php foreach ($pendingVenues as $venue): ?>
                <?php $windows = $venue->getWindowsByMode(); ?>
                <li class="card pending-venue<?= $venue->hasReel() ? ' pending-venue--reel' : '' ?>" data-id="<?= $venue->getId() ?>">
                    <?php if ($venue->hasReel()): ?>
                        <!-- Laboratorium 13: administrator ogląda rolkę przed publikacją lokalu. -->
                        <video src="<?= htmlspecialchars((string) $venue->getReelUrl()) ?>" controls playsinline preload="metadata"
                            poster="<?= htmlspecialchars($venue->getCoverPhoto() ?? '/images/login-hero.svg') ?>" aria-label="<?= $t('venue.reel_label', ['name' => $venue->getName()]) ?>"></video>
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
                                <span class="badge badge--seats"><i class="fa-solid fa-laptop" aria-hidden="true"></i> <?= $t('admin.seats_offer', ['capacity' => $windows['seats']->getCapacity(), 'price' => $price($windows['seats']->getPrice())]) ?></span>
                            <?php endif; ?>
                            <?php if (isset($windows['exclusive'])): ?>
                                <span class="badge badge--exclusive"><i class="fa-solid fa-key" aria-hidden="true"></i> <?= $t('offer.exclusive_price', ['price' => $price($windows['exclusive']->getPrice())]) ?></span>
                                <span class="muted"><?= $t('admin.up_to_people', ['count' => $windows['exclusive']->getCapacity()]) ?></span>
                            <?php endif; ?>
                        </p>
                        <div class="actions">
                            <button class="button button--outline" type="button" data-decision="reject"><?= $t('host.reject') ?></button>
                            <button class="button" type="button" data-decision="publish"><i class="fa-solid fa-check" aria-hidden="true"></i> <?= $t('admin.publish') ?></button>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</main>

<?php require __DIR__ . '/partials/footer.html.php'; ?>
