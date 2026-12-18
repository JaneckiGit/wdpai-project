<?php require __DIR__ . '/partials/header.html.php'; ?>

<main class="page host-application">
    <nav class="breadcrumbs" aria-label="<?= $t('nav.breadcrumbs') ?>">
        <ol>
            <li><a href="/venues"><?= $t('nav.discover') ?></a></li>
            <li aria-current="page"><?= $t('nav.hosts') ?></li>
        </ol>
    </nav>

    <h1><?= $t('apply.heading') ?></h1>
    <p class="host-application__lead"><?= $t('apply.lead') ?></p>

    <?php require __DIR__ . '/partials/status-message.html.php'; ?>

    <div class="host-application__layout">
        <?php if ($hasPendingApplication): ?>
            <section class="card form-section host-application__form">
                <h2><?= $t('apply.pending_title') ?></h2>
                <p><?= $t('apply.pending_text') ?></p>
            </section>
        <?php else: ?>
        <form class="stack app-form host-application__form" action="/host/apply" method="post" data-validate>
            <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
            <?php require __DIR__ . '/partials/form-errors.html.php'; ?>

            <section class="card form-section">
                <h2><span>1</span> <?= $t('apply.contact') ?></h2>
                <p class="field__hint"><?= $t('apply.contact_hint') ?></p>
                <div class="form-grid">
                    <div class="field">
                        <label for="account-name"><?= $t('apply.full_name') ?></label>
                        <input type="text" id="account-name" value="<?= htmlspecialchars($currentUser->getFullName()) ?>" readonly>
                    </div>
                    <div class="field">
                        <label for="account-email"><?= $t('apply.account_email') ?></label>
                        <input type="email" id="account-email" value="<?= htmlspecialchars($currentUser->getEmail()) ?>" readonly>
                    </div>
                    <div class="field">
                        <label for="phone"><?= $t('application.phone') ?></label>
                        <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($form->phone) ?>" maxlength="20" pattern="\+?[\d \-]{9,19}" title="<?= $t('validation.phone') ?>" autocomplete="tel" required <?= $form->invalidAttributes('phone', 'phone-hint') ?>>
                        <p class="field__hint" id="phone-hint"><?= $t('apply.phone_hint') ?></p>
                    </div>
                </div>
            </section>

            <section class="card form-section">
                <h2><span>2</span> <?= $t('application.company') ?></h2>
                <p class="field__hint"><?= $t('apply.company_hint') ?></p>
                <div class="form-grid">
                    <div class="field">
                        <label for="company-name"><?= $t('apply.company_name') ?></label>
                        <input type="text" id="company-name" name="companyName" value="<?= htmlspecialchars($form->companyName) ?>" maxlength="120" autocomplete="organization" required <?= $form->invalidAttributes('companyName') ?>>
                    </div>
                    <div class="field">
                        <label for="nip"><?= $t('application.nip') ?></label>
                        <input type="text" id="nip" name="nip" value="<?= htmlspecialchars($form->nip) ?>" maxlength="13" pattern="[ \-]*(\d[ \-]*){10}" title="<?= $t('apply.nip_title') ?>" inputmode="numeric" required <?= $form->invalidAttributes('nip', 'nip-hint') ?>>
                        <p class="field__hint" id="nip-hint"><?= $t('apply.nip_hint') ?></p>
                    </div>
                </div>
            </section>

            <section class="card form-section">
                <h2><span>3</span> <?= $t('application.venue') ?></h2>
                <p class="field__hint"><?= $t('apply.venue_hint') ?></p>
                <div class="form-grid">
                    <div class="field">
                        <label for="venue-name"><?= $t('form.venue_name') ?></label>
                        <input type="text" id="venue-name" name="venueName" value="<?= htmlspecialchars($form->venueName) ?>" maxlength="120" required <?= $form->invalidAttributes('venueName') ?>>
                    </div>
                    <div class="field">
                        <label for="venue-type"><?= $t('form.venue_type') ?></label>
                        <select id="venue-type" name="venueType" required <?= $form->invalidAttributes('venueType') ?>>
                            <option value=""><?= $t('form.choose_type') ?></option>
                            <?php foreach ($venueTypes as $value => $label): ?>
                                <option value="<?= $value ?>" <?= $form->venueType === $value ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php require __DIR__ . '/partials/address-fields.html.php'; ?>
                </div>
                <p class="field__hint"><?= $t('apply.media_hint') ?></p>
            </section>

            <section class="card form-section">
                <h2><span>4</span> <?= $t('apply.description') ?></h2>
                <p class="field__hint"><?= $t('apply.description_hint') ?></p>
                <div class="field">
                    <label for="message"><?= $t('apply.message') ?></label>
                    <textarea id="message" name="message" rows="4" maxlength="600" data-counter="message-length" required <?= $form->invalidAttributes('message', 'message-count') ?>><?= htmlspecialchars($form->message) ?></textarea>
                    <p class="field__hint field__count" id="message-count"><span id="message-length"><?= mb_strlen($form->message) ?></span> / 600</p>
                </div>
            </section>

            <label class="checkbox">
                <input type="checkbox" name="terms" value="1" required <?= $form->termsAccepted ? 'checked' : '' ?> <?= $form->invalidAttributes('terms') ?>>
                <span><?= $t('apply.terms') ?> <a href="/terms"><?= $t('apply.host_terms') ?></a></span>
            </label>

            <div class="actions host-application__actions">
                <p class="field__hint"><?= $t('apply.review_note') ?></p>
                <a class="button button--secondary" href="/venues"><?= $t('form.cancel') ?></a>
                <button class="button" type="submit"><?= $t('apply.submit') ?></button>
            </div>
        </form>
        <?php endif; ?>

        <aside class="card host-application__steps" aria-labelledby="steps-heading">
            <h2 id="steps-heading"><?= $t('apply.how') ?></h2>
            <ol>
                <li>
                    <span class="initials">1</span>
                    <span><strong><?= $t('apply.step1') ?></strong><?php if (!$hasPendingApplication): ?> <span class="badge badge--warning"><?= $t('apply.you_are_here') ?></span><?php endif; ?></span>
                </li>
                <li>
                    <span class="initials">2</span>
                    <span><strong><?= $t('apply.step2') ?></strong><?php if ($hasPendingApplication): ?> <span class="badge badge--warning"><?= $t('apply.you_are_here') ?></span><?php endif; ?> <span class="muted"><?= $t('apply.step2_note') ?></span></span>
                </li>
                <li>
                    <span class="initials">3</span>
                    <span><strong><?= $t('apply.step3') ?></strong> <span class="muted"><?= $t('apply.step3_note') ?></span></span>
                </li>
            </ol>
        </aside>
    </div>
</main>

<?php require __DIR__ . '/partials/footer.html.php'; ?>
