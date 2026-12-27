// Plays an occasion card's loop while it is hovered or keyboard-focused. The card image is the poster.
export function initOccasionMedia() {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    document.querySelectorAll('[data-occasion-video]').forEach(video => {
        const card = video.closest('a');

        function play() {
            if (!reducedMotion.matches) video.play().catch(() => {});
        }

        function stop() {
            if (card.matches(':hover') || card.matches(':focus-visible')) return;
            video.pause();
            video.currentTime = 0;
            video.classList.remove('is-playing');
        }

        video.addEventListener('playing', () => video.classList.add('is-playing'));
        ['pointerenter', 'focus'].forEach(event => card.addEventListener(event, play));
        ['pointerleave', 'blur'].forEach(event => card.addEventListener(event, stop));
        reducedMotion.addEventListener('change', stop);
    });
}
