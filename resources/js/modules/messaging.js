export function initMessaging() {
    const form = document.querySelector('[data-message-form]');
    if (!form) return;

    const log = document.querySelector('[data-message-log]');
    const status = form.querySelector('[data-message-status]');
    const body = form.elements.namedItem('body');
    const button = form.querySelector('button');
    const thread = document.querySelector('[data-active-thread]');
    const locale = document.documentElement.lang;
    let cursor = 0;
    let busy = false;
    let loadFailed = false;

    function formatTime(value) {
        const date = new Date(value);
        const sameDay = date.toDateString() === new Date().toDateString();

        return new Intl.DateTimeFormat(locale, {
            ...(sameDay ? {} : { day: 'numeric', month: 'short' }),
            hour: 'numeric',
            minute: '2-digit',
        }).format(date);
    }

    function addMessage(row) {
        const message = document.createElement('div');
        message.className = `messaging__message ${row.mine ? 'is-mine' : ''}`;

        const text = document.createElement('p');
        text.dir = 'auto';
        text.textContent = row.body;

        const time = document.createElement('time');
        time.dateTime = row.created_at;
        time.textContent = formatTime(row.created_at);

        message.append(text, time);
        log.append(message);
    }

    function updateThread(row) {
        if (!thread) return;
        thread.querySelector('[data-thread-preview]').textContent = row.body;
        thread.querySelector('[data-thread-time]').textContent = formatTime(row.created_at);
    }

    // The server marks up to 100 of the latest messages as read on each poll.
    function clearUnread() {
        const badge = thread?.querySelector('[data-thread-unread]');
        if (!badge || Number(badge.dataset.threadUnread) > 100) return;
        badge.remove();
        thread.classList.remove('is-unread');
    }

    async function poll() {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const response = await fetch(`${form.dataset.poll}?after=${cursor}`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!response.ok) throw new Error();
            const rows = (await response.json()).filter(row => row.id > cursor);
            const nearBottom = log.scrollHeight - log.scrollTop - log.clientHeight < 80;

            rows.forEach(addMessage);
            if (rows.length) {
                const latest = rows[rows.length - 1];
                cursor = latest.id;
                updateThread(latest);
            }
            if (nearBottom) log.scrollTop = log.scrollHeight;
            clearUnread();
            if (loadFailed) status.textContent = '';
            loadFailed = false;
        } catch {
            loadFailed = true;
            status.textContent = form.dataset.error;
        } finally {
            busy = false;
        }
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (button.disabled || !body.value.trim()) return;
        button.disabled = true;
        status.textContent = '';
        try {
            const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            body.value = '';
            await poll();
            log.scrollTop = log.scrollHeight;
        } catch {
            status.textContent = form.dataset.error;
        } finally {
            button.disabled = false;
        }
    });

    poll();
    setInterval(poll, 4000);
}
