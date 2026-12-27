export function initNotifications() {
    const menu = document.querySelector('[data-notification-menu]');
    if (!menu) return;

    const toggle = menu.querySelector('[data-bs-toggle="dropdown"]');
    const badge = menu.querySelector('[data-notification-badge]');
    const form = menu.querySelector('[data-read-all]');
    const readAll = form.querySelector('button');
    const list = menu.querySelector('[data-list]');
    const template = menu.querySelector('template');
    const tabs = menu.querySelectorAll('[data-filter]');
    let filter = 'all';
    let latestRequest = 0;

    function showState(name) {
        menu.querySelectorAll('[data-state]').forEach(state => { state.hidden = state.dataset.state !== name; });
    }

    function setUnread(count) {
        badge.textContent = count > 9 ? '9+' : count;
        badge.hidden = !count;
        readAll.disabled = !count;
        toggle.setAttribute('aria-label', menu.dataset.label + (count ? ` (${count})` : ''));
    }

    function buildItem(item) {
        const element = template.content.firstElementChild.cloneNode(true);
        element.href = item.url;
        element.classList.toggle('is-unread', !item.read);
        element.querySelector('[data-unread-label]').hidden = item.read;
        element.querySelector('[data-icon]').className = `bi bi-${item.icon}`;
        element.querySelector('[data-title]').textContent = item.title;
        element.querySelector('[data-body]').textContent = item.body;
        const time = element.querySelector('[data-time]');
        time.dateTime = item.datetime;
        time.textContent = item.time;

        return element;
    }

    // The collapsed mobile menu scrolls on its own, so bring the whole panel into view.
    function reveal() {
        if (window.matchMedia('(max-width: 991.98px)').matches) {
            menu.querySelector('.notification-panel').scrollIntoView({ block: 'nearest' });
        }
    }

    async function load() {
        const request = ++latestRequest;
        list.replaceChildren();
        showState('loading');

        try {
            const response = await fetch(`${menu.dataset.url}?filter=${filter}`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!response.ok) throw new Error();
            const data = await response.json();
            // A slower, older tab request must not overwrite the current one.
            if (request !== latestRequest) return;

            setUnread(data.unread);
            list.replaceChildren(...data.items.map(buildItem));
            const empty = menu.querySelector('[data-state="empty"]');
            empty.textContent = filter === 'unread' ? empty.dataset.emptyUnread : empty.dataset.emptyAll;
            showState(data.items.length ? null : 'empty');
            reveal();
        } catch {
            if (request === latestRequest) showState('error');
        }
    }

    menu.addEventListener('show.bs.dropdown', load);
    menu.querySelector('[data-retry]').addEventListener('click', load);

    tabs.forEach(tab => tab.addEventListener('click', () => {
        filter = tab.dataset.filter;
        tabs.forEach(other => other.setAttribute('aria-pressed', String(other === tab)));
        load();
    }));

    form.addEventListener('submit', async event => {
        event.preventDefault();
        readAll.disabled = true;

        try {
            const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            setUnread(0);
            load();
        } catch {
            readAll.disabled = false;
            showState('error');
        }
    });
}
