<div class="auth-page">
    <?php require __DIR__ . '/partials/auth-hero.html.php'; ?>

    <main class="auth-main">
        <h1><?= $t('register.heading') ?></h1>
        <p class="auth-main__lead"><?= $t('register.lead') ?></p>

        <form class="auth-form" action="/register" method="post" data-validate>
            <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
            <?php require __DIR__ . '/partials/form-errors.html.php'; ?>

            <div class="field">
                <label for="first-name"><?= $t('form.first_name') ?></label>
                <input type="text" id="first-name" name="firstName" value="<?= htmlspecialchars($form->firstName) ?>" autocomplete="given-name" maxlength="60" required <?= $form->invalidAttributes('firstName') ?>>
            </div>

            <div class="field">
                <label for="last-name"><?= $t('form.last_name') ?></label>
                <input type="text" id="last-name" name="lastName" value="<?= htmlspecialchars($form->lastName) ?>" autocomplete="family-name" maxlength="60" required <?= $form->invalidAttributes('lastName') ?>>
            </div>

            <div class="field">
                <label for="email"><?= $t('form.email') ?></label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($form->email) ?>" autocomplete="email" maxlength="100" required <?= $form->invalidAttributes('email') ?>>
            </div>

            <div class="field">
                <label for="password"><?= $t('form.password') ?></label>
                <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" data-max-bytes="72" required <?= $form->invalidAttributes('password', 'password-hint') ?>>
                <p class="field__hint" id="password-hint"><?= $t('form.password_hint') ?></p>
            </div>

            <div class="field">
                <label for="password-confirmation"><?= $t('form.password_repeat') ?></label>
                <input type="password" id="password-confirmation" name="passwordConfirmation" autocomplete="new-password" data-match="password" required <?= $form->invalidAttributes('passwordConfirmation') ?>>
            </div>

            <label class="checkbox">
                <input type="checkbox" name="terms" value="1" required <?= $form->termsAccepted ? 'checked' : '' ?> <?= $form->invalidAttributes('terms') ?>>
                <span><?= $t('register.accept') ?> <a href="/terms"><?= $t('footer.terms') ?></a></span>
            </label>

            <p class="auth-note">
                <strong><?= $t('register.note_title') ?></strong>
                <?= $t('register.note') ?>
            </p>

            <button class="button" type="submit"><?= $t('register.submit') ?></button>
        </form>

        <p class="auth-divider"><?= $t('auth.or') ?></p>
        <p class="auth-main__register"><?= $t('register.has_account') ?> <a href="/login"><?= $t('account.login') ?></a></p>
    </main>

    <?php require __DIR__ . '/partials/footer.html.php'; ?>
</div>
