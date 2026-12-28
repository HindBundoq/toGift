export function initHomeNews() {
    const root = document.querySelector('[data-personal-news]');
    if (!root) return;
    const slides = [...root.querySelectorAll('[data-news-slide]')];
    const controls = root.querySelector('[data-news-controls]');
    if (slides.length < 2 || !controls) return;
    const dots = [...controls.querySelectorAll('[data-news-dot]')];
    const pause = controls.querySelector('[data-news-pause]');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let index = 0;
    let playing = !motion.matches;
    let hovered = false;
    let timer;
    function go(next) {
        index = (next + slides.length) % slides.length;
        slides.forEach((slide, i) => { slide.hidden = i !== index; });
        dots.forEach((dot, i) => {
            if (i === index) dot.setAttribute('aria-current', 'true');
            else dot.removeAttribute('aria-current');
        });
    }
    function schedule() {
        clearTimeout(timer);
        if (playing && !hovered && !root.contains(document.activeElement) && !document.hidden) {
            timer = setTimeout(() => { go(index + 1); schedule(); }, 7000);
        }
    }
    function syncPause() {
        pause.querySelector('i').className = playing ? 'bi bi-pause-fill' : 'bi bi-play-fill';
        pause.setAttribute('aria-label', playing ? pause.dataset.pauseLabel : pause.dataset.playLabel);
    }
    controls.querySelector('[data-news-prev]').addEventListener('click', () => { go(index - 1); schedule(); });
    controls.querySelector('[data-news-next]').addEventListener('click', () => { go(index + 1); schedule(); });
    dots.forEach((dot, i) => dot.addEventListener('click', () => { go(i); schedule(); }));
    pause.addEventListener('click', () => { playing = !playing; syncPause(); schedule(); });
    root.addEventListener('mouseenter', () => { hovered = true; schedule(); });
    root.addEventListener('mouseleave', () => { hovered = false; schedule(); });
    root.addEventListener('focusin', schedule);
    root.addEventListener('focusout', () => setTimeout(schedule, 0));
    document.addEventListener('visibilitychange', schedule);
    motion.addEventListener('change', e => { if (e.matches) playing = false; syncPause(); schedule(); });
    if (document.documentElement.dir === 'rtl') {
        controls.querySelector('[data-news-prev] i').className = 'bi bi-chevron-right';
        controls.querySelector('[data-news-next] i').className = 'bi bi-chevron-left';
    }
    root.classList.add('is-ready');
    go(0);
    controls.hidden = false;
    syncPause();
    schedule();
}
