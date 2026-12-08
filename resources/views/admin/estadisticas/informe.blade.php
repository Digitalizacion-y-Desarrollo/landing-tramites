<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#801330">
    <title>Informe de analítica digital · {{ $analisis['period_label'] }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/connacionales/images/logo-sin-fondo.png') }}">
    <script>window.informeDatos = {{ Illuminate\Support\Js::from($datos) }};</script>
    @vite(['resources/css/admin/informe.css', 'resources/js/admin/informe.js'])
</head>
<body>
    <a class="skip-link" href="#informe">Saltar al informe</a>
    <nav class="report-toolbar" aria-label="Acciones del informe">
        <a href="{{ route('admin.estadisticas.index') }}">← Volver a estadísticas</a>
        <span>Informe de analítica digital</span>
        <button type="button" id="print-report">Guardar como PDF / imprimir</button>
    </nav>

    <main id="informe" class="report">
        <section class="cover sheet" aria-labelledby="cover-title">
            <div class="cover-brand">
                <img src="{{ asset('assets/connacionales/images/logo-sin-fondo.png') }}" alt="Gobierno Municipal de Nezahualcóyotl" width="110" height="90">
                <div><span>Gobierno Municipal de Nezahualcóyotl</span><strong>Ventanilla de Atención a Connacionales</strong></div>
            </div>
            <div class="cover-rule"></div>
            <p class="kicker">Informe administrativo · Analítica digital</p>
            <h1 id="cover-title">Alcance e interés en<br><span>trámites y servicios</span></h1>
            <p class="cover-intro">Análisis del uso de la plataforma «Vuelves a Neza, estamos contigo» y de la interacción con el catálogo de atención.</p>
            <div class="cover-period">
                <div><span>Periodo analizado</span><strong>{{ $analisis['period_label'] }}</strong></div>
                <div><span>Zona horaria</span><strong>Ciudad de México</strong></div>
                <div><span>Datos consultados</span><strong>{{ $analisis['updated_label'] }}</strong></div>
            </div>
            @if ($analisis['comparison_label'])
                <p class="cover-comparison">Comparado con el periodo equivalente: {{ $analisis['comparison_label'] }}.</p>
            @endif
            <p class="cover-foot">Documento generado con datos registrados por la plataforma. Las cifras describen interacciones digitales, no personas únicas ni trámites concluidos.</p>
        </section>

        <section class="sheet report-section" aria-labelledby="summary-title">
            <div class="section-number">01 / PANORAMA GENERAL</div>
            <h2 id="summary-title">Resumen ejecutivo</h2>
            <p class="section-lead">Una lectura rápida del alcance y del interés observado durante el periodo seleccionado.</p>
            <div class="summary-grid">
                <div class="summary-stat"><span>Visualizaciones de la landing</span><strong>{{ number_format($datos['metrics']['visits'], 0, ',', '.') }}</strong><small>Una recarga real puede sumar otra visualización.</small></div>
                <div class="summary-stat"><span>Sesiones de navegación</span><strong>{{ number_format($datos['metrics']['sessions'], 0, ',', '.') }}</strong><small>Identificadores seudónimos, no personas únicas.</small></div>
                <div class="summary-stat"><span>Tasa de consulta</span><strong>{{ $datos['metrics']['consultation_rate'] === null ? 'Sin datos' : number_format($datos['metrics']['consultation_rate'], 1, ',', '.').' %' }}</strong><small>Sesiones con al menos una consulta / sesiones con acceso.</small></div>
            </div>
            <h3>Hallazgos del periodo</h3>
            <ol class="finding-list">
                @foreach ($analisis['summary'] as $texto)
                    <li>{{ $texto }}</li>
                @endforeach
            </ol>
            @if ($datos['comparison'])
                <div class="comparison-note">
                    <strong>Frente al periodo anterior</strong>
                    <p>Visitas: {{ $analisis['visit_change'] }}. Tasa de consulta: {{ $analisis['consultation_change'] }}.</p>
                    <small>Las tasas se comparan en puntos porcentuales. Cuando la base anterior es cero, no se calcula variación.</small>
                </div>
            @endif
            <div class="definition-strip"><strong>Cómo leer este informe</strong><p>«Visitas» cuenta aperturas de la landing. «Sesiones» agrupa interacciones durante una ventana de actividad. «Visualizaciones de trámites» cuenta aperturas del detalle. Una sesión puede contener varias visitas y varias consultas.</p></div>
        </section>

        <section class="sheet report-section" aria-labelledby="reach-title">
            <div class="section-number">02 / ALCANCE DE LA PLATAFORMA</div>
            <h2 id="reach-title">Cuándo y cómo se utilizó</h2>
            <p class="section-lead">Las series se agrupan en la zona horaria de Ciudad de México. Los días sin visitas se muestran con cero.</p>
            <div class="analysis-callout">
                <strong>{{ number_format($datos['metrics']['visits'], 0, ',', '.') }} visitas en el periodo</strong>
                <p>Promedio diario: {{ number_format($datos['metrics']['daily_average'], 1, ',', '.') }}. @if ($datos['metrics']['peak_day']) El periodo con más actividad fue {{ $datos['metrics']['peak_day'] }}, con {{ number_format($datos['metrics']['peak_day_visits'], 0, ',', '.') }} visitas. @else No hubo un día con actividad registrada. @endif</p>
            </div>
            <figure class="report-chart wide">
                <figcaption><strong>Evolución de visitas</strong><span>Visualizaciones por {{ $datos['granularity'] === 'day' ? 'día' : ($datos['granularity'] === 'week' ? 'semana' : 'mes') }}@if ($datos['comparison']) y periodo anterior equivalente @endif.</span></figcaption>
                <div class="canvas-wrap"><canvas id="report-visits" role="img" aria-label="Gráfica de visitas a lo largo del periodo"></canvas></div>
            </figure>
            <div class="two-column">
                <figure class="report-chart">
                    <figcaption><strong>Distribución por hora</strong><span>Total de visitas registradas en cada hora local.</span></figcaption>
                    <div class="canvas-wrap small"><canvas id="report-hours" role="img" aria-label="Gráfica de visitas por hora"></canvas></div>
                </figure>
                <div class="explanation-card">
                    <h3>Momento de mayor actividad</h3>
                    <p>@if ($datos['metrics']['peak_hour'] !== null) La hora con más visitas fue {{ sprintf('%02d:00', $datos['metrics']['peak_hour']) }}, con {{ number_format($datos['metrics']['peak_hour_visits'], 0, ',', '.') }} registros. @else No se registraron visitas por hora en este periodo. @endif</p>
                    <p>@if ($analisis['peak_window']) La franja continua de cuatro horas con mayor actividad fue {{ $analisis['peak_window'] }}, con {{ number_format($analisis['peak_window_count'], 0, ',', '.') }} visitas. @else No hay una franja horaria predominante. @endif</p>
                    <small>Son conteos por hora, no promedios horarios.</small>
                </div>
            </div>
        </section>

        <section class="sheet report-section" aria-labelledby="quality-title">
            <div class="section-number">03 / CALIDAD DE LA VISITA</div>
            <h2 id="quality-title">Dispositivos y permanencia</h2>
            <div class="two-column">
                <figure class="report-chart">
                    <figcaption><strong>Tipo de dispositivo</strong><span>Clasificación aproximada del agente de usuario.</span></figcaption>
                    <div class="canvas-wrap donut"><canvas id="report-devices" role="img" aria-label="Distribución de visitas por dispositivo"></canvas></div>
                </figure>
                <div class="explanation-card">
                    <h3>Distribución de accesos</h3>
                    <table class="compact-table"><thead><tr><th>Dispositivo</th><th>Visitas</th><th>Porcentaje</th></tr></thead><tbody>
                        @foreach ($analisis['devices'] as $dispositivo)
                            <tr><td>{{ $dispositivo['name'] }}</td><td class="num">{{ number_format($dispositivo['count'], 0, ',', '.') }}</td><td class="num">{{ $dispositivo['percentage'] === null ? 'Sin datos' : number_format($dispositivo['percentage'], 1, ',', '.').' %' }}</td></tr>
                        @endforeach
                    </tbody></table>
                    <small>Los dispositivos desconocidos se conservan en una categoría propia.</small>
                </div>
            </div>
            <div class="analysis-callout">
                <strong>Permanencia activa estimada</strong>
                <p>Promedio: {{ $datos['metrics']['duration_average'] === null ? 'Sin datos' : number_format($datos['metrics']['duration_average'], 0, ',', '.').' s' }} · Mediana: {{ $datos['metrics']['duration_median'] === null ? 'Sin datos' : number_format($datos['metrics']['duration_median'], 0, ',', '.').' s' }} · Cobertura: {{ $datos['metrics']['duration_coverage'] === null ? 'Sin datos' : number_format($datos['metrics']['duration_coverage'], 1, ',', '.').' %' }} de las sesiones.</p>
            </div>
            <figure class="report-chart wide">
                <figcaption><strong>Distribución del tiempo activo</strong><span>Solo incluye sesiones para las que fue posible estimar una duración.</span></figcaption>
                <div class="canvas-wrap small"><canvas id="report-duration" role="img" aria-label="Distribución de sesiones por tiempo activo estimado"></canvas></div>
            </figure>
            <table class="compact-table"><thead><tr><th>Intervalo de permanencia</th><th>Sesiones medidas</th></tr></thead><tbody>
                @foreach ($analisis['duration_ranges'] as $rango => $cantidad)
                    <tr><td>{{ $rango }}</td><td class="num">{{ number_format($cantidad, 0, ',', '.') }}</td></tr>
                @endforeach
            </tbody></table>
            <p class="method-note">La permanencia se estima a partir de intervalos de actividad en pestañas visibles. No mide atención humana exacta; las sesiones sin medición quedan fuera del promedio y la mediana.</p>
        </section>

        <section class="sheet report-section" aria-labelledby="interest-title">
            <div class="section-number">04 / INTERÉS EN TRÁMITES Y SERVICIOS</div>
            <h2 id="interest-title">Qué información se consultó</h2>
            <p class="section-lead">Cada visualización representa una apertura efectiva del detalle. Se incluyen los trámites activos con cero consultas.</p>
            <div class="metric-line">
                <div><span>Aperturas de detalles</span><strong>{{ number_format($datos['metrics']['tramite_views'], 0, ',', '.') }}</strong></div>
                <div><span>Sesiones con consulta</span><strong>{{ number_format($datos['metrics']['consulting_sessions'], 0, ',', '.') }}</strong></div>
                <div><span>Tasa de consulta</span><strong>{{ $datos['metrics']['consultation_rate'] === null ? 'Sin datos' : number_format($datos['metrics']['consultation_rate'], 1, ',', '.').' %' }}</strong></div>
            </div>
            <figure class="report-chart wide">
                <figcaption><strong>Visualizaciones por trámite</strong><span>El orden muestra el interés relativo dentro del catálogo activo.</span></figcaption>
                <div class="canvas-wrap services"><canvas id="report-services" role="img" aria-label="Visualizaciones por trámite o servicio"></canvas></div>
            </figure>
            <div class="two-column">
                <div class="explanation-card">
                    <h3>Más consultados</h3>
                    <ol class="service-list">
                        @foreach ($analisis['top'] as $tramite)
                            <li><span>{{ $tramite['name'] }}<small>{{ $tramite['code'] }} · {{ $tramite['department'] }}</small></span><strong>{{ number_format($tramite['views'], 0, ',', '.') }}</strong></li>
                        @endforeach
                    </ol>
                </div>
                <div class="explanation-card">
                    <h3>Menos consultados</h3>
                    <ol class="service-list">
                        @foreach ($analisis['bottom'] as $tramite)
                            <li><span>{{ $tramite['name'] }}<small>{{ $tramite['code'] }} · {{ $tramite['department'] }}</small></span><strong>{{ number_format($tramite['views'], 0, ',', '.') }}</strong></li>
                        @endforeach
                    </ol>
                </div>
            </div>
            <p class="method-note">Un valor bajo indica únicamente menor consulta digital durante este periodo; no mide la importancia administrativa del trámite.</p>
        </section>

        <section class="sheet report-section" aria-labelledby="actions-title">
            <div class="section-number">05 / ACCIONES SOBRE LA INFORMACIÓN</div>
            <h2 id="actions-title">Copiados y solicitudes de impresión</h2>
            <p class="section-lead">Estas acciones muestran interés en conservar o compartir la información del trámite. No equivalen a trámites iniciados o concluidos.</p>
            <div class="metric-line">
                <div><span>Copiados exitosos</span><strong>{{ number_format($datos['metrics']['copies'], 0, ',', '.') }}</strong></div>
                <div><span>Solicitudes de impresión</span><strong>{{ number_format($datos['metrics']['prints'], 0, ',', '.') }}</strong></div>
                <div><span>Acciones totales</span><strong>{{ number_format($datos['metrics']['actions'], 0, ',', '.') }}</strong></div>
            </div>
            <figure class="report-chart wide">
                <figcaption><strong>Acciones por trámite</strong><span>Copiados confirmados por el navegador y activaciones del diálogo de impresión.</span></figcaption>
                <div class="canvas-wrap services"><canvas id="report-actions" role="img" aria-label="Copiados y solicitudes de impresión por trámite"></canvas></div>
            </figure>
            <div class="two-column">
                <div class="explanation-card"><h3>Mayor número de copiados</h3><p>{{ $analisis['most_copied'] ? $analisis['most_copied']['name'].' · '.number_format($analisis['most_copied']['copies'], 0, ',', '.').' copiados' : 'Sin copiados registrados.' }}</p></div>
                <div class="explanation-card"><h3>Mayor número de solicitudes de impresión</h3><p>{{ $analisis['most_printed'] ? $analisis['most_printed']['name'].' · '.number_format($analisis['most_printed']['prints'], 0, ',', '.').' solicitudes' : 'Sin solicitudes registradas.' }}</p></div>
            </div>
            <p class="method-note">La plataforma no puede confirmar si una impresión se completó físicamente o si se canceló en el navegador.</p>
        </section>

        <section class="sheet report-section" aria-labelledby="funnel-title">
            <div class="section-number">06 / RECORRIDO DIGITAL</div>
            <h2 id="funnel-title">Embudo de atención digital</h2>
            <p class="section-lead">Cada etapa cuenta sesiones distintas que completaron las etapas anteriores en orden cronológico.</p>
            <div class="funnel-figure">
                @foreach ($analisis['funnel'] as $indice => $etapa)
                    <div class="funnel-stage stage-{{ $indice }}">
                        <div class="funnel-label"><span>0{{ $indice + 1 }} · {{ $etapa['name'] }}</span><strong>{{ number_format($etapa['count'], 0, ',', '.') }}</strong></div>
                        <div class="funnel-track"><span style="width: {{ max(2, $etapa['overall'] ?? 0) }}%"></span></div>
                    </div>
                @endforeach
            </div>
            <table class="compact-table funnel-table"><thead><tr><th>Etapa</th><th>Sesiones</th><th>Del acceso</th><th>Conversión de etapa</th><th>No avanzaron</th><th>Pérdida</th></tr></thead><tbody>
                @foreach ($analisis['funnel'] as $etapa)
                    <tr><td>{{ $etapa['name'] }}</td><td class="num">{{ number_format($etapa['count'], 0, ',', '.') }}</td><td class="num">{{ $etapa['overall'] === null ? 'Sin datos' : number_format($etapa['overall'], 1, ',', '.').' %' }}</td><td class="num">{{ $etapa['step'] === null ? 'Sin datos' : number_format($etapa['step'], 1, ',', '.').' %' }}</td><td class="num">{{ $etapa['lost'] === null ? '—' : number_format($etapa['lost'], 0, ',', '.') }}</td><td class="num">{{ $etapa['loss_rate'] === null ? '—' : number_format($etapa['loss_rate'], 1, ',', '.').' %' }}</td></tr>
                @endforeach
            </tbody></table>
            <div class="definition-strip"><strong>Interpretación</strong><p>La conversión entre etapas divide las sesiones de una etapa entre las de la etapa anterior. La conversión acumulada utiliza como base las sesiones con acceso a la landing. Ninguna etapa suma clics repetidos de una misma sesión.</p></div>
            <p class="method-note">Este embudo representa interacciones digitales. No mide solicitudes presentadas, atenciones presenciales ni trámites concluidos.</p>
        </section>

        <section class="sheet report-section" aria-labelledby="detail-title">
            <div class="section-number">07 / ANEXO DE DATOS</div>
            <h2 id="detail-title">Detalle por trámite y serie temporal</h2>
            <p class="section-lead">Datos que respaldan las gráficas y permiten revisar cada trámite del catálogo activo.</p>
            <h3>Consultas por trámite</h3>
            <table class="compact-table detail-table"><thead><tr><th>Homoclave y trámite</th><th>Dependencia</th><th>Vistas</th><th>Sesiones</th><th>Participación</th><th>Tasa de consulta</th></tr></thead><tbody>
                @foreach ($analisis['services'] as $tramite)
                    <tr><td><strong>{{ $tramite['code'] }}</strong><br>{{ $tramite['name'] }}</td><td>{{ $tramite['department'] }}</td><td class="num">{{ number_format($tramite['views'], 0, ',', '.') }}</td><td class="num">{{ number_format($tramite['view_sessions'], 0, ',', '.') }}</td><td class="num">{{ $tramite['share'] === null ? 'Sin datos' : number_format($tramite['share'], 1, ',', '.').' %' }}</td><td class="num">{{ $tramite['consultation_rate'] === null ? 'Sin datos' : number_format($tramite['consultation_rate'], 1, ',', '.').' %' }}</td></tr>
                @endforeach
            </tbody></table>
            <h3>Acciones y respuesta por trámite</h3>
            <table class="compact-table detail-table"><thead><tr><th>Homoclave</th><th>Copiados</th><th>Solicitudes de impresión</th><th>Tasa de acción</th><th>Visualizaciones anteriores</th><th>Variación</th></tr></thead><tbody>
                @foreach ($analisis['services'] as $tramite)
                    <tr><td>{{ $tramite['code'] }}</td><td class="num">{{ number_format($tramite['copies'], 0, ',', '.') }}</td><td class="num">{{ number_format($tramite['prints'], 0, ',', '.') }}</td><td class="num">{{ $tramite['action_rate'] === null ? 'Sin datos' : number_format($tramite['action_rate'], 1, ',', '.').' %' }}</td><td class="num">{{ $datos['comparison'] ? number_format($tramite['previous_views'] ?? 0, 0, ',', '.') : '—' }}</td><td class="num">{{ $datos['comparison'] ? ($tramite['change'] === null ? 'Sin base' : number_format($tramite['change'], 1, ',', '.').' %') : '—' }}</td></tr>
                @endforeach
            </tbody></table>
            <p class="method-note">La tasa de consulta por trámite divide las sesiones que lo abrieron entre todas las sesiones. La tasa de acción divide las sesiones que copiaron o solicitaron imprimir entre las sesiones que consultaron ese trámite. Las tasas individuales pueden sumar más de 100 % porque una sesión puede consultar varios trámites.</p>
            <h3>Serie de visitas</h3>
            @php($serie = array_chunk($datos['daily_visits'], (int) ceil(count($datos['daily_visits']) / 2), true))
            <table class="compact-table series-table"><thead><tr><th>{{ $datos['granularity'] === 'day' ? 'Fecha' : ($datos['granularity'] === 'week' ? 'Semana de inicio' : 'Mes') }}</th><th>Visitas</th><th>Fecha</th><th>Visitas</th></tr></thead><tbody>
                @foreach ($serie[0] as $fecha => $cantidad)
                    @php($fechaParalela = array_keys($serie[1] ?? [])[$loop->index] ?? null)
                    <tr><td>{{ $fecha }}</td><td class="num">{{ number_format($cantidad, 0, ',', '.') }}</td><td>{{ $fechaParalela ?? '—' }}</td><td class="num">{{ $fechaParalela === null ? '—' : number_format($serie[1][$fechaParalela], 0, ',', '.') }}</td></tr>
                @endforeach
            </tbody></table>
            <h3>Detalle horario</h3>
            <table class="compact-table hours-table"><thead><tr><th>Hora</th><th>Visitas</th><th>Participación</th><th>Hora</th><th>Visitas</th><th>Participación</th></tr></thead><tbody>
                @for ($i = 0; $i < 12; $i++)
                    <tr>
                        @foreach ([$analisis['hours'][$i], $analisis['hours'][$i + 12]] as $hora)
                            <td>{{ $hora['label'] }}</td><td class="num">{{ number_format($hora['count'], 0, ',', '.') }}</td><td class="num">{{ $hora['percentage'] === null ? 'Sin datos' : number_format($hora['percentage'], 1, ',', '.').' %' }}</td>
                        @endforeach
                    </tr>
                @endfor
            </tbody></table>
        </section>

        <section class="sheet report-section methodology-section" aria-labelledby="method-title">
            <div class="section-number">08 / NOTAS METODOLÓGICAS</div>
            <h2 id="method-title">Definiciones y límites</h2>
            <dl class="method-list">
                <div><dt>Fuente</dt><dd>Eventos generados por la landing de la Ventanilla de Atención a Connacionales durante el periodo indicado. No se agregan datos ficticios.</dd></div>
                <div><dt>Zona horaria</dt><dd>Los eventos se almacenan en UTC y se presentan agrupados en America/Mexico_City.</dd></div>
                <div><dt>Visitas y sesiones</dt><dd>Una visita es una visualización de la landing. Una sesión es un identificador aleatorio de navegación con expiración aproximada de 30 minutos de inactividad. No equivale a una persona identificada.</dd></div>
                <div><dt>Consulta y acciones</dt><dd>Una consulta es la apertura efectiva del detalle. El copiado se cuenta tras una operación exitosa; la solicitud de impresión se cuenta al activar esa función.</dd></div>
                <div><dt>Permanencia activa</dt><dd>Es una estimación basada en intervalos de actividad y visibilidad de la pestaña. Las sesiones sin duración medible se excluyen del promedio y de la mediana.</dd></div>
                <div><dt>Integridad de la medición</dt><dd>La conectividad, la configuración del navegador, bloqueadores y cierres abruptos pueden causar pérdida de eventos. Se excluye razonablemente el tráfico automatizado y administrativo.</dd></div>
                <div><dt>Privacidad</dt><dd>Las tablas de analítica no almacenan nombre, correo, CURP, domicilio, contenido copiado ni dirección IP completa del visitante.</dd></div>
            </dl>
            <p class="method-final">Este informe sirve para observar el uso digital de la plataforma y apoyar decisiones de comunicación y servicio. Debe interpretarse junto con otras fuentes institucionales cuando se evalúen resultados de atención ciudadana.</p>
        </section>
    </main>
</body>
</html>
