/*
 * Rolki w Odkrywaj (Laboratorium 13): film w karcie lokalu gra bez dźwięku tylko wtedy, gdy co najmniej połowa karty
 * jest na ekranie, i zatrzymuje się po przewinięciu dalej. IntersectionObserver zgłasza zmianę widoczności, więc skrypt
 * nie liczy pozycji przy każdym przewinięciu. preload="none" w widoku sprawia, że przeglądarka pobiera film (kawałkami,
 * przez nagłówek Range) dopiero przy pierwszym odtworzeniu. Przy ustawieniu „ogranicz ruch” filmy stoją, a karta
 * pokazuje okładkę.
 */
(() => {
    const videos = document.querySelectorAll('video[data-reel]');

    if (videos.length === 0 || !('IntersectionObserver' in window)
        || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(({ target, isIntersecting }) => {
            if (isIntersecting) {
                // play() zwraca obietnicę odrzucaną np. przy blokadzie autoodtwarzania – karta zostaje wtedy z okładką.
                target.play().catch(() => {});
            } else {
                target.pause();
            }
        });
    }, { threshold: 0.5 });

    videos.forEach((video) => observer.observe(video));
})();
