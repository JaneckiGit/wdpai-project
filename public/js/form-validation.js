/*
 * Walidacja formularzy w przeglądarce (Laboratorium 10) dla formularzy z atrybutem data-validate.
 * Reguły pochodzą z atrybutów pól (required, minlength, maxlength, type="email", pattern, min, max, step) i atrybutów
 * własnych: data-match (pole musi być takie samo jak pole o tym id), data-differs (musi być inne), data-max-bytes
 * (najwyżej tyle bajtów UTF-8, jak strlen() na serwerze – nowe hasło, Laboratorium 12) oraz
 * data-required-group (z pól wyboru o tej samej nazwie trzeba zaznaczyć co najmniej data-min-checked, domyślnie jedno),
 * a dla pól plików data-max-files (najwyżej tyle plików) i data-max-file-bytes (każdy plik najwyżej tyle bajtów,
 * Laboratorium 13) – dzięki temu za duże zdjęcie nie jest wysyłane na serwer.
 * Wiersz z atrybutem data-item-label (np. okno dostępności) dodaje do komunikatu numer wiersza, np. „Okno 2: …”,
 * a data-field-label zastępuje etykietę pola, gdy ta zawiera coś więcej niż nazwę (np. licznik miejsc).
 * Błędy trafiają do tej samej listy .form-errors, którą pokazuje serwer, a pola dostają aria-invalid.
 * Serwer nadal sprawdza wszystko sam – walidację w przeglądarce można ominąć.
 */

const MESSAGES = {
    required: (label) => `Uzupełnij pole „${label}”.`,
    checkbox: (label) => `Zaznacz pole „${label}”.`,
    select: (label) => `Wybierz opcję w polu „${label}”.`,
    group: (group, count) => (count === 1
        ? `Zaznacz co najmniej jedną opcję w sekcji „${group}”.`
        : `Zaznacz co najmniej ${count} ${optionsWord(count)} w sekcji „${group}”.`),
    radio: (group) => `Wybierz opcję w sekcji „${group}”.`,
    email: () => 'Podaj poprawny adres e-mail.',
    minLength: (label, field) => `Pole „${label}” musi mieć co najmniej ${field.minLength} znaków.`,
    maxLength: (label, field) => `Pole „${label}” może mieć najwyżej ${field.maxLength} znaków.`,
    maxBytes: (label, field) => `Pole „${label}” może mieć najwyżej ${field.dataset.maxBytes} bajty (polska litera zajmuje 2).`,
    pattern: (label, field) => field.title || `Pole „${label}” ma niepoprawny format.`,
    number: (label) => `Pole „${label}” musi być liczbą.`,
    min: (label, field) => `Pole „${label}” musi mieć wartość co najmniej ${field.min}.`,
    max: (label, field) => `Pole „${label}” może mieć wartość najwyżej ${field.max}.`,
    step: (label, field) => field.title || `Pole „${label}” ma niepoprawną wartość.`,
    match: () => 'Hasła nie są takie same.',
    differs: () => 'Nowe hasło musi być inne niż aktualne.',
    maxFiles: (label, field) => `W polu „${label}” wybierz najwyżej ${field.dataset.maxFiles} plików.`,
    maxFileBytes: (label, file, field) => `Plik „${file.name}” w polu „${label}” jest większy niż ${Math.round(field.dataset.maxFileBytes / 1048576)} MB.`,
};

/* Odmiana słowa „opcja” po liczebniku: 2 opcje, 5 opcji, 22 opcje, 12 opcji. */
function optionsWord(count) {
    const lastDigit = count % 10;
    const lastTwoDigits = count % 100;

    return lastDigit >= 2 && lastDigit <= 4 && (lastTwoDigits < 12 || lastTwoDigits > 14) ? 'opcje' : 'opcji';
}

/* Nazwa pola z jego etykiety (białe znaki z kodu HTML zamienione na jedną spację); pole bez etykiety opisuje
   atrybut aria-label albo name. */
function fieldLabel(field) {
    if (field.dataset.fieldLabel) {
        return field.dataset.fieldLabel;
    }

    const label = field.labels && field.labels[0];
    const text = label ? label.textContent : field.getAttribute('aria-label') || field.name;

    return text.replace(/\s+/g, ' ').trim();
}

/* Komunikat dla jednego pola albo null, gdy pole jest poprawne. Długość sprawdzamy sami, bo przeglądarka zgłasza
   tooShort i tooLong tylko po wpisaniu tekstu z klawiatury, a nie dla wartości wstawionej przez serwer. */
function messageFor(field) {
    const label = fieldLabel(field);
    const value = field.value;
    const validity = field.validity;

    if (validity.valueMissing) {
        if (field.type === 'checkbox') {
            return MESSAGES.checkbox(label);
        }

        return field.tagName === 'SELECT' ? MESSAGES.select(label) : MESSAGES.required(label);
    }

    // Liczą się tylko zaznaczone pola, które formularz wyśle – wyłączone (np. w ukrytym trybie rezerwacji) pomijamy.
    const group = field.dataset.requiredGroup;

    if (group) {
        const required = Number(field.dataset.minChecked || 1);
        const checked = field.form.querySelectorAll(`input[name="${CSS.escape(field.name)}"]:checked:not(:disabled)`).length;

        if (checked < required) {
            return field.type === 'radio' ? MESSAGES.radio(group) : MESSAGES.group(group, required);
        }
    }

    if (field.type === 'checkbox' || field.type === 'radio') {
        return null;
    }

    if (value === '') {
        return null;
    }

    if (field.type === 'file') {
        return fileMessage(field, label);
    }

    if (validity.typeMismatch && field.type === 'email') {
        return MESSAGES.email();
    }

    if (field.minLength > 0 && value.length < field.minLength) {
        return MESSAGES.minLength(label, field);
    }

    if (field.maxLength > 0 && value.length > field.maxLength) {
        return MESSAGES.maxLength(label, field);
    }

    if (field.dataset.maxBytes && new TextEncoder().encode(value).length > Number(field.dataset.maxBytes)) {
        return MESSAGES.maxBytes(label, field);
    }

    if (validity.patternMismatch) {
        return MESSAGES.pattern(label, field);
    }

    if (validity.badInput) {
        return MESSAGES.number(label);
    }

    if (validity.rangeUnderflow) {
        return MESSAGES.min(label, field);
    }

    if (validity.rangeOverflow) {
        return MESSAGES.max(label, field);
    }

    if (validity.stepMismatch) {
        return MESSAGES.step(label, field);
    }

    const matched = field.dataset.match && document.getElementById(field.dataset.match);

    if (matched && value !== matched.value) {
        return MESSAGES.match();
    }

    const differed = field.dataset.differs && document.getElementById(field.dataset.differs);

    if (differed && value === differed.value) {
        return MESSAGES.differs();
    }

    return null;
}

/* Liczba i rozmiar wybranych plików; typ pliku sprawdza dopiero serwer z jego zawartości. */
function fileMessage(field, label) {
    if (field.dataset.maxFiles && field.files.length > Number(field.dataset.maxFiles)) {
        return MESSAGES.maxFiles(label, field);
    }

    const tooBig = field.dataset.maxFileBytes
        && [...field.files].find((file) => file.size > Number(field.dataset.maxFileBytes));

    return tooBig ? MESSAGES.maxFileBytes(label, tooBig, field) : null;
}

/* „Okno 2: ” dla pola w drugim wierszu z data-item-label="Okno"; numer liczymy przy każdym sprawdzeniu,
   bo wiersze można dodawać i usuwać. */
function itemPrefix(field) {
    const item = field.closest('[data-item-label]');

    if (!item) {
        return '';
    }

    const items = [...item.parentElement.children].filter((element) => element.dataset.itemLabel === item.dataset.itemLabel);

    return `${item.dataset.itemLabel} ${items.indexOf(item) + 1}: `;
}

/* Błędy całego formularza w kolejności pól. Pomijamy pola, których przeglądarka nie sprawdza (ukryte, wyłączone,
   tylko do odczytu), a błąd grupy pól wyboru pokazujemy raz – przy jej pierwszym polu. */
function formErrors(form) {
    const errors = [];
    const reportedGroups = new Set();

    form.querySelectorAll('input, select, textarea').forEach((field) => {
        if (!field.willValidate || reportedGroups.has(field.name)) {
            return;
        }

        const message = messageFor(field);

        if (message !== null) {
            errors.push({ field, message: itemPrefix(field) + message });

            if (field.dataset.requiredGroup) {
                reportedGroups.add(field.name);
            }
        }
    });

    return errors;
}

/* Czerwona ramka (aria-invalid) i powiązanie pola z listą błędów dla czytników ekranu. */
function markFields(form, errors) {
    const invalid = new Set(errors.map((error) => error.field));

    form.querySelectorAll('input, select, textarea').forEach((field) => {
        const describedBy = (field.getAttribute('aria-describedby') || '').split(' ').filter((id) => id !== '' && id !== 'form-errors');

        if (invalid.has(field)) {
            field.setAttribute('aria-invalid', 'true');
            describedBy.push('form-errors');
        } else {
            field.removeAttribute('aria-invalid');
        }

        if (describedBy.length > 0) {
            field.setAttribute('aria-describedby', describedBy.join(' '));
        } else {
            field.removeAttribute('aria-describedby');
        }
    });
}

/* Lista błędów w miejscu listy z serwera (pod komunikatem statusu albo na początku formularza). Tekst wstawiamy
   przez textContent, więc nawet treść z pól nie stanie się kodem HTML. */
function renderErrors(form, errors) {
    let box = form.querySelector('.form-errors');
    const text = errors.map((error) => error.message).join('\n');

    if (errors.length === 0) {
        if (box) {
            box.remove();
        }
        return;
    }

    // Ta sama lista nie jest rysowana ponownie, żeby czytnik ekranu nie czytał jej po każdym znaku.
    if (box && box.dataset.text === text) {
        return;
    }

    if (!box) {
        box = document.createElement('div');
        box.className = 'form-errors';
        box.id = 'form-errors';
        box.setAttribute('role', 'alert');

        const status = form.querySelector('.status-message');
        if (status) {
            status.after(box);
        } else {
            form.prepend(box);
        }
    }

    const list = document.createElement('ul');
    errors.forEach((error) => {
        const item = document.createElement('li');
        item.textContent = error.message;
        list.append(item);
    });

    box.replaceChildren(list);
    box.dataset.text = text;
}

function validate(form) {
    const errors = formErrors(form);

    markFields(form, errors);
    renderErrors(form, errors);

    return errors;
}

function enableValidation(form) {
    // Własne komunikaty zamiast dymków przeglądarki; bez JavaScriptu formularz nadal ma walidację HTML.
    form.noValidate = true;

    form.addEventListener('submit', (event) => {
        // „Zapisz szkic” (formnovalidate) wysyła formularz bez sprawdzania – tak jak bez JavaScriptu.
        if (event.submitter && event.submitter.formNoValidate) {
            return;
        }

        form.dataset.submitted = 'true';
        const errors = validate(form);

        if (errors.length > 0) {
            event.preventDefault();
            errors[0].field.focus();
        }
    });

    // Po pierwszej próbie wysłania lista błędów zmienia się razem z wpisywanym tekstem i zaznaczeniami. setTimeout
    // odkłada sprawdzenie, aż swoje zrobią inne skrypty strony (np. reservation.js zaznacza cały zakres godzin).
    ['input', 'change'].forEach((type) => {
        form.addEventListener(type, () => {
            if (form.dataset.submitted === 'true') {
                setTimeout(() => validate(form));
            }
        });
    });
}

document.querySelectorAll('form[data-validate]').forEach(enableValidation);
