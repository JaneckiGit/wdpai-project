/* Panel rezerwacji: pokazuje dni i godziny wybranego trybu, wolne miejsca w godzinach wybranego dnia,
   zaznacza ciągły zakres godzin, obsługuje −/+, liczy kwotę i wysyła prośbę przez fetch() (Laboratorium 11). */
const panel = document.querySelector('.reservation-panel');
const form = panel.querySelector('form');
const money = new Intl.NumberFormat(I18N_LOCALE, { style: 'currency', currency: 'PLN' });

function selectedMode() {
    return form.querySelector('[name="mode"]:checked');
}

function activeSlots() {
    return form.querySelector(`.slots[data-mode="${selectedMode().value}"]`);
}

function hourBoxes(slots) {
    return [...slots.querySelectorAll('[name="hours[]"]')];
}

// Pola niewybranego trybu są wyłączone (disabled), więc formularz wyśle tylko dzień i godziny wybranego trybu.
function showMode() {
    form.querySelectorAll('.slots').forEach((slots) => {
        slots.disabled = slots !== activeSlots();
        slots.hidden = slots.disabled;
    });
    panel.querySelector('[data-price]').textContent = t('js.price_per_hour', { price: selectedMode().dataset.price });
    panel.querySelector('[data-unit]').textContent = selectedMode().dataset.unit;
}

// Wolne miejsca w kolejnych godzinach zaznaczonego dnia (atrybut data-free z serwera); null, gdy dnia nie wybrano.
function freeSeats(slots) {
    const day = slots.querySelector('[name="date"]:checked');

    return day ? day.dataset.free.split(',').map(Number) : null;
}

// Te same teksty, które serwer wypisuje przy godzinach w venue.html.php.
function freeLabel(mode, seats, capacity) {
    if (seats === 0) {
        return t('js.taken');
    }

    return mode === 'seats' ? t('js.free_of', { free: seats, capacity }) : t('js.free');
}

// Po wyborze dnia przy każdej godzinie widać jej wolne miejsca; godziny zajęte i dziś te, które już się zaczęły
// (przed data-first-hour dnia), są wyłączone.
function showFreeSeats() {
    const slots = activeSlots();
    const capacity = Number(slots.dataset.capacity);
    const day = slots.querySelector('[name="date"]:checked');
    const firstHour = day ? Number(day.dataset.firstHour) : 0;
    const free = freeSeats(slots);
    const boxes = hourBoxes(slots);
    const hours = boxes.map((box, index) => {
        const hasStarted = Number(box.value) < firstHour;
        const seats = hasStarted ? 0 : (free ? free[index] : capacity);

        return { seats, label: hasStarted ? t('js.hour_past') : freeLabel(slots.dataset.mode, seats, capacity) };
    });

    // Gdy w nowym dniu któraś z zaznaczonych godzin jest niedostępna, zaznaczanie zaczyna się od nowa.
    if (boxes.some((box, index) => box.checked && hours[index].seats === 0)) {
        boxes.forEach((box) => {
            box.checked = false;
        });
    }

    boxes.forEach((box, index) => {
        box.disabled = hours[index].seats === 0;
        box.closest('.hour-row').querySelector('[data-free-label]').textContent = `· ${hours[index].label}`;
    });
}

// Zaznacza wszystkie godziny między najwcześniejszą a najpóźniejszą zaznaczoną, np. 18 i 21 → 18, 19, 20, 21.
// Zakres nie może przejść przez zajętą godzinę – wtedy zostaje zaznaczona tylko kliknięta.
function fillHours(clicked) {
    const boxes = hourBoxes(activeSlots());
    const checked = boxes.flatMap((box, index) => (box.checked ? [index] : []));
    const from = Math.min(...checked);
    const to = Math.max(...checked);
    const crossesTaken = boxes.slice(from, to + 1).some((box) => box.disabled);

    boxes.forEach((box, index) => {
        box.checked = crossesTaken ? box === clicked && clicked.checked : index >= from && index <= to;
    });
}

// Najwięcej miejsc można wybrać tyle, ile jest wolnych w każdej zaznaczonej godzinie (bez godzin – pojemność okna).
function limitSeats() {
    const slots = activeSlots();
    const seats = slots.querySelector('[name="seats"]');

    if (!seats) {
        return;
    }

    const free = freeSeats(slots);
    const checkedFree = free ? hourBoxes(slots).flatMap((box, index) => (box.checked ? [free[index]] : [])) : [];
    const max = checkedFree.length > 0 ? Math.min(...checkedFree) : Number(slots.dataset.capacity);

    seats.max = max;
    if (Number(seats.value) > max) {
        seats.value = max;
    }
    slots.querySelector('#seats-hint').textContent = `maks. ${max} ${checkedFree.length > 0 ? 'w wybranych godzinach' : 'w tym oknie'}`;
}

function updateSummary() {
    const slots = activeSlots();
    const day = slots.querySelector('[name="date"]:checked');
    const hours = [...slots.querySelectorAll('[name="hours[]"]:checked')].map((box) => Number(box.value));
    const seats = slots.querySelector('[name="seats"]');
    const count = seats ? Number(seats.value) : 1;
    const price = Number(selectedMode().dataset.price);
    const range = hours.length > 0 ? `${hours[0]}:00–${hours[hours.length - 1] + 1}:00` : '';
    const summary = form.querySelector('.summary');

    slots.querySelector('[data-selected]').textContent = range === '' ? '' : `zaznaczono ${range}`;

    if (seats) {
        slots.querySelector('[data-seats-label]').textContent = count;
        slots.querySelector('[data-step="-1"]').disabled = count <= Number(seats.min);
        slots.querySelector('[data-step="1"]').disabled = count >= Number(seats.max);
    }

    summary.hidden = !day || hours.length === 0;
    if (summary.hidden) {
        return;
    }

    summary.querySelector('[data-term]').textContent = `${day.dataset.label}, ${range} (${hours.length} h)`;
    summary.querySelector('[data-calc]').textContent = `${seats ? `${count} × ` : ''}${t('js.hours_price', { hours: hours.length, price })}`;
    summary.querySelectorAll('[data-total]').forEach((total) => {
        total.textContent = money.format(count * hours.length * price);
    });
}

form.addEventListener('change', (event) => {
    if (event.target.name === 'mode') {
        showMode();
        showFreeSeats();
    } else if (event.target.name === 'date') {
        showFreeSeats();
    } else if (event.target.name === 'hours[]') {
        fillHours(event.target);
    } else if (event.target.name === 'purpose') {
        form.querySelector('[data-purpose-icon]').className = `fa-solid ${event.target.selectedOptions[0].dataset.icon}`;
    }

    limitSeats();
    updateSummary();
});

// stepUp/stepDown pilnują atrybutów min i max pola liczby miejsc. Same nie wysyłają zdarzenia, więc wysyłamy change:
// przelicza podsumowanie (nasłuch wyżej), a po pierwszej próbie wysłania – także błędy z form-validation.js.
form.querySelectorAll('[data-step]').forEach((button) => {
    button.addEventListener('click', () => {
        const seats = activeSlots().querySelector('[name="seats"]');

        seats.stepUp(Number(button.dataset.step));
        seats.dispatchEvent(new Event('change', { bubbles: true }));
    });
});

// Wysłanie prośby przez fetch() do POST /api/venues/{id}/reservations: pola formularza jako JSON, token CSRF
// w nagłówku. Budowa jak decide() w decisions.js: przycisk wyłączony na czas żądania, komunikat nad przyciskiem.
// aria-busy dostaje sam przycisk, a nie formularz – komunikat w formularzu jest regionem role="status", a czytnik
// ekranu może wstrzymać ogłaszanie zmian wewnątrz elementu oznaczonego jako zajęty.
const requestStatus = form.querySelector('[data-request-status]');
const submitButton = form.querySelector('[type="submit"]');
const sentBox = panel.querySelector('[data-request-sent]');

function setRequestStatus(message, isError = false) {
    requestStatus.textContent = message;
    requestStatus.classList.toggle('is-error', isError);
}

// Te same pola, które wysłałby formularz: FormData pomija pola wyłączone, więc bierze tylko dzień, godziny
// i liczbę miejsc wybranego trybu (w trybie na wyłączność seats ma wartość null i serwer jej nie czyta).
function reservationRequestBody() {
    const data = new FormData(form);

    return {
        mode: data.get('mode'),
        purpose: data.get('purpose'),
        date: data.get('date'),
        hours: data.getAll('hours[]'),
        seats: data.get('seats'),
    };
}

// Błędy z API pod nazwami pól, np. {"hours": "…"}, w kształcie błędów z form-validation.js: pole do oznaczenia
// czerwoną ramką (zaznaczone, a gdy nic nie zaznaczono – pierwsze dostępne pole tej nazwy) i komunikat.
function serverFieldErrors(errors) {
    const slots = activeSlots();

    return Object.entries(errors).map(([name, message]) => {
        const fieldName = name === 'hours' ? 'hours[]' : name;
        const field = slots.querySelector(`[name="${fieldName}"]:checked`)
            || slots.querySelector(`[name="${fieldName}"]:not(:disabled)`)
            || form.querySelector(`[name="${fieldName}"]`);

        return { field, message };
    });
}

async function sendReservationRequest() {
    const hadFocus = document.activeElement === submitButton;

    submitButton.setAttribute('aria-busy', 'true');
    submitButton.disabled = true;
    setRequestStatus(t('js.sending_request'));

    try {
        const response = await fetch(form.dataset.endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-Token': form.dataset.csrfToken,
            },
            body: JSON.stringify(reservationRequestBody()),
        });
        // Błąd PHP w /api/ to też JSON (public/index.php); catch() zostaje na odpowiedź bez JSON-a, np. 502 z nginx –
        // wtedy komunikat z kodem odpowiedzi.
        const payload = await response.json().catch(() => null);

        if (response.ok) {
            // Formularz znika z wolnymi miejscami sprzed wysłania; fokus przechodzi na komunikat, żeby czytnik go odczytał.
            form.hidden = true;
            sentBox.hidden = false;
            sentBox.focus();
            return;
        }

        if (response.status === 422 && payload?.errors) {
            // Lista błędów i czerwone ramki jak przy walidacji w przeglądarce (renderErrors i markFields
            // z form-validation.js), a fokus na pierwszym błędnym polu.
            const errors = serverFieldErrors(payload.errors);

            setRequestStatus('');
            markFields(form, errors);
            renderErrors(form, errors);
            errors.find((error) => error.field)?.field.focus();
            return;
        }

        setRequestStatus(payload?.error ?? t('js.http_error', { status: response.status }), true);
    } catch {
        setRequestStatus(t('js.request_failed'), true);
    } finally {
        submitButton.removeAttribute('aria-busy');
        submitButton.disabled = false;
    }

    // Wyłączony przycisk traci fokus – wraca na niego, jeśli w czasie żądania użytkownik nie przeszedł gdzie indziej.
    if (hadFocus && document.activeElement === document.body) {
        submitButton.focus();
    }
}

// Nasłuch walidacji z form-validation.js jest dodany wcześniej: przy błędach w polach zatrzymał już wysłanie.
form.addEventListener('submit', (event) => {
    if (event.defaultPrevented) {
        return;
    }

    event.preventDefault();

    // Kolejne wysłanie w trakcie żądania (np. powtórzony Enter) pomijamy.
    if (submitButton.getAttribute('aria-busy') !== 'true') {
        sendReservationRequest();
    }
});

// Nowa prośba to nowa strona: przeładowanie pokazuje wolne miejsca już po właśnie wysłanej prośbie.
panel.querySelector('[data-new-request]').addEventListener('click', () => {
    window.location.reload();
});

showFreeSeats();
limitSeats();
updateSummary();
