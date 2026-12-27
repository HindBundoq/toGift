export function initSuggestedPeople() {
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

                button.classList.replace('btn-primary', 'btn-glass');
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

    document.querySelectorAll('[data-open-people-search]').forEach(button => {
        button.addEventListener('click', () => {
            document.dispatchEvent(new CustomEvent('wishly:search-people'));
        });
    });
}
