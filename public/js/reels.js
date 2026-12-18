/*
 * Rolki w Odkrywaj (Laboratorium 13): film w karcie lokalu gra bez dźwięku tylko wtedy, gdy co najmniej połowa karty
 * jest na ekranie, i zatrzymuje się po przewinięciu dalej. IntersectionObserver zgłasza zmianę widoczności, więc skrypt
 * nie liczy pozycji przy każdym przewinięciu. preload="none" w widoku sprawia, że przeglądarka pobiera film (kawałkami,
 * przez nagłówek Range) dopiero przy pierwszym odtworzeniu. Przy ustawieniu „ogranicz ruch” filmy stoją, a karta
 * pokazuje okładkę.
 *
 * WCAG 2.2.2 (Laboratorium 14): ruch, który startuje sam i trwa dłużej niż 5 s, użytkownik musi móc zatrzymać. Skrypt
 * dodaje więc do karty z rolką przycisk „Zatrzymaj rolkę” / „Odtwórz rolkę”. Tworzy go dopiero tutaj, bo bez skryptu
 * rolka w ogóle nie rusza. Zatrzymana rolka nie wznawia się po przewinięciu, dopóki użytkownik jej nie odtworzy.
 */
(() => {
    const videos = document.querySelectorAll('video[data-reel]');

    if (videos.length === 0 || !('IntersectionObserver' in window)
        || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(({ target, isIntersecting }) => {
            if (isIntersecting && target.dataset.paused !== 'true') {
                // play() zwraca obietnicę odrzucaną np. przy blokadzie autoodtwarzania – karta zostaje wtedy z okładką.
                target.play().catch(() => {});
            } else {
                target.pause();
            }
        });
    }, { threshold: 0.5 });

    const setPaused = (video, button, paused) => {
        video.dataset.paused = String(paused);
        button.setAttribute('aria-pressed', String(paused));
        button.setAttribute('aria-label', paused ? t('js.reel_play') : t('js.reel_pause'));
        button.querySelector('i').className = paused ? 'fa-solid fa-play' : 'fa-solid fa-pause';
    };

    videos.forEach((video) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'venue-card__reel-toggle';
        button.innerHTML = '<i aria-hidden="true"></i>';
        setPaused(video, button, false);

        button.addEventListener('click', () => {
            const paused = video.dataset.paused !== 'true';
            setPaused(video, button, paused);

            if (paused) {
                video.pause();
            } else {
                video.play().catch(() => {});
            }
        });

        video.after(button);
        observer.observe(video);
    });
})();
