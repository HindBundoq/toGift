export function initFeedbackForm() {
    const form = document.querySelector('[data-feedback-form]');
    if (!form) return;

    const button = form.querySelector('[type="submit"]');
    const spinner = button.querySelector('.spinner-border');
    const status = form.querySelector('[data-feedback-status]');
    let sending = false;

    function setSending(value) {
        sending = value;
        button.disabled = value;
        spinner.hidden = !value;
        form.setAttribute('aria-busy', String(value));
    }

    function showStatus(message, type) {
        status.textContent = message;
        status.className = `feedback-modal__status text-${type}`;
    }

    function setFieldError(field, message = '') {
        field.classList.toggle('is-invalid', Boolean(message));
        field.setAttribute('aria-invalid', String(Boolean(message)));
        form.querySelector(`#${field.id}-error`).textContent = message;
    }

    function clearMessages() {
        status.textContent = '';
        form.querySelectorAll('.form-control').forEach(field => setFieldError(field));
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (sending) return;

        clearMessages();
        setSending(true);

        try {
            const data = new FormData(form);
            // JSON keeps newlines as typed, so the server counts length like the textarea does.
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': data.get('_token'),
                },
                body: JSON.stringify({
                    name: data.get('name'),
                    email: data.get('email'),
                    message: form.elements.namedItem('message').value,
                    contact_reference: data.get('contact_reference'),
                }),
            });
            const result = await response.json().catch(() => ({}));

            if (response.ok) {
                form.reset();
                showStatus(result.message, 'success');
                status.focus();
            } else if (response.status === 422) {
                Object.entries(result.errors ?? {}).forEach(([name, messages]) => {
                    const field = form.elements.namedItem(name);
                    if (field) setFieldError(field, messages[0]);
                });
                setSending(false);
                form.querySelector('.is-invalid')?.focus();
            } else {
                const messages = { 419: form.dataset.expired, 429: form.dataset.throttled };
                showStatus(messages[response.status] ?? form.dataset.error, 'danger');
            }
        } catch {
            showStatus(form.dataset.error, 'danger');
        } finally {
            setSending(false);
        }
    });

    form.closest('.modal').addEventListener('hidden.bs.modal', () => {
        if (!sending) clearMessages();
    });
}
