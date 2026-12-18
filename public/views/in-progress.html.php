<?php require __DIR__ . '/partials/header.html.php'; ?>

<!-- Wspólny widok stron, których treść jeszcze powstaje (Regulamin, Kontakt); tytuł przekazuje kontroler. -->
<main class="page page--narrow message-page">
    <span class="icon-tile" aria-hidden="true"><i class="fa-solid fa-person-digging"></i></span>
    <h1><?= htmlspecialchars($heading) ?></h1>
    <p class="muted"><?= $t('progress.text') ?></p>
    <a class="button button--secondary" href="/venues"><?= $t('progress.back') ?></a>
</main>

<?php require __DIR__ . '/partials/footer.html.php'; ?>
