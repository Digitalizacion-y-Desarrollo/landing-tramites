<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#801330">
    <title>Estadísticas y analítica | Ventanilla de Atención a Connacionales</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/connacionales/images/logo-sin-fondo.png') }}">
    <meta name="statistics-endpoint" content="{{ route('admin.estadisticas.data') }}">
    @vite(['resources/css/admin/estadisticas.css', 'resources/js/admin/estadisticas.js'])
</head>
<body>
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <header class="admin-header">
        <div class="wrap header-content">
            <a class="identity" href="{{ route('connacionales.index') }}" aria-label="Ir a la Ventanilla de Atención a Connacionales">
                <img src="{{ asset('assets/connacionales/images/logo-sin-fondo.png') }}" alt="" width="58" height="48">
                <span><b>Ventanilla de Atención</b><small>a Connacionales · Nezahualcóyotl</small></span>
            </a>
            <span class="admin-tag">Panel administrativo</span>
        </div>
    </header>

    <main id="contenido" class="wrap">
        <header class="print-report-header">
            <div class="print-report-brand">
                <img src="{{ asset('assets/connacionales/images/logo-sin-fondo.png') }}" alt="" width="84" height="68">
                <div><span>Gobierno Municipal de Nezahualcóyotl</span><strong>Ventanilla de Atención a Connacionales</strong></div>
            </div>
            <div class="print-report-title">
                <p>INFORME EJECUTIVO · ANALÍTICA DIGITAL</p>
                <h1>Alcance e interés en trámites y servicios</h1>
                <span id="print-report-period">Periodo pendiente</span>
            </div>
            <div class="print-report-meta"><span id="print-report-comparison"></span><span id="print-report-updated"></span></div>
        </header>
        <section class="page-heading reveal" aria-labelledby="page-title">
            <div>
                <p class="eyebrow"><span class="eyebrow-line"></span> Inteligencia de servicio</p>
                <h1 id="page-title">Estadísticas <span>y analítica.</span></h1>
                <p>Monitorea el alcance de la plataforma y conoce el comportamiento de los ciudadanos al consultar los trámites y servicios.</p>
            </div>
            <div class="update-panel"><span class="update-label">Última consulta</span><strong id="updated-at">Pendiente</strong><button id="refresh" class="button primary" type="button">↻ &nbsp; Actualizar datos</button><button id="export-pdf" class="button export-button" type="button" disabled>↓ &nbsp; Exportar informe PDF</button><small>En el diálogo, selecciona «Guardar como PDF».</small></div>
        </section>

        <form id="filters" class="filter-panel reveal">
            <div class="filter-title"><span class="filter-icon" aria-hidden="true">◫</span><div><strong>Explora los datos</strong><small>Todos los indicadores responden al periodo seleccionado.</small></div></div>
            <div class="filter-controls">
                <label>Periodo <select name="period" id="period">
                    <option value="today">Hoy</option><option value="yesterday">Ayer</option>
                    <option value="7d">Últimos 7 días</option><option value="15d">Últimos 15 días</option>
                    <option value="30d" selected>Últimos 30 días</option><option value="month">Este mes</option>
                    <option value="previous_month">Mes anterior</option><option value="all">Desde el inicio</option>
                    <option value="custom">Rango personalizado</option>
                </select></label>
                <div id="custom-dates" class="custom-dates" hidden>
                    <label>Desde <input id="date-from" type="date" name="from" max="{{ now('America/Mexico_City')->toDateString() }}"></label>
                    <label>Hasta <input id="date-to" type="date" name="to" max="{{ now('America/Mexico_City')->toDateString() }}"></label>
                </div>
                <label class="compare-control"><input id="compare" name="compare" type="checkbox" value="1"><span>Comparar periodo anterior</span></label>
            </div>
        </form>
        <div id="status" class="status" role="status" aria-live="polite">Cargando estadísticas…</div>
        <div id="empty-notice" class="notice" hidden>Todavía no hay estadísticas para el periodo seleccionado.</div>

        <section class="section reveal" aria-labelledby="overview-title">
            <div class="section-heading"><div><p class="eyebrow">Panorama general</p><h2 id="overview-title">En cifras.</h2></div><p id="period-caption">Últimos 30 días · hora de Ciudad de México</p></div>
            <div class="kpi-grid">
                <article class="kpi"><span class="kpi-icon">◉</span><span class="kpi-label">Visitas totales <abbr title="Visualizaciones de la landing; una recarga cuenta como visita.">ⓘ</abbr></span><strong data-kpi="visits">—</strong><small data-change="visits"></small><p>Visualizaciones de la landing</p></article>
                <article class="kpi"><span class="kpi-icon">▦</span><span class="kpi-label">Promedio diario <abbr title="Visitas totales divididas entre todos los días del periodo, incluidos los días con cero visitas.">ⓘ</abbr></span><strong data-kpi="daily_average">—</strong><small data-change="daily_average"></small><p>Incluye días sin visitas</p></article>
                <article class="kpi"><span class="kpi-icon">◷</span><span class="kpi-label">Permanencia activa <abbr title="Estimación por intervalos visibles y con actividad reciente; excluye sesiones sin medición.">ⓘ</abbr></span><strong data-kpi="duration_average">—</strong><small data-change="duration_average"></small><p id="duration-coverage">Cobertura de medición: —</p></article>
                <article class="kpi"><span class="kpi-icon">▤</span><span class="kpi-label">Visualizaciones de trámites <abbr title="Aperturas del detalle de un trámite o servicio.">ⓘ</abbr></span><strong data-kpi="tramite_views">—</strong><small data-change="tramite_views"></small><p>Aperturas del detalle</p></article>
                <article class="kpi"><span class="kpi-icon">%</span><span class="kpi-label">Tasa de consulta <abbr title="Sesiones que consultaron al menos un trámite entre sesiones con acceso a la landing.">ⓘ</abbr></span><strong data-kpi="consultation_rate">—</strong><small data-change="consultation_rate"></small><p>Sesiones con al menos una consulta</p></article>
                <article class="kpi"><span class="kpi-icon">↗</span><span class="kpi-label">Acciones de interés <abbr title="Copiados exitosos y solicitudes de impresión; son acciones, no sesiones únicas.">ⓘ</abbr></span><strong data-kpi="actions">—</strong><small data-change="actions"></small><p>Copiados y solicitudes de impresión</p></article>
            </div>
        </section>

        <section class="section reveal" aria-labelledby="reach-title">
            <div class="section-heading"><div><p class="eyebrow">Comportamiento de navegación</p><h2 id="reach-title">Alcance de la plataforma.</h2><p>Conoce cómo y cuándo acceden los ciudadanos.</p></div></div>
            <div class="chart-grid">
                <article class="panel panel-wide"><div class="panel-head"><div><h3>Visitas a lo largo del tiempo</h3><p id="visits-description">Visitas agrupadas por fecha local.</p></div><span class="panel-symbol">⌁</span></div><div class="chart-box tall"><canvas id="visits-chart" role="img" aria-label="Visitas por periodo"></canvas></div><div class="insight-row"><span>Día o periodo más activo <b id="peak-day">—</b></span><span>Máximo <b id="peak-day-value">—</b></span><span>Promedio diario <b id="daily-average">—</b></span></div></article>
                <article class="panel"><div class="panel-head"><div><h3>Visitas por hora</h3><p>Hora local de Ciudad de México · 00:00–23:00</p></div><span class="panel-symbol">◷</span></div><div class="chart-box"><canvas id="hours-chart" role="img" aria-label="Visitas por hora local"></canvas></div><p class="panel-foot">Mayor actividad: <strong id="peak-hour">—</strong><br>Franja de cuatro horas más activa: <strong id="peak-window">—</strong></p></article>
                <article class="panel"><div class="panel-head"><div><h3>Dispositivos</h3><p>Clasificación técnica aproximada</p></div><span class="panel-symbol">▣</span></div><div class="chart-box compact"><canvas id="devices-chart" role="img" aria-label="Distribución de visitas por dispositivo"></canvas><div class="donut-center"><strong id="device-total">—</strong><small>visitas</small></div></div><div id="device-legend" class="device-legend"></div></article>
                <article class="panel"><div class="panel-head"><div><h3>Permanencia estimada</h3><p>Distribución de sesiones con medición</p></div><span class="panel-symbol">◴</span></div><div class="chart-box"><canvas id="duration-chart" role="img" aria-label="Sesiones por intervalo de permanencia activa"></canvas></div><p class="panel-foot">Mediana: <strong id="duration-median">—</strong></p></article>
                <article class="panel"><div class="panel-head"><div><h3>Sesiones con consulta</h3><p>Proporción del total de sesiones</p></div><span class="panel-symbol">%</span></div><div class="chart-box compact"><canvas id="consultation-chart" role="img" aria-label="Sesiones con y sin consulta de trámites"></canvas><div class="donut-center"><strong id="consultation-center">—</strong><small>de sesiones</small></div></div><p class="panel-foot" id="consultation-detail">—</p></article>
                <article class="panel"><div class="panel-head"><div><h3>Evolución de permanencia</h3><p>Promedio estimado por periodo · segundos</p></div></div><div class="chart-box"><canvas id="duration-trend-chart" role="img" aria-label="Tiempo activo promedio por periodo"></canvas></div><p class="panel-foot">Periodo con mayor permanencia: <strong id="duration-peak">—</strong></p></article>
                <article class="panel"><div class="panel-head"><div><h3>Evolución de consulta</h3><p>Tasa de sesiones con consulta por periodo</p></div></div><div class="chart-box"><canvas id="consultation-trend-chart" role="img" aria-label="Tasa de consulta por periodo"></canvas></div></article>
            </div>
        </section>

        <section class="section reveal" aria-labelledby="services-title">
            <div class="section-heading"><div><p class="eyebrow">Interés ciudadano</p><h2 id="services-title">Trámites y servicios.</h2><p>Visualizaciones y acciones sobre los trámites activos del catálogo.</p></div></div>
            <div class="chart-grid">
                <article class="panel panel-wide"><div class="panel-head"><div><h3>Visualizaciones por trámite</h3><p>Aperturas efectivas del detalle; incluye los trámites sin consultas.</p></div></div><div class="chart-box services"><canvas id="services-chart" role="img" aria-label="Visualizaciones por trámite"></canvas></div></article>
                <article class="panel"><div class="panel-head"><div><h3>Copiados exitosos</h3><p id="copies-total">—</p></div></div><div class="chart-box"><canvas id="copies-chart" role="img" aria-label="Copiados de información por trámite"></canvas></div></article>
                <article class="panel"><div class="panel-head"><div><h3>Solicitudes de impresión</h3><p id="prints-total">—</p></div></div><div class="chart-box"><canvas id="prints-chart" role="img" aria-label="Solicitudes de impresión por trámite"></canvas></div></article>
                <article class="panel panel-wide"><div class="panel-head"><div><h3>Tendencia de copiados</h3><p>Operaciones exitosas a lo largo del periodo</p></div></div><div class="chart-box"><canvas id="copies-trend-chart" role="img" aria-label="Copiados exitosos por periodo"></canvas></div></article>
                <article class="panel"><div class="panel-head"><div><h3>Más consultados</h3><p>Primeros cinco por visualizaciones</p></div></div><ol id="top-services" class="ranking"></ol></article>
                <article class="panel"><div class="panel-head"><div><h3>Menos consultados</h3><p>Incluye servicios con cero visualizaciones</p></div></div><ol id="bottom-services" class="ranking"></ol></article>
            </div>
        </section>

        <section class="section reveal" aria-labelledby="table-title">
            <div class="section-heading"><div><p class="eyebrow">Detalle del catálogo</p><h2 id="table-title">Todas las métricas.</h2></div></div>
            <div class="panel table-panel">
                <div class="table-toolbar"><label>Buscar trámite <input id="table-search" type="search" placeholder="Nombre, homoclave o dependencia"></label><label>Dependencia <select id="department-filter"><option value="">Todas</option></select></label><span id="table-count" aria-live="polite"></span></div>
                <div class="table-scroll"><table><thead><tr>
                    <th scope="col">#</th><th scope="col">Homoclave</th><th scope="col">Trámite o servicio</th><th scope="col">Dependencia</th>
                    <th scope="col"><button data-sort="views">Visualizaciones ↕</button></th>
                    <th scope="col"><button data-sort="view_sessions">Sesiones con consulta ↕</button></th>
                    <th scope="col"><button data-sort="copies">Copiados ↕</button></th>
                    <th scope="col"><button data-sort="prints">Solicitudes de impresión ↕</button></th>
                    <th scope="col"><button data-sort="consultation_rate" title="Sesiones que consultaron este trámite entre todas las sesiones">Tasa de consulta ↕</button></th>
                    <th scope="col"><button data-sort="action_rate" title="Sesiones que copiaron o imprimieron entre sesiones que consultaron el trámite">Tasa de acción ↕</button></th>
                    <th scope="col">Tendencia</th>
                </tr></thead><tbody id="service-rows"></tbody></table></div>
                <div class="table-pagination"><button id="page-prev" type="button">← Anterior</button><span id="page-info"></span><button id="page-next" type="button">Siguiente →</button></div>
                <p class="table-note">Una sesión puede consultar varios trámites; sus tasas individuales no suman necesariamente 100 %.</p>
            </div>
        </section>

        <section class="section reveal" aria-labelledby="funnel-title">
            <div class="section-heading"><div><p class="eyebrow">Recorrido digital</p><h2 id="funnel-title">Embudo de atención digital.</h2><p>Sesiones distintas que avanzaron por cada etapa en orden cronológico.</p></div></div>
            <div class="panel funnel-panel"><ol id="funnel" class="funnel"></ol><p class="funnel-note">Este embudo representa interacciones digitales con la plataforma. No mide solicitudes presentadas, atenciones presenciales ni trámites concluidos.</p></div>
        </section>
        <aside class="methodology"><strong>Acerca de estos datos</strong><p>Los horarios se agrupan en America/Mexico_City y los eventos se almacenan en UTC. La permanencia es una estimación de tiempo activo en pestañas visibles; la cobertura excluye sesiones sin medición. Puede haber eventos perdidos por conectividad o bloqueadores. Las solicitudes de impresión no confirman una impresión física. La analítica inicia desde la habilitación de este módulo y no representa personas únicas.</p></aside>
    </main>
    <footer class="admin-footer"><div class="wrap">Ventanilla de Atención a Connacionales · Nezahualcóyotl <span>Estadísticas administrativas</span></div></footer>
</body>
</html>
