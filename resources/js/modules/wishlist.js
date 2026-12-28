import { burst } from './celebrate';

export function initWishlist() {
    const button = document.querySelector('[data-wishlist-copy]');
    const input = document.getElementById('wishlist-share-url');
    const status = document.querySelector('[data-wishlist-copy-status]');
    if (button && input && status) {
        const icon = button.querySelector('i');
        const label = button.querySelector('[data-copy-label]');
        const originalLabel = label.textContent;
        let resetTimer;
        button.addEventListener('click', async () => {
            let copied = false;
            try { await navigator.clipboard.writeText(input.value); copied = true; }
            catch {
                input.focus();
                input.select();
                input.setSelectionRange(0, input.value.length);
                try { copied = document.execCommand('copy'); } catch { /* manual copy */ }
            }
            clearTimeout(resetTimer);
            status.textContent = copied ? button.dataset.copied : button.dataset.failed;
            status.classList.toggle('visually-hidden', copied);
            status.classList.toggle('wishlist-link__feedback', !copied);
            button.classList.toggle('is-copied', copied);
            icon.className = copied ? 'bi bi-check-lg' : 'bi bi-copy';
            label.textContent = copied ? button.dataset.copied : originalLabel;
            if (copied) button.focus();
            resetTimer = setTimeout(() => {
                button.classList.remove('is-copied');
                icon.className = 'bi bi-copy';
                label.textContent = originalLabel;
                status.textContent = '';
                status.classList.add('visually-hidden');
                status.classList.remove('wishlist-link__feedback');
            }, copied ? 2500 : 8000);
        });
    }

    const studio = document.querySelector('[data-wishlist-studio]');
    if (!studio) return;
    const ids = studio.dataset.grantedIds.split(',').filter(Boolean);
    const key = 'togift.wishlist.granted.' + studio.dataset.wishlistOwner;
    // Existing gifts establish the baseline; only newly granted wishes celebrate.
    try {
        const stored = localStorage.getItem(key);
        if (stored === null) { localStorage.setItem(key, JSON.stringify(ids)); return; }
        const previous = JSON.parse(stored);
        if (!Array.isArray(previous)) return;
        const newIds = ids.filter(id => !previous.includes(id));
        if (studio.dataset.wishlistTab === 'granted') {
            localStorage.setItem(key, JSON.stringify(ids));
            if (newIds.length && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                studio.querySelectorAll('[data-granted-id]').forEach(card => {
                    if (newIds.includes(card.dataset.grantedId)) card.classList.add('just-granted');
                });
                burst();
            }
        } else if (newIds.length) studio.querySelector('[data-granted-tab]')?.classList.add('has-new');
    } catch { /* Optional local celebration storage. */ }
}
