<?php require __DIR__ . '/partials/header.html.php'; ?>

<main class="page page--narrow stack">
    <div>
        <h1><?= $t('account.delete') ?></h1>
        <p class="muted"><?= $t('delete.lead') ?></p>
    </div>

    <form class="stack app-form" action="/account/delete" method="post" data-validate>
        <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
        <?php require __DIR__ . '/partials/form-errors.html.php'; ?>

        <section class="card form-section" aria-label="<?= $t('delete.confirmation') ?>">
            <div class="field">
                <label for="delete-password"><?= $t('form.current_password') ?></label>
                <input type="password" id="delete-password" name="password" autocomplete="current-password" required <?= $form->invalidAttributes('password') ?>>
            </div>
            <label class="checkbox">
                <input type="checkbox" name="confirmed" value="1" required <?= $form->confirmed ? 'checked' : '' ?> <?= $form->invalidAttributes('confirmed') ?>>
                <span><?= $t('delete.confirm') ?></span>
            </label>
        </section>

        <div class="actions actions--end">
            <a class="button button--secondary" href="/venues"><?= $t('form.cancel') ?></a>
            <button class="button button--danger" type="submit"><i class="fa-solid fa-trash" aria-hidden="true"></i> <?= $t('account.delete') ?></button>
        </div>
    </form>
</main>

<?php require __DIR__ . '/partials/footer.html.php'; ?>
