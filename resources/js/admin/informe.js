import Chart from 'chart.js/auto';

const data = window.informeDatos;
const colors = { wine: '#801330', dark: '#490d20', gold: '#b38b32', blue: '#344b63', green: '#07583f', muted: '#64748b', grid: '#e8e3de' };
const charts = [];

Chart.defaults.font.family = 'Arial, sans-serif';
Chart.defaults.font.size = 11;
Chart.defaults.color = colors.muted;
Chart.defaults.animation = false;
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.tooltip.backgroundColor = colors.dark;
Chart.defaults.plugins.tooltip.padding = 10;

const scales = (horizontal = false) => ({
    x: { beginAtZero: horizontal, grid: { color: colors.grid }, ticks: { precision: 0, maxRotation: 0, autoSkip: true } },
    y: { beginAtZero: !horizontal, grid: { color: horizontal ? 'transparent' : colors.grid }, ticks: { precision: 0 } },
});
const create = (id, type, labels, datasets, options = {}) => {
    const chart = new Chart(document.getElementById(id), {
        type,
        data: { labels, datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            plugins: { legend: { display: datasets.length > 1, position: 'bottom' } },
            ...options,
        },
    });
    charts.push(chart);
};

create('report-visits', 'line', data.labels, [
    { label: 'Periodo analizado', data: Object.values(data.daily_visits), borderColor: colors.wine, backgroundColor: 'rgba(128,19,48,.08)', fill: true, tension: .25, pointRadius: 2, borderWidth: 2 },
    ...(data.comparison ? [{ label: 'Periodo anterior', data: data.comparison.daily_visits, borderColor: colors.gold, borderDash: [5, 4], tension: .25, pointRadius: 1, borderWidth: 2 }] : []),
], { scales: scales() });

create('report-hours', 'bar', Array.from({ length: 24 }, (_, hour) => `${String(hour).padStart(2, '0')}:00`), [
    { label: 'Visitas', data: data.hourly_visits, backgroundColor: data.hourly_visits.map((_, index) => index === data.metrics.peak_hour ? colors.gold : colors.wine), borderRadius: 3 },
], { scales: scales() });

create('report-devices', 'doughnut', ['Computadora', 'Teléfono móvil', 'Tableta', 'Otros o desconocidos'], [
    { label: 'Visitas', data: Object.values(data.devices), backgroundColor: [colors.wine, colors.gold, colors.blue, colors.muted], borderWidth: 0 },
], { cutout: '68%', plugins: { legend: { display: true, position: 'bottom' } } });

create('report-duration', 'bar', ['< 10 s', '10–29 s', '30–59 s', '1–3 min', '3–5 min', '5 min o más'], [
    { label: 'Sesiones medidas', data: data.duration_buckets, backgroundColor: colors.blue, borderRadius: 3 },
], { scales: scales() });

const services = data.tramites;
const shortLabels = services.map((item) => item.name.length > 34 ? `${item.name.slice(0, 31)}…` : item.name);
const serviceHeight = Math.max(245, services.length * 35);
for (const id of ['report-services', 'report-actions']) {
    document.getElementById(id).parentElement.style.height = `${serviceHeight}px`;
}
create('report-services', 'bar', shortLabels, [
    { label: 'Aperturas', data: services.map((item) => item.views), backgroundColor: colors.wine, borderRadius: 3 },
], { indexAxis: 'y', scales: scales(true), plugins: { tooltip: { callbacks: { title: (items) => services[items[0].dataIndex]?.name ?? '' } } } });
create('report-actions', 'bar', shortLabels, [
    { label: 'Copiados exitosos', data: services.map((item) => item.copies), backgroundColor: colors.gold, borderRadius: 3 },
    { label: 'Solicitudes de impresión', data: services.map((item) => item.prints), backgroundColor: colors.blue, borderRadius: 3 },
], { indexAxis: 'y', scales: scales(true), plugins: { legend: { display: true, position: 'bottom' }, tooltip: { callbacks: { title: (items) => services[items[0].dataIndex]?.name ?? '' } } } });

const printButton = document.getElementById('print-report');
printButton.addEventListener('click', () => window.print());

window.addEventListener('beforeprint', () => {
    for (const chart of charts) {
        chart.stop();
        const full = chart.canvas.closest('.report-chart.wide');
        const height = chart.canvas.closest('.canvas-wrap.services') ? 290 : (full ? 250 : 185);
        chart.resize(full ? 640 : 300, height);
        chart.update('none');
    }
});
window.addEventListener('afterprint', () => {
    for (const chart of charts) {
        chart.resize();
        chart.update('none');
    }
});

