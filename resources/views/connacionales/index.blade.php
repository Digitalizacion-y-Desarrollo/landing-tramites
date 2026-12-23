<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#801330">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Consulta los trámites y servicios de la Ventanilla de Atención a Connacionales de Nezahualcóyotl. Conoce las dependencias responsables, requisitos y modalidades de atención.">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Volver a Neza es volver a casa. | Atención a Connacionales">
    <meta property="og:description" content="Conoce los trámites y servicios disponibles para connacionales en Nezahualcóyotl.">
    <title>Volver a Neza es volver a casa. | Atención a Connacionales</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/connacionales/images/logo-sin-fondo.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/connacionales/css/landing.css') }}?v={{ filemtime(public_path('assets/connacionales/css/landing.css')) }}">
    <script>window.connacionalesCatalog = {{ Illuminate\Support\Js::from($servicios->all()) }}; window.connacionalesCategories = {{ Illuminate\Support\Js::from($categorias->pluck('nombre', 'clave')) }};</script>
    <script src="{{ asset('assets/connacionales/js/vendor/gsap.min.js') }}" defer></script>
    <script src="{{ asset('assets/connacionales/js/vendor/ScrollTrigger.min.js') }}" defer></script>
    <script src="{{ asset('assets/connacionales/js/landing.js') }}?v={{ filemtime(public_path('assets/connacionales/js/landing.js')) }}" defer></script>
    <script src="{{ asset('assets/connacionales/js/analytics.js') }}?v={{ filemtime(public_path('assets/connacionales/js/analytics.js')) }}" defer></script>
    <script src="{{ asset('assets/connacionales/js/animations.js') }}" defer></script>
    <script src="{{ asset('assets/connacionales/js/carousel.js') }}?v={{ filemtime(public_path('assets/connacionales/js/carousel.js')) }}" defer></script>
</head>
<body id="inicio">
    <svg class="svg-library" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <symbol id="icon-arrow" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></symbol>
        <symbol id="icon-search" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></symbol>
        <symbol id="icon-heart" viewBox="0 0 24 24"><path d="M20.5 5.5a5.4 5.4 0 0 0-7.6 0l-.9.9-.9-.9a5.4 5.4 0 0 0-7.6 7.6L12 21l8.5-7.9a5.4 5.4 0 0 0 0-7.6Z"/></symbol>
        <symbol id="icon-casa" viewBox="0 0 24 24"><path d="M2 11 12 3l10 8M5 9v12h5v-7h4v7h5V9"/></symbol>
        <symbol id="icon-familia" viewBox="0 0 24 24"><circle cx="8" cy="7" r="2.3"/><circle cx="17" cy="8" r="1.8"/><path d="M2.8 19v-2.2A5.2 5.2 0 0 1 8 11.6a5.2 5.2 0 0 1 5.2 5.2V19H2.8Zm10-5.3a4.3 4.3 0 0 1 7.7 2.6V19h-4.9"/></symbol>
        <symbol id="icon-comercio" viewBox="0 0 24 24"><path d="M3 10h18l-1.6-6H4.6L3 10Zm2 0v10h14V10M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M9 20v-6h6v6"/></symbol>
        <symbol id="icon-justicia" viewBox="0 0 24 24"><path d="M12 3v17M5 7h14M3 20h18M5 7l-3 6a3 3 0 0 0 6 0L5 7Zm14 0-3 6a3 3 0 0 0 6 0l-3-6Z"/></symbol>
        <symbol id="icon-escudo" viewBox="0 0 24 24"><path d="M12 2 4 5v6c0 5.2 3.2 8.8 8 11 4.8-2.2 8-5.8 8-11V5l-8-3Z"/><path d="m8.5 12 2.3 2.3 4.8-5"/></symbol>
        <symbol id="icon-close" viewBox="0 0 24 24"><path d="M5 5 19 19M19 5 5 19"/></symbol>
        <symbol id="icon-pin" viewBox="0 0 24 24"><path d="M12 22s7-6.3 7-12a7 7 0 1 0-14 0c0 5.7 7 12 7 12Z"/><circle cx="12" cy="10" r="2.4"/></symbol>
        <symbol id="icon-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></symbol>
    </svg>

    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="https://neza.gob.mx/" aria-label="Portal oficial del Ayuntamiento de Nezahualcóyotl">
                <img class="brand-logo" src="{{ asset('assets/connacionales/images/logo-sin-fondo.png') }}" alt="Gobierno Municipal de Nezahualcóyotl" width="2046" height="1650">
                <span class="brand-divider" aria-hidden="true"></span>
                <span class="brand-office">Ventanilla de Atención<br>a Connacionales</span>
            </a>
            <div class="header-actions">
                <a class="portal-link" href="https://neza.gob.mx/" aria-label="Portal municipal">Portal<span class="portal-link-suffix"> municipal</span></a>
                <button class="emergency-toggle" id="emergency-toggle" type="button" aria-haspopup="dialog" aria-expanded="false" aria-controls="emergency-panel">Emergencias</button>
                <button class="menu-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="site-nav"><span></span><span></span><span></span></button>
            </div>
            <nav class="site-nav" id="site-nav" aria-label="Navegación principal">
                <a href="#inicio" aria-current="page">Inicio</a>
                <a href="#tramites">Trámites y servicios</a>
                <a href="#como-ayudamos">¿Cómo te ayudamos?</a>
                <a href="#contacto">Contacto</a>
                <span class="nav-indicator" aria-hidden="true"></span>
            </nav>
        </div>
    </header>

    <main id="contenido">
        <section class="hero" aria-labelledby="hero-title">
            <div class="container hero-grid">
                <div class="hero-copy">
                    <p class="eyebrow"><span class="eyebrow-line"></span> Ventanilla de Atención a Connacionales</p>
                    <h1 id="hero-title"><span>Volver a </span><strong>Neza </strong><em>es volver a casa.</em></h1>
                    <div class="hero-ribbon">Tu casa. Tu familia. Tu proyecto.</div>
                    <p class="hero-description">Si vives en Estados Unidos u otro país y estás de visita, conoce los trámites y servicios disponibles para recibir orientación y aprovechar tu estancia en Nezahualcóyotl.</p>
                    <a class="button button-primary" href="#tramites">Consultar trámites y servicios <svg><use href="#icon-arrow"/></svg></a>
                    <p class="handwritten hero-handwritten">Nuestra gente, nuestra casa.</p>
                </div>
                <div class="hero-visual">
                    <img src="{{ asset('assets/connacionales/images/hero-familia-2.jpg') }}" alt="Vista aérea del Coyote de Neza y la ciudad" width="8053" height="4530" fetchpriority="high">
                    {{-- <div class="hero-stamp"><span>Bienvenido<br>a casa</span><svg><use href="#icon-heart"/></svg></div> --}}
                    <p class="handwritten visual-caption">Siempre serás parte de Neza.</p>
                </div>
            </div>
        </section>

        @php($carouselSlides = [
            ['file' => 'TramitesyServicios.png', 'label' => 'Trámites y servicios', 'width' => 1600, 'height' => 1600, 'url' => "https://www.facebook.com/share/1HaahnarBh/"],
            ['file' => 'Oficialias1.png', 'label' => 'Horarios de las oficialías del Registro Civil', 'width' => 1600, 'height' => 1600, 'url' => "https://www.facebook.com/share/154tsrL7TQG/"],
            ['file' => 'Oficialias2.png', 'label' => 'Direcciones y teléfonos de las oficialías 1 a 9', 'width' => 1600, 'height' => 1600, 'url' => "https://www.facebook.com/share/1EMYCkWdCm/"],
            ['file' => 'Oficialías.png', 'label' => 'Direcciones y teléfonos de las oficialías 10 a 13', 'width' => 1600, 'height' => 1600, 'url' => "https://www.facebook.com/share/1HR56bjark/"],
            ['file' => 'Horarios-epeciales.png', 'label' => 'Horarios especiales de la oficina de pasaportes', 'width' => 1280, 'height' => 1280, 'url' => "https://www.facebook.com/share/p/1ATFeWEe2v/"],
        ])
        <section class="carousel-section" aria-label="Información de interés">
            <div class="container">
                <div class="carousel-heading">
                    <p class="eyebrow">Avisos para ti</p>
                    <h2>Información de interés</h2>
                </div>
                <div class="info-carousel" data-carousel role="region" aria-roledescription="carrusel" aria-label="Avisos y servicios">
                    <div class="carousel-slides" id="carousel-slides" data-carousel-track tabindex="0" aria-label="Imágenes de avisos y servicios">
                        @foreach ($carouselSlides as $slide)
                            <div class="carousel-slide" data-carousel-slide role="group" aria-roledescription="diapositiva" aria-label="{{ $loop->iteration }} de {{ count($carouselSlides) }}: {{ $slide['label'] }}">
                                <a href="{{ $slide['url'] ?? asset('assets/carrucel/'.$slide['file']) }}" target="_blank" rel="noopener noreferrer" aria-label="Ver {{ $slide['label'] }} en una pestaña nueva" draggable="false">
                                    <img src="{{ asset('assets/carrucel/'.$slide['file']) }}?v={{ filemtime(public_path('assets/carrucel/'.$slide['file'])) }}" alt="{{ $slide['label'] }}" width="{{ $slide['width'] }}" height="{{ $slide['height'] }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" draggable="false">
                                </a>
                            </div>
                        @endforeach
                    </div>
                    <div class="carousel-controls">
                        <button class="carousel-arrow" type="button" data-carousel-prev aria-label="Anterior" aria-controls="carousel-slides"><svg aria-hidden="true"><use href="#icon-arrow"/></svg><span>Anterior</span></button>
                        <div class="carousel-dots" aria-label="Elegir imagen">
                            @foreach ($carouselSlides as $slide)
                                <button class="carousel-dot" type="button" data-carousel-dot="{{ $loop->index }}" aria-label="Ver imagen {{ $loop->iteration }}: {{ $slide['label'] }}" aria-controls="carousel-slides" @if ($loop->first) aria-current="true" @endif></button>
                            @endforeach
                        </div>
                        <button class="carousel-arrow" type="button" data-carousel-next aria-label="Siguiente" aria-controls="carousel-slides"><span>Siguiente</span><svg aria-hidden="true"><use href="#icon-arrow"/></svg></button>
                    </div>
                    <p class="carousel-status" data-carousel-status role="status" aria-live="polite">Imagen 1 de {{ count($carouselSlides) }}</p>
                </div>
            </div>
        </section>

        <section class="section categories-section" id="categorias" aria-labelledby="categories-title">
            <div class="container">
                <div class="section-heading centered"><p class="eyebrow">Un lugar para comenzar</p><h2 id="categories-title">¿En qué podemos ayudarte?</h2><p>Conoce los trámites y servicios que tenemos para ti.</p></div>
                <div class="category-grid">
                    @foreach ($categorias as $clave => $categoria)
                        @php($total = $totalesPorCategoria->get($clave, 0))
                        <article @class(['category-card', 'category-'.$categoria['estilo'], 'selected' => $categoriaSeleccionada === $clave]) data-category-card="{{ $clave }}">
                            <div class="category-image"><img src="{{ asset('assets/connacionales/images/'.$categoria['imagen']) }}" alt="" width="560" height="360" loading="lazy"><span class="category-icon"><svg><use href="#icon-{{ $categoria['icono'] }}"/></svg></span></div>
                            <div class="category-body"><span class="category-kicker">{{ $total }} {{ $total === 1 ? 'servicio disponible' : 'servicios disponibles' }}</span><h3>{{ $categoria['nombre'] }}</h3><p>{{ $categoria['descripcion'] }}</p><a class="category-action" href="{{ route('connacionales.index', ['categoria' => $clave], absolute: false) }}#tramites" data-select-category="{{ $clave }}" @if ($categoriaSeleccionada === $clave) aria-current="true" @endif aria-label="Ver servicios de {{ $categoria['nombre'] }}">Ver servicios <svg><use href="#icon-arrow"/></svg></a></div>
                        </article>
                    @endforeach
                </div>
                <p class="category-note">Estas categorías facilitan la navegación y no representan una clasificación administrativa oficial.</p>
            </div>
        </section>

        <section class="section catalog-section" id="tramites" aria-labelledby="catalog-title">
            <div class="container">
                <div class="section-heading"><p class="eyebrow">Catálogo de atención</p><h2 id="catalog-title">Encuentra tu trámite<br><span>o servicio.</span></h2><p>Consulta la información proporcionada por las dependencias municipales.</p></div>
                <div class="filter-panel">
                    <div class="search-field"><label for="catalog-search">¿Qué necesitas encontrar?</label><div class="search-input-wrap"><svg><use href="#icon-search"/></svg><input id="catalog-search" type="search" placeholder="Busca por nombre, homoclave o palabra clave" autocomplete="off"></div></div>
                    <div class="filter-field"><label for="category-filter">Categoría</label><select id="category-filter"><option value="">Todas las categorías</option>@foreach ($categorias as $clave => $categoria)<option value="{{ $clave }}" @selected($categoriaSeleccionada === $clave)>{{ $categoria['nombre'] }}</option>@endforeach</select></div>
                    <div class="filter-field"><label for="dependency-filter">Dependencia</label><select id="dependency-filter"><option value="">Todas las dependencias</option>@foreach ($dependencias as $dependencia)<option value="{{ $dependencia }}">{{ $dependencia }}</option>@endforeach</select></div>
                    <button class="clear-filters" id="clear-filters" type="button">Limpiar filtros</button>
                </div>
                @php($totalVisible = $categoriaSeleccionada === null ? $servicios->count() : $totalesPorCategoria->get($categoriaSeleccionada, 0))
                <div class="results-bar"><p id="results-count" role="status" aria-live="polite">{{ $totalVisible }} {{ $totalVisible === 1 ? 'trámite o servicio disponible' : 'trámites y servicios disponibles' }}</p><div id="active-filters" class="active-filters" aria-label="Filtros activos"></div></div>
                <div class="service-grid" id="service-grid">
                    @foreach ($servicios as $servicio)
                        <article class="service-card" data-service-id="{{ $servicio['id'] }}" data-category="{{ $servicio['categoria'] }}" data-dependency="{{ $servicio['dependencia'] }}" @if ($categoriaSeleccionada !== null && $servicio['categoria'] !== $categoriaSeleccionada) hidden @endif>
                            <div class="service-topline"><span class="service-code">{{ $servicio['homoclave'] }}</span><span class="service-type">{{ $categorias[$servicio['categoria']]['nombre'] }}</span></div>
                            <h3>{{ $servicio['nombre'] }}</h3><p class="service-dependency">{{ $servicio['dependencia'] }}</p>@if ($servicio['motivo_inclusion'] !== null)<p class="service-description source-text">{{ $servicio['motivo_inclusion'] }}</p>@endif
                            <button class="service-action" type="button" data-open-service="{{ $servicio['id'] }}">Consultar información <svg><use href="#icon-arrow"/></svg></button>
                        </article>
                    @endforeach
                </div>
                <div class="empty-state" id="empty-state" @if ($totalVisible !== 0) hidden @endif><svg><use href="#icon-search"/></svg><h3>No encontramos trámites o servicios que coincidan con tu búsqueda.</h3><p>Intenta con otra palabra o modifica los filtros.</p><button class="button button-primary" type="button" id="empty-reset">Restablecer filtros</button></div>
            </div>
        </section>

        <section class="help-section" id="como-ayudamos" aria-labelledby="help-title">
            <div class="container"><div class="section-heading centered"><p class="eyebrow">Acompañamiento cercano</p><h2 id="help-title">¿Cómo te ayudamos?</h2><p>Un camino claro para encontrar la orientación que necesitas.</p></div>
                <ol class="steps-grid">
                    <li><span class="step-number">01</span><span class="step-icon"><svg><use href="#icon-heart"/></svg></span><h3>Te escuchamos.</h3><p>Conocemos tus necesidades.</p></li>
                    <li><span class="step-number">02</span><span class="step-icon"><svg><use href="#icon-search"/></svg></span><h3>Identificamos tu trámite.</h3><p>Te ayudamos a reconocer el trámite o servicio que necesitas.</p></li>
                    <li><span class="step-number">03</span><span class="step-icon"><svg><use href="#icon-familia"/></svg></span><h3>Te orientamos y canalizamos.</h3><p>Identificamos la dependencia que puede brindarte atención.</p></li>
                    <li><span class="step-number">04</span><span class="step-icon"><svg><use href="#icon-arrow"/></svg></span><h3>Te damos tu ruta.</h3><p>Te orientamos sobre los pasos a seguir.</p></li>
                </ol>
            </div>
        </section>

        <section class="contact-section" id="contacto" aria-labelledby="contact-title">
            <div class="container contact-grid">
                <div>
                    <p class="eyebrow">Aquí comienza tu regreso</p>
                    <h2 id="contact-title">Estamos<br><em>contigo.</em></h2>
                    <p class="handwritten">Bienvenido a casa.</p>
                    <p>Neza te recibe siempre.</p>
                </div>
                <div class="contact-card">
                    <h3>Ventanilla de Atención a Connacionales</h3>
                    <div class="contact-item"><svg><use href="#icon-pin"/></svg><p><strong>{{ $ventanilla['lugar'] }}</strong><br>{{ $ventanilla['direccion'] }}</p></div>
                    <div class="contact-item"><svg><use href="#icon-clock"/></svg><p><strong>Horario de referencia</strong><br>{{ $ventanilla['horario'] }}</p></div>
                    @if ($ventanilla['pendiente_validacion'])
                        <p class="validation-note">Lugar, dirección y horario pendientes de confirmación institucional antes de publicar.</p>
                    @endif
                </div>
                <figure class="contact-emergency">
                    <img src="{{ asset('assets/emergencia/emergencia.jpg') }}" width="1080" height="1080" loading="lazy" decoding="async" alt="Cartel de Seguridad Neza para solicitar ambulancia, bomberos o policía.">
                    <figcaption>
                        <a href="tel:+525557434343">Llamar a emergencias <strong>55 5743 4343</strong></a>
                    </figcaption>
                </figure>
            </div>
        </section>
    </main>

    <footer class="site-footer"><div class="footer-skyline" aria-hidden="true"></div><div class="container footer-inner"><div class="footer-identity"><span class="footer-logo-wrap"><img src="{{ asset('assets/connacionales/images/logo-sin-fondo.png') }}" alt="Gobierno Municipal de Nezahualcóyotl" width="2046" height="1650" loading="lazy"></span><span>Ciudad de todas y todos</span></div><p>Ventanilla de Atención a Connacionales<br>Juntos construimos un mejor Neza.</p><span>@GobNeza</span></div></footer>

    <dialog class="emergency-panel" id="emergency-panel" aria-labelledby="emergency-title">
        <div class="emergency-panel-header">
            <div>
                <h2 id="emergency-title">Números de emergencia</h2>
                <p>Directorio de atención ciudadana</p>
                <p class="emergency-copy-status" id="emergency-copy-status" role="status"></p>
            </div>
            <form method="dialog">
                <button class="dialog-close" type="submit" aria-label="Cerrar panel de emergencias" autofocus><svg aria-hidden="true"><use href="#icon-close"/></svg></button>
            </form>
        </div>
        <div class="emergency-panel-content">
            <img class="emergency-poster" src="{{ asset('assets/emergencia/emergencia.jpg') }}" width="1080" height="1080" loading="lazy" decoding="async" alt="Cartel de Seguridad Neza. Ambulancia, bomberos y policía al 55 5743 4343.">
            <ul class="emergency-list" role="list" aria-label="Número principal de emergencias en México">
                @include('connacionales.partials.contacto-emergencia', ['contacto' => config('directorio-emergencias.principal'), 'principal' => true])
            </ul>
            <div class="emergency-levels">
                @foreach (config('directorio-emergencias.niveles') as $nivel => $contactos)
                    <details class="emergency-level">
                        <summary>{{ $nivel }}</summary>
                        <ul class="emergency-list" role="list">
                            @foreach ($contactos as $contacto)
                                @include('connacionales.partials.contacto-emergencia', ['contacto' => $contacto])
                            @endforeach
                        </ul>
                    </details>
                @endforeach
            </div>
        </div>
    </dialog>

    @foreach (config('connacionales.directorio') as $dependencia => $area)
        @continue(! $dependencias->contains($dependencia))
        <template data-office-directory="{{ $dependencia }}" @isset($area['homoclaves']) data-office-codes="{{ implode(' ', $area['homoclaves']) }}" @endisset>
            <section class="detail-section detail-offices">
                <h3>Horarios y lugares de atención</h3>
                @isset($area['sedes'])
                    <p>{{ $area['aviso'] }}</p>
                    @foreach ($area['sedes'] as $sede)
                        @include('connacionales.partials.sede', ['sede' => $sede])
                    @endforeach
                @else
                    <p>Directorio de {{ $dependencia }}. Confirma que la sede atienda tu trámite antes de acudir.</p>
                    @include('connacionales.partials.sede', ['sede' => $area['principal']])
                    @if ($area['otras'])
                        <details>
                            <summary>{{ count($area['otras']) === 1 ? 'Ver sede alterna' : 'Ver las '.count($area['otras']).' receptorías' }}</summary>
                            @foreach ($area['otras'] as $sede)
                                @include('connacionales.partials.sede', ['sede' => $sede])
                            @endforeach
                        </details>
                    @endif
                    <details data-reference-code="{{ $area['homoclave_catalogo'] }}">
                        <summary>Modalidad e indicaciones del trámite</summary>
                        <p><strong>{{ $area['referencia'] }}</strong> · {{ $area['modalidad'] }}</p>
                        <p>{{ $area['notas'] }}</p>
                        @isset($area['pago'])
                            <p><a href="{{ $area['pago'] }}" target="_blank" rel="noopener">Pago de agua en línea</a></p>
                        @endisset
                        @isset($area['formatos'])
                            <p><a href="{{ $area['formatos'] }}" target="_blank" rel="noopener">Consultar formatos</a></p>
                        @endisset
                        <p>Actualización de la ficha: {{ $area['actualizacion'] }}</p>
                    </details>
                @endisset
            </section>
        </template>
    @endforeach

    <dialog class="service-dialog" id="service-dialog" aria-labelledby="dialog-title">
        <div class="dialog-shell">
            <div class="dialog-header">
                <div>
                    <span id="dialog-code" class="service-code"></span>
                    <h2 id="dialog-title"></h2>
                    <p id="dialog-meta"></p>
                    <button class="dialog-requirements-jump" id="dialog-requirements-jump" type="button" hidden>Ir a requisitos</button>
                </div>
                <button class="dialog-close" type="button" id="dialog-close" aria-label="Cerrar detalle"><svg><use href="#icon-close"/></svg></button>
            </div>
            <div class="dialog-content" id="dialog-content"></div>
            <div class="dialog-actions">
                <button type="button" id="copy-service">Copiar información</button>
                <button type="button" id="print-service">Imprimir información</button>
                <button type="button" id="close-service">Cerrar detalle</button>
            </div>
        </div>
    </dialog>
    <div class="toast" id="action-toast" role="status" aria-live="polite"></div>
    <div class="print-sheet" id="print-sheet" aria-hidden="true">
        <header class="print-brand">
            <img src="{{ asset('assets/connacionales/images/logo-sin-fondo.png') }}" alt="Gobierno Municipal de Nezahualcóyotl" width="2046" height="1650">
            <div>
                <strong>Gobierno Municipal de Nezahualcóyotl</strong>
                Ventanilla de Atención a Connacionales
            </div>
            <div class="print-reference">
                <strong>Ficha informativa</strong>
                <span id="print-date"></span>
            </div>
        </header>
        <div id="print-content"></div>
    </div>
</body>
</html>
