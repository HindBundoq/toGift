(() => {
    const dialog = document.querySelector('.admin-store-image-dialog');
    if (!dialog) return;
    const image = dialog.querySelector('img');
    document.querySelectorAll('[data-store-image]').forEach(button => {
        button.addEventListener('click', () => {
            image.src = button.dataset.storeImage;
            dialog.showModal();
        });
    });
    dialog.querySelector('button').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => image.removeAttribute('src'));
})();
