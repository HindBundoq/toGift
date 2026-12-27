export function initSuggestedPeople() {
    document.querySelectorAll('[data-suggested-people]').forEach(section => {
        const track = section.querySelector('[data-people-track]');
        const controls = section.querySelector('[data-people-arrows]');
        if (!track || !controls) return;
        const prev = controls.querySelector('[data-people-prev]');
        const next = controls.querySelector('[data-people-next]');
        const update = () => {
            const max = Math.max(0, track.scrollWidth - track.clientWidth);
            const offset = Math.abs(track.scrollLeft);
            controls.hidden = max < 2;
            prev.disabled = offset < 2;
            next.disabled = offset >= max - 2;
        };
        const move = direction => {
            const card = track.firstElementChild;
            if (!card) return;
            const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
            const rtl = getComputedStyle(track).direction === 'rtl';
            track.scrollBy({
                left: direction * (rtl ? -1 : 1) * (card.getBoundingClientRect().width + gap),
                behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
            });
        };
        prev.addEventListener('click', () => move(-1));
        next.addEventListener('click', () => move(1));
        track.addEventListener('scroll', update, { passive: true });
        if ('ResizeObserver' in window) new ResizeObserver(update).observe(track);
        else window.addEventListener('resize', update);
        update();
    });

    document.querySelectorAll('[data-suggested-follow]').forEach(form => {
        const button = form.querySelector('button[type="submit"]');
        const icon = button.querySelector('i');
        const label = button.querySelector('span');
        const error = form.querySelector('[data-follow-error]');

        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (button.disabled) return;

            button.disabled = true;
            error.hidden = true;
            let failureMessage = '';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok || data.following !== true) {
                    failureMessage = data.message || '';
                    throw new Error();
                }

                button.classList.replace('btn-outline-primary', 'btn-glass');
                button.setAttribute('aria-pressed', 'true');
                button.title = button.dataset.followingLabel;
                icon.className = 'bi bi-check2';
                label.textContent = button.dataset.followingLabel;
            } catch {
                error.textContent = failureMessage || error.dataset.fallback;
                error.hidden = false;
                button.disabled = false;
            }
        });
    });
}
