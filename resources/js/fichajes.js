/* ================================================================
   MR. CLIMA — App Móvil de Control Horario (/fichar)
   ================================================================ */

if (localStorage.getItem('mc-theme') === 'dark') {
  document.documentElement.setAttribute('data-theme', 'dark');
}

const TOKEN_STORAGE_KEY = 'mc-fichaje-token';
const BIO_STORAGE_PREFIX = 'mc-fichaje-bio-';

const appEl = document.getElementById('fichaje-app');
const API_BASE = appEl?.dataset.apiBase || '/api';
const SW_URL = appEl?.dataset.swUrl || '/sw.js';
const PUNTO_QR = appEl?.dataset.puntoQr || '';

const NOTIF_IDS_GESTIONADOS = [4101, 4102, 4103, 4104, 4105, 4201];
const NOTIF_SALIDA_HOY_ID = 4201;
const NOTIF_TEST_ID = 4299;
// En Android NotificationChannel el máximo válido es IMPORTANCE_HIGH = 4 (5 lanza excepción y deja el canal sin crear).
const NOTIF_CHANNEL_ID = 'mrclima_avisos_v2';

const els = {
  btnInstalarPwa: document.getElementById('btn-instalar-pwa'),
  recordatorioInfo: document.getElementById('fichaje-recordatorio-info'),
  probarAvisoWrap: document.getElementById('fichaje-probar-aviso-wrap'),
  btnProbarAvisoLocal: document.getElementById('btn-probar-aviso-local'),
  liveStatus: document.getElementById('fichaje-live-status'),
  alertBox: document.getElementById('fichaje-alert'),
  vistaCargando: document.getElementById('vista-cargando'),
  vistaLogin: document.getElementById('vista-login'),
  vistaPanel: document.getElementById('vista-panel'),

  pasoSeleccion: document.getElementById('paso-seleccion-empleado'),
  pasoPin: document.getElementById('paso-pin-empleado'),
  listaEmpleados: document.getElementById('lista-empleados'),
  loginAvatar: document.getElementById('login-avatar'),
  loginNombre: document.getElementById('login-nombre'),
  loginPuesto: document.getElementById('login-puesto'),
  btnVolverLista: document.getElementById('btn-volver-lista'),
  bloqueHuellaLogin: document.getElementById('bloque-huella-login'),
  btnLoginHuella: document.getElementById('btn-login-huella'),
  pinDots: document.getElementById('pin-dots'),
  btnPinBorrar: document.getElementById('btn-pin-borrar'),
  btnPinEntrar: document.getElementById('btn-pin-entrar'),

  panelAvatar: document.getElementById('panel-avatar'),
  panelSaludo: document.getElementById('panel-saludo'),
  panelPuesto: document.getElementById('panel-puesto'),
  panelBadgeEstado: document.getElementById('panel-badge-estado'),
  btnRefrescarEstado: document.getElementById('btn-refrescar-estado'),
  btnCambiarUsuario: document.getElementById('btn-cambiar-usuario'),

  bannerVincularHuella: document.getElementById('banner-vincular-huella'),
  btnActivarHuella: document.getElementById('btn-activar-huella'),
  btnOmitirHuella: document.getElementById('btn-omitir-huella'),

  estadoFueraTurno: document.getElementById('estado-fuera-turno'),
  resumenSemanaTexto: document.getElementById('resumen-semana-texto'),
  resumenSemanaBarra: document.getElementById('resumen-semana-barra'),
  resumenSemanaBarraWrap: document.getElementById('resumen-semana-barra-wrap'),
  btnIniciarJornada: document.getElementById('btn-iniciar-jornada'),
  gpsAvisoEntrada: document.getElementById('gps-aviso-entrada'),
  cardUltimaJornada: document.getElementById('card-ultima-jornada'),
  ultimaJornadaDetalle: document.getElementById('ultima-jornada-detalle'),

  estadoActivo: document.getElementById('estado-activo'),
  timerSubtitulo: document.getElementById('timer-subtitulo'),
  timerReloj: document.getElementById('timer-reloj'),
  timerEntradaInfo: document.getElementById('timer-entrada-info'),
  btnPausa: document.getElementById('btn-pausa'),
  btnReanudar: document.getElementById('btn-reanudar'),
  btnFinalizar: document.getElementById('btn-finalizar'),

  estadoCompletada: document.getElementById('estado-completada'),
  completadaTitulo: document.getElementById('completada-titulo'),
  completadaResumen: document.getElementById('completada-resumen'),
  completadaNota: document.getElementById('completada-nota'),

  estadoVacaciones: document.getElementById('estado-vacaciones'),
  vacacionesTitulo: document.getElementById('vacaciones-titulo'),
  vacacionesPeriodo: document.getElementById('vacaciones-periodo'),
  bolsaDisfrutados: document.getElementById('bolsa-disfrutados'),
  bolsaRestantes: document.getElementById('bolsa-restantes'),
  bolsaAsuntos: document.getElementById('bolsa-asuntos'),

  dialogSalida: document.getElementById('dialog-confirmar-salida'),
};

let authToken = localStorage.getItem(TOKEN_STORAGE_KEY) || '';
let empleadosLista = [];
let empleadoSeleccionado = null;
let estadoActualPayload = null;
let pinActual = '';
let enviandoPeticion = false;
let timerInterval = null;
let segundosBase = 0;
let momentoSyncMs = 0;

function mostrarAlerta(mensaje = '') {
  if (!els.alertBox) return;
  if (!mensaje) {
    els.alertBox.hidden = true;
    els.alertBox.textContent = '';
    return;
  }
  els.alertBox.textContent = mensaje;
  els.alertBox.hidden = false;
}

function anunciarEstado(mensaje) {
  if (els.liveStatus) {
    els.liveStatus.textContent = mensaje;
  }
}

function mostrarVista(nombre) {
  els.vistaCargando.hidden = nombre !== 'cargando';
  els.vistaLogin.hidden = nombre !== 'login';
  els.vistaPanel.hidden = nombre !== 'panel';
}

async function apiFetch(method, path, body = null, conToken = false) {
  const headers = { Accept: 'application/json' };
  let reqBody;

  if (body !== null) {
    headers['Content-Type'] = 'application/json';
    reqBody = JSON.stringify(body);
  }
  if (conToken && authToken) {
    headers.Authorization = `Bearer ${authToken}`;
  }

  const response = await fetch(`${API_BASE}${path}`, {
    method,
    headers,
    body: reqBody,
  });

  const json = await response.json().catch(() => null);
  return { ok: response.ok, status: response.status, json };
}

/* ------ Utilidades Base64URL y Biometría Local (WebAuthn) ------ */

function bufferToBase64Url(buffer) {
  const bytes = new Uint8Array(buffer);
  let binary = '';
  for (let i = 0; i < bytes.byteLength; i += 1) {
    binary += String.fromCharCode(bytes[i]);
  }
  return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

function base64UrlToBuffer(base64url) {
  const padding = '='.repeat((4 - (base64url.length % 4)) % 4);
  const base64 = (base64url + padding).replace(/-/g, '+').replace(/_/g, '/');
  const binary = atob(base64);
  const bytes = new Uint8Array(binary.length);
  for (let i = 0; i < binary.length; i += 1) {
    bytes[i] = binary.charCodeAt(i);
  }
  return bytes;
}

function getStoredBio(empleadoId) {
  try {
    const raw = localStorage.getItem(`${BIO_STORAGE_PREFIX}${empleadoId}`);
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
}

function saveStoredBio(empleadoId, id, rawIdBuffer) {
  try {
    localStorage.setItem(
      `${BIO_STORAGE_PREFIX}${empleadoId}`,
      JSON.stringify({ id, rawId: bufferToBase64Url(rawIdBuffer) }),
    );
  } catch {
    // Silenciar si el navegador restringe almacenamiento local.
  }
}

async function soportaBiometriaDispositivo() {
  if (!window.isSecureContext || typeof window.PublicKeyCredential === 'undefined') {
    return false;
  }

  try {
    if (typeof window.PublicKeyCredential.getClientCapabilities === 'function') {
      const caps = await window.PublicKeyCredential.getClientCapabilities();
      if (typeof caps.passkeyPlatformAuthenticator === 'boolean') {
        return caps.passkeyPlatformAuthenticator;
      }
    }
    if (typeof window.PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable === 'function') {
      return await window.PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
    }
  } catch {
    return false;
  }

  return false;
}

async function iniciarLoginConHuella() {
  if (!empleadoSeleccionado || enviandoPeticion) return;
  const bioGuardada = getStoredBio(empleadoSeleccionado.id);
  if (!bioGuardada?.rawId) return;

  mostrarAlerta('');
  enviandoPeticion = true;
  els.btnLoginHuella.disabled = true;

  try {
    const challenge = crypto.getRandomValues(new Uint8Array(32));
    const credential = await navigator.credentials.get({
      publicKey: {
        challenge,
        allowCredentials: [
          {
            type: 'public-key',
            id: base64UrlToBuffer(bioGuardada.rawId),
            transports: ['internal'],
          },
        ],
        userVerification: 'required',
        timeout: 60000,
      },
    });

    const credentialId = credential?.id || bioGuardada.id;
    const { ok, json } = await apiFetch('POST', '/fichajes/biometria/login', {
      empleado_id: empleadoSeleccionado.id,
      credential_id: credentialId,
    });

    if (!ok || !json?.token) {
      mostrarAlerta(json?.message || 'Huella no reconocida. Usa tu PIN personal.');
      return;
    }

    authToken = json.token;
    localStorage.setItem(TOKEN_STORAGE_KEY, authToken);
    await cargarEstadoPanel();
  } catch (err) {
    if (err?.name !== 'NotAllowedError' && err?.name !== 'AbortError') {
      mostrarAlerta('No se pudo verificar la huella en este dispositivo. Usa tu PIN.');
    }
  } finally {
    enviandoPeticion = false;
    els.btnLoginHuella.disabled = false;
  }
}

async function vincularHuellaEnDispositivo() {
  const empleado = estadoActualPayload?.empleado;
  if (!empleado || enviandoPeticion) return;

  mostrarAlerta('');
  enviandoPeticion = true;
  els.btnActivarHuella.disabled = true;

  try {
    const challenge = crypto.getRandomValues(new Uint8Array(32));
    const userId = new TextEncoder().encode(`mrclima-emp-${empleado.id}`);
    const credential = await navigator.credentials.create({
      publicKey: {
        challenge,
        rp: { name: 'Mister Clima Control Horario' },
        user: {
          id: userId,
          name: `empleado-${empleado.id}@misterclima.es`,
          displayName: empleado.nombre_completo,
        },
        pubKeyCredParams: [
          { type: 'public-key', alg: -7 },
          { type: 'public-key', alg: -257 },
        ],
        authenticatorSelection: {
          authenticatorAttachment: 'platform',
          userVerification: 'required',
          residentKey: 'preferred',
        },
        timeout: 60000,
      },
    });

    if (!credential?.id || !credential?.rawId) {
      mostrarAlerta('El navegador no devolvió una credencial biométrica válida.');
      return;
    }

    const { ok, json } = await apiFetch(
      'POST',
      '/fichajes/biometria/registrar',
      { credential_id: credential.id },
      true,
    );

    if (!ok) {
      mostrarAlerta(json?.message || 'No se pudo registrar la huella.');
      return;
    }

    saveStoredBio(empleado.id, credential.id, credential.rawId);
    estadoActualPayload.empleado.tiene_biometria = true;
    els.bannerVincularHuella.hidden = true;
    anunciarEstado('Huella vinculada correctamente.');
  } catch (err) {
    if (err?.name !== 'NotAllowedError' && err?.name !== 'AbortError') {
      mostrarAlerta('No se pudo activar la huella en este dispositivo.');
    }
  } finally {
    enviandoPeticion = false;
    els.btnActivarHuella.disabled = false;
  }
}

/* ------ Flujo de Login y Teclado PIN ------ */

function actualizarDotsPin() {
  const dots = els.pinDots.querySelectorAll('.mc-fichar-pin-dot');
  const totalVisible = Math.max(4, pinActual.length);
  dots.forEach((dot, idx) => {
    dot.hidden = idx >= totalVisible;
    dot.classList.toggle('filled', idx < pinActual.length);
  });
  els.pinDots.setAttribute('aria-label', `${pinActual.length} dígitos introducidos`);
  els.btnPinEntrar.disabled = pinActual.length < 4 || enviandoPeticion;
}

function seleccionarEmpleado(emp) {
  empleadoSeleccionado = emp;
  pinActual = '';
  mostrarAlerta('');
  actualizarDotsPin();

  els.loginAvatar.textContent = emp.iniciales;
  els.loginNombre.textContent = emp.nombre_completo;
  els.loginPuesto.textContent = emp.puesto;

  const bioLocal = getStoredBio(emp.id);
  const puedeHuella = Boolean(emp.tiene_biometria && bioLocal?.rawId);
  els.bloqueHuellaLogin.hidden = !puedeHuella;

  els.pasoSeleccion.hidden = true;
  els.pasoPin.hidden = false;
}

function renderListaEmpleados() {
  els.listaEmpleados.innerHTML = '';

  if (empleadosLista.length === 0) {
    const p = document.createElement('p');
    p.style.color = 'var(--mc-text-secondary)';
    p.textContent = 'No hay empleados activos configurados todavía.';
    els.listaEmpleados.appendChild(p);
    return;
  }

  empleadosLista.forEach((emp) => {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'mc-fichar-worker-btn';

    const left = document.createElement('div');
    left.style.cssText = 'display:flex;align-items:center;gap:.75rem;min-width:0';

    const avatar = document.createElement('span');
    avatar.className = 'mc-fichar-avatar';
    avatar.setAttribute('aria-hidden', 'true');
    avatar.textContent = emp.iniciales;

    const info = document.createElement('div');
    info.style.minWidth = '0';

    const nombre = document.createElement('div');
    nombre.style.cssText = 'font-weight:700;font-size:.98rem;color:var(--mc-text)';
    nombre.textContent = emp.nombre_completo;

    const puesto = document.createElement('div');
    puesto.style.cssText = 'font-size:.8rem;color:var(--mc-text-secondary)';
    puesto.textContent = emp.puesto;

    info.append(nombre, puesto);
    left.append(avatar, info);

    const action = document.createElement('span');
    action.style.cssText = 'font-size:.85rem;font-weight:700;color:var(--mc-primary);flex-shrink:0';
    action.textContent = 'Elegir →';

    btn.append(left, action);
    btn.addEventListener('click', () => seleccionarEmpleado(emp));
    els.listaEmpleados.appendChild(btn);
  });
}

async function enviarLoginPin() {
  if (!empleadoSeleccionado || pinActual.length < 4 || enviandoPeticion) return;

  mostrarAlerta('');
  enviandoPeticion = true;
  els.btnPinEntrar.disabled = true;

  try {
    const { ok, json } = await apiFetch('POST', '/fichajes/login', {
      empleado_id: empleadoSeleccionado.id,
      pin: pinActual,
    });

    if (!ok || !json?.token) {
      pinActual = '';
      actualizarDotsPin();
      mostrarAlerta(json?.message || 'PIN incorrecto. Inténtalo de nuevo.');
      return;
    }

    authToken = json.token;
    localStorage.setItem(TOKEN_STORAGE_KEY, authToken);
    pinActual = '';
    actualizarDotsPin();
    await cargarEstadoPanel();
  } catch {
    mostrarAlerta('Error de conexión con el servidor.');
  } finally {
    enviandoPeticion = false;
    actualizarDotsPin();
  }
}

async function cargarListaEmpleados() {
  mostrarAlerta('');
  els.pasoSeleccion.hidden = false;
  els.pasoPin.hidden = true;
  mostrarVista('login');

  try {
    const { ok, json } = await apiFetch('GET', '/fichajes/empleados');
    if (!ok) {
      mostrarAlerta('No se pudo cargar el listado de empleados.');
      return;
    }
    empleadosLista = json?.data || [];
    renderListaEmpleados();
  } catch {
    mostrarAlerta('Error de red al cargar los empleados.');
  }
}

/* ------ Cronómetro, Geolocalización y Estados del Panel ------ */

function formatearSegundos(segundosTotales) {
  const s = Math.max(0, Math.floor(segundosTotales));
  const horas = String(Math.floor(s / 3600)).padStart(2, '0');
  const mins = String(Math.floor((s % 3600) / 60)).padStart(2, '0');
  const segs = String(s % 60).padStart(2, '0');
  return `${horas}:${mins}:${segs}`;
}

function formatearMinutos(minutosTotales) {
  const m = Math.max(0, Math.round(minutosTotales));
  const h = Math.floor(m / 60);
  const rest = String(m % 60).padStart(2, '0');
  return `${h}h ${rest}m`;
}

function detenerCronometro() {
  if (timerInterval) {
    clearInterval(timerInterval);
    timerInterval = null;
  }
}

function iniciarCronometro(segundosIniciales, pausado) {
  detenerCronometro();
  segundosBase = Math.max(0, segundosIniciales);
  momentoSyncMs = Date.now();

  const pintar = () => {
    const transcurrido = pausado
      ? segundosBase
      : segundosBase + Math.floor((Date.now() - momentoSyncMs) / 1000);
    els.timerReloj.textContent = formatearSegundos(transcurrido);
  };

  pintar();
  if (!pausado) {
    timerInterval = setInterval(pintar, 1000);
  }
}

function obtenerUbicacionFlexible() {
  return new Promise((resolve) => {
    if (!('geolocation' in navigator)) {
      resolve({ latitud: null, longitud: null, precision_gps: null, gps_estado: 'sin_cobertura' });
      return;
    }

    let resuelto = false;
    const timeoutId = setTimeout(() => {
      if (!resuelto) {
        resuelto = true;
        resolve({ latitud: null, longitud: null, precision_gps: null, gps_estado: 'sin_cobertura' });
      }
    }, 4000);

    navigator.geolocation.getCurrentPosition(
      (pos) => {
        if (resuelto) return;
        resuelto = true;
        clearTimeout(timeoutId);
        resolve({
          latitud: Number(pos.coords.latitude.toFixed(6)),
          longitud: Number(pos.coords.longitude.toFixed(6)),
          precision_gps: Math.round(pos.coords.accuracy || 0),
          gps_estado: 'ok',
        });
      },
      (err) => {
        if (resuelto) return;
        resuelto = true;
        clearTimeout(timeoutId);
        resolve({
          latitud: null,
          longitud: null,
          precision_gps: null,
          gps_estado: err?.code === 1 ? 'permiso_denegado' : 'sin_cobertura',
        });
      },
      { enableHighAccuracy: true, timeout: 3800, maximumAge: 30000 },
    );
  });
}

async function registrarFichaje(tipo) {
  if (enviandoPeticion) return;

  mostrarAlerta('');
  enviandoPeticion = true;

  const botones = [els.btnIniciarJornada, els.btnPausa, els.btnReanudar, els.btnFinalizar];
  botones.forEach((b) => { if (b) b.disabled = true; });
  anunciarEstado('Registrando fichaje...');

  try {
    const geo = await obtenerUbicacionFlexible();
    const payload = {
      tipo,
      latitud: geo.latitud,
      longitud: geo.longitud,
      precision_gps: geo.precision_gps,
      gps_estado: geo.gps_estado,
    };
    if (PUNTO_QR) {
      payload.punto_qr = PUNTO_QR;
    }

    const { ok, status, json } = await apiFetch('POST', '/fichajes', payload, true);

    if (status === 401) {
      cerrarSesionLocal();
      return;
    }

    if (!ok) {
      mostrarAlerta(json?.message || 'No se pudo registrar el fichaje.');
      return;
    }

    anunciarEstado(json?.message || 'Fichaje registrado correctamente.');
    await cargarEstadoPanel();
  } catch {
    mostrarAlerta('Error de conexión al enviar el fichaje. Comprueba tu cobertura.');
  } finally {
    enviandoPeticion = false;
    botones.forEach((b) => { if (b) b.disabled = false; });
  }
}

async function renderEstadoPanel(data) {
  estadoActualPayload = data;
  const emp = data.empleado;
  const estado = data.estado_actual;

  els.panelAvatar.textContent = emp.iniciales;
  els.panelAvatar.classList.toggle('mc-fichar-avatar-vac', estado === 'vacaciones');
  els.panelSaludo.textContent = `Hola, ${emp.nombre}`;
  els.panelPuesto.textContent = emp.puesto;

  const badges = {
    fuera_turno: ['Fuera de turno', 'mc-fichar-pill-neutral'],
    en_curso: ['En jornada', 'mc-fichar-pill-active'],
    en_pausa: ['En pausa', 'mc-fichar-pill-pause'],
    completada: ['Jornada completada', 'mc-fichar-pill-active'],
    pendiente_revision: ['Pendiente revisión', 'mc-fichar-pill-pause'],
    vacaciones: ['De vacaciones', 'mc-fichar-pill-vac'],
  };
  const [badgeTexto, badgeClase] = badges[estado] || badges.fuera_turno;
  els.panelBadgeEstado.textContent = badgeTexto;
  els.panelBadgeEstado.className = `mc-fichar-pill ${badgeClase}`;

  // Ocultar todos los estados primero
  els.estadoFueraTurno.hidden = true;
  els.estadoActivo.hidden = true;
  els.estadoCompletada.hidden = true;
  els.estadoVacaciones.hidden = true;
  detenerCronometro();

  // Ofrecer huella si no la tiene vinculada localmente y el móvil la soporta
  const bioLocal = getStoredBio(emp.id);
  const omitida = sessionStorage.getItem(`mc-omitir-bio-${emp.id}`) === '1';
  if ((!emp.tiene_biometria || !bioLocal) && !omitida && await soportaBiometriaDispositivo()) {
    els.bannerVincularHuella.hidden = false;
  } else {
    els.bannerVincularHuella.hidden = true;
  }

  if (estado === 'fuera_turno') {
    els.estadoFueraTurno.hidden = false;
    const minSemana = data.resumen_semanal?.minutos_trabajados || 0;
    const objSemana = data.resumen_semanal?.minutos_objetivo || 2400;
    const pct = Math.min(100, Math.round((minSemana / objSemana) * 100));
    els.resumenSemanaTexto.textContent = `${formatearMinutos(minSemana)} de ${Math.round(objSemana / 60)}h`;
    els.resumenSemanaBarra.style.width = `${pct}%`;
    els.resumenSemanaBarraWrap.setAttribute('aria-valuenow', String(pct));

    if (data.ultima_jornada) {
      els.cardUltimaJornada.hidden = false;
      const u = data.ultima_jornada;
      const fechaLegible = String(u.fecha || '').slice(0, 10);
      const tramo = u.hora_entrada && u.hora_salida
        ? `${u.hora_entrada.slice(0, 5)} a ${u.hora_salida.slice(0, 5)}`
        : 'Sin salida cerrada';
      els.ultimaJornadaDetalle.textContent = `${fechaLegible}: ${tramo} (${formatearMinutos(u.minutos_trabajados || 0)})`;
    } else {
      els.cardUltimaJornada.hidden = true;
    }
  } else if (estado === 'en_curso' || estado === 'en_pausa') {
    els.estadoActivo.hidden = false;
    const enPausa = estado === 'en_pausa';
    els.timerSubtitulo.textContent = enPausa ? 'Cronómetro pausado' : 'Tiempo trabajado hoy';
    const horaEntrada = data.jornada_hoy?.hora_entrada?.slice(0, 5) || '--:--';
    els.timerEntradaInfo.textContent = `Entrada registrada a las ${horaEntrada}`;
    els.btnPausa.hidden = enPausa;
    els.btnReanudar.hidden = !enPausa;
    iniciarCronometro(data.segundos_trabajados_hoy || 0, enPausa);
  } else if (estado === 'completada' || estado === 'pendiente_revision') {
    els.estadoCompletada.hidden = false;
    const j = data.jornada_hoy;
    const entrada = j?.hora_entrada?.slice(0, 5) || '--:--';
    const salida = j?.hora_salida?.slice(0, 5) || '--:--';

    if (estado === 'pendiente_revision') {
      els.completadaTitulo.textContent = 'Jornada pendiente de revisión';
      els.completadaResumen.textContent = `Entrada registrada a las ${entrada}, sin salida registrada.`;
      els.completadaNota.textContent = 'Tu responsable ajustará la hora de salida en el panel.';
    } else {
      els.completadaTitulo.textContent = '¡Jornada de hoy completada!';
      els.completadaResumen.textContent = `De ${entrada} a ${salida} · ${formatearMinutos(j?.minutos_trabajados || 0)} trabajados (${j?.minutos_pausa || 0} min de pausa).`;
      els.completadaNota.textContent = 'Descansa hasta tu próximo turno.';
    }
  } else if (estado === 'vacaciones') {
    els.estadoVacaciones.hidden = false;
    const vac = data.vacacion_activa;
    const tipos = {
      vacaciones: '¡Estás de vacaciones!',
      baja_medica: 'Baja médica registrada',
      asuntos_propios: 'Día de asuntos propios',
    };
    els.vacacionesTitulo.textContent = tipos[vac?.tipo] || 'Ausencia registrada';
    els.vacacionesPeriodo.textContent = vac
      ? `Del ${String(vac.fecha_inicio).slice(0, 10)} al ${String(vac.fecha_fin).slice(0, 10)}`
      : '';
    els.bolsaDisfrutados.textContent = String(data.bolsa_vacaciones?.dias_disfrutados ?? 0);
    els.bolsaRestantes.textContent = String(data.bolsa_vacaciones?.dias_restantes ?? 30);
    els.bolsaAsuntos.textContent = String(data.bolsa_vacaciones?.dias_asuntos_propios ?? 0);
  }

  mostrarVista('panel');
  sincronizarRecordatoriosLocales(data);
}

/* ------ PWA (Service Worker + Instalación) y Notificaciones Locales APK ------ */

function registrarServiceWorker() {
  if (!('serviceWorker' in navigator) || window.Capacitor?.isNativePlatform?.()) {
    return;
  }
  window.addEventListener('load', () => {
    navigator.serviceWorker.register(SW_URL).catch(() => null);
  });
}

function inicializarInstalacionPwa() {
  const btn = els.btnInstalarPwa;
  if (!btn || window.Capacitor?.isNativePlatform?.()) return;

  const soportaWebInstall = typeof Navigator.prototype.install === 'function';
  let deferredInstallPrompt;

  if (soportaWebInstall) {
    btn.hidden = false;
  }

  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;
    if (!soportaWebInstall) {
      btn.hidden = false;
    }
  });

  btn.addEventListener('click', async () => {
    if (btn.getAttribute('aria-disabled') === 'true') return;
    btn.setAttribute('aria-disabled', 'true');

    try {
      if (soportaWebInstall) {
        await navigator.install();
        anunciarEstado('Aplicación instalada correctamente.');
        btn.hidden = true;
      } else if (deferredInstallPrompt) {
        const promptEvent = deferredInstallPrompt;
        deferredInstallPrompt = undefined;
        await promptEvent.prompt();
        const { outcome } = await promptEvent.userChoice;
        if (outcome === 'accepted') {
          anunciarEstado('Aplicación instalada correctamente.');
        }
        if (!deferredInstallPrompt) {
          btn.hidden = true;
        }
      }
    } catch (error) {
      if (error?.name !== 'AbortError') {
        mostrarAlerta('No se pudo iniciar la instalación de la app.');
      }
    } finally {
      btn.removeAttribute('aria-disabled');
    }
  });
}

function obtenerPluginNotificacionesLocales() {
  return window.Capacitor?.Plugins?.LocalNotifications || null;
}

function sumarCincoMinutos(hhmm) {
  if (!hhmm || typeof hhmm !== 'string' || !/^\d{2}:\d{2}/.test(hhmm)) {
    return null;
  }
  const [horas, minutos] = hhmm.slice(0, 5).split(':').map(Number);
  if (Number.isNaN(horas) || Number.isNaN(minutos)) return null;

  const total = horas * 60 + minutos + 5;
  return {
    hour: Math.floor(total / 60) % 24,
    minute: total % 60,
  };
}

async function cancelarRecordatoriosLocales() {
  if (els.recordatorioInfo) {
    els.recordatorioInfo.hidden = true;
    els.recordatorioInfo.textContent = '';
  }
  const plugin = obtenerPluginNotificacionesLocales();
  if (!plugin) return;

  try {
    await plugin.cancel({
      notifications: NOTIF_IDS_GESTIONADOS.map((id) => ({ id })),
    });
  } catch {
    // Ignorar si el sistema operativo no tiene permisos concedidos aún.
  }
}

function formatearFechaAvisoCorto(fecha, ahora) {
  const hh = String(fecha.getHours()).padStart(2, '0');
  const mm = String(fecha.getMinutes()).padStart(2, '0');
  const esHoy =
    fecha.getFullYear() === ahora.getFullYear() &&
    fecha.getMonth() === ahora.getMonth() &&
    fecha.getDate() === ahora.getDate();

  if (esHoy) return `hoy a las ${hh}:${mm}`;
  const dias = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
  return `${dias[fecha.getDay()]} a las ${hh}:${mm}`;
}

async function asegurarCanalNotificaciones(plugin) {
  if (typeof plugin.createChannel !== 'function') return false;
  try {
    await plugin.createChannel({
      id: NOTIF_CHANNEL_ID,
      name: 'Avisos de Entrada y Salida',
      description: 'Recordatorios de fichaje de Mister Clima',
      importance: 4,
      visibility: 1,
      vibration: true,
    });
    return true;
  } catch {
    return false;
  }
}

async function probarNotificacionEntrada5s() {
  const plugin = obtenerPluginNotificacionesLocales();
  if (!plugin) return;

  try {
    let permiso = await plugin.checkPermissions();
    if (permiso?.display === 'prompt' || permiso?.display === 'prompt-with-rationale') {
      permiso = await plugin.requestPermissions();
    }
    if (permiso?.display !== 'granted') {
      mostrarAlerta('Permiso de notificaciones desactivado en Ajustes de Android.');
      return;
    }

    const usarCanal = await asegurarCanalNotificaciones(plugin);
    const disparo = new Date(Date.now() + 5000);
    const notif = {
      id: NOTIF_TEST_ID,
      title: '¿Has fichado la entrada?',
      body: 'Recuerda iniciar tu jornada en la app de Mr. Clima.',
      schedule: {
        at: disparo,
        allowWhileIdle: true,
      },
    };
    if (usarCanal) {
      notif.channelId = NOTIF_CHANNEL_ID;
    }

    await plugin.schedule({ notifications: [notif] });
    if (els.recordatorioInfo) {
      els.recordatorioInfo.textContent = 'Prueba enviada: bloquea o sal de la app, sonará en 5 segundos...';
      els.recordatorioInfo.hidden = false;
    }
  } catch (err) {
    mostrarAlerta(`Error al programar aviso en Android: ${err?.message || 'desconocido'}`);
  }
}

async function sincronizarRecordatoriosLocales(data) {
  const plugin = obtenerPluginNotificacionesLocales();
  if (!plugin || !data) return;

  if (els.probarAvisoWrap) {
    els.probarAvisoWrap.hidden = false;
  }

  try {
    let permiso = await plugin.checkPermissions();
    if (permiso?.display === 'prompt' || permiso?.display === 'prompt-with-rationale') {
      permiso = await plugin.requestPermissions();
    }
    if (permiso?.display !== 'granted') {
      if (els.recordatorioInfo) {
        els.recordatorioInfo.textContent = 'Activa el permiso de Notificaciones en Ajustes para recibir avisos.';
        els.recordatorioInfo.hidden = false;
      }
      return;
    }

    const usarCanal = await asegurarCanalNotificaciones(plugin);

    await cancelarRecordatoriosLocales();

    const estado = data.estado_actual;
    // Durante vacaciones, bajas o asuntos propios no debe sonar ningún recordatorio.
    if (estado === 'vacaciones') {
      return;
    }

    const ahora = new Date();
    const notificaciones = [];
    let proximoAvisoVisible = null;
    const entradaMas5 = sumarCincoMinutos(data.horario_habitual?.hora_entrada);
    const salidaMas5 = sumarCincoMinutos(data.horario_habitual?.hora_salida);

    // 1. Próximos 5 días laborables (Lunes a Viernes) para recordar la entrada (+5 min).
    // Si hoy ya fichó o completó turno, empezamos desde mañana para no molestar hoy.
    if (entradaMas5) {
      let diasRevisados = 0;
      let offsetDias = estado === 'fuera_turno' ? 0 : 1;

      while (notificaciones.length < 5 && diasRevisados < 14) {
        const candidato = new Date(
          ahora.getFullYear(),
          ahora.getMonth(),
          ahora.getDate() + offsetDias,
          entradaMas5.hour,
          entradaMas5.minute,
          0,
          0,
        );
        const diaSemana = candidato.getDay(); // 1 = Lunes ... 5 = Viernes

        if (diaSemana >= 1 && diaSemana <= 5 && candidato.getTime() > ahora.getTime()) {
          if (!proximoAvisoVisible) proximoAvisoVisible = candidato;
          const item = {
            id: 4101 + notificaciones.length,
            title: '¿Has fichado la entrada?',
            body: 'Recuerda iniciar tu jornada en la app de Mr. Clima.',
            schedule: {
              at: candidato,
              allowWhileIdle: true,
            },
          };
          if (usarCanal) item.channelId = NOTIF_CHANNEL_ID;
          notificaciones.push(item);
        }

        offsetDias += 1;
        diasRevisados += 1;
      }
    }

    // 2. Si tiene la jornada abierta hoy (en curso o pausa), programar aviso de salida (+5 min).
    if ((estado === 'en_curso' || estado === 'en_pausa') && salidaMas5) {
      const avisoSalidaHoy = new Date(
        ahora.getFullYear(),
        ahora.getMonth(),
        ahora.getDate(),
        salidaMas5.hour,
        salidaMas5.minute,
        0,
        0,
      );

      if (avisoSalidaHoy.getTime() > ahora.getTime()) {
        proximoAvisoVisible = avisoSalidaHoy;
        const itemSalida = {
          id: NOTIF_SALIDA_HOY_ID,
          title: '¿Ya has terminado hoy?',
          body: 'Recuerda finalizar tu jornada en Mr. Clima si ya has salido.',
          schedule: {
            at: avisoSalidaHoy,
            allowWhileIdle: true,
          },
        };
        if (usarCanal) itemSalida.channelId = NOTIF_CHANNEL_ID;
        notificaciones.push(itemSalida);
      }
    }

    if (notificaciones.length > 0) {
      await plugin.schedule({ notifications: notificaciones });
      if (els.recordatorioInfo && proximoAvisoVisible) {
        els.recordatorioInfo.textContent = `Recordatorio activo en este móvil: ${formatearFechaAvisoCorto(proximoAvisoVisible, ahora)}`;
        els.recordatorioInfo.hidden = false;
      }
    }
  } catch (err) {
    if (els.recordatorioInfo) {
      els.recordatorioInfo.textContent = `Aviso local no disponible: ${err?.message || 'revisa permisos de alarma'}`;
      els.recordatorioInfo.hidden = false;
    }
  }
}

async function cargarEstadoPanel() {
  mostrarAlerta('');
  try {
    const { ok, status, json } = await apiFetch('GET', '/fichajes/estado', null, true);
    if (status === 401 || !ok || !json) {
      cerrarSesionLocal();
      return;
    }
    await renderEstadoPanel(json);
  } catch {
    mostrarAlerta('Sin conexión con el servidor al actualizar tu estado.');
    mostrarVista('login');
  }
}

function cerrarSesionLocal() {
  detenerCronometro();
  cancelarRecordatoriosLocales();
  authToken = '';
  estadoActualPayload = null;
  localStorage.removeItem(TOKEN_STORAGE_KEY);
  cargarListaEmpleados();
}

/* ------ Eventos de Interfaz ------ */

els.btnVolverLista?.addEventListener('click', () => {
  empleadoSeleccionado = null;
  pinActual = '';
  mostrarAlerta('');
  els.pasoPin.hidden = true;
  els.pasoSeleccion.hidden = false;
});

document.querySelectorAll('[data-pin-digit]').forEach((btn) => {
  btn.addEventListener('click', () => {
    if (pinActual.length >= 6) return;
    pinActual += btn.dataset.pinDigit;
    actualizarDotsPin();
  });
});

els.btnPinBorrar?.addEventListener('click', () => {
  pinActual = pinActual.slice(0, -1);
  actualizarDotsPin();
});

els.btnPinEntrar?.addEventListener('click', enviarLoginPin);
els.btnLoginHuella?.addEventListener('click', iniciarLoginConHuella);

document.addEventListener('keydown', (e) => {
  if (els.vistaLogin.hidden || els.pasoPin.hidden) return;
  if (/^\d$/.test(e.key) && pinActual.length < 6) {
    pinActual += e.key;
    actualizarDotsPin();
  } else if (e.key === 'Backspace') {
    pinActual = pinActual.slice(0, -1);
    actualizarDotsPin();
  } else if (e.key === 'Enter' && pinActual.length >= 4) {
    enviarLoginPin();
  }
});

els.btnRefrescarEstado?.addEventListener('click', () => {
  if (authToken) cargarEstadoPanel();
});
els.btnProbarAvisoLocal?.addEventListener('click', probarNotificacionEntrada5s);

els.btnCambiarUsuario?.addEventListener('click', async () => {
  if (authToken) {
    await apiFetch('POST', '/fichajes/logout', null, true).catch(() => null);
  }
  cerrarSesionLocal();
});

els.btnActivarHuella?.addEventListener('click', vincularHuellaEnDispositivo);
els.btnOmitirHuella?.addEventListener('click', () => {
  const empId = estadoActualPayload?.empleado?.id;
  if (empId) sessionStorage.setItem(`mc-omitir-bio-${empId}`, '1');
  els.bannerVincularHuella.hidden = true;
});

els.btnIniciarJornada?.addEventListener('click', () => registrarFichaje('entrada'));
els.btnPausa?.addEventListener('click', () => registrarFichaje('pausa_inicio'));
els.btnReanudar?.addEventListener('click', () => registrarFichaje('pausa_fin'));

els.btnFinalizar?.addEventListener('click', () => {
  if (!els.dialogSalida) {
    registrarFichaje('salida');
    return;
  }
  els.dialogSalida.returnValue = '';
  els.dialogSalida.showModal();
});

els.dialogSalida?.addEventListener('close', () => {
  const decision = els.dialogSalida.returnValue;
  els.dialogSalida.returnValue = '';
  if (decision === 'confirm') {
    registrarFichaje('salida');
  }
});

let ultimoSyncAutoMs = 0;
function refrescarAlVolver() {
  const ahoraMs = Date.now();
  if (ahoraMs - ultimoSyncAutoMs < 2500) return;
  if (authToken && !els.vistaPanel.hidden) {
    ultimoSyncAutoMs = ahoraMs;
    cargarEstadoPanel();
  }
}

document.addEventListener('visibilitychange', () => {
  if (document.visibilityState === 'visible') {
    refrescarAlVolver();
  }
});
window.addEventListener('focus', refrescarAlVolver);
window.addEventListener('pageshow', refrescarAlVolver);

/* ------ Arranque ------ */
registrarServiceWorker();
inicializarInstalacionPwa();

if (authToken) {
  cargarEstadoPanel();
} else {
  cargarListaEmpleados();
}
