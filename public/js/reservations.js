/*
 * Moje rezerwacje: anulowanie przez fetch() bez przeładowania strony (Laboratorium 11) – POST /api/reservations/{id}/cancel
 * z tokenem CSRF w nagłówku. Budowa jak decide() w decisions.js, ale karta zostaje na liście (historia rezerwacji):
 * po odpowiedzi 200 zmienia się tylko plakietka statusu, a przycisk znika.
 */
(() => {
    const page = document.querySelector('[data-reservations]');
    const status = page.querySelector('[data-reservations-status]');

    // Jak w decisions.js: komunikat z API (new Error) albo polski tekst zastępczy dla błędu sieci i niepoprawnego JSON.
    const messageFor = (error, fallback) => (error.name === 'Error' ? error.message : fallback);

    const readError = async (response) => {
        try {
            const payload = await response.json();
            return payload.error ?? t('js.http_error', { status: response.status });
        } catch {
            return t('js.http_error', { status: response.status });
        }
    };

    const setStatus = (message, isError = false) => {
        status.textContent = message;
        status.classList.toggle('is-error', isError);
    };

    // Fokus przenosimy tylko wtedy, gdy w czasie żądania użytkownik nie przeszedł do innego elementu.
    const canMoveFocus = (button) => document.activeElement === document.body || document.activeElement === button;

    const cancel = async (button) => {
        const item = button.closest('[data-id]');
        const hadFocus = document.activeElement === button;

        button.disabled = true;
        item.setAttribute('aria-busy', 'true');
        setStatus(t('js.cancelling'));

        try {
            const response = await fetch(`/api/reservations/${item.dataset.id}/cancel`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-Token': page.dataset.csrfToken,
                },
            });

            if (!response.ok) {
                // 409: rezerwację odrzucono albo anulowano już wcześniej (np. w innej karcie), więc kolejna próba
                // też się nie uda – przycisk znika, a komunikat z API mówi dlaczego.
                if (response.status === 409) {
                    button.remove();
                }

                throw new Error(await readError(response));
            }

            // Ta sama plakietka, którą reservations.html.php pokazuje dla statusu „cancelled”.
            const badge = item.querySelector('[data-status-badge]');
            badge.className = 'badge badge--muted';
            badge.textContent = t('js.cancelled');

            // Przycisk znika razem z fokusem, więc fokus przechodzi na link lokalu w tej samej karcie.
            button.remove();
            item.removeAttribute('aria-busy');

            if (hadFocus && canMoveFocus(button)) {
                item.querySelector('a').focus();
            }

            setStatus(t('js.cancel_done'));
        } catch (error) {
            button.disabled = false;
            item.removeAttribute('aria-busy');

            // Po 409 przycisku już nie ma, więc fokus idzie na link lokalu, jak po udanym anulowaniu.
            if (hadFocus && canMoveFocus(button)) {
                (button.isConnected ? button : item.querySelector('a')).focus();
            }

            setStatus(messageFor(error, t('js.cancel_failed')), true);

            // Komunikat jest nad listą. Przy niższej karcie (np. na telefonie) byłby poza ekranem, więc przewijamy
            // do niego; gdy jest widoczny, strona stoi w miejscu.
            status.scrollIntoView({ block: 'nearest' });
        }
    };

    // Jeden nasłuch na całej liście. Przycisk jest wyłączony na czas żądania, więc drugie kliknięcie podwójnego
    // kliknięcia nie wyśle drugiego żądania.
    page.addEventListener('click', (event) => {
        const button = event.target.closest('[data-cancel]');

        if (button) {
            cancel(button);
        }
    });
})();
