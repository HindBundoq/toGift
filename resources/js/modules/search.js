// Debounced search with cancellation so older requests never overwrite new results.
export function initGlobalSearch() {
    const modal = document.getElementById('wishlySearch');
    if (!modal) return;

    const input = modal.querySelector('[data-search-input]');
    const status = modal.querySelector('[data-search-status]');
    const results = modal.querySelector('[data-search-results]');
    const filters = modal.querySelectorAll('[data-search-type]');
    const camera = modal.querySelector('[data-search-camera]');
    const icons = { products: 'gift', stores: 'shop', people: 'person', occasions: 'calendar-heart' };
    const placeholders = {
        all: modal.dataset.searchPlaceholderAll,
        products: modal.dataset.searchPlaceholderProducts,
        stores: modal.dataset.searchPlaceholderStores,
        people: modal.dataset.searchPlaceholderPeople,
        occasions: modal.dataset.searchPlaceholderOccasions,
    };

    let type = 'all';
    let timer;
    let request;

    function setStatus(message = '') {
        status.textContent = message;
        status.hidden = !message;
    }

    function updateMode() {
        input.placeholder = placeholders[type];
        input.setAttribute('aria-label', placeholders[type]);
        if (camera) camera.hidden = type !== 'all' && type !== 'products';
    }

    function render(items) {
        results.replaceChildren();
        let previousType;
        for (const item of items) {
            if (item.type !== previousType) {
                const heading = document.createElement('h3');
                heading.className = 'search-group-title';
                heading.textContent = modal.getAttribute('data-search-' + item.type) || '';
                results.append(heading);
                previousType = item.type;
            }
            const link = document.createElement('a');
            link.className = 'search-result';
            link.href = item.url;

            const icon = document.createElement('i');
            icon.className = 'bi bi-' + (icons[item.type] || 'search');
            icon.setAttribute('aria-hidden', 'true');

            const text = document.createElement('span');
            const name = document.createElement('strong');
            const detail = document.createElement('small');
            name.textContent = item.name;
            detail.textContent = item.detail || '';
            text.append(name, detail);
            link.append(icon, text);
            results.append(link);
        }
    }

    async function search() {
        const query = input.value.trim();
        if (query.length < 2) return;

        const current = new AbortController();
        request = current;
        setStatus(modal.dataset.searchLoading);

        try {
            const url = new URL(modal.dataset.searchUrl, window.location.origin);
            url.searchParams.set('q', query);
            url.searchParams.set('type', type);

            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: current.signal,
            });
            if (!response.ok) throw new Error('Search failed');
            const data = await response.json();
            if (request !== current || current.signal.aborted) return;

            render(data.results);
            setStatus(data.results.length ? '' : modal.dataset.searchEmpty);
        } catch (error) {
            if (error.name !== 'AbortError' && request === current) {
                setStatus(modal.dataset.searchError);
            }
        }
    }

    function scheduleSearch() {
        clearTimeout(timer);
        request?.abort();
        request = null;
        results.replaceChildren();
        const length = input.value.trim().length;
        setStatus(length === 1 ? modal.dataset.searchPrompt : '');
        if (length >= 2) {
            setStatus(modal.dataset.searchLoading);
            timer = setTimeout(search, 300);
        }
    }

    updateMode();
    input.addEventListener('input', scheduleSearch);
    filters.forEach(button => {
        button.addEventListener('click', () => {
            type = button.dataset.searchType;
            filters.forEach(filter => filter.setAttribute('aria-pressed', String(filter === button)));
            updateMode();
            scheduleSearch();
        });
    });

    document.addEventListener('wishly:search-people', () => {
        const peopleFilter = [...filters].find(filter => filter.dataset.searchType === 'people');
        if (!peopleFilter) return;

        type = 'people';
        filters.forEach(filter => filter.setAttribute('aria-pressed', String(filter === peopleFilter)));
        updateMode();
        input.value = '';
        scheduleSearch();

        const alreadyOpen = modal.classList.contains('show');
        window.bootstrap.Modal.getOrCreateInstance(modal).show();
        if (alreadyOpen) input.focus();
    });

    modal.addEventListener('shown.bs.modal', () => {
        input.focus();
        scheduleSearch();
    });
    modal.addEventListener('hidden.bs.modal', () => {
        clearTimeout(timer);
        request?.abort();
        request = null;
    });
}
