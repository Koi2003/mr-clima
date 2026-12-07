<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#BC4A1F">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Fichaje">
    <meta name="robots" content="noindex, nofollow">
    <title>Control Horario | Mr. Clima</title>

    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-mrclima-isotipo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-mrclima-isotipo.png') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/fichajes.js'])
    @else
        <link rel="stylesheet" href="/resources/css/app.css">
        <script type="module" src="/resources/js/fichajes.js"></script>
    @endif
</head>
<body class="mc-fichar-body">

<div id="fichaje-app"
     class="mc-fichar-app"
     data-api-base="{{ url('/api') }}"
     data-sw-url="{{ asset('sw.js') }}"
     data-punto-qr="{{ $puntoQr }}">

    <header class="mc-fichar-header">
        <div class="mc-fichar-brand">
            <img src="{{ asset('images/logo-mrclima-isotipo.png') }}" alt="" aria-hidden="true" onerror="this.style.display='none'">
            <div>
                <h1 style="font-size:1.15rem;line-height:1.15;color:var(--mc-text)">Control Horario</h1>
                <p style="font-size:.78rem;color:var(--mc-text-secondary);font-weight:600">Mister Clima S.L.</p>
            </div>
        </div>

        <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap">
            <button type="button" id="btn-instalar-pwa" class="mc-btn mc-btn-secondary mc-btn-sm" hidden style="padding:.35rem .65rem;font-size:.78rem">
                Instalar app
            </button>
            @if ($puntoQr !== '')
                <span class="mc-fichar-pill mc-fichar-pill-qr">
                    QR {{ $puntoQr === 'tienda' ? 'Tienda' : 'Taller' }}
                </span>
            @endif
        </div>
    </header>

    <div id="fichaje-live-status" class="mc-visually-hidden" aria-live="polite" aria-atomic="true"></div>
    <div id="fichaje-alert" class="mc-fichar-card" role="alert" hidden style="border-left:4px solid var(--mc-danger);padding:.85rem 1rem;font-size:.9rem;font-weight:600;color:var(--mc-danger)"></div>

    <main id="fichaje-main" class="mc-fichar-stack">

        <!-- CARGANDO INICIAL -->
        <section id="vista-cargando" class="mc-fichar-card" style="text-align:center;padding:2.5rem 1rem">
            <div class="mc-spinner" aria-hidden="true"></div>
            <p style="margin-top:.75rem;color:var(--mc-text-secondary);font-weight:600">Cargando estado de jornada...</p>
        </section>

        <!-- VISTA 1: ACCESO (SELECCIÓN DE EMPLEADO + HUELLA + PIN) -->
        <section id="vista-login" class="mc-fichar-stack" hidden>
            <div id="paso-seleccion-empleado" class="mc-fichar-card">
                <h2 style="font-size:1.1rem;margin-bottom:.25rem">¿Quién va a fichar?</h2>
                <p style="font-size:.86rem;color:var(--mc-text-secondary);margin-bottom:1rem">Selecciona tu nombre para acceder a tu jornada.</p>
                <div id="lista-empleados" class="mc-fichar-worker-list"></div>
            </div>

            <div id="paso-pin-empleado" class="mc-fichar-card" hidden>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;margin-bottom:1rem">
                    <div style="display:flex;align-items:center;gap:.75rem;min-width:0">
                        <span id="login-avatar" class="mc-fichar-avatar" aria-hidden="true">--</span>
                        <div style="min-width:0">
                            <h2 id="login-nombre" style="font-size:1.05rem;overflow-wrap:break-word">Empleado</h2>
                            <p id="login-puesto" style="font-size:.8rem;color:var(--mc-text-secondary)">Personal</p>
                        </div>
                    </div>
                    <button type="button" id="btn-volver-lista" class="mc-btn mc-btn-secondary mc-btn-sm" style="padding:.4rem .75rem">
                        Cambiar
                    </button>
                </div>

                <div id="bloque-huella-login" hidden style="margin-bottom:1rem">
                    <button type="button" id="btn-login-huella" class="mc-btn mc-btn-accent mc-btn-block" style="min-block-size:52px;font-size:.98rem">
                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 10a2 2 0 0 0-2 2c0 1.02-.1 2.51-.26 4"/><path d="M14 13.12c0 2.38 0 6.38-1 8.88"/><path d="M17.29 21.02c.12-.6.43-2.3.5-3.02"/><path d="M2 12a10 10 0 0 1 18-6"/><path d="M2 16h.01"/><path d="M21.8 16c.2-2 .131-5.354 0-6"/><path d="M5 19.5C5.5 18 6 15 6 12a6 6 0 0 1 .34-2"/><path d="M8.65 22c.21-.66.45-1.32.57-2"/><path d="M9 6.8a6 6 0 0 1 9 5.2v2"/></svg>
                        Entrar con Huella
                    </button>
                    <p style="text-align:center;font-size:.78rem;color:var(--mc-text-muted);margin-top:.55rem">O introduce tu PIN personal</p>
                </div>

                <p id="pin-instruccion" style="text-align:center;font-size:.88rem;color:var(--mc-text-secondary);font-weight:600">
                    Introduce tu PIN de 4 a 6 dígitos
                </p>

                <div class="mc-fichar-pin-dots" id="pin-dots" role="status" aria-label="0 dígitos introducidos">
                    <span class="mc-fichar-pin-dot"></span>
                    <span class="mc-fichar-pin-dot"></span>
                    <span class="mc-fichar-pin-dot"></span>
                    <span class="mc-fichar-pin-dot"></span>
                    <span class="mc-fichar-pin-dot" hidden></span>
                    <span class="mc-fichar-pin-dot" hidden></span>
                </div>

                <div class="mc-fichar-keypad" id="pin-keypad">
                    <button type="button" class="mc-fichar-key" data-pin-digit="1">1</button>
                    <button type="button" class="mc-fichar-key" data-pin-digit="2">2</button>
                    <button type="button" class="mc-fichar-key" data-pin-digit="3">3</button>
                    <button type="button" class="mc-fichar-key" data-pin-digit="4">4</button>
                    <button type="button" class="mc-fichar-key" data-pin-digit="5">5</button>
                    <button type="button" class="mc-fichar-key" data-pin-digit="6">6</button>
                    <button type="button" class="mc-fichar-key" data-pin-digit="7">7</button>
                    <button type="button" class="mc-fichar-key" data-pin-digit="8">8</button>
                    <button type="button" class="mc-fichar-key" data-pin-digit="9">9</button>
                    <button type="button" class="mc-fichar-key mc-fichar-key-action" id="btn-pin-borrar" aria-label="Borrar último dígito">Borrar</button>
                    <button type="button" class="mc-fichar-key" data-pin-digit="0">0</button>
                    <button type="button" class="mc-fichar-key mc-fichar-key-submit" id="btn-pin-entrar" disabled>Entrar</button>
                </div>
            </div>
        </section>

        <!-- VISTA 2: SESIÓN ACTIVA DEL EMPLEADO -->
        <section id="vista-panel" class="mc-fichar-stack" hidden>
            <!-- Cabecera de sesión -->
            <div class="mc-fichar-card" style="padding:1rem 1.1rem">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap">
                    <div style="display:flex;align-items:center;gap:.75rem;min-width:0">
                        <span id="panel-avatar" class="mc-fichar-avatar" aria-hidden="true">--</span>
                        <div style="min-width:0">
                            <h2 id="panel-saludo" style="font-size:1.1rem;overflow-wrap:break-word">Hola</h2>
                            <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;margin-top:.2rem">
                                <span id="panel-puesto" style="font-size:.8rem;color:var(--mc-text-secondary)">Personal</span>
                                <span id="panel-badge-estado" class="mc-fichar-pill mc-fichar-pill-neutral">Fuera de turno</span>
                            </div>
                        </div>
                    </div>

                    <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap">
                        <button type="button" id="btn-refrescar-estado" class="mc-btn mc-btn-secondary mc-btn-sm" style="padding:.4rem .65rem;font-size:.8rem">
                            Actualizar
                        </button>
                        <button type="button" id="btn-cambiar-usuario" class="mc-btn mc-btn-secondary mc-btn-sm" style="padding:.4rem .7rem;font-size:.8rem">
                            Cambiar de usuario
                        </button>
                    </div>
                </div>
            </div>

            <!-- Banner para vincular huella tras primer acceso por PIN -->
            <div id="banner-vincular-huella" class="mc-fichar-card" hidden style="background:var(--mc-accent-light);border-color:var(--mc-accent)">
                <h2 style="font-size:.98rem;color:var(--mc-accent)">Acceso rápido con huella</h2>
                <p style="font-size:.85rem;color:var(--mc-text-secondary);margin:.3rem 0 .85rem">
                    Vincula la huella de este móvil para entrar en 1 segundo sin escribir el PIN.
                </p>
                <div style="display:flex;gap:.55rem;flex-wrap:wrap">
                    <button type="button" id="btn-activar-huella" class="mc-btn mc-btn-accent mc-btn-sm">Activar huella</button>
                    <button type="button" id="btn-omitir-huella" class="mc-btn mc-btn-secondary mc-btn-sm">Ahora no</button>
                </div>
            </div>

            <!-- ESTADO A: FUERA DE TURNO -->
            <div id="estado-fuera-turno" class="mc-fichar-stack" hidden>
                <div class="mc-fichar-card">
                    <div style="display:flex;justify-content:space-between;align-items:baseline;gap:.5rem;flex-wrap:wrap">
                        <span style="font-size:.82rem;font-weight:600;color:var(--mc-text-secondary)">Semana actual (Lunes a Domingo)</span>
                        <strong id="resumen-semana-texto" style="font-size:.95rem;color:var(--mc-text)">0h 00m de 40h</strong>
                    </div>
                    <div class="mc-fichar-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="resumen-semana-barra-wrap">
                        <div id="resumen-semana-barra" class="mc-fichar-progress-fill" style="width:0%"></div>
                    </div>
                </div>

                <div class="mc-fichar-card" style="text-align:center;padding:1.35rem">
                    <button type="button" id="btn-iniciar-jornada" class="mc-fichar-hero-btn">
                        <svg aria-hidden="true" width="38" height="38" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.14v14l11-7-11-7z"/></svg>
                        <span>INICIAR JORNADA</span>
                        <span style="font-size:.82rem;font-weight:500;opacity:.92">Registra tu hora de entrada</span>
                    </button>

                    <p id="gps-aviso-entrada" style="margin-top:.85rem;font-size:.82rem;color:var(--mc-text-secondary)">
                        Al pulsar se registrará la hora oficial y la ubicación si está disponible.
                    </p>
                </div>

                <div id="card-ultima-jornada" class="mc-fichar-card" hidden>
                    <h2 style="font-size:.92rem;color:var(--mc-text-secondary);margin-bottom:.35rem">Última jornada registrada</h2>
                    <p id="ultima-jornada-detalle" style="font-size:.92rem;font-weight:600;color:var(--mc-text)"></p>
                </div>
            </div>

            <!-- ESTADO B: EN CURSO / EN PAUSA -->
            <div id="estado-activo" class="mc-fichar-stack" hidden>
                <div class="mc-fichar-timer-card">
                    <p id="timer-subtitulo" style="font-size:.78rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;opacity:.78">
                        Tiempo trabajado hoy
                    </p>
                    <div id="timer-reloj" class="mc-fichar-timer-digits" aria-label="Tiempo trabajado hoy">00:00:00</div>
                    <p id="timer-entrada-info" style="font-size:.85rem;color:#F09E7C;font-weight:600">Entrada registrada</p>
                </div>

                <button type="button" id="btn-pausa" class="mc-fichar-btn-pause">
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><line x1="6" x2="6" y1="2" y2="4"/><line x1="10" x2="10" y1="2" y2="4"/><line x1="14" x2="14" y1="2" y2="4"/></svg>
                    <span>TOMAR PAUSA / COMIDA</span>
                </button>

                <button type="button" id="btn-reanudar" class="mc-fichar-btn-resume" hidden>
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.14v14l11-7-11-7z"/></svg>
                    <span>REANUDAR JORNADA</span>
                </button>

                <button type="button" id="btn-finalizar" class="mc-fichar-btn-stop">
                    <span>FINALIZAR JORNADA</span>
                    <span style="font-size:.76rem;font-weight:500;opacity:.92">Registra tu salida oficial</span>
                </button>
            </div>

            <!-- ESTADO C: JORNADA COMPLETADA O PENDIENTE DE REVISIÓN -->
            <div id="estado-completada" hidden class="mc-fichar-card" style="text-align:center;padding:1.5rem 1.25rem">
                <div style="width:52px;height:52px;margin:0 auto .85rem;border-radius:var(--mc-radius-full);background:rgba(47, 125, 79, 0.14);color:var(--mc-success);display:flex;align-items:center;justify-content:center">
                    <svg aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                </div>
                <h2 id="completada-titulo" style="font-size:1.15rem;margin-bottom:.35rem">Jornada de hoy completada</h2>
                <p id="completada-resumen" style="font-size:.92rem;color:var(--mc-text-secondary);margin-bottom:.75rem"></p>
                <p id="completada-nota" style="font-size:.82rem;color:var(--mc-text-muted)"></p>
            </div>

            <!-- ESTADO D: MODO VACACIONES / AUSENCIA -->
            <div id="estado-vacaciones" class="mc-fichar-stack" hidden>
                <div class="mc-fichar-card" style="text-align:center;padding:1.5rem 1.25rem;border-color:var(--mc-accent)">
                    <div style="width:58px;height:58px;margin:0 auto .85rem;border-radius:var(--mc-radius-full);background:var(--mc-accent-light);color:var(--mc-accent);display:flex;align-items:center;justify-content:center">
                        <svg aria-hidden="true" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
                    </div>
                    <h2 id="vacaciones-titulo" style="font-size:1.2rem;color:var(--mc-accent);margin-bottom:.3rem">¡Estás de vacaciones!</h2>
                    <p id="vacaciones-periodo" style="font-size:.9rem;color:var(--mc-text-secondary);margin-bottom:.85rem"></p>
                    <span class="mc-fichar-pill mc-fichar-pill-vac">Fichaje pausado automáticamente</span>
                </div>

                <div class="mc-fichar-card">
                    <h2 style="font-size:.95rem;margin-bottom:.75rem">Tu bolsa anual de días</h2>
                    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.6rem;text-align:center">
                        <div style="padding:.65rem .4rem;background:var(--mc-bg-alt);border-radius:var(--mc-radius)">
                            <div id="bolsa-disfrutados" style="font-size:1.25rem;font-weight:800;color:var(--mc-accent)">0</div>
                            <div style="font-size:.74rem;color:var(--mc-text-secondary)">Disfrutados</div>
                        </div>
                        <div style="padding:.65rem .4rem;background:rgba(47, 125, 79, 0.12);border-radius:var(--mc-radius)">
                            <div id="bolsa-restantes" style="font-size:1.25rem;font-weight:800;color:var(--mc-success)">30</div>
                            <div style="font-size:.74rem;color:var(--mc-success)">Restantes</div>
                        </div>
                        <div style="padding:.65rem .4rem;background:var(--mc-bg-alt);border-radius:var(--mc-radius)">
                            <div id="bolsa-asuntos" style="font-size:1.25rem;font-weight:800;color:var(--mc-text)">0</div>
                            <div style="font-size:.74rem;color:var(--mc-text-secondary)">Asuntos p.</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- DIALOGO NATIVO DE CONFIRMACIÓN PARA FINALIZAR JORNADA -->
    <dialog id="dialog-confirmar-salida" class="mc-dialog" aria-labelledby="dialog-salida-titulo">
        <h2 id="dialog-salida-titulo" style="font-size:1.15rem;margin-bottom:.45rem">¿Finalizar la jornada de hoy?</h2>
        <p style="font-size:.9rem;color:var(--mc-text-secondary);margin-bottom:1.15rem">
            Se registrará tu hora oficial de salida y no podrás iniciar otra jornada hoy.
        </p>
        <form method="dialog" style="display:flex;gap:.65rem;justify-content:flex-end;flex-wrap:wrap">
            <button type="submit" value="cancel" autofocus class="mc-btn mc-btn-secondary" style="flex:1 1 130px">
                Seguir trabajando
            </button>
            <button type="submit" value="confirm" class="mc-btn mc-btn-danger" style="flex:1 1 130px">
                Sí, finalizar
            </button>
        </form>
    </dialog>

    <footer class="mc-fichar-footer">
        <p id="fichaje-recordatorio-info" hidden style="margin-bottom:.45rem;font-weight:600;color:var(--mc-accent)"></p>
        <div id="fichaje-probar-aviso-wrap" hidden style="margin-bottom:.75rem">
            <button type="button" id="btn-probar-aviso-local" class="mc-btn mc-btn-secondary mc-btn-sm" style="padding:.32rem .7rem;font-size:.78rem">
                Probar notificación de entrada (en 5 s)
            </button>
        </div>
        <p>¿Has fichado por error o tienes un problema?</p>
        <div class="mc-fichar-support-links">
            <a href="tel:965700947" class="mc-fichar-support-link">
                Llamar: 965 70 09 47
            </a>
            <a href="https://wa.me/34685949486?text=Hola%2C%20he%20tenido%20un%20problema%20al%20fichar%20hoy."
               target="_blank"
               rel="noopener noreferrer"
               class="mc-fichar-support-link">
                WhatsApp: 685 94 94 86
            </a>
        </div>
    </footer>
</div>

</body>
</html>
