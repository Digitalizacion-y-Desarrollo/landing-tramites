import Chart from 'chart.js/auto';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const endpoint = document.querySelector('meta[name="statistics-endpoint"]').content;
const form = document.querySelector('#filters');
const period = document.querySelector('#period');
const customDates = document.querySelector('#custom-dates');
const status = document.querySelector('#status');
const number = new Intl.NumberFormat('es-MX');
const decimal = new Intl.NumberFormat('es-MX', { maximumFractionDigits: 1 });
const colors = { wine: '#801330', dark: '#490d20', gold: '#b38b32', green: '#07583f', blue: '#344b63', muted: '#64748b', grid: '#e9e4df' };
const charts = new Map();
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
let current = null;
let controller = null;
let requestId = 0;
let tablePage = 1;
let sortKey = 'views';
let sortAscending = false;
let isPrinting = false;

Chart.defaults.font.family = 'Inter, Arial, sans-serif';
Chart.defaults.color = colors.muted;
Chart.defaults.plugins.legend.display = false;
Chart.defaults.plugins.tooltip.backgroundColor = colors.dark;
Chart.defaults.plugins.tooltip.padding = 12;
Chart.defaults.plugins.tooltip.cornerRadius = 9;
Chart.defaults.animation = reducedMotion ? false : { duration: 520 };

const value = (numberValue) => numberValue === null || numberValue === undefined ? 'Sin datos' : number.format(numberValue);
const rate = (numberValue) => numberValue === null || numberValue === undefined ? 'Sin datos' : `${decimal.format(numberValue)} %`;
const duration = (seconds) => {
    if (seconds === null || seconds === undefined) return 'Sin datos';
    if (seconds < 60) return `${number.format(seconds)} s`;
    if (seconds < 3600) return `${Math.floor(seconds / 60)} min ${seconds % 60} s`;
    return `${Math.floor(seconds / 3600)} h ${Math.floor((seconds % 3600) / 60)} min`;
};
const node = (tag, className, content) => {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (content !== undefined) element.textContent = content;
    return element;
};
const set = (selector, text) => { document.querySelector(selector).textContent = text; };
const delta = (now, before, points = false) => {
    if (before === null || before === undefined || before === 0) return 'Sin base de comparación';
    const change = points ? now - before : ((now - before) / before) * 100;
    return `${change > 0 ? '+' : ''}${decimal.format(change)} ${points ? 'pp' : '%'} vs. periodo anterior`;
};
const axes = (horizontal = false) => ({
    x: { grid: { color: colors.grid }, ticks: { precision: 0 }, beginAtZero: horizontal },
    y: { grid: { color: horizontal ? 'transparent' : colors.grid }, ticks: { precision: 0, autoSkip: true }, beginAtZero: !horizontal },
});
const plot = (id, type, labels, datasets, options = {}) => {
    const canvas = document.getElementById(id);
    if (charts.has(id)) charts.get(id).destroy();
    charts.set(id, new Chart(canvas, {
        type,
        data: { labels, datasets },
        options: {
            responsive: true, maintainAspectRatio: false,
            animation: reducedMotion ? false : { duration: 520 },
            plugins: { tooltip: { callbacks: { label: (context) => `${context.dataset.label || 'Total'}: ${value(context.parsed?.x ?? context.parsed?.y ?? context.parsed)}` } } },
            ...options,
        },
    }));
};
const dataset = (label, data, color, extra = {}) => ({
    label, data, borderColor: color, backgroundColor: color, borderWidth: 2, borderRadius: 5, ...extra,
});

function renderCharts(data) {
    const previous = data.comparison;
    plot('visits-chart', 'line', data.labels, [
        dataset('Visitas', Object.values(data.daily_visits), colors.wine, { tension: 0.3, fill: true, backgroundColor: 'rgba(128,19,48,.08)', pointRadius: 2 }),
        ...(previous ? [dataset('Periodo anterior', previous.daily_visits, colors.gold, { tension: 0.3, borderDash: [6, 5], pointRadius: 1 })] : []),
    ], { scales: axes(), plugins: { legend: { display: Boolean(previous), position: 'bottom' } } });
    const peakHour = data.metrics.peak_hour;
    plot('hours-chart', 'bar', Array.from({ length: 24 }, (_, hour) => `${String(hour).padStart(2, '0')}:00`), [
        dataset('Visitas', data.hourly_visits, colors.wine, { backgroundColor: data.hourly_visits.map((_, hour) => hour === peakHour ? colors.gold : colors.wine) }),
    ], { scales: axes() });
    plot('devices-chart', 'doughnut', ['Computadora', 'Teléfono móvil', 'Tableta', 'Otros o desconocidos'],
        [dataset('Visitas', Object.values(data.devices), colors.wine, { backgroundColor: [colors.wine, colors.gold, colors.blue, colors.muted], borderWidth: 0 })],
        { cutout: '72%', plugins: { tooltip: { callbacks: { label: (context) => `${context.label}: ${value(context.parsed)} (${rate(data.metrics.visits ? context.parsed / data.metrics.visits * 100 : 0)})` } } } });
    plot('duration-chart', 'bar', ['< 10 s', '10–29 s', '30–59 s', '1–3 min', '3–5 min', '5 min o más'],
        [dataset('Sesiones', data.duration_buckets, colors.blue)], { scales: axes() });
    plot('consultation-chart', 'doughnut', ['Con consulta', 'Sin consulta'],
        [dataset('Sesiones', [data.metrics.consulting_sessions, Math.max(0, data.metrics.sessions - data.metrics.consulting_sessions)], colors.wine, { backgroundColor: [colors.wine, '#e9e4df'], borderWidth: 0 })],
        { cutout: '72%' });
    plot('duration-trend-chart', 'line', data.labels,
        [dataset('Segundos', data.duration_trend, colors.blue, { tension: 0.3, pointRadius: 2 })], { scales: axes() });
    plot('consultation-trend-chart', 'line', data.labels,
        [dataset('Tasa de consulta', data.consultation_trend, colors.green, { tension: 0.3, pointRadius: 2 })],
        { scales: axes() });
    plot('copies-trend-chart', 'line', data.labels,
        [dataset('Copiados', data.copy_trend, colors.gold, { tension: 0.3, fill: true, backgroundColor: 'rgba(179,139,50,.09)', pointRadius: 2 })],
        { scales: axes() });
    const services = data.tramites;
    const labels = services.map((item) => item.name.length > 42 ? `${item.name.slice(0, 39)}…` : item.name);
    const horizontal = (id, field, color) => {
        const total = services.reduce((sum, item) => sum + item[field], 0);
        document.getElementById(id).parentElement.style.height = `${Math.max(260, services.length * 39)}px`;
        plot(id, 'bar', labels, [dataset('Total', services.map((item) => item[field]), color)],
            { indexAxis: 'y', scales: axes(true), plugins: { tooltip: { callbacks: {
                title: (items) => services[items[0].dataIndex]?.name ?? '',
                label: (context) => {
                    const item = services[context.dataIndex];
                    const share = total ? item[field] / total * 100 : 0;
                    return [`${item.code} · ${item.department}`, `${context.dataset.label}: ${value(context.parsed.x)}`, `Participación: ${rate(share)}`];
                },
            } } } });
    };
    horizontal('services-chart', 'views', colors.wine);
    horizontal('copies-chart', 'copies', colors.gold);
    horizontal('prints-chart', 'prints', colors.blue);
}

function renderRanking(target, items, total, previous) {
    const list = document.getElementById(target);
    list.replaceChildren();
    items.forEach((item, index) => {
        const entry = node('li', index === 0 && target === 'top-services' ? 'featured' : '');
        const position = node('span', 'rank-position', String(index + 1).padStart(2, '0'));
        const body = node('div', 'rank-body');
        const title = node('strong', '', item.name);
        const meta = node('small', '', `${item.code} · ${item.department} · ${rate(total ? item.views / total * 100 : 0)} del total`);
        const line = node('div', 'rank-line');
        const fill = node('span');
        fill.style.width = `${total ? item.views / total * 100 : 0}%`;
        line.append(fill);
        body.append(title, meta, line);
        const count = node('span', 'rank-count', value(item.views));
        count.title = `${rate(total ? item.views / total * 100 : 0)} del total${previous ? '; ' + delta(item.views, previous[item.id]) : ''}`;
        entry.append(position, body, count);
        list.append(entry);
    });
}

function renderTable() {
    if (!current) return;
    const query = isPrinting ? '' : document.getElementById('table-search').value.trim().toLocaleLowerCase('es-MX');
    const department = isPrinting ? '' : document.getElementById('department-filter').value;
    const filtered = current.tramites.filter((item) =>
        (!department || item.department === department) &&
        (!query || [item.name, item.code, item.department].some((text) => text.toLocaleLowerCase('es-MX').includes(query))));
    filtered.sort((a, b) => {
        const left = a[sortKey] ?? -1;
        const right = b[sortKey] ?? -1;
        const order = typeof left === 'number' ? left - right : String(left).localeCompare(String(right), 'es-MX');
        return (sortAscending ? order : -order) || a.code.localeCompare(b.code);
    });
    const pageCount = Math.max(1, Math.ceil(filtered.length / 10));
    tablePage = Math.min(tablePage, pageCount);
    const tbody = document.getElementById('service-rows');
    tbody.replaceChildren();
    const displayed = isPrinting ? filtered : filtered.slice((tablePage - 1) * 10, tablePage * 10);
    displayed.forEach((item, index) => {
        const row = node('tr');
        const previous = current.comparison?.tramites?.[item.id];
        [
            (isPrinting ? index : (tablePage - 1) * 10 + index) + 1, item.code, item.name, item.department,
            value(item.views), value(item.view_sessions), value(item.copies), value(item.prints),
            rate(item.consultation_rate), rate(item.action_rate),
            current.comparison ? delta(item.views, previous ?? 0) : '—',
        ].forEach((content, column) => row.append(node('td', column >= 4 ? 'numeric' : '', String(content))));
        tbody.append(row);
    });
    if (!filtered.length) {
        const row = node('tr');
        const cell = node('td', 'table-empty', 'No hay trámites que coincidan con los filtros.');
        cell.colSpan = 11;
        row.append(cell);
        tbody.append(row);
    }
    set('#table-count', `${value(filtered.length)} trámites`);
    set('#page-info', `${tablePage} / ${pageCount}`);
    document.getElementById('page-prev').disabled = tablePage <= 1;
    document.getElementById('page-next').disabled = tablePage >= pageCount;
}

function renderFunnel(data) {
    const list = document.getElementById('funnel');
    list.replaceChildren();
    const names = ['Acceso a la landing', 'Exploración del catálogo', 'Consulta de un trámite', 'Acción de interés'];
    data.funnel.forEach((count, index) => {
        const prior = index ? data.funnel[index - 1] : count;
        const overall = data.funnel[0] ? count / data.funnel[0] * 100 : null;
        const step = index ? (prior ? count / prior * 100 : null) : (count ? 100 : null);
        const item = node('li', `funnel-step step-${index}`);
        const heading = node('div', 'funnel-heading');
        heading.append(node('span', 'funnel-index', String(index + 1).padStart(2, '0')), node('strong', '', names[index]), node('b', '', value(count)));
        const track = node('div', 'funnel-track');
        const bar = node('span');
        bar.style.width = `${Math.max(4, overall ?? 0)}%`;
        track.append(bar);
        item.append(heading, track, node('p', '', `${rate(overall)} del acceso · ${rate(step)} de la etapa anterior${index ? ` · ${value(prior - count)} no avanzaron (${rate(step === null ? null : 100 - step)} de pérdida)` : ''}`));
        list.append(item);
    });
}

function render(data) {
    current = data;
    const metrics = data.metrics;
    ['visits', 'daily_average', 'duration_average', 'tramite_views', 'consultation_rate', 'actions'].forEach((key) => {
        const main = key === 'duration_average' ? duration(metrics[key]) : key === 'consultation_rate' ? rate(metrics[key]) : value(metrics[key]);
        set(`[data-kpi="${key}"]`, main);
        const before = data.comparison?.metrics[key];
        set(`[data-change="${key}"]`, data.comparison ? delta(metrics[key], before, key === 'consultation_rate') : '');
    });
    set('#duration-coverage', `Cobertura de medición: ${rate(metrics.duration_coverage)}`);
    set('#updated-at', new Intl.DateTimeFormat('es-MX', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'America/Mexico_City' }).format(new Date(data.updated_at)));
    set('#period-caption', `${data.period.from} a ${data.period.to} · Ciudad de México`);
    set('#visits-description', `Visitas por ${data.granularity === 'day' ? 'día' : data.granularity === 'week' ? 'semana' : 'mes'} · hora local.`);
    set('#peak-day', metrics.peak_day || 'Sin datos');
    set('#peak-day-value', value(metrics.peak_day_visits));
    set('#daily-average', value(metrics.daily_average));
    set('#peak-hour', metrics.peak_hour === null ? 'Sin datos' : `${String(metrics.peak_hour).padStart(2, '0')}:00 · ${value(metrics.peak_hour_visits)} visitas`);
    const windows = Array.from({ length: 21 }, (_, hour) => ({
        hour, total: data.hourly_visits.slice(hour, hour + 4).reduce((sum, count) => sum + count, 0),
    }));
    const busiestWindow = windows.sort((a, b) => b.total - a.total || a.hour - b.hour)[0];
    set('#peak-window', busiestWindow.total ? `${String(busiestWindow.hour).padStart(2, '0')}:00–${String(busiestWindow.hour + 4).padStart(2, '0')}:00 · ${value(busiestWindow.total)} visitas` : 'Sin datos');
    set('#duration-median', duration(metrics.duration_median));
    const durationPeak = Math.max(...data.duration_trend.filter((seconds) => seconds !== null), 0);
    set('#duration-peak', durationPeak ? `${data.labels[data.duration_trend.indexOf(durationPeak)]} · ${duration(durationPeak)}` : 'Sin datos');
    set('#consultation-detail', `${value(metrics.consulting_sessions)} con consulta · ${value(metrics.sessions - metrics.consulting_sessions)} sin consulta`);
    set('#device-total', value(metrics.visits));
    set('#consultation-center', rate(metrics.consultation_rate));
    set('#copies-total', `${value(metrics.copies)} operaciones exitosas`);
    set('#prints-total', `${value(metrics.prints)} activaciones de la función`);
    document.getElementById('empty-notice').hidden = metrics.visits !== 0;
    const legend = document.getElementById('device-legend');
    legend.replaceChildren();
    const names = { desktop: 'Computadora', mobile: 'Teléfono móvil', tablet: 'Tableta', unknown: 'Otros o desconocidos' };
    Object.entries(data.devices).forEach(([key, count]) => {
        const item = node('div', `device-${key}`);
        item.append(node('span', 'legend-dot'), node('span', '', names[key]), node('strong', '', `${value(count)} · ${rate(metrics.visits ? count / metrics.visits * 100 : 0)}`));
        legend.append(item);
    });
    const tramites = data.tramites;
    const total = metrics.tramite_views;
    renderRanking('top-services', tramites.slice(0, 5), total, data.comparison?.tramites);
    renderRanking('bottom-services', [...tramites].sort((a, b) => a.views - b.views || a.code.localeCompare(b.code)).slice(0, 5), total, data.comparison?.tramites);
    const departments = [...new Set(tramites.map((item) => item.department))].sort((a, b) => a.localeCompare(b, 'es-MX'));
    const select = document.getElementById('department-filter');
    const selected = select.value;
    select.replaceChildren(node('option', '', 'Todas'), ...departments.map((name) => {
        const option = node('option', '', name);
        option.value = name;
        return option;
    }));
    select.value = selected;
    renderTable();
    renderFunnel(data);
    renderCharts(data);
    document.getElementById('export-pdf').disabled = false;
}

function preparePrint() {
    if (!current || isPrinting) return;
    isPrinting = true;
    renderTable();
    const printDate = (date) => new Intl.DateTimeFormat('es-MX', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' }).format(new Date(`${date}T12:00:00Z`));
    const selectedPeriod = `${printDate(current.period.from)} al ${printDate(current.period.to)} · Ciudad de México`;
    set('#print-report-period', selectedPeriod);
    set('#print-report-comparison', current.comparison
        ? `Comparación: ${printDate(current.comparison.from)} al ${printDate(current.comparison.to)}`
        : 'Periodo sin comparación');
    set('#print-report-updated', `Datos consultados: ${document.getElementById('updated-at').textContent}`);
    for (const [id, chart] of charts) {
        chart.stop();
        const wide = document.getElementById(id).closest('.panel-wide');
        chart.resize(wide ? 980 : 470, wide ? (id === 'visits-chart' ? 245 : 235) : 200);
        chart.update('none');
    }
}

function restoreAfterPrint() {
    if (!isPrinting) return;
    isPrinting = false;
    renderTable();
    for (const chart of charts.values()) {
        chart.resize();
        chart.update('none');
    }
    document.getElementById('export-pdf').disabled = false;
}

async function load() {
    document.getElementById('export-pdf').disabled = true;
    if (period.value === 'custom') {
        const from = document.getElementById('date-from').value;
        const to = document.getElementById('date-to').value;
        const today = new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Mexico_City', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
        if (!from || !to || from > to || to > today) {
            status.textContent = 'Selecciona un rango válido sin fechas futuras.';
            status.classList.add('error');
            return;
        }
    }
    controller?.abort();
    controller = new AbortController();
    const id = ++requestId;
    const params = new URLSearchParams(new FormData(form));
    status.textContent = 'Actualizando estadísticas…';
    status.classList.remove('error');
    status.hidden = false;
    document.body.classList.add('loading');
    try {
        const response = await fetch(`${endpoint}?${params}`, { headers: { Accept: 'application/json' }, signal: controller.signal, credentials: 'same-origin' });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const data = await response.json();
        if (id !== requestId) return;
        render(data);
        status.textContent = 'Datos actualizados.';
        setTimeout(() => { if (id === requestId) status.hidden = true; }, 2400);
    } catch (error) {
        if (error.name === 'AbortError') return;
        status.textContent = 'No fue posible obtener las estadísticas. Intenta actualizar nuevamente.';
        status.classList.add('error');
        document.getElementById('export-pdf').disabled = !current;
    } finally {
        if (id === requestId) document.body.classList.remove('loading');
    }
}

period.addEventListener('change', () => {
    customDates.hidden = period.value !== 'custom';
    if (period.value !== 'custom') load();
});
form.addEventListener('change', (event) => { if (event.target !== period) load(); });
form.addEventListener('submit', (event) => { event.preventDefault(); load(); });
document.getElementById('refresh').addEventListener('click', load);
document.getElementById('export-pdf').addEventListener('click', () => {
    if (!current) return;
    window.print();
});
window.addEventListener('beforeprint', preparePrint);
window.addEventListener('afterprint', restoreAfterPrint);
document.getElementById('table-search').addEventListener('input', () => { tablePage = 1; renderTable(); });
document.getElementById('department-filter').addEventListener('change', () => { tablePage = 1; renderTable(); });
document.querySelectorAll('[data-sort]').forEach((button) => button.addEventListener('click', () => {
    sortAscending = sortKey === button.dataset.sort ? !sortAscending : false;
    sortKey = button.dataset.sort;
    tablePage = 1;
    renderTable();
}));
document.getElementById('page-prev').addEventListener('click', () => { tablePage--; renderTable(); });
document.getElementById('page-next').addEventListener('click', () => { tablePage++; renderTable(); });

if (!reducedMotion) {
    gsap.from('.page-heading', { opacity: 0, y: 18, duration: 0.65, ease: 'power2.out' });
    gsap.utils.toArray('.section').forEach((section) => {
        gsap.from(section, { opacity: 0, y: 22, duration: 0.6, ease: 'power2.out', scrollTrigger: { trigger: section, start: 'top 90%', once: true } });
    });
}
load();
