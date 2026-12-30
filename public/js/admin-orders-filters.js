const ordersFilter = document.getElementById('orders-filter');
if (ordersFilter) {
    const extra = document.getElementById('orders-extra');
    const more = document.getElementById('orders-more');
    const search = document.getElementById('order-search');
    const apply = document.getElementById('orders-apply');
    let timer;

    extra.hidden = more.getAttribute('aria-expanded') !== 'true';
    extra.classList.toggle("d-none", extra.hidden);
    more.hidden = false;
    apply.hidden = true;
    apply.classList.add("d-none");
    more.addEventListener('click', () => {
        extra.hidden = !extra.hidden;
        extra.classList.toggle("d-none", extra.hidden);
        more.setAttribute('aria-expanded', String(!extra.hidden));
    });

    function submitFilters() {
        clearTimeout(timer);
        ordersFilter.requestSubmit();
    }

    search.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(submitFilters, 800);
    });
    ordersFilter.querySelectorAll('select, input[type="date"]').forEach(field => {
        field.addEventListener('change', submitFilters);
    });
    ordersFilter.addEventListener('submit', () => clearTimeout(timer));
}
