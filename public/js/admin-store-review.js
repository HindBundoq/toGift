document.querySelectorAll('[data-review-checklist]').forEach((checklist) => {
    const checks = [...checklist.querySelectorAll('input[type="checkbox"]')];
    const progress = checklist.querySelector('.admin-review-progress');
    const submit = checklist.closest('form').querySelector('[type="submit"]');
    const update = () => {
        const completed = checks.filter((check) => check.checked && !check.disabled).length;
        progress.querySelector('progress').value = completed;
        progress.querySelector('output').textContent = `${completed} / ${checks.length}`;
        submit.disabled = completed !== checks.length;
    };
    progress.hidden = false;
    checklist.addEventListener('change', update);
    update();
});
