<!doctype html>
<html lang="<?= $language ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <script>
        (function () {
            const storageKey = 'theme';
            let savedTheme = null;

            try {
                savedTheme = localStorage.getItem(storageKey);
            } catch (error) {
                savedTheme = null;
            }

            const hasSavedTheme = savedTheme === 'light' || savedTheme === 'dark';
            const systemPrefersDark = window.matchMedia(
                '(prefers-color-scheme: dark)'
            ).matches;

            document.documentElement.dataset.theme = hasSavedTheme
                ? savedTheme
                : (systemPrefersDark ? 'dark' : 'light');
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Newsreader:opsz,wght@6..72,400..700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" referrerpolicy="no-referrer">
    <?php
    // Czas zmiany pliku w adresie (?v=…) – po każdej zmianie CSS przeglądarka pobiera nowy plik zamiast starego z pamięci podręcznej.
    $asset = static fn (string $path): string => $path . '?v=' . filemtime(dirname(__DIR__) . $path);
    ?>
    <link rel="stylesheet" href="<?= $asset('/css/style.css') ?>">
    <?php if (isset($stylesheet)): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($asset('/css/' . $stylesheet . '.css')) ?>">
    <?php endif; ?>
    <!-- Laboratorium 14: teksty dla skryptów (klucze js.* z katalogu tłumaczeń) i funkcja t() z i18n.js – przed innymi skryptami. -->
    <script type="application/json" id="i18n"><?= json_encode(App\Translator::getInstance()->withPrefix('js.'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
    <script src="<?= $asset('/js/i18n.js') ?>" defer></script>
    <!-- Walidacja formularzy z data-validate (Laboratorium 10): plik z public/js w <head> z defer, więc działa po wczytaniu HTML. -->
    <script src="<?= $asset('/js/form-validation.js') ?>" defer></script>
    <!-- Skrypty strony z kontrolera (Laboratorium 11), np. 'scripts' => ['/js/users.js'] – inne strony ich nie pobierają.
         Tylko pliki z public/js: $asset() czyta czas zmiany pliku z dysku. -->
    <?php foreach ($scripts ?? [] as $script): ?>
        <script
            src="<?= htmlspecialchars($asset($script), ENT_QUOTES, 'UTF-8') ?>"
            defer
        ></script>
    <?php endforeach; ?>
</head>
<body>
    <button
        class="theme-toggle"
        type="button"
        aria-label="<?= $t('theme.dark') ?>"
        aria-pressed="false"
        title="<?= $t('theme.toggle') ?>"
        data-label-dark="<?= $t('theme.dark') ?>"
        data-label-light="<?= $t('theme.light') ?>"
    >
        <i class="fa-solid fa-moon" aria-hidden="true"></i>
    </button>

    <!-- Laboratorium 14: przełącznik języka. POST z tokenem CSRF, bo zmienia ciasteczko; returnTo wraca na tę samą stronę. -->
    <form class="language-toggle" action="/language" method="post">
        <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
        <input type="hidden" name="returnTo" value="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/venues') ?>">
        <?php $otherLanguage = $language === 'pl' ? 'en' : 'pl'; ?>
        <button type="submit" name="language" value="<?= $otherLanguage ?>" lang="<?= $otherLanguage ?>" aria-label="<?= $t('language.switch') ?>">
            <?= strtoupper($otherLanguage) ?>
        </button>
    </form>

    <?= $content ?>

    <script src="<?= $asset('/js/theme.js') ?>" defer></script>
</body>
</html>
