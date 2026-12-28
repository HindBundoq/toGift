document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('owner-add-product');
    if (!form) return;

    const name = document.getElementById('f-name');
    const description = document.getElementById('f-description');
    const price = document.getElementById('f-price');
    const stock = document.getElementById('f-stock');
    const image = document.getElementById('f-image');
    const drop = document.getElementById('product-drop');
    const remove = document.getElementById('product-remove-image');
    const imageError = document.getElementById('product-image-error');
    const publish = document.getElementById('product-publish');
    const unsaved = form.querySelector('[data-product-unsaved]');
    const currentImage = form.dataset.currentImage || null;
    const originalButton = publish.innerHTML;
    let imageUrl = null;
    let submitting = false;

    // Compare actual form values, including occasions and the pending file.
    // Empty file controls can produce a new File object on each FormData call.
    function stableSnapshot() {
        return JSON.stringify(Array.from(new FormData(form), ([key, value]) => [
            key,
            value instanceof File ? (value.name ? [value.name, value.size, value.lastModified] : null) : value,
        ]));
    }
    const initial = stableSnapshot();
    function updateDirty() {
        unsaved.hidden = stableSnapshot() === initial;
    }

    function updatePreview() {
        const title = document.getElementById('preview-product-name');
        title.textContent = name.value.trim() || title.dataset.empty;
        const numericPrice = Number(price.value);
        document.getElementById('preview-product-price').textContent =
            price.value !== '' && Number.isFinite(numericPrice) && numericPrice >= 0 ? numericPrice.toFixed(3) : '—';

        const stockLabel = document.getElementById('preview-product-stock');
        const quantity = Number(stock.value);
        const knownStock = stock.value !== '' && Number.isInteger(quantity) && quantity >= 0;
        stockLabel.textContent = !knownStock ? form.dataset.emptyStock : quantity > 0 ? form.dataset.available : form.dataset.out;
        stockLabel.classList.toggle('is-available', knownStock && quantity > 0);
        stockLabel.classList.toggle('is-out', knownStock && quantity === 0);
        document.getElementById('product-stock-note').hidden = !(knownStock && quantity === 0);

        [name, description].forEach(field => {
            form.querySelector('[data-count-for="' + field.id + '"]').textContent = field.value.length;
        });
        const count = form.querySelectorAll('input[name="occasions[]"]:checked').length;
        form.querySelector('[data-occasion-count]').textContent = form.dataset.selectedCount.replace(':count', count);
    }

    function showImageError(message = '') {
        imageError.textContent = message;
        imageError.hidden = !message;
        image.setAttribute('aria-invalid', message ? 'true' : 'false');
        image.setCustomValidity(message);
        image.setAttribute('aria-describedby', 'f-image-help product-image-error');
    }

    function renderImage() {
        const visibleImage = imageUrl || currentImage;
        form.querySelectorAll('[data-add-product-image]').forEach(img => {
            if (visibleImage) img.src = visibleImage;
            else img.removeAttribute('src');
            img.hidden = !visibleImage;
        });
        form.querySelectorAll('[data-add-product-placeholder]').forEach(el => el.hidden = Boolean(visibleImage));
        remove.hidden = !imageUrl && imageError.hidden;
    }

    function previewImage() {
        const file = image.files[0];
        const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const validType = file && (validTypes.includes(file.type) || (!file.type && /\.(jpe?g|png|webp)$/i.test(file.name)));
        if (imageUrl) URL.revokeObjectURL(imageUrl);
        imageUrl = null;

        if (file && (!validType || file.size === 0 || file.size > 2 * 1024 * 1024)) {
            image.value = '';
            showImageError(form.dataset.invalid);
        } else {
            showImageError();
            if (file) imageUrl = URL.createObjectURL(file);
        }
        renderImage();
        updateDirty();
    }

    image.addEventListener('change', previewImage);
    remove.addEventListener('click', () => {
        image.value = '';
        previewImage();
        image.focus();
    });

    drop.addEventListener('dragover', event => {
        event.preventDefault();
        drop.classList.add('is-dragging');
    });
    drop.addEventListener('dragleave', () => drop.classList.remove('is-dragging'));
    drop.addEventListener('drop', event => {
        event.preventDefault();
        drop.classList.remove('is-dragging');
        const files = event.dataTransfer.files;
        if (!files.length) return;
        if (files.length > 1) {
            showImageError(form.dataset.fileCount);
            renderImage();
            return;
        }
        const transfer = new DataTransfer();
        transfer.items.add(files[0]);
        image.files = transfer.files;
        image.dispatchEvent(new Event('change', { bubbles: true }));
    });

    const occasionSearch = document.getElementById('product-occasion-search');
    const options = [...form.querySelectorAll('[data-occasion-option]')];
    if (options.length > 6) {
        form.querySelector('[data-occasion-search-wrap]').hidden = false;
        occasionSearch.addEventListener('input', () => {
            const query = occasionSearch.value.trim().toLocaleLowerCase();
            let visible = 0;
            options.forEach(option => {
                option.hidden = !option.textContent.toLocaleLowerCase().includes(query);
                if (!option.hidden) visible++;
            });
            form.querySelector('[data-occasion-empty]').hidden = visible > 0;
        });
    }

    function handleChange(event) {
        if (!event.target.name) return;
        updatePreview();
        updateDirty();
    }
    form.addEventListener('input', handleChange);
    form.addEventListener('change', handleChange);
    window.addEventListener('beforeunload', event => {
        if (submitting || stableSnapshot() === initial) return;
        event.preventDefault();
        event.returnValue = '';
    });
    form.addEventListener('submit', event => {
        if (submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        publish.disabled = true;
        publish.textContent = form.dataset.saving;
        unsaved.hidden = true;
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        submitting = false;
        publish.disabled = false;
        publish.innerHTML = originalButton;
        updateDirty();
    });

    updatePreview();
    renderImage();
    updateDirty();
});
