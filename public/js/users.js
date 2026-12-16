/*
 * Panel użytkowników (Laboratorium 11): lista z GET /api/users, blokada przez PATCH i usunięcie przez DELETE
 * bez przeładowania strony. Kod z instrukcji; zmiany względem niej opisuje README („Różnice względem konfiguracji
 * z laboratorium”).
 */
(() => {
    const panel = document.querySelector('[data-users-panel]');

    if (!panel) {
        return;
    }

    const endpoint = panel.dataset.endpoint;
    const csrfToken = panel.dataset.csrfToken;
    const list = panel.querySelector('[data-users-list]');
    const status = panel.querySelector('[data-users-status]');
    const refreshButton = panel.querySelector('[data-users-refresh]');
    const searchForm = panel.querySelector('[data-users-search]');
    const searchInput = searchForm.querySelector('input[name="q"]');
    const groupButtons = panel.querySelectorAll('[data-users-group]');

    // Wybrana grupa (all, hosts, blocked) – razem z frazą trafia do adresu GET /api/users.
    let group = 'all';

    // Numer ostatniego pobrania listy: gdy administrator szybko kliknie dwie grupy, starsza odpowiedź nie nadpisze nowszej.
    let latestRequest = 0;

    // Status konta: tekst, klasa plakietki ze style.css i ikona – kolor nie jest jedyną informacją.
    const statuses = {
        blocked: ['Zablokowane', 'badge--danger', 'fa-ban'],
        application: ['Wniosek w toku', 'badge--warning', 'fa-clock'],
        active: ['Aktywne', 'badge--success', 'fa-circle-check'],
    };

    // Data ostatniego logowania w strefie aplikacji (Europe/Warsaw, jak w index.php), np. „14.12.2026, 09:40”.
    const lastSeenFormat = new Intl.DateTimeFormat('pl-PL', {
        dateStyle: 'short',
        timeStyle: 'short',
        timeZone: 'Europe/Warsaw',
    });

    const setStatus = (message, isError = false) => {
        status.textContent = message;
        status.classList.toggle('is-error', isError);
    };

    // Własny błąd z komunikatem API (new Error) ma nazwę „Error”. Błąd sieci (TypeError) i niepoprawny JSON
    // (SyntaxError) mają angielskie komunikaty przeglądarki, np. „Failed to fetch”, więc dla nich pokazujemy tekst zastępczy.
    const messageFor = (error, fallback) => (error.name === 'Error' ? error.message : fallback);

    // Wyłączony na czas żądania przycisk traci fokus – oddajemy go, żeby obsługa klawiaturą została w tym samym miejscu.
    // Nie zabieramy fokusu, gdy w czasie żądania użytkownik przeszedł do innego elementu.
    const restoreFocus = (button, hadFocus) => {
        if (hadFocus && (document.activeElement === document.body || document.activeElement === button)) {
            button.focus();
        }
    };

    const createIcon = (name) => {
        const icon = document.createElement('i');
        icon.className = `fa-solid ${name}`;
        icon.setAttribute('aria-hidden', 'true');
        return icon;
    };

    const createActionButton = (action, label, iconName) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.action = action;
        button.className = `user-action user-action--${action}`;
        button.setAttribute('aria-label', label);
        button.title = label;
        button.append(createIcon(iconName));
        return button;
    };

    const createBadge = (label, modifier, iconName = null) => {
        const badge = document.createElement('span');
        badge.className = `badge ${modifier}`;

        if (iconName !== null) {
            badge.append(createIcon(iconName));
        }

        badge.append(label);
        return badge;
    };

    // Plakietka statusu – przy budowaniu wiersza i po zmianie blokady (odpowiedź PATCH ma tylko id i isBlocked,
    // więc „Wniosek w toku” odczytujemy z data-pending-application wiersza).
    const showStatus = (badge, isBlocked, hasPendingApplication) => {
        const key = isBlocked ? 'blocked' : (hasPendingApplication ? 'application' : 'active');
        const [label, modifier, iconName] = statuses[key];

        badge.className = `badge ${modifier}`;
        badge.replaceChildren(createIcon(iconName), label);
    };

    // „Odbierz rolę gospodarza” to zwykły formularz POST z tokenem CSRF – po wysłaniu strona się przeładowuje.
    const createRevokeHostForm = (userId) => {
        const form = document.createElement('form');
        form.method = 'post';
        form.action = `/admin/users/${userId}/revoke-host`;

        const token = document.createElement('input');
        token.type = 'hidden';
        token.name = 'csrfToken';
        token.value = csrfToken;

        const button = document.createElement('button');
        button.type = 'submit';
        button.className = 'button button--outline';
        button.textContent = 'Odbierz rolę gospodarza';

        form.append(token, button);
        return form;
    };

    const createUserRow = (user) => {
        const item = document.createElement('li');
        item.className = 'user-row card';
        item.dataset.userId = String(user.id);
        item.dataset.blocked = String(user.isBlocked);
        item.dataset.userRole = user.role;
        item.dataset.userName = user.name;
        item.dataset.pendingApplication = String(user.hasPendingApplication);

        const identity = document.createElement('div');
        identity.className = 'user-row__identity';

        const name = document.createElement('strong');
        name.textContent = user.name;

        const email = document.createElement('span');
        email.className = 'muted';
        email.textContent = user.email;

        // Każde konto jest kontem najemcy; rolę gospodarza dostaje po zatwierdzeniu wniosku.
        const badges = document.createElement('p');
        badges.className = 'user-row__badges';
        badges.append(createBadge('Najemca', 'badge--muted'));

        if (user.role === 'host') {
            badges.append(createBadge('Gospodarz', 'badge--exclusive', 'fa-key'));
        }

        const badge = document.createElement('span');
        badge.dataset.userStatus = '';
        showStatus(badge, user.isBlocked, user.hasPendingApplication);
        badges.append(badge);

        const lastSeen = document.createElement('span');
        lastSeen.className = 'muted';
        lastSeen.textContent = user.lastSeenAt === null
            ? 'Ostatnie logowanie: brak'
            : `Ostatnie logowanie: ${lastSeenFormat.format(new Date(user.lastSeenAt))}`;

        identity.append(name, email, badges, lastSeen);

        const actions = document.createElement('div');
        actions.className = 'user-row__actions actions';

        if (user.role === 'host') {
            actions.append(createRevokeHostForm(user.id));
        }

        const blockLabel = user.isBlocked
            ? 'Odblokuj użytkownika'
            : 'Zablokuj użytkownika';
        const blockIcon = user.isBlocked ? 'fa-lock-open' : 'fa-lock';

        actions.append(
            createActionButton('block', blockLabel, blockIcon),
            createActionButton('delete', 'Usuń użytkownika', 'fa-trash'),
        );

        item.append(identity, actions);
        return item;
    };

    const renderUsers = (users) => {
        list.replaceChildren(...users.map(createUserRow));
        setStatus(
            users.length === 0
                ? 'Brak użytkowników.'
                : `Liczba użytkowników: ${users.length}`,
        );
    };

    const readError = async (response) => {
        try {
            const payload = await response.json();
            return payload.error ?? `Błąd HTTP ${response.status}.`;
        } catch {
            return `Błąd HTTP ${response.status}.`;
        }
    };

    const loadUsers = async () => {
        const request = ++latestRequest;
        const hadFocus = document.activeElement === refreshButton;
        setStatus('Pobieranie użytkowników…');
        refreshButton.disabled = true;

        try {
            const query = new URLSearchParams({ q: searchInput.value, group });
            const response = await fetch(`${endpoint}?${query}`, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error(await readError(response));
            }

            const payload = await response.json();

            if (request === latestRequest) {
                renderUsers(payload.data);
            }
        } catch (error) {
            if (request === latestRequest) {
                setStatus(messageFor(error, 'Nie udało się pobrać danych.'), true);
            }
        } finally {
            refreshButton.disabled = false;
            restoreFocus(refreshButton, hadFocus);
        }
    };

    const deleteUser = async (row, button) => {
        const userId = row.dataset.userId;

        // Usunięcie konta usuwa w bazie (ON DELETE CASCADE) także jego rezerwacje, wnioski i lokale – razem
        // z rezerwacjami innych osób w tych lokalach.
        if (!window.confirm(
            `Czy na pewno usunąć użytkownika ${row.dataset.userName}? Razem z kontem znikną jego rezerwacje, wnioski `
            + 'i lokale (także rezerwacje innych osób w tych lokalach). Tej operacji nie można cofnąć.',
        )) {
            return;
        }

        const hadFocus = document.activeElement === button;
        button.disabled = true;
        setStatus('Usuwanie użytkownika…');

        try {
            const response = await fetch(`${endpoint}/${userId}`, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
            });

            if (!response.ok) {
                throw new Error(await readError(response));
            }

            // W czasie żądania lista została pobrana na nowo, więc tego wiersza nie ma już na stronie – pobieramy ją jeszcze raz.
            if (!row.isConnected) {
                loadUsers();
                return;
            }

            // Fokus przechodzi na kosz sąsiedniego wiersza (albo „Odśwież”), żeby nie zniknął razem z wierszem.
            const neighbour = row.nextElementSibling ?? row.previousElementSibling;
            const nextFocus = neighbour?.querySelector('[data-action="delete"]') ?? refreshButton;

            row.remove();

            if (hadFocus && document.activeElement === document.body) {
                nextFocus.focus();
            }

            const remaining = list.querySelectorAll('[data-user-id]').length;
            setStatus(
                remaining === 0
                    ? 'Brak użytkowników.'
                    : `Użytkownik usunięty. Pozostało: ${remaining}`,
            );
        } catch (error) {
            button.disabled = false;
            restoreFocus(button, hadFocus);
            setStatus(messageFor(error, 'Nie udało się usunąć użytkownika.'), true);
        }
    };

    const toggleBlocked = async (row, button) => {
        const userId = row.dataset.userId;
        const isBlocked = row.dataset.blocked !== 'true';

        const hadFocus = document.activeElement === button;
        button.disabled = true;
        setStatus(isBlocked ? 'Blokowanie użytkownika…' : 'Odblokowywanie…');

        try {
            const response = await fetch(`${endpoint}/${userId}/block`, {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({ isBlocked }),
            });

            if (!response.ok) {
                throw new Error(await readError(response));
            }

            if (!row.isConnected) {
                loadUsers();
                return;
            }

            const payload = await response.json();
            row.dataset.blocked = String(payload.data.isBlocked);
            showStatus(
                row.querySelector('[data-user-status]'),
                payload.data.isBlocked,
                row.dataset.pendingApplication === 'true',
            );

            button.replaceChildren(
                createIcon(payload.data.isBlocked ? 'fa-lock-open' : 'fa-lock'),
            );
            const label = payload.data.isBlocked
                ? 'Odblokuj użytkownika'
                : 'Zablokuj użytkownika';
            button.setAttribute('aria-label', label);
            button.title = label;
            setStatus(payload.data.isBlocked ? 'Użytkownik zablokowany.' : 'Użytkownik odblokowany.');
        } catch (error) {
            setStatus(messageFor(error, 'Nie udało się zmienić blokady.'), true);
        } finally {
            button.disabled = false;
            restoreFocus(button, hadFocus);
        }
    };

    list.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-action]');
        const row = button?.closest('[data-user-id]');

        if (!button || !row) {
            return;
        }

        if (button.dataset.action === 'delete') {
            deleteUser(row, button);
        }

        if (button.dataset.action === 'block') {
            toggleBlocked(row, button);
        }
    });

    // Wyszukiwanie po Enter: formularz nie przeładowuje strony, tylko pobiera listę na nowo.
    searchForm.addEventListener('submit', (event) => {
        event.preventDefault();
        loadUsers();
    });

    // Grupa jest przyciskiem przełącznikiem: aria-pressed mówi czytnikowi ekranu, która jest wybrana.
    groupButtons.forEach((groupButton) => {
        groupButton.addEventListener('click', () => {
            group = groupButton.dataset.usersGroup;
            groupButtons.forEach((other) => {
                other.setAttribute('aria-pressed', String(other === groupButton));
            });
            loadUsers();
        });
    });

    refreshButton.addEventListener('click', loadUsers);
    loadUsers();
})();
