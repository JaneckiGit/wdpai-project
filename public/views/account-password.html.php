<?php require __DIR__ . '/partials/header.html.php'; ?>

<main class="page page--narrow stack">
    <div>
        <h1><?= $t('account.change_password') ?></h1>
        <p class="muted"><?= $t('password.lead') ?></p>
    </div>

    <?php require __DIR__ . '/partials/status-message.html.php'; ?>

    <form class="stack app-form" action="/account/password" method="post" data-validate>
        <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
        <?php require __DIR__ . '/partials/form-errors.html.php'; ?>

        <section class="card form-section" aria-label="<?= $t('form.password') ?>">
            <div class="field">
                <label for="current-password"><?= $t('form.current_password') ?></label>
                <input type="password" id="current-password" name="currentPassword" autocomplete="current-password" required <?= $form->invalidAttributes('currentPassword') ?>>
            </div>
            <div class="field">
                <label for="new-password"><?= $t('form.new_password') ?></label>
                <input type="password" id="new-password" name="newPassword" minlength="8" maxlength="72" data-max-bytes="72" autocomplete="new-password" data-differs="current-password" required <?= $form->invalidAttributes('newPassword', 'new-password-hint') ?>>
                <p class="field__hint" id="new-password-hint"><?= $t('form.password_hint_dot') ?></p>
            </div>
            <div class="field">
                <label for="new-password-confirmation"><?= $t('form.new_password_repeat') ?></label>
                <input type="password" id="new-password-confirmation" name="newPasswordConfirmation" autocomplete="new-password" data-match="new-password" required <?= $form->invalidAttributes('newPasswordConfirmation') ?>>
            </div>
        </section>

        <div class="actions actions--end">
            <a class="button button--secondary" href="/venues"><?= $t('form.cancel') ?></a>
            <button class="button" type="submit"><i class="fa-solid fa-lock" aria-hidden="true"></i> <?= $t('account.change_password') ?></button>
        </div>
    </form>
</main>

<?php require __DIR__ . '/partials/footer.html.php'; ?>
