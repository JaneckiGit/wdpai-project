<?php require __DIR__ . '/partials/header.html.php'; ?>

<main class="page page--narrow message-page">
    <span class="icon-tile" aria-hidden="true"><i class="fa-solid fa-signs-post"></i></span>
    <h1>404</h1>
    <p class="muted"><?= $t('error.not_found') ?></p>
    <a class="button button--secondary" href="/"><?= $t('error.back_home') ?></a>
</main>

<?php require __DIR__ . '/partials/footer.html.php'; ?>
