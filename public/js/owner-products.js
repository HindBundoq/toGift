// The list is rendered by Laravel. Only layout changes happen in the browser.
document.addEventListener('DOMContentLoaded', () => {
    const catalog = document.querySelector('[data-owner-catalog]');
    const form = document.getElementById('product-filters');
    const input = document.getElementById('product-view');
    if (!catalog || !form || !input) return;

    const controls = catalog.querySelectorAll('[data-product-view]');
    const panels = catalog.querySelectorAll('[data-product-panel]');
    const key = 'togift.owner.productView';

    function selectView(view, remember = false) {
        if (!['grid', 'table'].includes(view)) return;
        input.value = view;
        panels.forEach(panel => panel.hidden = panel.dataset.productPanel !== view);
        controls.forEach(control => control.setAttribute('aria-pressed', String(control.dataset.productView === view)));
        const url = new URL(window.location.href);
        url.searchParams.set('view', view);
        window.history.replaceState(null, '', url);

        // Keep the current layout when moving between pages or stock filters.
        catalog.querySelectorAll('.owner-product-pagination a[href], [data-preserve-view], [data-product-view]').forEach(link => {
            const destination = new URL(link.href);
            destination.searchParams.set('view', link.dataset.productView || view);
            link.href = destination.href;
        });
        if (remember) {
            try { localStorage.setItem(key, view); } catch (_) {}
        }
    }

    const explicitView = new URLSearchParams(window.location.search).get('view');
    let savedView = null;
    try { savedView = localStorage.getItem(key); } catch (_) {}
    const fallback = window.matchMedia('(max-width: 650px)').matches ? 'grid' : input.value;
    selectView(explicitView || savedView || fallback);

    controls.forEach(control => control.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        selectView(control.dataset.productView, true);
    }));

    // Selecting a filter applies it immediately; the search button and Enter also work without JS.
    Array.from(form.elements).filter(field => field.tagName === 'SELECT').forEach(select => {
        select.addEventListener('change', () => form.requestSubmit());
    });
});
