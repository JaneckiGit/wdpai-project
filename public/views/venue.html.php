<?php
$purposeIcons = require __DIR__ . '/partials/purposes.php';
$amenityIcons = require __DIR__ . '/partials/amenities.php';
$dayNames = require __DIR__ . '/partials/day-names.php';
$dayRange = require __DIR__ . '/partials/day-range.php';
$price = require __DIR__ . '/partials/price.php';
$initials = require __DIR__ . '/partials/initials.php';
$monthNames = array_combine(range(1, 12), array_map(static fn (int $month): string => $t('month.' . $month), range(1, 12)));
$entryLabels = ['staff' => $t('venue.entry_staff'), 'key' => $t('venue.entry_key')];

// Teksty obu trybów; strona pokazuje tylko tryby, dla których gospodarz ma okno dostępności.
$modes = [
    'seats' => ['name' => $t('mode.seats'), 'choice' => $t('mode.seat'), 'icon' => 'fa-laptop', 'unit' => $t('venue.per_seat')],
    'exclusive' => ['name' => $t('mode.exclusive'), 'choice' => $t('mode.whole'), 'icon' => 'fa-key', 'unit' => $t('venue.per_venue')],
];
// Opis okna pod jego godzinami, np. „10 miejsc · rezerwujesz pojedyncze miejsca” albo „do 25 osób · min. 2 h”.
$windowDetails = static fn (App\Model\AvailabilityWindow $window): string => $window->getMode() === 'seats'
    ? $t('venue.seats_details', ['seats' => $tc('seats.count', $window->getCapacity())])
    : $t('venue.exclusive_details', ['count' => $window->getCapacity(), 'hours' => $window->getMinHours()]);

// Panel rezerwacji korzysta z pierwszego okna każdego trybu (dni, godziny, cena).
$windows = $venue->getWindowsByMode();
$activeMode = isset($windows[$form->mode]) ? $form->mode : array_key_first($windows);

// Wolne miejsca w kolejnych godzinach okna danego dnia – zajmują je prośby oczekujące i potwierdzone.
$freeSeatsByHour = static fn (App\Model\AvailabilityWindow $window, string $date): array => array_map(
    static fn (int $hour): int => $occupancy->freeSeats($window->getMode(), $date, $hour, $window->getCapacity()),
    range($window->getStartHour(), $window->getEndHour() - 1),
);
// Tekst przy godzinie, np. „7 z 10 wolnych”, „wolne” albo „zajęte” (te same teksty ustawia reservation.js po wyborze dnia).
$freeLabel = static fn (App\Model\AvailabilityWindow $window, int $free): string => match (true) {
    $free === 0 => $t('js.taken'),
    $window->getMode() === 'seats' => $t('js.free_of', ['free' => $free, 'capacity' => $window->getCapacity()]),
    default => $t('js.free'),
};

// Cele, na które gospodarz nie pozwala – do zdania pod listą dozwolonych celów.
$deniedPurposes = [];
foreach ($purposeNames as $value => $label) {
    if (!in_array($value, $venue->getPurposes(), true)) {
        $deniedPurposes[] = mb_strtolower($label);
    }
}
?>
<?php require __DIR__ . '/partials/header.html.php'; ?>

<main class="page venue">
    <nav class="breadcrumbs" aria-label="<?= $t('nav.breadcrumbs') ?>">
        <ol>
            <li><a href="/venues"><?= $t('nav.discover') ?></a></li>
            <?php if ($venue->getDistrict() !== null): ?>
                <li><a href="/venues?q=<?= urlencode($venue->getDistrict()) ?>"><?= htmlspecialchars($venue->getDistrict()) ?></a></li>
            <?php endif; ?>
            <li aria-current="page"><?= htmlspecialchars($venue->getName()) ?></li>
        </ol>
    </nav>

    <h1><?= htmlspecialchars($venue->getName()) ?></h1>
    <p class="venue__address">
        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
        <?= htmlspecialchars(implode(', ', array_filter([$venue->getDistrict(), $venue->getStreetAddress(), $venue->getCity()]))) ?>
    </p>

    <div class="venue__layout">
        <section class="venue__media" aria-label="<?= $t('venue.media') ?>">
            <!-- Laboratorium 13: rolka gospodarza (streaming przez ReelController) albo okładka, a pod nią miniatury
                 pozostałych zdjęć; lokal bez rolki i zdjęć pokazuje ilustrację. -->
            <?php $gallery = $venue->hasReel() ? $photos : array_slice($photos, 1); ?>
            <figure class="reel reel--host<?= $venue->hasReel() ? ' reel--video' : '' ?>">
                <?php if ($venue->hasReel()): ?>
                    <video src="<?= htmlspecialchars((string) $venue->getReelUrl()) ?>" controls playsinline loop preload="metadata"
                        <?= $photos === [] ? '' : 'poster="' . htmlspecialchars($photos[0]->getPath()) . '"' ?>
                        aria-label="<?= $t('venue.reel_label', ['name' => $venue->getName()]) ?>"></video>
                <?php elseif ($photos === []): ?>
                    <img src="/images/login-hero.svg" alt="">
                <?php else: ?>
                    <img src="<?= htmlspecialchars($photos[0]->getPath()) ?>" alt="<?= $t('venue.photo_alt', ['name' => $venue->getName()]) ?>">
                <?php endif; ?>
            </figure>
            <?php if ($gallery !== []): ?>
                <ul class="venue__photos">
                    <?php foreach ($gallery as $photo): ?>
                        <?php $number = array_search($photo, $photos, true) + 1; ?>
                        <li>
                            <a href="<?= htmlspecialchars($photo->getPath()) ?>">
                                <img src="<?= htmlspecialchars($photo->getPath()) ?>" alt="<?= $t('venue.photo_of', ['number' => $number, 'count' => count($photos)]) ?>" loading="lazy">
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <div class="venue__details">
            <section class="card host-card">
                <span class="initials" aria-hidden="true"><?= htmlspecialchars($initials($venue->getHostName())) ?></span>
                <div>
                    <p class="muted"><?= $t('role.host') ?></p>
                    <h2><?= htmlspecialchars($venue->getHostName()) ?></h2>
                    <p class="muted"><?= $t('venue.host_confirms') ?></p>
                </div>
            </section>

            <section>
                <h2><?= $t('venue.about') ?></h2>
                <p><?= htmlspecialchars((string) $venue->getDescription()) ?></p>
            </section>

            <section>
                <h2><?= $t('venue_form.purposes') ?></h2>
                <ul class="purpose-list">
                    <?php foreach ($venue->getPurposes() as $purpose): ?>
                        <li class="chip"><i class="fa-solid <?= $purposeIcons[$purpose][0] ?? 'fa-circle' ?>" aria-hidden="true"></i> <?= htmlspecialchars($purposeNames[$purpose]) ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($deniedPurposes !== []): ?>
                    <p class="muted"><?= $t('venue.denied', ['purposes' => implode(', ', $deniedPurposes)]) ?></p>
                <?php endif; ?>
            </section>

            <section>
                <h2><?= $t('venue.offer') ?></h2>
                <?php foreach ($venue->getWindows() as $window): ?>
                    <?php $mode = $window->getMode(); ?>
                    <article class="card offer">
                        <div>
                            <span class="badge badge--<?= $mode ?>"><i class="fa-solid <?= $modes[$mode]['icon'] ?>" aria-hidden="true"></i> <?= $modes[$mode]['name'] ?></span>
                            <h3><?= $dayRange($window->getDays()) ?> <?= $window->getStartHour() ?>:00–<?= $window->getEndHour() ?>:00</h3>
                            <p class="muted"><?= $windowDetails($window) ?></p>
                        </div>
                        <p class="offer__price"><strong><?= $t('map.price', ['price' => $price($window->getPrice())]) ?></strong> <?= $modes[$mode]['unit'] ?></p>
                    </article>
                <?php endforeach; ?>
            </section>

            <?php if ($venue->getAmenities() !== []): ?>
                <section>
                    <h2><?= $t('venue.amenities') ?></h2>
                    <ul class="amenities">
                        <?php foreach ($venue->getAmenities() as $amenity => $note): ?>
                            <li>
                                <span class="icon-tile"><i class="fa-solid <?= $amenityIcons[$amenity] ?? 'fa-circle-check' ?>" aria-hidden="true"></i></span>
                                <span><strong><?= htmlspecialchars($amenityNames[$amenity]) ?></strong><?= htmlspecialchars((string) $note) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <section class="entry">
                <span class="icon-tile"><i class="fa-solid fa-user-check" aria-hidden="true"></i></span>
                <p><strong><?= $t('venue.entry', ['entry' => $entryLabels[$venue->getEntryMode()]]) ?></strong> <?= $t('venue.entry_hint') ?></p>
            </section>
        </div>

        <aside class="card reservation-panel" id="reservation" aria-labelledby="reservation-heading">
            <div class="reservation-panel__title">
                <h2 id="reservation-heading"><?= $t('venue.reservation') ?></h2>
                <p><strong data-price><?= $t('map.price', ['price' => $price($windows[$activeMode]->getPrice())]) ?></strong> <span data-unit><?= $modes[$activeMode]['unit'] ?></span></p>
            </div>

            <!-- reservation.js wysyła formularz przez fetch() do API (Laboratorium 11) z tokenem CSRF w nagłówku, dlatego
                 formularz nie ma action, method ani ukrytego pola tokenu. Bez JavaScriptu przycisk tylko odświeża stronę. -->
            <form class="app-form" data-validate data-endpoint="/api/venues/<?= $venue->getId() ?>/reservations" data-csrf-token="<?= htmlspecialchars($csrfToken) ?>">

                <fieldset class="mode-switch">
                    <legend class="visually-hidden"><?= $t('venue.mode_legend') ?></legend>
                    <?php foreach ($windows as $mode => $window): ?>
                        <label>
                            <input type="radio" name="mode" value="<?= $mode ?>" data-price="<?= $window->getPrice() ?>" data-unit="<?= $modes[$mode]['unit'] ?>" <?= $mode === $activeMode ? 'checked' : '' ?>>
                            <i class="fa-solid <?= $modes[$mode]['icon'] ?>" aria-hidden="true"></i> <?= $modes[$mode]['choice'] ?>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <div class="field">
                    <label for="purpose"><?= $t('venue.purpose') ?></label>
                    <div class="select">
                        <i class="fa-solid <?= $purposeIcons[$form->purpose][0] ?? 'fa-circle' ?>" aria-hidden="true" data-purpose-icon></i>
                        <select id="purpose" name="purpose">
                            <?php foreach ($venue->getPurposes() as $purpose): ?>
                                <option value="<?= $purpose ?>" data-icon="<?= $purposeIcons[$purpose][0] ?? 'fa-circle' ?>" <?= $form->purpose === $purpose ? 'selected' : '' ?>><?= htmlspecialchars($purposeNames[$purpose]) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                    </div>
                </div>

                <!-- Dni i godziny każdego trybu; pola niewybranego trybu są wyłączone (disabled), więc formularz ich nie wysyła. -->
                <!-- Strona startuje bez zaznaczonego dnia i godzin (błędy z serwera pokazuje reservation.js bez przeładowania),
                     więc godziny mają na starcie całe okno – wolne miejsca wybranego dnia wpisuje skrypt. -->
                <?php foreach ($windows as $mode => $window): ?>
                    <fieldset class="slots" data-mode="<?= $mode ?>" data-capacity="<?= $window->getCapacity() ?>" <?= $mode === $activeMode ? '' : 'disabled hidden' ?>>
                        <div class="slots__header">
                            <span id="date-<?= $mode ?>"><?= $t('venue.date') ?></span>
                            <span class="muted"><?= $monthNames[(int) $days[0]->format('n')] ?></span>
                        </div>
                        <div class="day-chips" role="group" aria-labelledby="date-<?= $mode ?>">
                            <?php foreach ($days as $day): ?>
                                <?php
                                $date = $day->format('Y-m-d');
                                $isOpen = $venue->isOpenOn($mode, (int) $day->format('N'));
                                // data-free: wolne miejsca w kolejnych godzinach tego dnia, np. „10,7,0,10” – reservation.js pokazuje je przy godzinach.
                                $freeSeats = $isOpen ? $freeSeatsByHour($window, $date) : [];
                                // data-first-hour: dziś godziny przed nią już minęły; w kolejne dni to 0.
                                $firstHour = $form::firstBookableHour($date);
                                // Wolne miejsca tylko w godzinach, które jeszcze się nie zaczęły.
                                $upcomingFree = array_slice($freeSeats, max(0, $firstHour - $window->getStartHour()));
                                $isOver = $isOpen && $upcomingFree === [];
                                $isFull = $isOpen && !$isOver && max($upcomingFree) === 0;
                                ?>
                                <label class="day-chip">
                                    <input type="radio" name="date" value="<?= $date ?>" data-required-group="<?= $t('venue.date') ?>" data-label="<?= $dayNames[(int) $day->format('N')] . ' ' . $day->format('d.m') ?>" data-free="<?= implode(',', $freeSeats) ?>" data-first-hour="<?= $firstHour ?>" <?= $isOpen && !$isOver && !$isFull ? '' : 'disabled' ?>>
                                    <?= $dayNames[(int) $day->format('N')] ?>
                                    <strong><?= $day->format('j') ?></strong>
                                    <span><?= match (true) { !$isOpen => '—', $isOver => $t('venue.past'), $isFull => $t('js.taken'), default => $t('js.free') } ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="slots__header">
                            <span id="hours-<?= $mode ?>"><?= $t('venue.hours') ?></span>
                            <span class="muted" data-selected></span>
                        </div>
                        <div class="hour-list" role="group" aria-labelledby="hours-<?= $mode ?>">
                            <?php for ($hour = $window->getStartHour(); $hour < $window->getEndHour(); $hour++): ?>
                                <label class="hour-row">
                                    <input type="checkbox" name="hours[]" value="<?= $hour ?>" data-required-group="<?= $t('venue.hours') ?>" data-min-checked="<?= $window->getMinHours() ?>">
                                    <strong><?= $hour ?>:00</strong>
                                    <span class="muted" data-free-label>· <?= $freeLabel($window, $window->getCapacity()) ?></span>
                                    <span class="hour-row__bar" aria-hidden="true"></span>
                                </label>
                            <?php endfor; ?>
                        </div>

                        <?php if ($mode === 'seats'): ?>
                            <div class="seats">
                                <label for="seats">
                                    <?= $t('venue.seats_label') ?> <span data-seats-label><?= htmlspecialchars($form->seats) ?></span>
                                    <span class="muted" id="seats-hint"><?= $t('venue.seats_max', ['max' => $window->getCapacity()]) ?></span>
                                </label>
                                <div class="stepper">
                                    <button type="button" data-step="-1" aria-label="<?= $t('venue.fewer') ?>"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                                    <input type="number" id="seats" name="seats" data-field-label="<?= $t('venue.seats_field') ?>" min="1" max="<?= $window->getCapacity() ?>" value="<?= htmlspecialchars($form->seats) ?>" aria-describedby="seats-hint">
                                    <button type="button" data-step="1" aria-label="<?= $t('venue.more') ?>"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </fieldset>
                <?php endforeach; ?>

                <div class="summary" hidden>
                    <p><i class="fa-regular fa-calendar" aria-hidden="true"></i> <span data-term></span></p>
                    <p><span data-calc></span> <span data-total></span></p>
                    <p class="summary__total"><?= $t('venue.total') ?> <span data-total></span></p>
                </div>

                <p class="reservation-panel__note">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    <?= $t('venue.note') ?>
                </p>

                <p class="muted fetch-status" data-request-status role="status" aria-live="polite"></p>
                <noscript>
                    <p class="muted"><?= $t('venue.noscript') ?></p>
                </noscript>

                <button class="button" type="submit"><?= $t('venue.submit') ?></button>
            </form>

            <!-- Po odpowiedzi 201 reservation.js chowa formularz i pokazuje ten blok. Kolejna prośba przeładowuje stronę,
                 żeby wolne miejsca uwzględniały właśnie wysłaną. -->
            <div class="reservation-panel__sent" data-request-sent tabindex="-1" hidden>
                <p class="status-message"><?= $t('venue.sent') ?></p>
                <a class="button" href="/reservations"><?= $t('nav.my_reservations') ?></a>
                <button class="button button--secondary" type="button" data-new-request><?= $t('venue.new_request') ?></button>
            </div>
        </aside>
    </div>
</main>

<?php require __DIR__ . '/partials/footer.html.php'; ?>
