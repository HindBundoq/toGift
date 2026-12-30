import {
    Chart, LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement, PointElement,
    CategoryScale, LinearScale, Tooltip, Legend, Filler,
} from 'chart.js';

Chart.register(LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement, PointElement,
    CategoryScale, LinearScale, Tooltip, Legend, Filler);

const css = getComputedStyle(document.documentElement);
const cherry = css.getPropertyValue('--wl-cherry').trim() || '#a8324a';
const rose = css.getPropertyValue('--wl-cherry-soft').trim() || '#e7a2af';
const plum = css.getPropertyValue('--wl-plum').trim() || '#4a2433';
const muted = css.getPropertyValue('--wl-ink-muted').trim() || '#6b6165';
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
Chart.defaults.color = muted;
Chart.defaults.animation = reduceMotion ? false : { duration: 900, easing: 'easeOutQuart' };
Chart.defaults.plugins.tooltip.backgroundColor = plum;
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.cornerRadius = 8;

const PALETTE = [cherry, rose, plum, '#d99a6c', '#8c6a7a', '#c96a82'];

// Each <canvas data-chart="type"> reads its data from the JSON in data-chart-data.
document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    const type = canvas.dataset.chart;
    const data = JSON.parse(canvas.dataset.chartData);
    const unit = canvas.dataset.unit || '';
    const decimals = canvas.dataset.decimals === '' || canvas.dataset.decimals == null ? null : Number(canvas.dataset.decimals);
    const axis = type === 'bar' && canvas.dataset.axis === 'y' ? 'y' : 'x';

    const datasets = data.datasets.map((ds, i) => {
        const color = ds.color || PALETTE[i % PALETTE.length];
        if (type === 'doughnut') return { ...ds, backgroundColor: ds.backgroundColor || PALETTE, borderWidth: 2, borderColor: '#fff', hoverOffset: 6 };
        if (type === 'line') {
            const gradient = canvas.getContext('2d').createLinearGradient(0, 0, 0, canvas.parentElement.clientHeight);
            gradient.addColorStop(0, color + '33');
            gradient.addColorStop(1, color + '00');
            return { ...ds, borderColor: color, backgroundColor: gradient, fill: i === 0, tension: .35, pointRadius: 0, pointHoverRadius: 5, borderWidth: 2.5 };
        }
        return { ...ds, backgroundColor: color, borderRadius: 6, maxBarThickness: 36 };
    });

    new Chart(canvas, {
        type,
        data: { labels: data.labels, datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: axis,
            interaction: type === 'doughnut' ? { mode: 'nearest', intersect: true } : { mode: axis === 'y' ? 'nearest' : 'index', axis, intersect: false },
            plugins: {
                legend: { display: canvas.dataset.legend !== 'false' && (datasets.length > 1 || type === 'doughnut'), position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                tooltip: { callbacks: { label: (ctx) => {
                    const name = type === 'doughnut' ? ctx.label : (ctx.dataset.label || ctx.label);
                    const value = type === 'doughnut' ? ctx.parsed : ctx.parsed[axis === 'y' ? 'x' : 'y'];
                    return ` ${name}: ${Number(value).toLocaleString(document.documentElement.lang || 'en-US', decimals === null ? {} : { minimumFractionDigits: decimals, maximumFractionDigits: decimals })}${unit ? ' ' + unit : ''}`;
                } } },
            },
            scales: type === 'doughnut' ? {} : axis === 'y' ? {
                x: { beginAtZero: true, grid: { color: '#f0e8ea' }, ticks: { precision: 0 } },
                y: { grid: { display: false }, ticks: { callback(value) {
                    const label = this.getLabelForValue(value);
                    return label.length > 22 ? label.slice(0, 21) + '…' : label;
                } } },
            } : {
                x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } },
                y: { beginAtZero: true, grid: { color: '#f0e8ea' }, ticks: { precision: decimals ?? 0 } },
            },
            cutout: type === 'doughnut' ? '68%' : undefined,
        },
    });
});

// Admin report controls are isolated from the vendor chart components.
document.querySelectorAll('[data-admin-report]').forEach(report => {
    const controls = report.querySelector('[data-report-controls]');
    const graphic = report.querySelector('[data-report-graphic]');
    const details = report.querySelector('[data-report-data]');
    const table = details.querySelector('table');
    const rows = [...table.tBodies[0].rows];
    const pager = report.querySelector('[data-report-pagination]');
    const previous = pager.querySelector('[data-report-prev]');
    const next = pager.querySelector('[data-report-next]');
    const pageLabel = pager.querySelector('[data-report-page]');
    const view = controls.querySelector('[data-report-view]');
    const pageSize = 8;
    const pageCount = Math.max(1, Math.ceil(rows.length / pageSize));
    let page = 0;

    function showPage() {
        rows.forEach((row, index) => { row.hidden = index < page * pageSize || index >= (page + 1) * pageSize; });
        pageLabel.textContent = `${page + 1} / ${pageCount}`;
        previous.disabled = page === 0;
        next.disabled = page >= pageCount - 1;
        details.querySelector('.admin-report-table').scrollTop = 0;
    }

    function showMode(mode) {
        const asTable = mode === 'table';
        graphic.hidden = asTable;
        details.hidden = !asTable;
        details.open = asTable;
        pager.hidden = !asTable || pageCount <= 1;
        view.value = asTable ? 'table' : 'chart';
        if (asTable) showPage();
    }

    previous.addEventListener('click', () => { if (page > 0) { page--; showPage(); } });
    next.addEventListener('click', () => { if (page < pageCount - 1) { page++; showPage(); } });
    view.addEventListener('change', () => showMode(view.value));

    report.classList.add('is-enhanced');
    controls.hidden = false;
    showMode(view.value);
});

// The workbook is generated on demand; ExcelJS stays out of the initial dashboard bundle.
const exportButton = document.querySelector('[data-admin-export]');
if (exportButton) {
    exportButton.hidden = false;
    exportButton.addEventListener('click', async () => {
        const error = document.querySelector('[data-admin-export-error]');
        error.hidden = true;
        exportButton.disabled = true;
        exportButton.setAttribute('aria-busy', 'true');
        try {
            const { downloadAdminWorkbook } = await import('./modules/admin-report-export.js');
            const payload = JSON.parse(document.querySelector('[data-admin-workbook]').textContent);
            await downloadAdminWorkbook(payload);
        } catch (cause) {
            console.error('Admin report export failed:', cause);
            error.hidden = false;
        } finally {
            exportButton.disabled = false;
            exportButton.removeAttribute('aria-busy');
        }
    });
}

// The admin account menu is a native disclosure; enhance its dismiss behavior.
const accountMenu = document.querySelector('[data-admin-account]');
if (accountMenu) {
    const trigger = accountMenu.querySelector('summary');
    document.addEventListener('click', event => {
        if (accountMenu.open && !accountMenu.contains(event.target)) accountMenu.open = false;
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && accountMenu.open) {
            accountMenu.open = false;
            trigger.focus();
        }
    });
}
