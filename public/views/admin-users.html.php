<?php require __DIR__ . '/partials/header.html.php'; ?>

<main class="page stack">
    <?php require __DIR__ . '/partials/status-message.html.php'; ?>

    <!-- Szkielet panelu z Laboratorium 11: listę użytkowników buduje public/js/users.js z odpowiedzi GET /api/users. -->
    <section
        class="users-panel stack"
        data-users-panel
        data-endpoint="/api/users"
        data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >
        <header class="users-panel__header">
            <div>
                <p class="users-panel__eyebrow muted"><?= $t('admin.eyebrow') ?></p>
                <h1><?= $t('account.users') ?></h1>
            </div>
            <button class="button button--outline" type="button" data-users-refresh><?= $t('admin.refresh') ?></button>
        </header>

        <!-- Fraza (po Enter) i grupa trafiają do adresu GET /api/users; strona się nie przeładowuje. -->
        <div class="users-panel__filters">
            <form class="search" role="search" aria-label="<?= $t('admin.search_users') ?>" data-users-search>
                <label class="visually-hidden" for="user-search"><?= $t('admin.search_placeholder') ?></label>
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" id="user-search" name="q" maxlength="100" placeholder="<?= $t('admin.search_placeholder') ?>">
            </form>
            <div class="users-panel__groups" role="group" aria-label="<?= $t('admin.groups') ?>">
                <?php foreach ($groups as $group => $label): ?>
                    <button class="chip" type="button" data-users-group="<?= htmlspecialchars($group) ?>" aria-pressed="<?= $group === 'all' ? 'true' : 'false' ?>"><?= htmlspecialchars($label) ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <noscript>
            <p class="form-errors"><?= $t('admin.users_noscript') ?></p>
        </noscript>

        <p class="fetch-status" data-users-status role="status" aria-live="polite">
            <?= $t('admin.loading_users') ?>
        </p>

        <ul class="users-list" data-users-list aria-label="<?= $t('admin.users_list') ?>">
        </ul>
    </section>
</main>

<?php require __DIR__ . '/partials/footer.html.php'; ?>
