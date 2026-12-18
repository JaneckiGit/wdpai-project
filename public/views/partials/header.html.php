<header class="site-header">
    <a class="brand site-header__brand" href="/venues">
        <svg class="brand__mark" width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
            <circle cx="16" cy="16" r="15"></circle>
            <path d="M16 8v8l5 3"></path>
        </svg>
        PoGodzinach
    </a>

    <form class="site-search search" action="/venues" method="get" role="search" aria-label="<?= $t('nav.search_label') ?>">
        <label class="visually-hidden" for="site-search"><?= $t('nav.search_field') ?></label>
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" id="site-search" name="q" value="<?= htmlspecialchars($searchQuery ?? '') ?>" maxlength="100" placeholder="<?= $t('nav.search_placeholder') ?>">
    </form>

    <nav class="site-nav" aria-label="<?= $t('nav.main') ?>">
        <ul>
            <li>
                <a class="site-nav__link" href="/venues"<?= $activeNav === 'venues' ? ' aria-current="page"' : '' ?>>
                    <span class="site-nav__icon"><i class="fa-solid fa-compass" aria-hidden="true"></i></span>
                    <?= $t('nav.discover') ?>
                </a>
            </li>
            <li>
                <a class="site-nav__link" href="/reservations"<?= $activeNav === 'reservations' ? ' aria-current="page"' : '' ?>>
                    <span class="site-nav__icon"><i class="fa-solid fa-calendar" aria-hidden="true"></i></span>
                    <span class="site-nav__label-long"><?= $t('nav.my_reservations') ?></span>
                    <span class="site-nav__label-short"><?= $t('nav.reservations') ?></span>
                </a>
            </li>
            <li>
                <a class="site-nav__link" href="/host"<?= $activeNav === 'host' ? ' aria-current="page"' : '' ?>>
                    <span class="site-nav__icon"><i class="fa-solid fa-store" aria-hidden="true"></i></span>
                    <?= $t('nav.hosts') ?>
                </a>
            </li>
        </ul>
    </nav>

    <?php if ($currentUser !== null): ?>
        <!-- Atrybut popover: przeglądarka sama otwiera menu po kliknięciu avatara i zamyka je klawiszem Esc albo kliknięciem obok. -->
        <button class="avatar" type="button" popovertarget="account-menu" aria-label="<?= $t('account.label', ['name' => $currentUser->getFullName()]) ?>"></button>
        <div class="account-menu" id="account-menu" popover>
            <div class="account-menu__user">
                <span class="avatar" aria-hidden="true"></span>
                <div>
                    <p class="account-menu__name"><?= htmlspecialchars($currentUser->getFullName()) ?></p>
                    <p class="account-menu__email"><?= htmlspecialchars($currentUser->getEmail()) ?></p>
                    <span class="account-menu__role"><?= $currentUser->isAdmin() ? $t('role.admin') : ($currentUser->isHost() ? $t('role.host') : $t('role.renter')) ?></span>
                </div>
            </div>
            <?php if ($currentUser->isAdmin()): ?>
                <a href="/admin"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> <?= $t('account.admin_panel') ?></a>
                <a href="/admin/users"><i class="fa-solid fa-users" aria-hidden="true"></i> <?= $t('account.users') ?></a>
            <?php endif; ?>
            <a href="/account/password"><i class="fa-solid fa-lock" aria-hidden="true"></i> <?= $t('account.change_password') ?></a>
            <?php if (!$currentUser->isAdmin()): ?>
                <a class="account-menu__danger" href="/account/delete"><i class="fa-solid fa-trash" aria-hidden="true"></i> <?= $t('account.delete') ?></a>
            <?php endif; ?>
            <hr>
            <!-- Wylogowanie zmienia stan, więc jest formularzem POST z tokenem CSRF, a nie linkiem (jak w Laboratorium 9). -->
            <form action="/logout" method="post">
                <?php require __DIR__ . '/csrf-field.html.php'; ?>
                <button type="submit"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> <?= $t('account.logout') ?></button>
            </form>
        </div>
    <?php else: ?>
        <!-- Na wąskim telefonie sama ikona w kółku (napis nie mieści się obok przycisków języka i motywu),
             dlatego nazwę linku daje aria-label, a napis pojawia się od 27rem. -->
        <a class="button site-header__login" href="/login" aria-label="<?= $t('account.login') ?>">
            <i class="fa-solid fa-right-to-bracket site-header__login-icon" aria-hidden="true"></i>
            <span class="site-header__login-text"><?= $t('account.login') ?></span>
        </a>
    <?php endif; ?>
</header>
