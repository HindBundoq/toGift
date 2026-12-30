const THREAD_KEY = 'togift.wish-assistant.thread';

function newThread() {
    if (window.crypto?.randomUUID) return window.crypto.randomUUID();

    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, character => {
        const value = Math.random() * 16 | 0;
        return (character === 'x' ? value : (value & 3 | 8)).toString(16);
    });
}

function responseMessage(data, fallback) {
    return data?.message || Object.values(data?.errors || {})[0]?.[0] || fallback;
}

export function initWishAssistantWidget() {
    const widget = document.querySelector('[data-wish-assistant]');
    if (!widget) return;

    const launcher = widget.querySelector('[data-wish-open]');
    const panel = widget.querySelector('[data-wish-panel]');
    const closeButton = widget.querySelector('[data-wish-close]');
    const minimizeButton = widget.querySelector('[data-wish-minimize]');
    const newButton = widget.querySelector('[data-wish-new]');
    const fullLink = widget.querySelector('[data-wish-full]');
    const messages = widget.querySelector('[data-wish-messages]');
    const welcome = widget.querySelector('[data-wish-welcome]');
    const prompts = widget.querySelector('[data-wish-prompts]');
    const guestNotice = widget.querySelector('[data-wish-guest]');
    const form = widget.querySelector('[data-wish-form]');
    const authenticated = widget.dataset.authenticated === 'true';

    let thread = widget.dataset.thread;
    let historyLoaded = false;
    let historyLoading = false;
    let busy = false;

    try {
        const saved = localStorage.getItem(THREAD_KEY);

        if (saved && /^[0-9a-f-]{36}$/i.test(saved)) {
            thread = saved;
        }
    } catch {
        /* Keep the server-generated thread when storage is unavailable. */
    }

    function saveThread() {
        widget.dataset.thread = thread;

        const full = new URL(widget.dataset.fullUrl, window.location.href);
        full.searchParams.set('thread', thread);
        fullLink.href = full.toString();

        const input = form?.querySelector('[name="thread"]');

        if (input) input.value = thread;

        try {
            localStorage.setItem(THREAD_KEY, thread);
        } catch {
            /* Current-page conversation still works. */
        }
    }

    function scrollToLatest() {
        messages.scrollTop = messages.scrollHeight;
    }

    function clearError() {
        const error = widget.querySelector('[data-wish-error]');

        if (error) error.hidden = true;
    }

    function showError(message, retry) {
        const error = widget.querySelector('[data-wish-error]');

        if (!error) return;

        widget.querySelector('[data-wish-error-text]').textContent = message;

        const retryButton = widget.querySelector('[data-wish-retry]');

        retryButton.hidden = !retry;
        error.hidden = false;
    }

    function updateEmptyState() {
        const hasMessages = messages.childElementCount > 0;

        welcome.hidden = hasMessages;
        prompts.hidden = hasMessages;
    }

    function renderProduct(product) {
        const card = document.createElement('article');
        card.className = 'wish-assistant__product';

        const imageLink = document.createElement('a');

        imageLink.href = product.url;
        imageLink.className = 'wish-assistant__product-image';
        imageLink.setAttribute('aria-label', product.name);

        if (product.image) {
            const image = document.createElement('img');

            image.src = product.image;
            image.alt = product.name;
            image.loading = 'lazy';

            imageLink.append(image);
        } else {
            const icon = document.createElement('i');

            icon.className = 'bi bi-gift';
            icon.setAttribute('aria-hidden', 'true');

            imageLink.append(icon);
        }

        card.append(imageLink);

        const details = document.createElement('div');
        details.className = 'wish-assistant__product-details';

        const store = document.createElement('a');

        store.className = 'wish-assistant__product-store';
        store.href = product.store_url;
        store.textContent = product.store;

        const name = document.createElement('a');

        name.className = 'wish-assistant__product-name';
        name.href = product.url;
        name.textContent = product.name;

        const price = document.createElement('p');

        price.className = 'wish-assistant__product-price';
        price.textContent = `${product.price} ${widget.dataset.jodLabel}`;

        details.append(store, name, price);

        const actions = document.createElement('div');
        actions.className = 'wish-assistant__product-actions';

        const view = document.createElement('a');

        view.href = product.url;
        view.className = 'wish-assistant__product-view';
        view.textContent = widget.dataset.viewLabel;

        actions.append(view);

        if (product.wished) {
            const wished = document.createElement('a');

            wished.href = widget.dataset.wishlistUrl;
            wished.className = 'wish-assistant__product-wish is-added';
            wished.textContent = widget.dataset.wishlistLabel;

            actions.append(wished);
        } else {
            const add = document.createElement('button');

            add.type = 'button';
            add.className = 'wish-assistant__product-wish';
            add.dataset.wishProduct = product.id;
            add.dataset.wishlistUrl = product.wishlist_url;
            add.textContent = widget.dataset.addLabel;

            actions.append(add);
        }

        details.append(actions);
        card.append(details);

        return card;
    }

    function renderMessage(role, content, products = []) {
        const turn = document.createElement('article');

        turn.className = `wish-assistant__message wish-assistant__message--${role}`;

        const bubble = document.createElement('div');

        bubble.className = 'wish-assistant__bubble';
        bubble.dir = 'auto';
        bubble.textContent = content;

        turn.append(bubble);

        if (products.length) {
            const recommendations = document.createElement('div');

            recommendations.className = 'wish-assistant__recommendations';

            products.forEach(product => {
                recommendations.append(renderProduct(product));
            });

            turn.append(recommendations);
        }

        messages.append(turn);

        updateEmptyState();
        scrollToLatest();
    }

    async function loadHistory(force = false) {
        if (!authenticated || historyLoading || (historyLoaded && !force)) {
            return;
        }

        historyLoading = true;

        const requestedThread = thread;
        const url = new URL(widget.dataset.historyUrl, window.location.href);

        url.searchParams.set('thread', thread);

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok || !Array.isArray(data.messages)) {
                throw new Error(
                    responseMessage(data, widget.dataset.historyError)
                );
            }

            if (requestedThread !== thread) return;

            messages.replaceChildren();

            (data.messages || []).forEach(message => {
                renderMessage(
                    message.role,
                    message.content,
                    message.products || []
                );
            });

            historyLoaded = true;

            updateEmptyState();
        } catch (error) {
            if (requestedThread === thread) {
                showError(error.message || widget.dataset.historyError, true);
            }
        } finally {
            historyLoading = false;
        }
    }

    function open() {
        panel.hidden = false;
        panel.classList.remove('is-minimized');

        minimizeButton.setAttribute('aria-expanded', 'true');
        minimizeButton.setAttribute('aria-label', widget.dataset.minimizeLabel);
        minimizeButton.title = widget.dataset.minimizeLabel;
        minimizeButton.querySelector('i').className = 'bi bi-dash-lg';

        launcher.setAttribute('aria-expanded', 'true');

        clearError();
        loadHistory();

        window.requestAnimationFrame(() => {
            (form?.querySelector('textarea') || closeButton).focus();
        });
    }

    function close() {
        panel.hidden = true;
        panel.classList.remove('is-minimized');

        minimizeButton.setAttribute('aria-expanded', 'true');
        minimizeButton.setAttribute('aria-label', widget.dataset.minimizeLabel);
        minimizeButton.title = widget.dataset.minimizeLabel;
        minimizeButton.querySelector('i').className = 'bi bi-dash-lg';

        launcher.setAttribute('aria-expanded', 'false');
        launcher.focus();
    }

    saveThread();

    launcher.addEventListener('click', () => {
        if (panel.hidden) {
            open();
        } else if (panel.classList.contains('is-minimized')) {
            panel.classList.remove('is-minimized');

            minimizeButton.setAttribute('aria-expanded', 'true');
            minimizeButton.setAttribute(
                'aria-label',
                widget.dataset.minimizeLabel
            );

            minimizeButton.title = widget.dataset.minimizeLabel;
            minimizeButton.querySelector('i').className = 'bi bi-dash-lg';
        } else {
            close();
        }
    });

    closeButton.addEventListener('click', close);

    minimizeButton.addEventListener('click', () => {
        const minimized = panel.classList.toggle('is-minimized');

        minimizeButton.setAttribute('aria-expanded', String(!minimized));

        minimizeButton.setAttribute(
            'aria-label',
            minimized
                ? widget.dataset.restoreLabel
                : widget.dataset.minimizeLabel
        );

        minimizeButton.title = minimized
            ? widget.dataset.restoreLabel
            : widget.dataset.minimizeLabel;

        minimizeButton.querySelector('i').className = minimized
            ? 'bi bi-arrows-angle-expand'
            : 'bi bi-dash-lg';
    });

    newButton.addEventListener('click', () => {
        if (busy) return;

        thread = newThread();
        historyLoaded = true;

        messages.replaceChildren();
        form?.reset();

        const fileLabel = widget.querySelector('[data-wish-file]');

        if (fileLabel) {
            fileLabel.hidden = true;
            fileLabel.textContent = '';
        }

        clearError();
        updateEmptyState();
        saveThread();

        form?.querySelector('textarea')?.focus();
    });

    panel.addEventListener('click', event => {
        const prompt = event.target.closest('[data-wish-prompt]');

        if (!prompt) return;

        if (!authenticated) {
            guestNotice.hidden = false;
            guestNotice.querySelector('a')?.focus();

            return;
        }

        if (prompt.dataset.wishPrompt === 'photo') {
            form.querySelector('[data-wish-image]').click();
        } else {
            form.querySelector('[name="message"]').value =
                prompt.dataset.promptText;

            if (prompt.dataset.wishPrompt === 'budget') {
                form.querySelector('[name="budget"]').value = '30';
            }

            form.querySelector('[name="message"]').focus();
        }
    });

    widget.querySelector('[data-wish-image]')?.addEventListener('change', event => {
        const file = event.target.files[0];
        const fileLabel = widget.querySelector('[data-wish-file]');

        fileLabel.textContent = file ? file.name : '';
        fileLabel.hidden = !file;

        if (file && !form.querySelector('[name="message"]').value.trim()) {
            form.querySelector('[name="message"]').value =
                widget.dataset.imagePrompt;
        }
    });

    async function addToWishlist(button) {
        button.disabled = true;

        try {
            const response = await fetch(button.dataset.wishlistUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN':
                        document.querySelector('meta[name="csrf-token"]')?.content ||
                        form?.querySelector('[name="_token"]')?.value ||
                        '',
                },
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok || data.wished !== true) {
                throw new Error(
                    responseMessage(data, widget.dataset.addError)
                );
            }

            const link = document.createElement('a');

            link.href = widget.dataset.wishlistUrlPage;
            link.className = 'wish-assistant__product-wish is-added';
            link.textContent = widget.dataset.wishlistLabel;

            button.replaceWith(link);
        } catch (error) {
            button.disabled = false;
            button.textContent = error.message || widget.dataset.addLabel;
            button.classList.add('has-error');
        }
    }

    messages.addEventListener('click', event => {
        const button = event.target.closest('[data-wish-product]');

        if (button) addToWishlist(button);
    });

    if (form) {
        const sendButton = form.querySelector('[data-wish-send]');
        const loading = form.querySelector('[data-wish-loading]');
        const textarea = form.querySelector('textarea');
        const image = form.querySelector('[data-wish-image]');

        async function sendMessage() {
            if (busy || (!textarea.value.trim() && !image.files.length)) {
                return;
            }

            // Collect form data BEFORE disabling any controls.
            const formData = new FormData(form);

            formData.set('thread', thread);

            const csrfToken =
                formData.get('_token') ||
                document.querySelector('meta[name="csrf-token"]')?.content ||
                '';

            if (csrfToken) {
                formData.set('_token', csrfToken);
            }

            const userText =
                textarea.value.trim() || widget.dataset.imagePrompt;

            const budget = formData.get('budget');
            const hasImage = image.files.length > 0;
            const imageName = hasImage ? image.files[0].name : '';

            busy = true;
            sendButton.disabled = true;
            newButton.disabled = true;

            const disabledControls = Array.from(
                widget.querySelectorAll('textarea, input, [data-wish-prompt]')
            ).filter(control => !control.disabled);

            disabledControls.forEach(control => {
                control.disabled = true;
            });

            loading.hidden = false;

            clearError();

            try {
                const response = await fetch(widget.dataset.sendUrl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok || typeof data.message !== 'string') {
                    throw new Error(
                        responseMessage(data, widget.dataset.sendError)
                    );
                }

                let displayText = userText;

                if (budget) {
                    displayText += `\n${budget} ${widget.dataset.jodLabel}`;
                }

                if (hasImage) {
                    displayText += `\n${imageName}`;
                }

                renderMessage('user', displayText);

                renderMessage(
                    'assistant',
                    data.message,
                    data.products || []
                );

                form.reset();
                saveThread();

                const fileLabel = widget.querySelector('[data-wish-file]');

                if (fileLabel) {
                    fileLabel.hidden = true;
                    fileLabel.textContent = '';
                }
            } catch (error) {
                showError(
                    error.message || widget.dataset.sendError,
                    true
                );
            } finally {
                busy = false;
                sendButton.disabled = false;
                newButton.disabled = false;

                disabledControls.forEach(control => {
                    control.disabled = false;
                });

                loading.hidden = true;
            }
        }

        form.addEventListener('submit', event => {
            event.preventDefault();
            sendMessage();
        });

        widget.querySelector('[data-wish-retry]')?.addEventListener(
            'click',
            sendMessage
        );

        textarea.addEventListener('keydown', event => {
            if (
                event.key === 'Enter' &&
                !event.shiftKey &&
                !event.isComposing
            ) {
                event.preventDefault();
                form.requestSubmit();
            }
        });
    } else {
        widget.querySelector('[data-wish-retry]')?.addEventListener(
            'click',
            () => loadHistory(true)
        );
    }

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.hidden) {
            close();
        }
    });
}