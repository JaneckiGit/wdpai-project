/*
 * Decyzje gospodarza o prośbach o rezerwację (Laboratorium 11): Akceptuj i Odrzuć wysyłają POST /api/host/requests/{id}
 * przez fetch() z JSON-em w body i tokenem CSRF w nagłówku, bez przeładowania strony. Budowa jak toggleBlocked()
 * z users.js: przyciski wyłączone na czas żądania, wiersz znika dopiero po poprawnej odpowiedzi, błąd z API w komunikacie.
 */
(() => {
    const panel = document.querySelector('[data-host-requests]');

    if (!panel) {
        return;
    }

    const endpoint = panel.dataset.endpoint;
    const csrfToken = panel.dataset.csrfToken;
    const heading = panel.querySelector('h2');
    const count = panel.querySelector('[data-requests-count]');
    const status = panel.querySelector('[data-requests-status]');
    const empty = panel.querySelector('[data-requests-empty]');
    const list = panel.querySelector('[data-requests-list]');

    // Komunikat po decyzji według statusu z odpowiedzi API.
    const messages = {
        accepted: 'Rezerwacja zaakceptowana – najemca zobaczy ją jako potwierdzoną.',
        rejected: 'Prośba o rezerwację odrzucona.',
    };

    const setStatus = (message, isError = false) => {
        status.textContent = message;
        status.classList.toggle('is-error', isError);
    };

    // Jak w users.js: komunikat z API (new Error) albo polski tekst zastępczy dla błędu sieci i niepoprawnego JSON.
    const messageFor = (error, fallback) => (error.name === 'Error' ? error.message : fallback);

    const readError = async (response) => {
        try {
            const payload = await response.json();
            return payload.error ?? `Błąd HTTP ${response.status}.`;
        } catch {
            return `Błąd HTTP ${response.status}.`;
        }
    };

    // Fokus wraca tylko wtedy, gdy w czasie żądania użytkownik nie przeszedł do innego elementu.
    const canMoveFocus = (button) => document.activeElement === document.body || document.activeElement === button;

    const decide = async (button) => {
        const row = button.closest('[data-request-id]');
        const buttons = row.querySelectorAll('[data-decision]');
        const decision = button.dataset.decision;
        const hadFocus = document.activeElement === button;

        buttons.forEach((item) => {
            item.disabled = true;
        });
        row.setAttribute('aria-busy', 'true');
        setStatus('Zapisywanie decyzji…');

        try {
            const response = await fetch(`${endpoint}/${row.dataset.requestId}`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({ decision }),
            });

            if (!response.ok) {
                throw new Error(await readError(response));
            }

            const payload = await response.json();

            row.remove();

            // Fokus przechodzi na nagłówek karty, żeby nie zniknął razem z wierszem. Nie na przycisk sąsiedniej prośby:
            // przytrzymany albo powtórzony Enter od razu zdecydowałby o niej bez sprawdzenia.
            if (hadFocus && canMoveFocus(button)) {
                heading.focus();
            }

            const remaining = list.querySelectorAll('[data-request-id]').length;
            count.textContent = String(remaining);
            empty.hidden = remaining > 0;
            setStatus(messages[payload.data.status]);
        } catch (error) {
            buttons.forEach((item) => {
                item.disabled = false;
            });
            row.removeAttribute('aria-busy');

            if (hadFocus && canMoveFocus(button)) {
                button.focus();
            }

            setStatus(messageFor(error, 'Nie udało się zapisać decyzji.'), true);
        }
    };

    // Jeden nasłuch na całej liście zamiast osobnego na każdym przycisku. Drugie kliknięcie podwójnego kliknięcia
    // (event.detail = 2) pomijamy: po usunięciu wiersza na jego miejsce wsuwa się następna prośba i kliknięcie trafiłoby
    // w jej przycisk. Klawiatura daje detail = 0, więc Enter i spacja działają.
    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-decision]');

        if (button && event.detail < 2) {
            decide(button);
        }
    });
})();
