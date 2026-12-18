<div class="auth-page">
    <?php require __DIR__ . '/partials/auth-hero.html.php'; ?>

    <main class="auth-main">
        <h1><?= $t('login.heading') ?></h1>
        <p class="auth-main__lead"><?= $t('login.lead') ?></p>

        <form class="auth-form" action="/login" method="post" data-validate>
            <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
            <?php if ($mailFailed): ?>
                <p class="status-message status-message--warning" role="status"><?= $t('login.mail_failed') ?></p>
            <?php else: ?>
                <?php require __DIR__ . '/partials/status-message.html.php'; ?>
            <?php endif; ?>
            <?php require __DIR__ . '/partials/form-errors.html.php'; ?>

            <div class="field">
                <label for="email"><?= $t('form.email') ?></label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($form->email) ?>" autocomplete="email" maxlength="255" required <?= $form->invalidAttributes('email') ?>>
            </div>

            <div class="field">
                <label for="password"><?= $t('form.password') ?></label>
                <input type="password" id="password" name="password" autocomplete="current-password" required <?= $form->invalidAttributes('password') ?>>
            </div>

            <button class="button" type="submit"><?= $t('account.login') ?></button>
        </form>

        <p class="auth-divider"><?= $t('auth.or') ?></p>
        <p class="auth-main__register"><?= $t('login.no_account') ?> <a href="/register"><?= $t('register.submit') ?></a></p>
    </main>

    <?php require __DIR__ . '/partials/footer.html.php'; ?>
</div>
