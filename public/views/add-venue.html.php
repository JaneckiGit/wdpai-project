<?php
$purposeIcons = require __DIR__ . '/partials/purposes.php';
// Etykiety zestawów dni z tych samych skrótów co na stronie lokalu („pon–pt”, „Mon–Fri”) – w wybranym języku.
$dayRange = require __DIR__ . '/partials/day-range.php';
$daySets = array_map($dayRange, App\Form\AvailabilityWindowForm::DAY_SETS);

// Kroki formularza: kotwica sekcji => [nazwa, pola, których błędy należą do sekcji].
$steps = [
    'basics' => [$t('venue_form.basics'), ['name', 'type', 'street', 'buildingNumber', 'unitNumber', 'postalCode', 'city', 'location', 'description']],
    'purposes' => [$t('venue_form.purposes'), ['purposes']],
    'photos' => [$t('venue_form.photos'), ['photos']],
    'reel' => [$t('venue_form.reel'), ['reel']],
    'windows' => [$t('venue_form.windows'), ['windows']],
    'entry' => [$t('venue_form.entry'), ['entryMode', 'entryInstructions']],
];
// Błąd „windows.0.from” należy do pola „windows”.
$errorFields = array_map(static fn (string $key): string => explode('.', $key)[0], array_keys($errors));
$failedSteps = array_filter($steps, static fn (array $step): bool => array_intersect($step[1], $errorFields) !== []);
?>
<?php require __DIR__ . '/partials/header.html.php'; ?>

<main class="page add-venue">
    <nav class="breadcrumbs" aria-label="<?= $t('nav.breadcrumbs') ?>">
        <ol>
            <li><a href="/host"><?= $t('apply.step3') ?></a></li>
            <li aria-current="page"><?= $heading ?></li>
        </ol>
    </nav>

    <!-- Ten sam formularz służy do dodawania („Dodaj lokal”) i edycji („Edytuj lokal”) – HostController::renderVenueForm(). -->
    <h1><?= $heading ?></h1>
    <?php require __DIR__ . '/partials/status-message.html.php'; ?>

    <div class="add-venue__layout">
        <aside class="add-venue__aside">
            <!-- Przed wysłaniem kroki mają numery, po wysłaniu z błędami: „!” przy sekcji z błędem, „✓” przy pozostałych. -->
            <nav aria-label="<?= $t('venue_form.sections') ?>">
                <ol class="steps">
                    <?php foreach (array_keys($steps) as $number => $anchor): ?>
                        <?php $state = $errors === [] ? 'todo' : (isset($failedSteps[$anchor]) ? 'error' : 'done'); ?>
                        <li>
                            <a class="steps__link steps__link--<?= $state ?>" href="#<?= $anchor ?>">
                                <span class="initials steps__icon">
                                    <?php if ($state === 'todo'): ?>
                                        <?= $number + 1 ?>
                                    <?php elseif ($state === 'error'): ?>
                                        !<span class="visually-hidden"><?= $t('venue_form.error') ?></span>
                                    <?php else: ?>
                                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                                    <?php endif; ?>
                                </span>
                                <?= $steps[$anchor][0] ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </nav>

            <p class="add-venue__next">
                <strong><?= $t('venue_form.next_title') ?></strong>
                <?= $t('venue_form.next') ?>
            </p>
        </aside>

        <form class="stack add-venue__form app-form" action="<?= $formAction ?>" method="post" enctype="multipart/form-data" data-validate>
            <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
            <?php require __DIR__ . '/partials/form-errors.html.php'; ?>

            <section class="card form-section" id="basics">
                <h2><span>1</span> <?= $t('venue_form.basics') ?></h2>
                <div class="form-grid">
                    <div class="field">
                        <label for="name"><?= $t('form.venue_name') ?></label>
                        <input type="text" id="name" name="name" value="<?= htmlspecialchars($form->name) ?>" maxlength="120" required <?= $form->invalidAttributes('name') ?>>
                    </div>

                    <div class="field">
                        <label for="type"><?= $t('form.venue_type') ?></label>
                        <select id="type" name="type" required <?= $form->invalidAttributes('type') ?>>
                            <option value=""><?= $t('form.choose_type') ?></option>
                            <?php foreach ($venueTypes as $value => $label): ?>
                                <option value="<?= $value ?>" <?= $form->type === $value ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php require __DIR__ . '/partials/address-fields.html.php'; ?>

                    <div class="field form-grid__wide">
                        <span class="field__label" id="location-label"><?= $t('venue_form.location') ?></span>
                        <?php if ($mapbox['token'] !== ''): ?>
                            <div class="location-map" role="region" aria-labelledby="location-label" data-token="<?= htmlspecialchars($mapbox['token']) ?>" data-style="<?= htmlspecialchars($mapbox['style']) ?>"></div>
                        <?php endif; ?>
                        <input type="hidden" name="latitude" value="<?= htmlspecialchars($form->latitude) ?>">
                        <input type="hidden" name="longitude" value="<?= htmlspecialchars($form->longitude) ?>">
                        <p class="field__hint"><?= $t('venue_form.location_hint') ?></p>
                        <?php if ($mapbox['token'] !== ''): ?>
                            <!-- Wynik wyszukiwania adresu z add-venue.js (fetch() do Mapbox, Laboratorium 11). -->
                            <p class="field__hint fetch-status" data-map-status role="status" aria-live="polite"></p>
                        <?php endif; ?>
                    </div>

                    <div class="field form-grid__wide">
                        <label for="description"><?= $t('apply.description') ?></label>
                        <textarea id="description" name="description" rows="4" maxlength="600" data-counter="description-length" required <?= $form->invalidAttributes('description', 'description-count') ?>><?= htmlspecialchars($form->description) ?></textarea>
                        <p class="field__hint field__count" id="description-count"><span id="description-length"><?= mb_strlen($form->description) ?></span> / 600</p>
                    </div>
                </div>
            </section>

            <section class="card form-section" id="purposes">
                <h2><span>2</span> <?= $t('venue_form.purposes') ?></h2>
                <p class="field__hint"><?= $t('venue_form.purposes_hint') ?></p>
                <div class="form-grid">
                    <?php foreach ($purposeNames as $value => $label): ?>
                        <label class="option-card">
                            <input type="checkbox" name="purposes[]" value="<?= $value ?>" data-required-group="<?= $t('venue_form.purposes') ?>" <?= in_array($value, $form->purposes, true) ? 'checked' : '' ?>>
                            <span class="icon-tile"><i class="fa-solid <?= $purposeIcons[$value][0] ?? 'fa-circle' ?>" aria-hidden="true"></i></span>
                            <span><strong><?= htmlspecialchars($label) ?></strong><?= $purposeIcons[$value][1] ?? '' ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Laboratorium 13: zdjęcia zapisuje HostController::saveWithPhotos(), a sprawdza VenuePhotosForm. -->
            <section class="card form-section" id="photos">
                <h2><span>3</span> <?= $t('venue_form.photos') ?></h2>
                <?php if ($savedPhotos !== []): ?>
                    <ul class="photo-picker" aria-label="<?= $t('venue_form.saved_photos') ?>">
                        <?php foreach ($savedPhotos as $index => $photo): ?>
                            <li class="photo-picker__item">
                                <img src="<?= htmlspecialchars($photo->getPath()) ?>" alt="<?= $index === 0 ? $t('venue_form.photo_cover', ['number' => $index + 1]) : $t('venue_form.photo', ['number' => $index + 1]) ?>">
                                <label class="checkbox">
                                    <input type="checkbox" name="removePhotos[]" value="<?= $photo->getId() ?>" <?= in_array($photo->getId(), $removePhotoIds, true) ? 'checked' : '' ?>>
                                    <?= $t('venue_form.remove_photo', ['number' => $index + 1]) ?>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <label class="dropzone">
                    <i class="fa-regular fa-image" aria-hidden="true"></i>
                    <strong><?= $t('venue_form.add_photos') ?></strong>
                    <span class="field__hint" id="photos-hint"><?= $t('venue_form.photos_hint', ['max' => App\Form\VenuePhotosForm::MAX_PHOTOS]) ?></span>
                    <input type="file" name="photos[]" accept="image/jpeg,image/png" multiple data-field-label="<?= $t('venue_form.photos') ?>" data-max-file-bytes="<?= App\Form\VenuePhotosForm::MAX_BYTES ?>" data-max-files="<?= App\Form\VenuePhotosForm::MAX_PHOTOS ?>" <?= in_array('photos', $errorFields, true) ? 'aria-invalid="true" aria-describedby="photos-hint form-errors"' : 'aria-describedby="photos-hint"' ?>>
                </label>
                <?php if ($photosToReselect): ?>
                    <p class="field__hint"><?= $t('venue_form.reselect_photos') ?></p>
                <?php endif; ?>
            </section>

            <section class="card form-section" id="reel">
                <h2><span>4</span> <?= $t('venue_form.reel') ?> <span class="badge add-venue__optional"><?= $t('venue_form.optional') ?></span></h2>
                <p class="add-venue__tip"><i class="fa-solid fa-arrow-trend-up" aria-hidden="true"></i> <?= $t('venue_form.reel_tip') ?></p>
                <?php if ($savedReelUrl !== null): ?>
                    <!-- Laboratorium 13: zapisana rolka odtwarzana przez ReelController (streaming z Range). -->
                    <div class="reel-picker">
                        <video class="reel-picker__video" src="<?= htmlspecialchars($savedReelUrl) ?>" controls playsinline preload="metadata" aria-label="<?= $t('venue_form.saved_reel') ?>"></video>
                        <label class="checkbox">
                            <input type="checkbox" name="removeReel" value="1" <?= $removeReel ? 'checked' : '' ?>>
                            <?= $t('venue_form.remove_reel') ?>
                        </label>
                    </div>
                <?php endif; ?>
                <label class="dropzone">
                    <span class="icon-tile"><i class="fa-solid fa-video" aria-hidden="true"></i></span>
                    <strong><?= $t('venue_form.drop') ?></strong>
                    <span class="field__hint" id="reel-hint"><?= $t('venue_form.reel_hint') ?></span>
                    <input type="file" name="reel" accept="video/mp4" data-field-label="<?= $t('venue_form.reel') ?>" data-max-file-bytes="<?= App\Form\VenueReelForm::MAX_BYTES ?>" <?= in_array('reel', $errorFields, true) ? 'aria-invalid="true" aria-describedby="reel-hint form-errors"' : 'aria-describedby="reel-hint"' ?>>
                </label>
                <?php if ($reelToReselect): ?>
                    <p class="field__hint"><?= $t('venue_form.reselect_reel') ?></p>
                <?php endif; ?>
                <p class="field__hint"><?= $t('venue_form.reel_review') ?></p>
            </section>

            <section class="card form-section" id="windows">
                <h2><span>5</span> <?= $t('venue_form.windows') ?></h2>
                <p class="field__hint"><?= $t('venue_form.windows_hint') ?></p>

                <div class="windows">
                    <div class="window-row window-row--header" aria-hidden="true">
                        <span><?= $t('window.days') ?></span><span><?= $t('window.hours') ?></span><span><?= $t('window.mode') ?></span><span><?= $t('window.capacity') ?></span><span><?= $t('window.price') ?></span><span><?= $t('window.min_hours') ?></span>
                    </div>

                    <!-- add-venue.js kopiuje pierwszy wiersz przy „Dodaj okno” i numeruje nazwy pól windows[0], windows[1]… -->
                    <?php foreach ($form->windows as $index => $window): ?>
                        <div class="window-row" data-item-label="<?= $t('window.item') ?>">
                            <label><span class="visually-hidden"><?= $t('window.days') ?></span><select name="windows[<?= $index ?>][days]" <?= $window->invalidAttributes('days') ?>>
                                <?php foreach ($daySets as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= $window->days === $value ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select></label>
                            <div class="window-row__hours">
                                <label><span class="visually-hidden"><?= $t('window.from') ?></span><input type="time" name="windows[<?= $index ?>][from]" value="<?= htmlspecialchars($window->from) ?>" step="3600" title="<?= $t('window.from_title') ?>" required <?= $window->invalidAttributes('from') ?>></label>
                                <span aria-hidden="true">–</span>
                                <label><span class="visually-hidden"><?= $t('window.to') ?></span><input type="time" name="windows[<?= $index ?>][to]" value="<?= htmlspecialchars($window->to) ?>" step="3600" title="<?= $t('window.to_title') ?>" required <?= $window->invalidAttributes('to') ?>></label>
                            </div>
                            <label class="window-row__mode"><span class="visually-hidden"><?= $t('window.mode') ?></span><select name="windows[<?= $index ?>][mode]" <?= $window->invalidAttributes('mode') ?>>
                                <option value="seats" <?= $window->mode === 'seats' ? 'selected' : '' ?>><?= $t('mode.seats') ?></option>
                                <option value="exclusive" <?= $window->mode === 'exclusive' ? 'selected' : '' ?>><?= $t('mode.exclusive') ?></option>
                            </select></label>
                            <label class="unit unit--capacity" data-unit="<?= $t('window.capacity_unit') ?>" data-unit-exclusive="<?= $t('window.people_unit') ?>"><span class="visually-hidden"><?= $t('window.capacity') ?></span><input type="number" name="windows[<?= $index ?>][capacity]" value="<?= htmlspecialchars($window->capacity) ?>" min="1" max="1000" required <?= $window->invalidAttributes('capacity') ?>></label>
                            <label class="unit" data-unit="<?= $t('window.price_unit') ?>"><span class="visually-hidden"><?= $t('window.price') ?></span><input type="number" name="windows[<?= $index ?>][price]" value="<?= htmlspecialchars($window->price) ?>" min="0.01" max="99999" step="0.01" title="<?= $t('window.price_title') ?>" required <?= $window->invalidAttributes('price') ?>></label>
                            <label class="unit" data-unit="h"><span class="visually-hidden"><?= $t('window.min_hours') ?></span><input type="number" name="windows[<?= $index ?>][minHours]" value="<?= htmlspecialchars($window->minHours) ?>" min="1" required <?= $window->invalidAttributes('minHours') ?>></label>
                            <button class="window-row__remove" type="button" aria-label="<?= $t('window.remove') ?>"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button class="button button--secondary add-venue__add-window" type="button"><i class="fa-solid fa-plus" aria-hidden="true"></i> <?= $t('window.add') ?></button>
            </section>

            <section class="card form-section" id="entry">
                <h2><span>6</span> <?= $t('venue_form.entry') ?></h2>
                <div class="form-grid">
                    <label class="option-card">
                        <input type="radio" name="entryMode" value="staff" <?= $form->entryMode === 'staff' ? 'checked' : '' ?>>
                        <span><strong><i class="fa-solid fa-user-check" aria-hidden="true"></i> <?= $t('entry.staff') ?></strong><?= $t('entry.staff_hint') ?></span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="entryMode" value="key" <?= $form->entryMode === 'key' ? 'checked' : '' ?>>
                        <span><strong><i class="fa-solid fa-key" aria-hidden="true"></i> <?= $t('entry.key') ?></strong><?= $t('entry.key_hint') ?></span>
                    </label>
                </div>
                <div class="field">
                    <label for="entry-instructions"><i class="fa-solid fa-lock" aria-hidden="true"></i> <?= $t('entry.instructions') ?></label>
                    <textarea id="entry-instructions" name="entryInstructions" rows="3" maxlength="1000" <?= $form->invalidAttributes('entryInstructions') ?>><?= htmlspecialchars($form->entryInstructions) ?></textarea>
                </div>
            </section>

            <div class="card form-actions">
                <?php if ($failedSteps !== []): ?>
                    <p class="form-actions__errors">
                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                        <?= $t('venue_form.to_fix') ?>
                        <?= implode(', ', array_map(static fn (string $anchor): string => '<a href="#' . $anchor . '">' . $steps[$anchor][0] . '</a>', array_keys($failedSteps))) ?>
                    </p>
                <?php endif; ?>
                <button class="button button--secondary" type="submit" name="action" value="draft" formnovalidate><?= $t('venue_form.save_draft') ?></button>
                <button class="button" type="submit" name="action" value="submit"><?= $t('venue_form.submit') ?></button>
            </div>
        </form>
    </div>
</main>

<?php require __DIR__ . '/partials/footer.html.php'; ?>

<?php if ($mapbox['token'] !== ''): ?>
    <link rel="stylesheet" href="https://api.mapbox.com/mapbox-gl-js/v3.16.0/mapbox-gl.css">
    <script src="https://api.mapbox.com/mapbox-gl-js/v3.16.0/mapbox-gl.js" defer></script>
<?php endif; ?>
<script src="/js/add-venue.js" defer></script>
