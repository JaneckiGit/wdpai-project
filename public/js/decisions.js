/*
 * Decyzje wysyłane przez fetch() bez przeładowania strony (Laboratorium 11): prośby o rezerwację w Panelu gospodarza
 * (POST /api/host/requests/{id}) oraz wnioski o rolę gospodarza i lokale w Panelu administratora
 * (POST /api/admin/applications/{id}, POST /api/admin/venues/{id}). Każda lista to osobny blok [data-decisions]
 * z adresem API, tokenem CSRF i komunikatami po decyzji w atrybutach data-*; skrypt obsługuje wszystkie bloki na stronie.
 * Budowa jak toggleBlocked() z users.js: JSON w body, token w nagłówku, przyciski wyłączone na czas żądania,
 * pozycja znika dopiero po poprawnej odpowiedzi, a błąd z API trafia do komunikatu.
 */
(() => {
    // Jak w users.js: komunikat z API (new Error) albo polski tekst zastępczy dla błędu sieci i niepoprawnego JSON.
    const messageFor = (error, fallback) => (error.name === 'Error' ? error.message : fallback);

    const readError = async (response) => {
        try {
            const payload = await response.json();
            return payload.error ?? t('js.http_error', { status: response.status });
        } catch {
            return t('js.http_error', { status: response.status });
        }
    };

    // Fokus wraca tylko wtedy, gdy w czasie żądania użytkownik nie przeszedł do innego elementu.
    const canMoveFocus = (button) => document.activeElement === document.body || document.activeElement === button;

    const initPanel = (panel) => {
        const endpoint = panel.dataset.endpoint;
        const csrfToken = panel.dataset.csrfToken;
        const heading = panel.querySelector('h2');
        const count = panel.querySelector('[data-decisions-count]');
        const status = panel.querySelector('[data-decisions-status]');
        const empty = panel.querySelector('[data-decisions-empty]');
        const list = panel.querySelector('[data-decisions-list]');

        const setStatus = (message, isError = false) => {
            status.textContent = message;
            status.classList.toggle('is-error', isError);
        };

        const decide = async (button) => {
            const item = button.closest('[data-id]');
            const buttons = item.querySelectorAll('[data-decision]');
            const decision = button.dataset.decision;
            const hadFocus = document.activeElement === button;

            buttons.forEach((element) => {
                element.disabled = true;
            });
            item.setAttribute('aria-busy', 'true');
            setStatus(t('js.saving_decision'));

            try {
                const response = await fetch(`${endpoint}/${item.dataset.id}`, {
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

                item.remove();

                // Fokus przechodzi na nagłówek listy, żeby nie zniknął razem z pozycją. Nie na przycisk następnej pozycji:
                // przytrzymany albo powtórzony Enter od razu zdecydowałby o niej bez sprawdzenia.
                if (hadFocus && canMoveFocus(button)) {
                    heading.focus();
                }

                const remaining = list.querySelectorAll('[data-id]').length;
                count.textContent = String(remaining);
                empty.hidden = remaining > 0;

                // Komunikat po decyzji z atrybutu bloku, np. data-message-accept dla przycisku data-decision="accept".
                setStatus(panel.getAttribute(`data-message-${decision}`));
            } catch (error) {
                buttons.forEach((element) => {
                    element.disabled = false;
                });
                item.removeAttribute('aria-busy');

                if (hadFocus && canMoveFocus(button)) {
                    button.focus();
                }

                setStatus(messageFor(error, t('js.decision_failed')), true);

                // Komunikat jest nad listą. Przy niższej pozycji (np. na telefonie) byłby poza ekranem i po kliknięciu
                // nic by się widocznie nie zmieniło, więc przewijamy do niego; gdy jest widoczny, strona stoi w miejscu.
                status.scrollIntoView({ block: 'nearest' });
            }
        };

        // Jeden nasłuch na całej liście zamiast osobnego na każdym przycisku. Drugie kliknięcie podwójnego kliknięcia
        // (event.detail = 2) pomijamy: po usunięciu pozycji na jej miejsce wsuwa się następna i kliknięcie trafiłoby
        // w jej przycisk. Klawiatura daje detail = 0, więc Enter i spacja działają.
        list.addEventListener('click', (event) => {
            const button = event.target.closest('[data-decision]');

            if (button && event.detail < 2) {
                decide(button);
            }
        });
    };

    document.querySelectorAll('[data-decisions]').forEach(initPanel);
})();
