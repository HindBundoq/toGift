(() => {
    const root = document.documentElement;
    const media = matchMedia('(prefers-color-scheme: dark)');
    const key = 'togift.vendor.theme';
    let mode = 'light';
    try { mode = localStorage.getItem(key) || 'light'; } catch (_) {}
    if (!['light', 'dark', 'system'].includes(mode)) mode = 'light';
    const apply = () => {
        root.dataset.vendorTheme = mode === 'dark' || (mode === 'system' && media.matches) ? 'dark' : 'light';
        root.dataset.bsTheme = root.dataset.vendorTheme;
    };
    apply();
    media.addEventListener('change', apply);
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-vendor-theme]').forEach(input => {
            input.checked = input.value === mode;
            input.addEventListener('change', () => {
                mode = input.value;
                try { localStorage.setItem(key, mode); } catch (_) {}
                apply();
            });
        });
        const tabs = [...document.querySelectorAll('[data-settings-tab]')];
        const panels = [...document.querySelectorAll('[data-settings-panel]')];
        if (!tabs.length) return;
        const select = () => {
            const requested = location.hash.replace('#settings-', '');
            const invalid = panels.find(panel => panel.querySelector('.is-invalid, .invalid-feedback.d-block'));
            const active = tabs.some(tab => tab.dataset.settingsTab === requested) ? requested : invalid?.dataset.settingsPanel || 'account';
            tabs.forEach(tab => {
                if (tab.dataset.settingsTab === active) tab.setAttribute('aria-current', 'true');
                else tab.removeAttribute('aria-current');
            });
            panels.forEach(panel => { panel.hidden = panel.dataset.settingsPanel !== active; });
        };
        window.addEventListener('hashchange', select);
        select();
        const file = document.getElementById('vendor-avatar');
        let url;
        file?.addEventListener('change', () => {
            const selected = file.files[0];
            if (!selected || !['image/jpeg','image/png','image/webp'].includes(selected.type) || selected.size > 2 * 1024 * 1024) return;
            if (url) URL.revokeObjectURL(url);
            url = URL.createObjectURL(selected);
            const img = document.createElement('img');
            img.className = 'avatar'; img.width = 76; img.height = 76; img.alt = '';
            img.src = url;
            document.querySelector('[data-avatar-preview] .avatar')?.replaceWith(img);
        });
    });
})();
