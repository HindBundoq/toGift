// Clicking a thumbnail shows that photo in the large frame.
export function initProductGallery() {
    const gallery = document.querySelector('[data-product-gallery]');
    if (!gallery) return;

    const main = gallery.querySelector('[data-gallery-main]');
    const thumbs = gallery.querySelectorAll('[data-gallery-thumb]');

    thumbs.forEach(thumb => {
        thumb.addEventListener('click', () => {
            main.src = thumb.dataset.galleryThumb;
            thumbs.forEach(other => other.setAttribute('aria-pressed', String(other === thumb)));
        });
    });
}
