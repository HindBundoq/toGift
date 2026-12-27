export function initGiftComparison() {
    const catalog = document.querySelector('[data-compare-catalog]');
    if (!catalog) return;

    const tray = catalog.querySelector('[data-compare-tray]');
    const items = tray.querySelector('[data-compare-items]');
    const inputs = [...catalog.querySelectorAll('[data-compare-product]')];
    const key = 'togift-comparison';
    const limit = 3;
    let selected = new Map();

    // Preserve selections across filters and pagination in the current tab.
    try {
        const saved = JSON.parse(sessionStorage.getItem(key) || '[]');
        if (Array.isArray(saved)) {
            selected = new Map(saved.filter(entry => Array.isArray(entry) &&
                typeof entry[0] === 'string' && /^\d+$/.test(entry[0]) &&
                typeof entry[1] === 'string').slice(0, limit));
        }
    } catch {
        // Browser storage is optional.
    }

    function render() {
        inputs.forEach(input => {
            input.checked = selected.has(input.dataset.compareProduct);
            input.disabled = !input.checked && selected.size >= limit;
        });
        items.replaceChildren();
        selected.forEach((name, id) => {
            const field = document.createElement('input');
            field.type = 'hidden';
            field.name = 'products[]';
            field.value = id;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'compare-tray__item';
            remove.textContent = name + ' ×';
            remove.addEventListener('click', () => {
                selected.delete(id);
                render();
            });
            items.append(field, remove);
        });
        tray.hidden = selected.size === 0;
        catalog.classList.toggle('has-comparison', selected.size > 0);
        tray.querySelector('[data-compare-count]').textContent = selected.size;
        tray.querySelector('[type="submit"]').disabled = selected.size < 2;
        try {
            sessionStorage.setItem(key, JSON.stringify([...selected]));
        } catch {
            // The current selection remains usable without storage.
        }
    }

    inputs.forEach(input => {
        input.closest('label').hidden = false;
        input.addEventListener('change', () => {
            const id = input.dataset.compareProduct;
            if (!input.checked) selected.delete(id);
            else if (selected.size < limit) selected.set(id, input.dataset.productName);
            render();
        });
    });
    tray.querySelector('[data-compare-clear]').addEventListener('click', () => {
        selected.clear();
        render();
    });
    tray.addEventListener('submit', event => {
        if (selected.size < 2 || selected.size > limit) event.preventDefault();
    });
    render();
}
