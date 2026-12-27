export function initOccasionCarousel() {
    document.querySelectorAll('[data-occasion-carousel]').forEach(root => {
        const track = root.querySelector('[data-occasion-track]');
        const controls = root.querySelector('[data-occasion-controls]');
        const previous = root.querySelector('[data-occasion-prev]');
        const next = root.querySelector('[data-occasion-next]');
        if (!track || !controls || !previous || !next) return;
        const cards = [...track.querySelectorAll('.occasion-grid-card')];
        if (cards.length < 2) return;

        const rtl = () => getComputedStyle(track).direction === 'rtl';
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const bounds = () => track.getBoundingClientRect();
        const update = () => {
            const frame = bounds();
            const first = cards[0].getBoundingClientRect();
            const last = cards[cards.length - 1].getBoundingClientRect();
            const tolerance = 3;
            previous.disabled = rtl() ? first.right <= frame.right + tolerance : first.left >= frame.left - tolerance;
            next.disabled = rtl() ? last.left >= frame.left - tolerance : last.right <= frame.right + tolerance;
            controls.hidden = track.scrollWidth <= track.clientWidth + tolerance;
        };
        const move = direction => {
            const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
            const step = cards[0].getBoundingClientRect().width + gap;
            track.scrollBy({
                left: (rtl() ? -1 : 1) * direction * step,
                behavior: reduceMotion.matches ? 'auto' : 'smooth',
            });
        };

        previous.addEventListener('click', () => move(-1));
        next.addEventListener('click', () => move(1));
        track.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        if (typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(update).observe(track);
        }

        // When arriving from an explicit card choice, keep the selected card visible.
        const selected = track.querySelector('[aria-current="true"]');
        if (selected && new URLSearchParams(window.location.search).has('season')) {
            const frame = bounds();
            const card = selected.getBoundingClientRect();
            if (card.left < frame.left - 3 || card.right > frame.right + 3) {
                track.scrollBy({ left: rtl() ? card.right - frame.right : card.left - frame.left, behavior: 'auto' });
            }
        }
        update();
    });
}
