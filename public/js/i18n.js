/*
 * Laboratorium 14: teksty skryptów w wybranym języku. Layout wstawia klucze js.* z katalogu tłumaczeń
 * (translations/pl.php albo en.php) jako JSON w <script id="i18n">, a skrypty biorą je przez t('js.…', { parametry }),
 * np. t('js.required', { label: 'E-mail' }) dla „Uzupełnij pole „{label}”.”. Dzięki temu PHP i JavaScript
 * korzystają z jednego katalogu.
 */
const I18N_MESSAGES = JSON.parse(document.getElementById('i18n')?.textContent || '{}');

function t(key, params = {}) {
    return Object.entries(params).reduce(
        (text, [name, value]) => text.replaceAll(`{${name}}`, String(value)),
        I18N_MESSAGES[key] ?? key,
    );
}

/* Odmiana przez liczbę jak Translator::choice() w PHP: klucz.one / klucz.few / klucz.many. */
function tChoice(key, count, params = {}) {
    const lastDigit = count % 10;
    const lastTwoDigits = count % 100;
    let form = 'many';

    if (count === 1) {
        form = 'one';
    } else if (lastDigit >= 2 && lastDigit <= 4 && (lastTwoDigits < 12 || lastTwoDigits > 14)) {
        form = 'few';
    }

    return t(`${key}.${form}`, { count, ...params });
}

/* Język strony (atrybut lang z <html>) – do formatowania liczb i dat przez Intl. */
const I18N_LOCALE = document.documentElement.lang === 'en' ? 'en-GB' : 'pl-PL';
