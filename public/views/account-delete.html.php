<?php require __DIR__ . '/partials/header.html.php'; ?>

<main class="page page--narrow stack">
    <div>
        <h1>Usuń konto</h1>
        <p class="muted">Tego nie da się cofnąć. Razem z kontem znikną Twoje rezerwacje i wnioski, a jeśli jesteś gospodarzem – także Twoje lokale razem z prośbami o rezerwację w nich.</p>
    </div>

    <form class="stack app-form" action="/account/delete" method="post" data-validate>
        <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
        <?php require __DIR__ . '/partials/form-errors.html.php'; ?>

        <section class="card form-section" aria-label="Potwierdzenie">
            <div class="field">
                <label for="delete-password">Aktualne hasło</label>
                <input type="password" id="delete-password" name="password" autocomplete="current-password" required <?= $form->invalidAttributes('password') ?>>
            </div>
            <label class="checkbox">
                <input type="checkbox" name="confirmed" value="1" required <?= $form->confirmed ? 'checked' : '' ?> <?= $form->invalidAttributes('confirmed') ?>>
                <span>Rozumiem, że usunięcia konta nie da się cofnąć</span>
            </label>
        </section>

        <div class="actions actions--end">
            <a class="button button--secondary" href="/venues">Anuluj</a>
            <button class="button button--danger" type="submit"><i class="fa-solid fa-trash" aria-hidden="true"></i> Usuń konto</button>
        </div>
    </form>
</main>

<?php require __DIR__ . '/partials/footer.html.php'; ?>
