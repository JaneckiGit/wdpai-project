/* Dodaj lokal: dodawanie i usuwanie okien dostępności oraz mapa z pinezką, którą przesuwa przeciągnięcie albo kliknięcie;
   po zmianie adresu mapa pokazuje jego okolicę (licznik znaków: char-count.js). */
const form = document.querySelector('.add-venue__form');
const windows = form.querySelector('.windows');

function windowRows() {
    return windows.querySelectorAll('.window-row:not(.window-row--header)');
}

// Serwer czyta okna jako windows[0], windows[1]…, więc po każdej zmianie numerujemy nazwy pól od nowa.
// Zdarzenie change mówi walidacji (form-validation.js), że lista okien się zmieniła i błędy trzeba przeliczyć.
function renumberWindows() {
    windowRows().forEach((row, index) => {
        row.querySelectorAll('[name]').forEach((field) => {
            field.name = field.name.replace(/windows\[\d+\]/, `windows[${index}]`);
        });
    });

    form.dispatchEvent(new Event('change'));
}

// Nowe okno to kopia pierwszego wiersza z pustymi polami (minimum godzin domyślnie 2).
form.querySelector('.add-venue__add-window').addEventListener('click', () => {
    const row = windowRows()[0].cloneNode(true);

    row.querySelectorAll('input, select').forEach((field) => {
        field.value = field.name.endsWith('[minHours]') ? '2' : '';
        field.removeAttribute('aria-invalid');
    });
    row.querySelectorAll('select').forEach((select) => {
        select.selectedIndex = 0;
    });

    windows.append(row);
    renumberWindows();
});

// Ostatniego okna nie usuwamy – lokal potrzebuje co najmniej jednego.
windows.addEventListener('click', (event) => {
    const button = event.target.closest('.window-row__remove');

    if (button && windowRows().length > 1) {
        button.closest('.window-row').remove();
        renumberWindows();
    }
});

// Pinezkę można przeciągnąć albo przestawić kliknięciem w mapę, a jej współrzędne trafiają do ukrytych pól formularza.
const mapElement = form.querySelector('.location-map');

if (mapElement && window.mapboxgl) {
    const latitude = form.querySelector('[name="latitude"]');
    const longitude = form.querySelector('[name="longitude"]');
    const position = [Number(longitude.value), Number(latitude.value)];
    const pinColor = getComputedStyle(document.documentElement).getPropertyValue('--color-primary').trim();

    mapboxgl.accessToken = mapElement.dataset.token;
    // Kliknięcie stawia pinezkę, więc przybliżanie podwójnym kliknięciem jest wyłączone – zostają przyciski +/− i kółko myszy.
    const map = new mapboxgl.Map({
        container: mapElement,
        style: mapElement.dataset.style,
        center: position,
        zoom: 14,
        doubleClickZoom: false,
    });
    map.addControl(new mapboxgl.NavigationControl({ showCompass: false }));

    const pin = new mapboxgl.Marker({ draggable: true, color: pinColor }).setLngLat(position).addTo(map);
    const savePinPosition = () => {
        const { lng, lat } = pin.getLngLat();
        longitude.value = lng.toFixed(6);
        latitude.value = lat.toFixed(6);
    };

    pin.on('dragend', savePinPosition);
    map.on('click', (event) => {
        pin.setLngLat(event.lngLat);
        savePinPosition();
    });

    showAddressOnMap(map, mapElement.dataset.token);
}

/*
 * Po zmianie adresu fetch() pyta geokodowanie Mapbox (GET z parametrami w URLSearchParams, Laboratorium 11) o jego
 * położenie i przesuwa tam mapę. Pinezki nie przestawia: wynik darmowego geokodowania Mapbox wolno tylko pokazać,
 * nie zapisać, więc współrzędne w formularzu zawsze wskazuje gospodarz – kliknięciem albo przeciągnięciem.
 * Przy otwarciu edycji nic się nie dzieje, żeby mapa została przy zapisanej pinezce.
 */
function showAddressOnMap(map, token) {
    const status = form.querySelector('[data-map-status]');
    const fields = ['street', 'buildingNumber', 'postalCode', 'city'].map((name) => form.querySelector(`[name="${name}"]`));
    // Odpowiedź na starszy adres (np. po szybkiej poprawce miasta) nie może przesunąć mapy po nowszej.
    let latestLookup = 0;

    const setStatus = (message, isError = false) => {
        status.textContent = message;
        status.classList.toggle('is-error', isError);
    };

    const lookUp = async () => {
        const [street, buildingNumber, postalCode, city] = fields.map((field) => field.value.trim());

        if (street === '' || buildingNumber === '' || city === '') {
            return;
        }

        const lookup = ++latestLookup;
        const params = new URLSearchParams({
            q: `${street} ${buildingNumber}, ${postalCode} ${city}`,
            country: 'pl',
            language: 'pl',
            limit: '1',
            access_token: token,
        });

        setStatus('Szukanie adresu na mapie…');

        try {
            const response = await fetch(`https://api.mapbox.com/search/geocode/v6/forward?${params}`);

            if (!response.ok) {
                throw new Error(`Błąd HTTP ${response.status}.`);
            }

            const { features } = await response.json();

            if (lookup !== latestLookup) {
                return;
            }

            if (features.length === 0) {
                setStatus('Nie znaleziono tego adresu – przesuń mapę i ustaw pinezkę ręcznie.');
                return;
            }

            // Dokładny adres – widok na budynek; sama ulica albo miasto – szerszy widok okolicy.
            const isAddress = features[0].properties.feature_type === 'address';
            map.flyTo({ center: features[0].geometry.coordinates, zoom: isAddress ? 17 : 14 });
            setStatus(isAddress
                ? 'Mapa pokazuje adres – kliknij wejście do lokalu, żeby ustawić tam pinezkę.'
                : 'Nie znaleziono dokładnego adresu – mapa pokazuje okolicę, ustaw pinezkę ręcznie.');
        } catch {
            if (lookup === latestLookup) {
                setStatus('Nie udało się wyszukać adresu – ustaw pinezkę ręcznie.', true);
            }
        }
    };

    // change, a nie input: zapytanie idzie po skończeniu wpisywania pola, a nie po każdym znaku.
    fields.forEach((field) => field.addEventListener('change', lookUp));
}
