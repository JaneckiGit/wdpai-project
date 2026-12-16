<?php
$purposeIcons = require __DIR__ . '/partials/purposes.php';
$initials = require __DIR__ . '/partials/initials.php';
$relativeTime = require __DIR__ . '/partials/relative-time.php';
$price = require __DIR__ . '/partials/price.php';
?>
<?php require __DIR__ . '/partials/header.html.php'; ?>

<main class="page stack admin">
    <h1>Panel administratora</h1>

    <?php require __DIR__ . '/partials/status-message.html.php'; ?>

    <section class="card panel" aria-labelledby="applications-heading">
        <h2 id="applications-heading">Wnioski o rolę gospodarza <span class="count"><?= count($applications) ?></span></h2>
        <p class="muted">Po zatwierdzeniu użytkownik dostaje panel gospodarza.</p>

        <?php if ($applications === []): ?>
            <p class="muted">Brak wniosków do decyzji.</p>
        <?php endif; ?>

        <ul>
            <?php foreach ($applications as $application): ?>
                <li class="list-item">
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

                    <form class="list-item__row actions actions--end" action="/admin/applications/<?= $application->getId() ?>" method="post">
                        <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                        <button class="button button--outline" type="submit" name="decision" value="reject">Odrzuć</button>
                        <button class="button" type="submit" name="decision" value="approve"><i class="fa-solid fa-check" aria-hidden="true"></i> Zatwierdź</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="stack admin__section" aria-labelledby="venues-heading">
        <h2 class="section-title" id="venues-heading">Lokale do akceptacji <span class="count"><?= count($pendingVenues) ?></span></h2>

        <?php if ($pendingVenues === []): ?>
            <p class="muted">Brak lokali czekających na akceptację.</p>
        <?php endif; ?>

        <ul class="pending-venues">
            <?php foreach ($pendingVenues as $venue): ?>
                <?php $windows = $venue->getWindowsByMode(); ?>
                <li class="card pending-venue">
                    <img src="/images/login-hero.svg" alt="">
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
                        <form class="actions" action="/admin/venues/<?= $venue->getId() ?>" method="post">
                            <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                            <button class="button button--outline" type="submit" name="decision" value="reject">Odrzuć</button>
                            <button class="button" type="submit" name="decision" value="publish"><i class="fa-solid fa-check" aria-hidden="true"></i> Opublikuj</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</main>

<?php require __DIR__ . '/partials/footer.html.php'; ?>
