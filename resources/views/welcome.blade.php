<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mr. Clima | Servicio Técnico y Venta de Lavadoras en Almoradí</title>
    <meta name="description" content="Servicio técnico oficial y multimarca en Almoradí y Vega Baja: reparación de electrodomésticos, placas electrónicas y clima. Venta de lavadoras reacondicionadas y nuevas con garantía.">

    <link rel="icon" type="image/png" href="{{ asset('images/logo-mrclima-isotipo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-mrclima-isotipo.png') }}">

    <!-- SEO: Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Mister Clima">
    <meta property="og:title" content="Mister Clima | Servicio Técnico y Lavadoras en Almoradí">
    <meta property="og:description" content="Taller físico en Almoradí con más de 25 años de experiencia. Reparación de electrodomésticos y placas electrónicas, y venta de lavadoras con garantía por escrito.">
    <meta property="og:url" content="https://misterclima.es">
    <meta property="og:image" content="{{ url('images/logo-mrclima.png') }}">
    <meta property="og:locale" content="es_ES">

    <!-- SEO: Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Mister Clima | Servicio Técnico y Lavadoras en Almoradí">
    <meta name="twitter:description" content="Reparación de electrodomésticos, placas electrónicas y clima en la Vega Baja. Lavadoras reacondicionadas y nuevas con garantía.">
    <meta name="twitter:image" content="{{ url('images/logo-mrclima.png') }}">

    <!-- Datos estructurados: negocio local (SEO local en Google) -->
    @verbatim
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "LocalBusiness",
        "name": "Mr. Clima",
        "legalName": "Mister Clima S.L.",
        "vatID": "B53870739",
        "description": "Servicio técnico oficial y multimarca de electrodomésticos, climatización y reparación de placas electrónicas en Almoradí. Venta de lavadoras reacondicionadas y nuevas con garantía.",
        "url": "https://misterclima.es",
        "telephone": "+34965700947",
        "email": "info@misterclima.es",
        "image": "https://misterclima.es/images/logo-mrclima.png",
        "priceRange": "€€",
        "address": {
            "@type": "PostalAddress",
            "streetAddress": "Calle Rafael Alberti, 8",
            "addressLocality": "Almoradí",
            "addressRegion": "Alicante",
            "postalCode": "03160",
            "addressCountry": "ES"
        },
        "openingHoursSpecification": {
            "@type": "OpeningHoursSpecification",
            "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday"],
            "opens": "09:30",
            "closes": "20:00"
        }
    }
    </script>
    @endverbatim

    <script>
        (function () {
            var saved = localStorage.getItem('mc-theme');
            if (saved === 'dark' || saved === 'light') {
                document.documentElement.setAttribute('data-theme', saved);
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <script>window.API_BASE = "{{ url('/api') }}";</script>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="/resources/css/app.css">
        <script src="/resources/js/app.js" defer></script>
    @endif
</head>
<body class="hy-page">

    <!-- Subcabecera sobria con datos físicos del taller -->
    <div class="hy-utility-strip">
        <div class="mc-container hy-utility-inner">
            <ul class="hy-utility-list">
                <li>Taller físico en <strong>C/ Rafael Alberti, 8 — Almoradí</strong></li>
                <li>Horario: <strong>L-V 9:30 a 20:00 h</strong></li>
                <li><strong>Más de 25 años</strong> en la Vega Baja</li>
                <li>Garantía oficial por escrito</li>
            </ul>
            <div>Mister Clima S.L. · CIF B53870739</div>
        </div>
    </div>

    <!-- Smart Navbar en una línea -->
    <header class="hy-header" id="site-header">
        <div class="mc-container hy-header-inner">
            <a href="#" class="hy-logo-wrap">
                <img class="hy-logo-day" src="{{ asset('images/logo-mrclima.png') }}" alt="Mister Clima">
                <img class="hy-logo-night" src="{{ asset('images/logo-mrclima-claro.png') }}" alt="Mister Clima">
                <span class="hy-logo-divider"></span>
                <span class="hy-logo-sub">Servicio Técnico · Almoradí</span>
            </a>

            <nav class="hy-nav" id="main-nav" aria-label="Navegación principal">
                <a href="#asistencia" class="mc-nav-link">Pedir Técnico</a>
                <a href="#catalogo-completo" class="mc-nav-link">Lavadoras</a>
                <a href="#como-trabajamos" class="mc-nav-link">Cómo trabajamos</a>
                <a href="#preguntas" class="mc-nav-link">Preguntas frecuentes</a>
            </nav>

            <div class="hy-header-cta">
                <a href="https://wa.me/34685949486?text=Hola%20Mr.%20Clima,%20necesito%20asistencia%20t%C3%A9cnica." target="_blank" rel="noopener" class="hy-wa-btn" aria-label="Contactar por WhatsApp al 685 94 94 86">
                    <svg viewBox="0 0 448 512" fill="currentColor" aria-hidden="true">
                        <path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/>
                    </svg>
                    <strong>685 94 94 86</strong>
                </a>
                <button type="button" class="hy-icon-btn" id="theme-toggle" aria-label="Cambiar tema claro u oscuro">
                    <i class="fa-solid fa-moon"></i>
                </button>
                <button type="button" class="hy-icon-btn hy-menu-btn" id="menu-toggle" aria-label="Abrir menú de navegación">
                    <i class="fa-solid fa-bars"></i>
                </button>
            </div>
        </div>
    </header>

    <main>
        <!-- Portada Híbrida Editorial: Izquierda Taller / Derecha Exposición de Lavadoras -->
        <section class="hy-hero" id="asistencia">
            <div class="mc-container hy-grid">

                <!-- MITAD IZQUIERDA: SERVICIO TÉCNICO A DOMICILIO -->
                <div class="hy-col-repair">
                    <div class="hy-kicker">Taller oficial multimarca · Más de 25 años en la Vega Baja</div>
                    <h1>Arreglamos tu electrodoméstico. Y si no te compensa, te lo decimos claro.</h1>
                    <p class="hy-lead-copy">
                        Diagnosticamos averías mecánicas y reparamos placas electrónicas en taller propio, tanto en gama blanca doméstica como en hostelería.
                    </p>

                    <span class="hy-step-label">1. ¿Qué aparato necesitas revisar?</span>
                    <div class="hy-app-selector" id="hy-apps" role="group" aria-label="Tipo de aparato">
                        <button type="button" class="hy-app-choice active" data-aparato="lavadora" data-label="Lavadora">Lavadora</button>
                        <button type="button" class="hy-app-choice" data-aparato="aire_acondicionado" data-label="Aire acondicionado">Aire Acond.</button>
                        <button type="button" class="hy-app-choice" data-aparato="frigorifico" data-label="Frigorífico">Frigorífico</button>
                        <button type="button" class="hy-app-choice" data-aparato="caldera" data-label="Caldera o termo">Caldera / Termo</button>
                        <button type="button" class="hy-app-choice" data-aparato="placa_electronica" data-label="Placa electrónica">Placa electrónica</button>
                        <button type="button" class="hy-app-choice" data-aparato="hosteleria" data-label="Gama hostelería">Hostelería / Comercial</button>
                    </div>

                    <span class="hy-step-label">2. Síntoma frecuente (opcional, rellena el aviso)</span>
                    <div class="hy-symptom-row" id="hy-symptoms">
                        <button type="button" class="hy-symptom-chip" data-text="No desagua y deja la ropa con agua">No desagua</button>
                        <button type="button" class="hy-symptom-chip" data-text="Hace ruido fuerte al centrifugar">Ruido al centrifugar</button>
                        <button type="button" class="hy-symptom-chip" data-text="No enciende o salta el diferencial (posible placa / módulo)">No enciende / Salta luz</button>
                        <button type="button" class="hy-symptom-chip" data-text="El aparato no enfría o congela poco">No enfría</button>
                        <button type="button" class="hy-symptom-chip" data-text="Fallo de placa electrónica: código de error en pantalla">Error en pantalla / Placa</button>
                        <button type="button" class="hy-symptom-chip" data-text="Pierde agua o gotea por debajo">Pierde agua</button>
                    </div>

                    <form class="hy-repair-form" id="contact-form">
                        <input type="hidden" name="tipo_aparato" id="form-tipo-aparato" value="lavadora">

                        <!-- Trampa anti-bots (honeypot): oculta visualmente y fuera del tabulador -->
                        <div class="mc-hp-field" aria-hidden="true">
                            <label for="hy-website">Sitio web</label>
                            <input type="text" id="hy-website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="hy-form-row-2">
                            <div class="hy-field-group">
                                <label for="cliente_nombre">Nombre *</label>
                                <input id="cliente_nombre" name="cliente_nombre" type="text" required placeholder="Ej. Antonio García">
                                <span class="mc-form-error" id="err-cliente_nombre"></span>
                            </div>
                            <div class="hy-field-group">
                                <label for="cliente_telefono">Teléfono de contacto *</label>
                                <input id="cliente_telefono" name="cliente_telefono" type="tel" required placeholder="Ej. 600 123 456">
                                <span class="mc-form-error" id="err-cliente_telefono"></span>
                            </div>
                        </div>

                        <div class="hy-field-group">
                            <label for="descripcion_averia">¿Qué le ocurre al aparato? *</label>
                            <textarea id="descripcion_averia" name="descripcion_averia" required placeholder="Avería en Lavadora: cuéntanos brevemente qué fallo notas o la marca..."></textarea>
                            <span class="mc-form-error" id="err-descripcion_averia"></span>
                        </div>

                        <div class="mc-checkbox-row" style="margin-bottom:.75rem">
                            <input type="checkbox" id="politica_privacidad" required checked>
                            <label for="politica_privacidad">Acepto que me contacte Mister Clima S.L. para resolver mi consulta, conforme a la <a href="{{ url('/privacidad') }}" target="_blank">Política de Privacidad</a>.</label>
                        </div>

                        <div id="contact-errors"></div>
                        <div id="contact-success" style="display:none;margin-bottom:.75rem" class="mc-form-success"></div>

                        <button type="submit" class="hy-btn-primary-cta">
                            Enviar aviso y que me llamen gratis
                        </button>
                    </form>

                    <div class="hy-repair-guarantees">
                        <span>Presupuesto previo sin sorpresas</span>
                        <span>Atención directa sin call centers</span>
                        <span>Garantía por escrito</span>
                    </div>
                </div>

                <!-- MITAD DERECHA: EXPOSICIÓN DE LAVADORAS EN TIEMPO REAL -->
                <div class="hy-col-shop">
                    <div>
                        <div class="hy-kicker hy-kicker-shop">Exposición en C/ Rafael Alberti, 8 · Almoradí</div>
                        <div class="hy-shop-head">
                            <h2>Lavadoras listas para entregar</h2>
                        </div>
                        <p class="hy-lead-copy" style="margin-bottom:1rem;">
                            Unidades reacondicionadas revisadas pieza a pieza en nuestro taller y lavadoras nuevas de fábrica. Resérvala 48 h gratis para verla en tienda o pídela con envío a casa.
                        </p>

                        <div class="hy-stock-pill-filter" id="hy-mini-tabs">
                            <button type="button" class="hy-mini-tab active" data-cond="">Destacadas en stock</button>
                            <button type="button" class="hy-mini-tab" data-cond="reacondicionado">Reacondicionadas taller</button>
                            <button type="button" class="hy-mini-tab" data-cond="nuevo">Nuevas de fábrica</button>
                        </div>

                        <div class="hy-showcase-stack" id="hy-mini-showcase">
                            <div class="mc-empty" style="padding:1.5rem 1rem">
                                <div class="mc-spinner"></div>
                                <p style="margin-top:.75rem;font-size:.85rem">Consultando stock real del taller...</p>
                            </div>
                        </div>
                    </div>

                    <div class="hy-shop-footer-bar">
                        <a href="#catalogo-completo" class="hy-link-catalog">
                            Ver catálogo completo y filtrar por marca o precio ↓
                        </a>
                    </div>
                </div>

            </div>
        </section>

        <!-- Franja SAT Oficial y Laboratorio Electrónico -->
        <section class="hy-sat-strip" aria-label="Acreditaciones y marcas oficiales">
            <div class="mc-container hy-sat-inner">
                <div class="hy-sat-item">
                    <span class="hy-sat-badge">SAT Oficial</span>
                    <span class="hy-sat-brands"><strong>Hisense · Newpol · Corberó · Orbegozo · Vestel · EAS Electric · Icecool</strong></span>
                </div>
                <div class="hy-sat-divider"></div>
                <div class="hy-sat-item">
                    <span class="hy-sat-badge hy-sat-badge-chip">Taller Propio</span>
                    <span class="hy-sat-brands">Laboratorio de <strong>placas electrónicas</strong> · Servicio multimarca: <em>Bosch, Balay, Samsung, LG, Teka...</em></span>
                </div>
            </div>
        </section>

        <!-- Catálogo completo -->
        <section class="hy-section hy-section-alt" id="catalogo-completo">
            <div class="mc-container">
                <div class="hy-section-header">
                    <div>
                        <h2>Catálogo de lavadoras en tiempo real</h2>
                        <p>Cada lavadora reacondicionada es una unidad única. Al reservarla durante 48 h o comprarla queda bloqueada para ti al instante.</p>
                    </div>
                    <div class="hy-catalog-controls" id="hy-cat-pills">
                        <button type="button" class="hy-pill-btn active" data-cond="">Todas las disponibles</button>
                        <button type="button" class="hy-pill-btn" data-cond="reacondicionado">Reacondicionadas en taller</button>
                        <button type="button" class="hy-pill-btn" data-cond="nuevo">Nuevas de fábrica</button>
                    </div>
                </div>

                <div class="hy-catalog-filters">
                    <div class="hy-filter-field">
                        <label for="filter-marca">Filtrar por marca</label>
                        <select class="mc-select" id="filter-marca">
                            <option value="">Todas las marcas</option>
                            <option value="Bosch">Bosch</option>
                            <option value="Balay">Balay</option>
                            <option value="Siemens">Siemens</option>
                            <option value="Whirlpool">Whirlpool</option>
                            <option value="LG">LG</option>
                            <option value="Samsung">Samsung</option>
                            <option value="Indesit">Indesit</option>
                        </select>
                    </div>
                    <div class="hy-filter-field">
                        <label for="filter-precio">Precio máximo (€)</label>
                        <input class="mc-input" type="number" id="filter-precio" placeholder="Ej: 250" min="0" step="10">
                    </div>
                    <button type="button" class="hy-pill-btn" id="btn-clear-filters">
                        Limpiar filtros
                    </button>
                </div>

                <div class="hy-catalog-grid" id="products-grid">
                    <div class="mc-empty">
                        <div class="mc-spinner"></div>
                        <p style="margin-top:1rem">Cargando lavadoras disponibles...</p>
                    </div>
                </div>

                <div class="mc-pagination" id="catalog-pagination"></div>
            </div>
        </section>

        <!-- Cómo trabajamos -->
        <section class="hy-section" id="como-trabajamos">
            <div class="mc-container">
                <div class="hy-section-header">
                    <div>
                        <h2>Un taller real con puerta a la calle en Almoradí</h2>
                        <p>Llevamos años reparando en la Vega Baja. Cuando llamas al 965 70 09 47 hablas directamente con nosotros, no con una aseguradora ni un intermediario.</p>
                    </div>
                </div>

                <div class="hy-workshop-showcase">
                    <div class="hy-ws-photo-wrap">
                        <img src="{{ asset('images/tecnico-reparacion.jpg') }}" alt="Técnico de Mister Clima reparando electrodoméstico" class="hy-ws-photo" loading="lazy">
                        <div class="hy-ws-badge">
                            <strong>Taller propio en Almoradí</strong>
                            <span>C/ Rafael Alberti, 8 · Vega Baja</span>
                        </div>
                    </div>
                    <div class="hy-ws-info">
                        <div class="hy-kicker">Servicio técnico oficial y multimarca</div>
                        <h3>Reparamos en tu domicilio o en nuestro banco de trabajo</h3>
                        <p>
                            Si tu lavadora, frigorífico o aire acondicionado tiene un fallo mecánico o pérdida de agua, acudimos a tu casa con recambios de calidad. Si la avería es electrónica, desmontamos el módulo y lo reparamos en nuestro laboratorio para ahorrarte el coste de un aparato nuevo.
                        </p>
                        <div class="hy-ws-stats">
                            <div class="hy-ws-stat">
                                <strong>+25</strong>
                                <span>Años de experiencia</span>
                            </div>
                            <div class="hy-ws-stat">
                                <strong>9:30 - 20:00</strong>
                                <span>Horario continuo L-V</span>
                            </div>
                            <div class="hy-ws-stat">
                                <strong>100%</strong>
                                <span>Garantía por escrito</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="hy-process-grid">
                    <div class="hy-process-step">
                        <div class="hy-step-num">Paso 01</div>
                        <h3>Nos cuentas qué falla</h3>
                        <p>Por teléfono, WhatsApp o con el formulario de arriba. Te orientamos desde el primer minuto y acordamos la hora de visita en tu domicilio.</p>
                    </div>
                    <div class="hy-process-step">
                        <div class="hy-step-num">Paso 02</div>
                        <h3>Diagnóstico honesto en casa</h3>
                        <p>Revisamos el aparato y te damos presupuesto cerrado antes de cambiar ninguna pieza. Si la avería no merece la pena por los años que tiene, te lo decimos.</p>
                    </div>
                    <div class="hy-process-step">
                        <div class="hy-step-num">Paso 03</div>
                        <h3>Reparación o sustitución rápida</h3>
                        <p>Si decides arreglarlo, queda cubierto con garantía por escrito. Y si prefieres cambiar de lavadora, te llevamos una revisada o nueva de nuestra tienda.</p>
                    </div>
                </div>

                <div class="hy-workshop-features">
                    <div class="hy-wf-card">
                        <h4>Más de 25 años en Almoradí</h4>
                        <p>Negocio consolidado con taller abierto al público en C/ Rafael Alberti, 8. Atención directa de 9:30 a 20:00 h, sin intermediarios ni aseguradoras.</p>
                    </div>
                    <div class="hy-wf-card">
                        <h4>Laboratorio de placas electrónicas</h4>
                        <p>Diagnosticamos y reparamos pistas, soldaduras y circuitos integrados para salvar aparatos que otros dan por inservibles.</p>
                    </div>
                    <div class="hy-wf-card">
                        <h4>Gama blanca y hostelería</h4>
                        <p>Especialistas en lavadoras, frío y climatización doméstica, y maquinaria para bares, restaurantes y comercios de la Vega Baja.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Preguntas frecuentes -->
        <section class="hy-section hy-section-alt" id="preguntas">
            <div class="mc-container hy-faq-grid">
                <div>
                    <div class="hy-kicker">Dudas habituales</div>
                    <h2 style="font-size:1.75rem;font-weight:800;letter-spacing:-0.02em;margin-bottom:0.65rem;">Preguntas frecuentes</h2>
                    <p style="font-size:0.92rem;color:var(--hy-text-sec);margin-bottom:1rem;">
                        Si tienes cualquier otra consulta sobre un recambio, una medida especial o disponibilidad, llámanos al <strong>965 70 09 47</strong>.
                    </p>
                    <div class="hy-faq-visual-card">
                        <img src="{{ asset('images/gama-electrodomesticos.jpg') }}" alt="Gama completa de electrodomésticos y recambios" loading="lazy">
                        <div class="hy-fvc-caption">
                            <strong>Reparación multimarca y recambios</strong>
                            <span>Lavadoras, frío, climatización y placas electrónicas en Almoradí</span>
                        </div>
                    </div>
                </div>

                <div>
                    <details class="hy-faq-item" name="faq" open>
                        <summary>¿A qué localidades de la Vega Baja os desplazáis?</summary>
                        <div class="hy-faq-body">
                            Salimos a diario desde nuestro taller de Almoradí hacia Orihuela, Torrevieja, Guardamar del Segura, Rojales, Dolores, Callosa de Segura, Catral, Benejúzar, Algorfa, San Fulgencio, Formentera del Segura y alrededores.
                        </div>
                    </details>
                    <details class="hy-faq-item" name="faq">
                        <summary>¿En qué consiste la reserva gratuita de 48 horas?</summary>
                        <div class="hy-faq-body">
                            Las lavadoras reacondicionadas son piezas únicas. Si ves una en la web que te encaja, puedes bloquearla gratis durante 48 horas sin pagar nada para acercarte a C/ Rafael Alberti, 8 (Almoradí), verla en persona y decidir con calma.
                        </div>
                    </details>
                    <details class="hy-faq-item" name="faq">
                        <summary>¿Puedo comprar una lavadora online y pagar cuando me la entreguéis?</summary>
                        <div class="hy-faq-body">
                            Sí. Al pulsar en «Comprar / Envío» puedes elegir entre pagar al momento con tarjeta (pasarela segura Stripe) o seleccionar pago contra reembolso para abonarla cuando nuestro técnico te la deje instalada en casa.
                        </div>
                    </details>
                    <details class="hy-faq-item" name="faq">
                        <summary>¿Qué diferencia hay entre vuestras lavadoras reacondicionadas y las nuevas?</summary>
                        <div class="hy-faq-body">
                            Las reacondicionadas han sido desmontadas, revisadas y probadas con carga en nuestro taller (sustituyendo rodamientos, escobillas, bomba o goma cuando hace falta) y cuentan con garantía de 6 a 12 meses de nuestro propio taller. Las nuevas vienen precintadas de fábrica con su garantía oficial del fabricante.
                        </div>
                    </details>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer de 3 columnas con enlaces legales y mapa integrado -->
    <footer class="hy-footer">
        <div class="mc-container">
            <div class="hy-footer-grid">
                <div>
                    <img src="{{ asset('images/logo-mrclima-claro.png') }}" alt="Mister Clima S.L." class="hy-footer-logo">
                    <div class="hy-footer-company">Mister Clima S.L. · Más de 25 años en la Vega Baja</div>
                    <p class="hy-footer-meta">
                        Calle Rafael Alberti, 8 — 03160 Almoradí (Alicante)<br>
                        Horario de taller: Lunes a Viernes de 9:30 a 20:00 h
                    </p>
                    <div class="hy-footer-contact-row">
                        <a href="tel:+34965700947">965 70 09 47</a>
                        <a href="https://wa.me/34685949486" target="_blank" rel="noopener">WhatsApp 685 94 94 86</a>
                        <a href="mailto:info@misterclima.es">info@misterclima.es</a>
                    </div>
                </div>

                <div>
                    <div class="hy-footer-heading">Información legal</div>
                    <ul class="hy-footer-links">
                        <li><a href="{{ url('/terminos') }}">Términos y condiciones</a></li>
                        <li><a href="{{ url('/aviso-legal') }}">Aviso legal</a></li>
                        <li><a href="{{ url('/privacidad') }}">Política de privacidad</a></li>
                        <li><a href="{{ url('/cookies') }}">Política de cookies</a></li>
                        <li><a href="{{ url('/admin') }}">Acceso administración</a></li>
                    </ul>
                </div>

                <div>
                    <div class="hy-footer-map-head">
                        <span class="hy-footer-heading" style="margin-bottom:0;">Dónde estamos · Almoradí</span>
                        <a href="https://www.google.com/maps/search/?api=1&query=Calle+Rafael+Alberti+8+03160+Almoradi+Alicante" target="_blank" rel="noopener" class="hy-footer-map-link">Abrir en Google Maps ↗</a>
                    </div>
                    <div class="hy-footer-map">
                        <iframe
                            src="https://www.google.com/maps?q=Calle%20Rafael%20Alberti%208%2C%2003160%20Almorad%C3%AD%2C%20Alicante&output=embed"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            title="Ubicación del taller Mister Clima en Calle Rafael Alberti 8, Almoradí"></iframe>
                    </div>
                </div>
            </div>

            <div class="hy-footer-bottom">
                <div>© {{ date('Y') }} Mister Clima S.L. · CIF B53870739 · Todos los derechos reservados.</div>
                <div class="hy-footer-bottom-links">
                    <a href="{{ url('/terminos') }}">Términos y condiciones</a>
                    <a href="{{ url('/aviso-legal') }}">Aviso legal</a>
                    <a href="{{ url('/privacidad') }}">Privacidad</a>
                    <a href="{{ url('/cookies') }}">Cookies</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- ================================================================
         RESERVE & HYBRID CHECKOUT MODAL
         ================================================================ -->
    <div class="mc-modal-overlay" id="reserve-modal">
        <div class="mc-modal" style="max-width:640px">
            <div class="mc-modal-header">
                <h3><i class="fa-solid fa-cart-shopping"></i> Ficha y Opciones de Compra</h3>
                <button class="mc-modal-close" onclick="closeModal('reserve-modal')">✕</button>
            </div>
            <div class="mc-modal-body">
                <div id="reserve-gallery-area" style="margin-bottom:1.25rem"></div>
                <div id="reserve-product-info" style="margin-bottom:1.25rem"></div>
                <p class="mc-form-error" id="reserve-error"></p>

                <!-- OPCIÓN 1: RESERVA 48H -->
                <div style="margin-bottom:1.25rem;padding:1rem;background:var(--mc-bg-alt);border-radius:var(--mc-radius);border:1px solid var(--mc-border)">
                    <h4 style="font-size:1rem;margin-bottom:.35rem;color:var(--mc-primary)"><i class="fa-solid fa-calendar-check"></i> Opción 1: Reserva Gratis 48 Horas</h4>
                    <p style="font-size:.85rem;color:var(--mc-text-secondary);margin-bottom:.75rem">Guarda el producto a tu nombre sin poner tarjeta. Te llamamos o nos escribes por WhatsApp para confirmar.</p>
                    <button class="mc-btn mc-btn-accent mc-btn-block" id="btn-confirm-reserve">
                        <i class="fa-solid fa-calendar-check"></i> Confirmar Reserva 48h Gratis
                    </button>
                    <div id="reserve-whatsapp-container" style="display:none;margin-top:1rem"></div>
                </div>

                <!-- OPCIÓN 2: COMPRA DIRECTA ONLINE -->
                <div style="padding:1rem;background:var(--mc-surface);border-radius:var(--mc-radius);border:1.5px solid var(--mc-primary)">
                    <h4 style="font-size:1rem;margin-bottom:.35rem;color:var(--mc-text)"><i class="fa-solid fa-truck-ramp-box"></i> Opción 2: Compra Directa con Envío a Domicilio</h4>
                    <p style="font-size:.85rem;color:var(--mc-text-secondary);margin-bottom:1rem">Compra online con tarjeta o paga al recibir tu lavadora en casa. Te la entregamos e instalamos en Alicante o Vega Baja.</p>

                    <form id="buy-order-form">
                        <div class="mc-form-row" style="margin-bottom:.75rem">
                            <div class="mc-form-group">
                                <label class="mc-label">Tu Nombre *</label>
                                <input class="mc-input" type="text" name="cliente_nombre" placeholder="Ej: María García" required>
                            </div>
                            <div class="mc-form-group">
                                <label class="mc-label">Teléfono *</label>
                                <input class="mc-input" type="tel" name="cliente_telefono" placeholder="Ej: 600 123 456" required>
                            </div>
                        </div>
                        <div class="mc-form-group" style="margin-bottom:.75rem">
                            <label class="mc-label">Dirección Completa de Entrega *</label>
                            <input class="mc-input" type="text" name="cliente_direccion" placeholder="Calle, número, piso y puerta" required>
                        </div>
                        <div class="mc-form-row" style="margin-bottom:.75rem">
                            <div class="mc-form-group">
                                <label class="mc-label">Localidad</label>
                                <input class="mc-input" type="text" name="cliente_localidad" placeholder="Ej: Almoradí / Torrevieja">
                            </div>
                            <div class="mc-form-group">
                                <label class="mc-label">Método de Pago *</label>
                                <select class="mc-select" name="metodo_pago" required>
                                    <option value="stripe">Tarjeta (pago online)</option>
                                    <option value="efectivo">Pago al repartidor en mano</option>
                                </select>
                            </div>
                        </div>
                        <p class="mc-form-error" id="buy-order-error"></p>
                        <button type="submit" class="mc-btn mc-btn-primary mc-btn-block" style="margin-top:.5rem">
                            <i class="fa-solid fa-credit-card"></i> Confirmar Compra y Envío
                        </button>
                    </form>
                    <div id="buy-order-result" style="display:none;margin-top:1rem"></div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
