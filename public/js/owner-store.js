// Local previews only; Laravel validates and saves all submitted fields.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('store-profile-form');
    if (!form) return;
    const byId = id => document.getElementById(id);
    const name = byId('f-name');
    const description = byId('f-description');
    const fields = ['logo', 'cover', 'document'];
    const originals = {};
    const previews = {};
    let dirty = false;

    ['logo', 'cover'].forEach(key => {
        originals[key] = form.querySelector('[data-store-' + key + ']')?.getAttribute('src');
    });

    function preview() {
        byId('store-preview-name').textContent = name.value;
        const output = byId('store-preview-description');
        output.textContent = description.value.trim() || output.dataset.empty;
        byId('store-description-count').textContent = Array.from(description.value).length;
        const placeholder = form.querySelector('[data-store-logo-placeholder]');
        if (placeholder) placeholder.textContent = Array.from(name.value.trim())[0] || '–';
    }
    function showMedia(key, url) {
        const image = form.querySelector('[data-store-' + key + ']');
        const placeholder = form.querySelector('[data-store-' + key + '-placeholder]');
        if (url) image.src = url;
        else image.removeAttribute('src');
        image.hidden = !url;
        placeholder.hidden = !!url;
    }
    function validateFile(key, input) {
        const file = input.files[0];
        const isImage = key !== 'document';
        const allowed = isImage ? ['image/jpeg', 'image/png', 'image/webp'] : ['application/pdf', 'image/jpeg', 'image/png'];
        const max = (key === 'logo' ? 2 : 5) * 1024 * 1024;
        const invalid = file && ((file.type && !allowed.includes(file.type)) || file.size > max);
        form.querySelector('[data-file-error="' + input.id + '"]').textContent = invalid ? form.dataset.invalidFile : '';
        if (invalid) input.value = '';
        const fileName = form.querySelector('[data-file-name="' + input.id + '"]');
        if (fileName) fileName.textContent = input.files[0]?.name || '';
        if (isImage) {
            if (previews[key]) URL.revokeObjectURL(previews[key]);
            previews[key] = input.files[0] ? URL.createObjectURL(input.files[0]) : null;
            showMedia(key, previews[key] || originals[key]);
        }
    }
    function changed() {
        dirty = true;
        const indicator = form.querySelector('[data-store-dirty]');
        if (indicator) indicator.hidden = false;
        preview();
    }
    form.addEventListener('input', changed);
    form.addEventListener('change', changed);
    fields.forEach(key => {
        const input = byId('f-' + key);
        input.addEventListener('change', () => validateFile(key, input));
    });
    form.querySelectorAll('[data-drop-zone]').forEach(zone => {
        const input = byId(zone.dataset.dropZone);
        zone.addEventListener('dragover', event => { event.preventDefault(); zone.classList.add('is-dragging'); });
        zone.addEventListener('dragleave', () => zone.classList.remove('is-dragging'));
        zone.addEventListener('drop', event => {
            event.preventDefault();
            zone.classList.remove('is-dragging');
            if (!event.dataTransfer.files.length) return;
            const transfer = new DataTransfer();
            transfer.items.add(event.dataTransfer.files[0]);
            input.files = transfer.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
    window.addEventListener('beforeunload', event => {
        if (!dirty) return;
        event.preventDefault();
        event.returnValue = '';
    });
    form.addEventListener('submit', () => {
        dirty = false;
        const button = byId('store-save-button');
        button.disabled = true;
        button.textContent = form.dataset.saving;
    });
    preview();
});
