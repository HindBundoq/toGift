(() => {
    const root = document.querySelector('[data-owner-inbox]');
    if (!root || root.dataset.live !== '1') return;
    const list = root.querySelector('[data-inbox-list]');
    const messages = root.querySelector('[data-inbox-messages]');
    const atEnd = () => !messages || messages.scrollHeight - messages.scrollTop - messages.clientHeight < 64;
    if (messages) messages.scrollTop = messages.scrollHeight;

    let busy = false;
    let lastList = null;
    let lastMessages = null;
    const refresh = async () => {
        // Avoid marking new messages as read while the vendor is browsing older ones.
        if (busy || document.hidden || !atEnd()) return;
        busy = true;
        try {
            const response = await fetch(root.dataset.pollUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            if (!response.ok || response.redirected || document.hidden) return;
            const data = await response.json();
            if (typeof data.list === 'string' && lastList !== data.list && !list.contains(document.activeElement)) {
                const top = list.scrollTop;
                list.innerHTML = data.list; // Same-origin, escaped Blade partial.
                list.scrollTop = top;
                lastList = data.list;
            }
            if (messages && atEnd() && typeof data.messages === 'string' && lastMessages !== data.messages) {
                messages.innerHTML = data.messages;
                messages.scrollTop = messages.scrollHeight;
                lastMessages = data.messages;
            }
        } catch {
            // Keep the last successful state; retry on the next interval.
        } finally {
            busy = false;
        }
    };
    window.setInterval(refresh, 10000);
    document.addEventListener('visibilitychange', refresh);
})();
