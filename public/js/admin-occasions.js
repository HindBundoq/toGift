const occasionInput = document.querySelector('.ao-form input[name="image"]');
const occasionPreview = document.querySelector('[data-occasion-preview]');
if (occasionInput && occasionPreview) {
    const image = occasionPreview.querySelector('img');
    const icon = occasionPreview.querySelector('i');
    const original = image.getAttribute('src');
    let url;
    occasionInput.addEventListener('change', () => {
        if (url) URL.revokeObjectURL(url);
        const file = occasionInput.files[0];
        url = file ? URL.createObjectURL(file) : null;
        if (url) image.src = url;
        else if (original) image.src = original;
        else image.removeAttribute('src');
        image.hidden = !(url || original);
        icon.hidden = !!(url || original);
    });
}

const archiveForm = document.querySelector('[data-archive-form]');
archiveForm?.addEventListener('submit', event => {
    if (!window.confirm(archiveForm.querySelector('[data-confirm]').dataset.confirm)) event.preventDefault();
});
