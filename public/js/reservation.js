/* Panel rezerwacji: pokazuje dni i godziny wybranego trybu, wolne miejsca w godzinach wybranego dnia,
   zaznacza ciągły zakres godzin, obsługuje −/+ i liczy kwotę. */
const panel = document.querySelector('.reservation-panel');
const form = panel.querySelector('form');
const money = new Intl.NumberFormat('pl-PL', { style: 'currency', currency: 'PLN' });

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
    panel.querySelector('[data-price]').textContent = `${selectedMode().dataset.price} zł/h`;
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
        return 'zajęte';
    }

    return mode === 'seats' ? `${seats} z ${capacity} wolnych` : 'wolne';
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

        return { seats, label: hasStarted ? 'minęła' : freeLabel(slots.dataset.mode, seats, capacity) };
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
    summary.querySelector('[data-calc]').textContent = `${seats ? `${count} × ` : ''}${hours.length} h × ${price} zł`;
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

// stepUp/stepDown pilnują atrybutów min i max pola liczby miejsc.
form.querySelectorAll('[data-step]').forEach((button) => {
    button.addEventListener('click', () => {
        activeSlots().querySelector('[name="seats"]').stepUp(Number(button.dataset.step));
        updateSummary();
    });
});

showFreeSeats();
limitSeats();
updateSummary();
