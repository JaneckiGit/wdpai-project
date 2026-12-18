<header class="auth-hero">
    <a class="brand" href="/venues">
        <svg class="brand__mark" width="34" height="34" viewBox="0 0 32 32" aria-hidden="true">
            <circle cx="16" cy="16" r="15"></circle>
            <path d="M16 8v8l5 3"></path>
        </svg>
        PoGodzinach
    </a>
    <p class="auth-hero__badge"><?= $t('auth.badge') ?></p>
    <p class="auth-hero__tagline"><?= $t('auth.tagline') ?></p>
    <p class="auth-hero__description"><?= $t('auth.description') ?></p>
    <ul class="auth-hero__purposes" aria-label="<?= $t('auth.purposes') ?>">
        <li><?= $t('auth.purpose_work') ?></li>
        <li><?= $t('auth.purpose_meetings') ?></li>
        <li><?= $t('auth.purpose_shoots') ?></li>
        <li><?= $t('auth.purpose_events') ?></li>
    </ul>
</header>
