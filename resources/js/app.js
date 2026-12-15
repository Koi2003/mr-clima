/* ================================================================
   MR. CLIMA — SPA Client Logic
   ================================================================ */

const API = window.API_BASE || (window.location.pathname.replace(/\/$/, '') + '/api');
let adminToken = null;
let catalogProductsMap = {};
let selectedReserveProduct = null;

/* ------ Utility Functions ------ */

async function apiCall(method, path, body = null, auth = false) {
  const headers = { 'Accept': 'application/json' };
  let reqBody = undefined;

  if (body) {
    if (body instanceof FormData) {
      reqBody = body;
    } else {
      headers['Content-Type'] = 'application/json';
      reqBody = JSON.stringify(body);
    }
  }

  if (auth && adminToken) headers['Authorization'] = 'Bearer ' + adminToken;

  const res = await fetch(API + path, {
    method,
    headers,
    body: reqBody,
  });

  const json = await res.json().catch(() => null);

  /*
   * Token caducado o revocado en la base de datos: sin esto el panel se
   * quedaba en blanco mostrando "Error al cargar" y el usuario no tenía
   * forma de saber que solo tenía que volver a entrar.
   */
  if (res.status === 401 && auth) {
    adminToken = null;
    localStorage.removeItem('mc-admin-token');
    hideAdminPanel();
    document.getElementById('admin-dashboard')?.classList.remove('active');
    showToast('Tu sesión ha caducado. Vuelve a entrar.', 'error');
  }

  return { status: res.status, ok: res.ok, json };
}

function showToast(message, type = 'success') {
  let toast = document.getElementById('mc-toast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'mc-toast';
    toast.className = 'mc-toast';
    document.body.appendChild(toast);
  }
  toast.textContent = message;
  toast.className = 'mc-toast mc-toast-' + type + ' show';
  clearTimeout(toast._timeout);
  toast._timeout = setTimeout(() => toast.classList.remove('show'), 4000);
}

function debounce(fn, ms = 400) {
  let timer;
  return (...args) => {
    clearTimeout(timer);
    timer = setTimeout(() => fn(...args), ms);
  };
}

function formatPrice(price) {
  return parseFloat(price).toFixed(2).replace('.', ',') + ' €';
}

function openModal(id) {
  document.getElementById(id)?.classList.add('active');
}
function closeModal(id) {
  document.getElementById(id)?.classList.remove('active');
}

function washerSvg(p) {
  const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
  const isNew = p.condicion === 'nuevo';
  const accent = isNew ? (isDark ? '#5FA8AC' : '#1F5F63') : (isDark ? '#E8825A' : '#BC4A1F');
  const bgFill = isDark ? (isNew ? '#1B2729' : '#24262A') : (isNew ? '#EEF4F4' : '#F4EFE8');
  const bodyFill = isDark ? '#2B2D31' : '#FFFFFF';
  const strokeColor = isDark ? '#4A4D53' : '#D2C9BE';
  const innerRing = isDark ? '#1A1B1E' : '#E6ECEC';
  const label = esc(`${p.marca || ''} ${p.modelo || ''}`.trim() || 'Lavadora');

  return `
    <svg viewBox="0 0 240 200" width="100%" height="100%" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="${label}">
      <rect width="240" height="200" fill="${bgFill}"/>
      <rect x="62" y="18" width="116" height="164" rx="8" fill="${bodyFill}" stroke="${strokeColor}" stroke-width="2"/>
      <line x1="62" y1="50" x2="178" y2="50" stroke="${strokeColor}" stroke-width="2"/>
      <rect x="72" y="28" width="28" height="14" rx="2" fill="${isDark ? '#1C1D20' : '#F6F3EE'}" stroke="${strokeColor}" stroke-width="1.5"/>
      <circle cx="120" cy="35" r="8" fill="${bodyFill}" stroke="${accent}" stroke-width="2.5"/>
      <circle cx="120" cy="35" r="2" fill="${accent}"/>
      <rect x="140" y="28" width="28" height="14" rx="2" fill="#101113"/>
      <text x="154" y="38" text-anchor="middle" fill="#4ADE80" font-family="monospace" font-size="8" font-weight="bold">${p.capacidad_kg || 8}KG</text>
      <circle cx="120" cy="112" r="42" fill="${isDark ? '#222428' : '#F6F3EE'}" stroke="${strokeColor}" stroke-width="3"/>
      <circle cx="120" cy="112" r="31" fill="${innerRing}" stroke="#2D3333" stroke-width="3.5"/>
      <path d="M95 112 Q120 98 145 112 Q120 126 95 112Z" fill="${isDark ? '#3D4647' : '#D5E3E4'}" opacity="0.7"/>
      <rect x="155" y="104" width="6" height="16" rx="2" fill="#2D3333"/>
      <line x1="62" y1="168" x2="178" y2="168" stroke="${strokeColor}" stroke-width="1.5"/>
      <circle cx="164" cy="175" r="3.5" fill="${isDark ? '#33363A' : '#EDE8E0'}" stroke="${strokeColor}" stroke-width="1"/>
    </svg>
  `;
}

/* ------ Theme Toggle ------ */
function initTheme() {
  const saved = localStorage.getItem('mc-theme');
  if (saved) document.documentElement.setAttribute('data-theme', saved);
  const btn = document.getElementById('theme-toggle');
  if (btn) {
    updateThemeIcon(btn);
    btn.addEventListener('click', () => {
      const current = document.documentElement.getAttribute('data-theme');
      const next = current === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      localStorage.setItem('mc-theme', next);
      updateThemeIcon(btn);
      if (document.getElementById('products-grid')) loadCatalog(currentPage);
      if (document.getElementById('hy-mini-showcase')) loadMiniShowcase(selectedShowcaseCondicion);
    });
  }
}
function updateThemeIcon(btn) {
  const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
  btn.innerHTML = isDark ? '<i class="fa-solid fa-sun"></i>' : '<i class="fa-solid fa-moon"></i>';
}

/* ------ Smart Navbar (se esconde al bajar y vuelve al subir) ------ */
function initSmartNavbar() {
  const header = document.getElementById('site-header');
  if (!header) return;

  let lastScrollY = Math.max(0, window.scrollY || document.documentElement.scrollTop || 0);
  let anchorY = lastScrollY;
  let lastDir = 0;
  let isTicking = false;

  const HIDE_DISTANCE = 28;
  const SHOW_DISTANCE = 5;
  const TOP_ZONE = 110;

  function updateHeader() {
    const y = Math.max(0, window.scrollY || document.documentElement.scrollTop || 0);
    const step = y - lastScrollY;

    if (y <= TOP_ZONE) {
      header.classList.remove('hy-header--hidden', 'hy-header--pinned');
      anchorY = y;
      lastDir = 0;
    } else {
      header.classList.add('hy-header--pinned');

      if (step > 0) {
        if (lastDir !== 1) {
          anchorY = lastScrollY;
          lastDir = 1;
        }
        if (y - anchorY >= HIDE_DISTANCE) {
          header.classList.add('hy-header--hidden');
        }
      } else if (step < 0) {
        if (lastDir !== -1) {
          anchorY = lastScrollY;
          lastDir = -1;
        }
        if (anchorY - y >= SHOW_DISTANCE) {
          header.classList.remove('hy-header--hidden');
        }
      }
    }

    lastScrollY = y;
    isTicking = false;
  }

  window.addEventListener('scroll', () => {
    if (!isTicking) {
      window.requestAnimationFrame(updateHeader);
      isTicking = true;
    }
  }, { passive: true });
}

/* ------ Mobile Menu ------ */
function initMobileMenu() {
  const toggle = document.getElementById('menu-toggle');
  const nav = document.getElementById('main-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', () => nav.classList.toggle('open'));
    nav.querySelectorAll('.mc-nav-link').forEach(link =>
      link.addEventListener('click', () => nav.classList.remove('open'))
    );
  }
}

/* ------ Smooth Scroll Navigation ------ */
function initSmoothScroll() {
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
      const href = a.getAttribute('href');
      if (!href || href === '#') {
        e.preventDefault();
        window.scrollTo({ top: 0, behavior: 'smooth' });
        return;
      }
      const target = document.querySelector(href);
      if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });
}

/* ================================================================
   CATALOG MODULE
   ================================================================ */

let currentPage = 1;
let catalogMeta = null;
let selectedCatalogCondicion = '';
let selectedShowcaseCondicion = '';

/* Página actual de cada tabla del panel (el servidor pagina de 15 en 15
   los pedidos y de 20 en 20 solicitudes e inventario). */
let adminPageSolicitudes = 1;
let adminPageProductos = 1;
let adminPagePedidos = 1;

async function loadMiniShowcase(cond = selectedShowcaseCondicion) {
  const container = document.getElementById('hy-mini-showcase');
  const miniTabs = document.getElementById('hy-mini-tabs');
  if (!container) return;

  selectedShowcaseCondicion = cond || '';
  const qs = selectedShowcaseCondicion ? `?condicion=${encodeURIComponent(selectedShowcaseCondicion)}` : '';
  const { ok, json } = await apiCall('GET', '/lavadoras' + qs);

  if (!ok || !json?.data) {
    container.innerHTML = '<div class="mc-empty" style="padding:1.25rem"><p style="font-size:.85rem">No se pudo cargar la exposición en este momento.</p></div>';
    return;
  }

  const items = json.data.slice(0, 3);
  if (items.length === 0) {
    if (selectedShowcaseCondicion === '') {
      if (miniTabs) miniTabs.style.display = 'none';
      container.innerHTML = `
        <div class="hy-coming-soon">
          <span class="hy-cs-badge">Próximamente online</span>
          <h3 class="hy-cs-title">Estamos subiendo las fotos de nuestro stock real</h3>
          <p class="hy-cs-text">
            Tenemos lavadoras reacondicionadas revisadas en taller y unidades nuevas disponibles en tienda (C/ Rafael Alberti, 8). Consúltanos qué modelos tenemos hoy mismo.
          </p>
          <ul class="hy-cs-list">
            <li>Revisadas y probadas con carga en taller</li>
            <li>Factura y garantía por escrito</li>
            <li>Entrega e instalación en Almoradí y Vega Baja</li>
          </ul>
          <div class="hy-cs-actions">
            <a href="https://wa.me/34685949486?text=Hola%20Mr.%20Clima,%20me%20gustar%C3%ADa%20consultar%20qu%C3%A9%20lavadoras%20ten%C3%A9is%20disponibles%20ahora%20mismo." target="_blank" rel="noopener" class="hy-cs-btn hy-cs-btn-primary">
              <i class="fa-brands fa-whatsapp"></i> Consultar stock por WhatsApp
            </a>
            <a href="tel:+34965700947" class="hy-cs-btn hy-cs-btn-outline">
              Llamar: 965 70 09 47
            </a>
          </div>
        </div>
      `;
    } else {
      if (miniTabs) miniTabs.style.display = '';
      container.innerHTML = '<div class="mc-empty" style="padding:1.25rem"><p style="font-size:.85rem">No hay unidades disponibles en esta categoría ahora mismo.</p></div>';
    }
    return;
  }

  if (miniTabs) miniTabs.style.display = '';

  container.innerHTML = items.map(p => {
    catalogProductsMap[p.id] = p;
    const mainImg = (p.imagenes && p.imagenes.length > 0) ? p.imagenes[0] : (p.imagen_url || null);
    const esNueva = p.condicion === 'nuevo';
    const specs = [
      p.capacidad_kg ? `${p.capacidad_kg} kg` : null,
      p.rpm ? `${p.rpm} rpm` : null,
      p.eficiencia_energetica ? `Clase ${esc(p.eficiencia_energetica)}` : null,
      p.meses_garantia ? `${p.meses_garantia}m garantía` : null,
    ].filter(Boolean).join(' · ');

    return `
      <div class="hy-showcase-row">
        <div class="hy-showcase-thumb">
          ${mainImg ? `<img src="${esc(mainImg)}" alt="${esc(p.marca)} ${esc(p.modelo)}">` : washerSvg(p)}
        </div>
        <div>
          <div class="hy-showcase-meta">
            <span class="${esNueva ? 'cond-new' : 'cond-reac'}">
              ${esNueva ? 'Nueva de fábrica' : 'Reacondicionada taller'}
            </span>
            · ${esc(p.marca)}
          </div>
          <h3>${esc(p.modelo)}</h3>
          <div class="hy-showcase-specs">${specs}</div>
        </div>
        <div class="hy-showcase-cta">
          <span class="hy-showcase-price">${formatPrice(p.precio)}</span>
          <button type="button" class="hy-showcase-btn" onclick="openReserveModal(${p.id}, 'reservar')">Reservar / Comprar</button>
        </div>
      </div>
    `;
  }).join('');
}

async function loadCatalog(page = 1) {
  const grid = document.getElementById('products-grid');
  const paginationEl = document.getElementById('catalog-pagination');
  const catPills = document.getElementById('hy-cat-pills');
  const catFilters = document.querySelector('.hy-catalog-filters');
  if (!grid) return;

  grid.innerHTML = '<div class="mc-empty"><div class="mc-spinner"></div><p style="margin-top:1rem">Cargando catálogo...</p></div>';

  const params = new URLSearchParams();
  const marca = document.getElementById('filter-marca')?.value;
  const precioMax = document.getElementById('filter-precio')?.value;
  const hasFilters = Boolean(marca || precioMax || selectedCatalogCondicion);
  if (marca) params.set('marca', marca);
  if (precioMax) params.set('precio_max', precioMax);
  if (selectedCatalogCondicion) params.set('condicion', selectedCatalogCondicion);
  params.set('page', page);

  const qs = params.toString();
  const { ok, json } = await apiCall('GET', '/lavadoras' + (qs ? '?' + qs : ''));

  if (!ok || !json?.data) {
    grid.innerHTML = '<div class="mc-empty"><div class="mc-empty-icon"><i class="fa-solid fa-triangle-exclamation" style="font-size:2.5rem;color:var(--mc-warning)"></i></div><p style="margin-top:1rem">Error al cargar el catálogo</p></div>';
    return;
  }

  currentPage = json.meta?.current_page || 1;
  catalogMeta = json.meta;

  if (json.data.length === 0) {
    if (paginationEl) paginationEl.innerHTML = '';
    if (!hasFilters) {
      if (catPills) catPills.style.display = 'none';
      if (catFilters) catFilters.style.display = 'none';
      grid.innerHTML = `
        <div class="hy-coming-soon hy-coming-soon-wide">
          <span class="hy-cs-badge">Próximamente online</span>
          <h3 class="hy-cs-title">Catálogo online con reserva gratuita 48 h — Próximamente</h3>
          <p class="hy-cs-text">
            Estamos preparando las fichas técnicas y fotografías reales de cada unidad única revisada en nuestro taller. Mientras tanto, puedes pasarte por nuestra tienda en Almoradí o consultarnos directamente qué lavadoras tenemos listas para entregar hoy.
          </p>
          <div class="hy-cs-actions">
            <a href="https://wa.me/34685949486?text=Hola%20Mr.%20Clima,%20me%20gustar%C3%ADa%20consultar%20el%20stock%20actual%20de%20lavadoras." target="_blank" rel="noopener" class="hy-cs-btn hy-cs-btn-primary">
              <i class="fa-brands fa-whatsapp"></i> Consultar modelos por WhatsApp
            </a>
            <a href="tel:+34965700947" class="hy-cs-btn hy-cs-btn-outline">
              Llamar al taller: 965 70 09 47
            </a>
          </div>
        </div>
      `;
    } else {
      if (catPills) catPills.style.display = '';
      if (catFilters) catFilters.style.display = '';
      grid.innerHTML = '<div class="mc-empty"><div class="mc-empty-icon"><i class="fa-solid fa-magnifying-glass" style="font-size:2.5rem;color:var(--mc-text-muted)"></i></div><p style="margin-top:1rem">No se encontraron lavadoras con esos filtros</p></div>';
    }
    return;
  }

  if (catPills) catPills.style.display = '';
  if (catFilters) catFilters.style.display = '';

  grid.innerHTML = json.data.map(p => {
    catalogProductsMap[p.id] = p;
    const mainImg = (p.imagenes && p.imagenes.length > 0) ? p.imagenes[0] : (p.imagen_url || null);
    const esNueva = p.condicion === 'nuevo';
    const specs = [
      p.capacidad_kg ? `${p.capacidad_kg} kg` : null,
      p.rpm ? `${p.rpm} rpm` : null,
      p.eficiencia_energetica ? `Clase ${esc(p.eficiencia_energetica)}` : null,
      p.meses_garantia ? `${p.meses_garantia} meses garantía` : null,
    ].filter(Boolean).join(' · ');
    const nota = p.notas_tecnicas || p.descripcion || 'Revisada y probada en banco de pruebas en C/ Rafael Alberti 8 (Almoradí).';

    return `
      <article class="hy-prod-card">
        <div class="hy-prod-top">
          <div class="hy-prod-img">
            ${mainImg ? `<img src="${esc(mainImg)}" alt="${esc(p.marca)} ${esc(p.modelo)}">` : washerSvg(p)}
          </div>
          <div>
            <span class="hy-prod-tag ${esNueva ? 'hy-tag-new' : 'hy-tag-reac'}">
              ${esNueva ? 'Nueva de fábrica' : 'Reacondicionada taller'}
            </span>
            <div class="hy-prod-brand">${esc(p.marca)}</div>
            <h3 class="hy-prod-title">${esc(p.modelo)}</h3>
            <div class="hy-prod-spec-line">${specs}</div>
          </div>
        </div>
        <div class="hy-prod-body">
          <p class="hy-prod-note">${esc(nota)}</p>
          <div class="hy-prod-footer">
            <div class="hy-prod-price">
              ${formatPrice(p.precio)}
              <small>IVA incluido</small>
            </div>
            <div class="hy-prod-actions">
              <button type="button" class="hy-btn-card hy-btn-card-outline" onclick="openReserveModal(${p.id}, 'reservar')">
                Reservar 48h
              </button>
              <button type="button" class="hy-btn-card hy-btn-card-solid" onclick="openReserveModal(${p.id}, 'comprar')">
                Comprar / Envío
              </button>
            </div>
          </div>
        </div>
      </article>
    `;
  }).join('');

  if (paginationEl && catalogMeta) {
    renderPagination(paginationEl, catalogMeta);
  }
}

function renderPagination(el, meta, fnName = 'loadCatalog') {
  if (meta.last_page <= 1) { el.innerHTML = ''; return; }
  let html = '';
  if (meta.current_page > 1) {
    html += `<button class="mc-page-btn" onclick="${fnName}(${meta.current_page - 1})">‹</button>`;
  }
  for (let i = 1; i <= meta.last_page; i++) {
    html += `<button class="mc-page-btn ${i === meta.current_page ? 'active' : ''}" onclick="${fnName}(${i})">${i}</button>`;
  }
  if (meta.current_page < meta.last_page) {
    html += `<button class="mc-page-btn" onclick="${fnName}(${meta.current_page + 1})">›</button>`;
  }
  el.innerHTML = html;
}

function esc(str) {
  if (!str) return '';
  const d = document.createElement('div');
  d.textContent = str;
  return d.innerHTML;
}

const debouncedLoadCatalog = debounce(() => loadCatalog(1));

function initCatalogFilters() {
  document.getElementById('filter-marca')?.addEventListener('change', () => loadCatalog(1));
  document.getElementById('filter-precio')?.addEventListener('input', debouncedLoadCatalog);

  document.querySelectorAll('#hy-mini-tabs .hy-mini-tab').forEach(tab => {
    tab.addEventListener('click', () => {
      document.querySelectorAll('#hy-mini-tabs .hy-mini-tab').forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      loadMiniShowcase(tab.dataset.cond || '');
    });
  });

  document.querySelectorAll('#hy-cat-pills .hy-pill-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#hy-cat-pills .hy-pill-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      selectedCatalogCondicion = btn.dataset.cond || '';
      loadCatalog(1);
    });
  });

  document.getElementById('btn-clear-filters')?.addEventListener('click', () => {
    const marca = document.getElementById('filter-marca');
    const precio = document.getElementById('filter-precio');
    if (marca) marca.value = '';
    if (precio) precio.value = '';
    selectedCatalogCondicion = '';
    document.querySelectorAll('#hy-cat-pills .hy-pill-btn').forEach(b => {
      b.classList.toggle('active', (b.dataset.cond || '') === '');
    });
    loadCatalog(1);
  });
}

/* ================================================================
   RESERVE & DETAIL MODAL
   ================================================================ */

function openReserveModal(id, focusMode = 'reservar') {
  const product = catalogProductsMap[id];
  if (!product) return;

  selectedReserveProduct = product;
  const galleryArea = document.getElementById('reserve-gallery-area');
  const info = document.getElementById('reserve-product-info');
  const whatsappContainer = document.getElementById('reserve-whatsapp-container');

  if (whatsappContainer) {
    whatsappContainer.style.display = 'none';
    whatsappContainer.innerHTML = '';
  }

  const imgs = (product.imagenes && product.imagenes.length > 0)
    ? product.imagenes
    : (product.imagen_url ? [product.imagen_url] : []);

  if (galleryArea) {
    if (imgs.length > 0) {
      galleryArea.innerHTML = `
        <div class="mc-gallery-container">
          <div class="mc-gallery-main" id="modal-main-img-box">
            <img src="${imgs[0]}" id="modal-main-img" alt="${esc(product.marca)} ${esc(product.modelo)}">
          </div>
          ${imgs.length > 1 ? `
            <div class="mc-gallery-thumbs">
              ${imgs.map((url, idx) => `
                <div class="mc-gallery-thumb ${idx === 0 ? 'active' : ''}" onclick="switchModalGalleryImage('${url}', this)">
                  <img src="${url}" alt="Foto ${idx+1}">
                </div>
              `).join('')}
            </div>
          ` : ''}
        </div>
      `;
    } else {
      galleryArea.innerHTML = `
        <div class="mc-gallery-main">
          <i class="fa-solid fa-soap" style="font-size:4rem;color:var(--mc-primary)"></i>
        </div>
      `;
    }
  }

  if (info) {
    let specPills = `<span class="mc-spec-pill"><i class="fa-solid fa-shield-halved"></i> ${product.meses_garantia} meses garantía</span>`;
    if (product.capacidad_kg) specPills += `<span class="mc-spec-pill"><i class="fa-solid fa-weight-hanging"></i> ${product.capacidad_kg} kg de carga</span>`;
    if (product.rpm) specPills += `<span class="mc-spec-pill"><i class="fa-solid fa-rotate-right"></i> ${product.rpm} RPM</span>`;
    if (product.eficiencia_energetica) specPills += `<span class="mc-spec-pill"><i class="fa-solid fa-bolt"></i> Eficiencia Clase ${esc(product.eficiencia_energetica)}</span>`;

    info.innerHTML = `
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem">
        <div>
          <span style="font-size:.75rem;font-weight:700;color:var(--mc-primary);text-transform:uppercase;letter-spacing:.05em">${esc(product.marca)}</span>
          <h3 style="font-size:1.3rem;font-weight:700;margin-bottom:.25rem">${esc(product.modelo)}</h3>
        </div>
        <span style="font-family:'Outfit',sans-serif;font-size:1.6rem;font-weight:800;color:var(--mc-text)">${formatPrice(product.precio)}</span>
      </div>

      <div class="mc-specs-row" style="margin:.75rem 0">
        ${specPills}
      </div>

      <p style="font-size:.9rem;color:var(--mc-text-secondary);margin-bottom:.75rem">
        ${esc(product.descripcion || 'Lavadora reacondicionada y testada en taller por nuestros técnicos.')}
      </p>

      ${product.notas_tecnicas ? `
        <div style="padding:.6rem .8rem;background:var(--mc-bg-alt);border-radius:var(--mc-radius-sm);font-size:.8rem;color:var(--mc-text-secondary);margin-bottom:.75rem">
          <strong style="color:var(--mc-primary)"><i class="fa-solid fa-screwdriver-wrench"></i> Informe técnico:</strong> ${esc(product.notas_tecnicas)}
        </div>
      ` : ''}

      <p style="font-size:.8rem;color:var(--mc-text-muted)">
        <i class="fa-solid fa-circle-info"></i> La reserva es 100% gratuita y guarda el equipo a tu nombre durante 48 horas.
      </p>
    `;
  }

  document.getElementById('reserve-error').textContent = '';
  const btn = document.getElementById('btn-confirm-reserve');
  if (btn) {
    btn.disabled = false;
    btn.style.display = 'block';
    btn.innerHTML = '<i class="fa-solid fa-calendar-check"></i> Confirmar Reserva 48h Gratis';
  }

  /*
   * Reset del bloque de compra. Tras un pedido contra reembolso el formulario
   * se oculta y se deja el resumen del pedido; sin limpiarlo, al abrir otra
   * lavadora el modal salía sin formulario y con el pedido anterior.
   */
  const buyForm = document.getElementById('buy-order-form');
  if (buyForm) {
    buyForm.reset();
    buyForm.style.display = '';
  }
  const buyResult = document.getElementById('buy-order-result');
  if (buyResult) {
    buyResult.style.display = 'none';
    buyResult.innerHTML = '';
  }
  const buyError = document.getElementById('buy-order-error');
  if (buyError) buyError.textContent = '';

  openModal('reserve-modal');

  if (focusMode === 'comprar' && buyForm) {
    setTimeout(() => {
      buyForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
      buyForm.querySelector('input[name="cliente_nombre"]')?.focus();
    }, 60);
  }
}

function switchModalGalleryImage(url, thumbEl) {
  const mainImg = document.getElementById('modal-main-img');
  if (mainImg) mainImg.src = url;
  document.querySelectorAll('.mc-gallery-thumb').forEach(t => t.classList.remove('active'));
  thumbEl?.classList.add('active');
}

async function confirmReserve() {
  if (!selectedReserveProduct) return;

  const btn = document.getElementById('btn-confirm-reserve');
  const errorEl = document.getElementById('reserve-error');
  const whatsappContainer = document.getElementById('reserve-whatsapp-container');

  btn.disabled = true;
  btn.innerHTML = '<span class="mc-spinner"></span> Confirmando reserva...';
  errorEl.textContent = '';

  const { ok, json } = await apiCall('POST', `/lavadoras/${selectedReserveProduct.id}/reservar`);

  if (ok) {
    btn.style.display = 'none';
    showToast('¡Lavadora reservada! Tienes 48 horas para confirmar.', 'success');

    const msg = encodeURIComponent(`Hola Mr. Clima, acabo de reservar la lavadora ${selectedReserveProduct.marca} ${selectedReserveProduct.modelo} (${formatPrice(selectedReserveProduct.precio)}) en la web. Me gustaría confirmar los detalles.`);
    const waUrl = `https://wa.me/34685949486?text=${msg}`;

    if (whatsappContainer) {
      whatsappContainer.style.display = 'block';
      whatsappContainer.innerHTML = `
        <div style="padding:1rem;background:rgba(37,211,102,.1);border:1px solid #25D366;border-radius:var(--mc-radius);text-align:center">
          <p style="font-weight:600;color:#1DA851;margin-bottom:.5rem">¡Reserva registrada a tu nombre!</p>
          <a href="${waUrl}" target="_blank" rel="noopener" class="mc-btn mc-btn-whatsapp mc-btn-block">
            <i class="fa-brands fa-whatsapp" style="font-size:1.2rem"></i> Confirmar por WhatsApp en 1-Clic
          </a>
        </div>
      `;
    }
    loadCatalog(currentPage);
    if (document.getElementById('hy-mini-showcase')) {
      loadMiniShowcase(selectedShowcaseCondicion);
    }
  } else {
    const msg = json?.error === 'stock_no_disponible'
      ? 'Esta lavadora ya no está disponible. Alguien la ha reservado antes.'
      : (json?.message || 'Error al reservar.');
    errorEl.textContent = msg;
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-calendar-check"></i> Reintentar Reserva';
  }
}

/* ================================================================
   CONTACT MODULE (HomeServe-style form)
   ================================================================ */

async function submitContact(e) {
  e.preventDefault();
  const form = e.target;
  const btn = form.querySelector('button[type="submit"]');
  const errorEl = document.getElementById('contact-errors');
  const successEl = document.getElementById('contact-success');

  errorEl.innerHTML = '';
  successEl.style.display = 'none';
  form.querySelectorAll('.mc-form-error').forEach(el => el.textContent = '');
  btn.disabled = true;
  btn.innerHTML = '<span class="mc-spinner"></span> Enviando solicitud...';

  const body = {
    cliente_nombre: form.cliente_nombre.value.trim(),
    cliente_telefono: form.cliente_telefono.value.trim(),
    tipo_aparato: form.tipo_aparato.value,
    descripcion_averia: form.descripcion_averia.value.trim(),
    website: form.website ? form.website.value : '',
  };

  const { ok, status, json } = await apiCall('POST', '/contacto', body);

  if (ok) {
    const nombre = body.cliente_nombre;
    const aparato = body.tipo_aparato.replace(/_/g, ' ');
    const msg = encodeURIComponent(`Hola Mr. Clima, soy ${nombre}. He solicitado asistencia técnica desde la web para mi ${aparato}: "${body.descripcion_averia}". Mi teléfono es ${body.cliente_telefono}.`);
    const waUrl = `https://wa.me/34685949486?text=${msg}`;

    form.reset();
    successEl.style.display = 'block';
    successEl.innerHTML = `
      <div style="margin-bottom:.75rem">${esc(json?.message || 'Solicitud recibida. Te contactaremos en breve.')}</div>
      <a href="${waUrl}" target="_blank" rel="noopener" class="mc-btn mc-btn-whatsapp mc-btn-block">
        <i class="fa-brands fa-whatsapp" style="font-size:1.2rem"></i> Continuar por WhatsApp
      </a>
    `;
    showToast('Solicitud enviada correctamente', 'success');
  } else if (status === 422 && json?.errors) {
    /*
     * Se pinta cada error junto a su campo y, si el campo no tiene hueco
     * propio en el HTML (p. ej. tipo_aparato, que va en un input oculto),
     * se muestra arriba. Antes esos errores se perdían en silencio y el
     * formulario "no hacía nada".
     */
    const sueltos = [];
    Object.entries(json.errors).forEach(([field, msgs]) => {
      const errEl = document.getElementById('err-' + field);
      if (errEl) {
        errEl.textContent = msgs[0];
      } else {
        sueltos.push(msgs[0]);
      }
    });
    errorEl.innerHTML = sueltos.length
      ? '<p class="mc-form-error">' + esc(sueltos.join(' ')) + '</p>'
      : '';
  } else {
    errorEl.innerHTML = '<p class="mc-form-error">' + (json?.message || 'Error al enviar la solicitud.') + '</p>';
  }

  btn.disabled = false;
  btn.innerHTML = 'Enviar aviso y que me llamen gratis';
}

/* ================================================================
   ADMIN MODULE
   ================================================================ */

function initAdmin() {
  const savedToken = localStorage.getItem('mc-admin-token');
  if (savedToken && document.getElementById('admin-dashboard')) {
    adminToken = savedToken;
    showAdminPanel();
    loadAdminSolicitudes();
    loadAdminProductos();
  }

  document.getElementById('admin-login-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('button[type="submit"]');
    const errEl = document.getElementById('login-error');
    errEl.textContent = '';
    btn.disabled = true;
    btn.innerHTML = '<span class="mc-spinner"></span> Accediendo...';

    const { ok, json } = await apiCall('POST', '/admin/login', {
      email: form.email.value,
      password: form.password.value,
    });

    if (ok && json?.token) {
      adminToken = json.token;
      localStorage.setItem('mc-admin-token', adminToken);
      showAdminPanel();
      loadAdminSolicitudes();
      loadAdminProductos();
    } else {
      errEl.textContent = json?.message || 'Credenciales incorrectas.';
    }
    btn.disabled = false;
    btn.innerHTML = 'Iniciar sesión';
  });

  document.getElementById('btn-admin-logout')?.addEventListener('click', async () => {
    await apiCall('POST', '/admin/logout', null, true);
    adminToken = null;
    localStorage.removeItem('mc-admin-token');
    hideAdminPanel();
    showToast('Sesión cerrada', 'success');
  });

  document.querySelectorAll('.mc-tab[data-tab]').forEach(tab => {
    tab.addEventListener('click', () => {
      document.querySelectorAll('.mc-tab').forEach(t => t.classList.remove('active'));
      document.querySelectorAll('.mc-tab-content').forEach(c => c.style.display = 'none');
      tab.classList.add('active');
      const target = document.getElementById('tab-' + tab.dataset.tab);
      if (target) target.style.display = 'block';

      if (tab.dataset.tab === 'solicitudes') loadAdminSolicitudes();
      if (tab.dataset.tab === 'inventario') loadAdminProductos();
      if (tab.dataset.tab === 'horario') loadAdminHorario();
    });
  });

  // Admin image file preview listener
  const imgInput = document.getElementById('admin-images-input');
  if (imgInput) {
    imgInput.addEventListener('change', (e) => {
      const container = document.getElementById('admin-image-previews');
      if (!container) return;
      container.innerHTML = '';
      const files = Array.from(e.target.files).slice(0, 5);

      files.forEach((file) => {
        const reader = new FileReader();
        reader.onload = (ev) => {
          const div = document.createElement('div');
          div.className = 'mc-preview-thumb';
          div.innerHTML = `<img src="${ev.target.result}" alt="Preview">`;
          container.appendChild(div);
        };
        reader.readAsDataURL(file);
      });
    });
  }
}

function showAdminPanel() {
  document.getElementById('admin-login-section')?.style.setProperty('display', 'none');
  document.getElementById('admin-dashboard')?.classList.add('active');
}
function hideAdminPanel() {
  document.getElementById('admin-login-section')?.style.removeProperty('display');
  document.getElementById('admin-dashboard')?.classList.remove('active');
}

/* --- Admin: Solicitudes --- */
async function loadAdminSolicitudes(page = 1) {
  const tbody = document.getElementById('solicitudes-tbody');
  const paginacionEl = document.getElementById('solicitudes-paginacion');
  if (!tbody) return;
  tbody.innerHTML = '<tr><td colspan="6" style="text-align:center"><span class="mc-spinner"></span></td></tr>';

  const params = new URLSearchParams();
  const filtro = document.getElementById('admin-filtro-estado')?.value || '';
  if (filtro) params.set('estado', filtro);
  params.set('page', page);

  const { ok, json } = await apiCall('GET', '/admin/solicitudes?' + params.toString(), null, true);

  if (!ok || !json?.data) {
    tbody.innerHTML = '<tr><td colspan="6">Error al cargar</td></tr>';
    return;
  }

  // KPI global calculado en el servidor (no la cuenta de esta página).
  adminPageSolicitudes = json.meta?.current_page || 1;
  const kpiEl = document.getElementById('kpi-solicitudes-pendientes');
  if (kpiEl && json.kpis) kpiEl.textContent = json.kpis.pendientes;

  if (json.data.length === 0) {
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--mc-text-muted)">Sin solicitudes</td></tr>';
    if (paginacionEl) paginacionEl.innerHTML = '';
    return;
  }

  tbody.innerHTML = json.data.map(s => `
    <tr>
      <td>${s.id}</td>
      <td>${esc(s.cliente_nombre)}</td>
      <td><a href="tel:${s.cliente_telefono}">${s.cliente_telefono}</a></td>
      <td>${esc(s.tipo_aparato)}</td>
      <td><span class="mc-status mc-status-${s.estado}">${s.estado}</span></td>
      <td>
        <select onchange="updateSolicitudEstado(${s.id}, this.value)" class="mc-select" style="padding:.35rem .5rem;font-size:.8rem;width:auto">
          <option value="pendiente" ${s.estado === 'pendiente' ? 'selected' : ''}>Pendiente</option>
          <option value="en_proceso" ${s.estado === 'en_proceso' ? 'selected' : ''}>En proceso</option>
          <option value="finalizada" ${s.estado === 'finalizada' ? 'selected' : ''}>Finalizada</option>
        </select>
      </td>
    </tr>
  `).join('');

  if (paginacionEl && json.meta) renderPagination(paginacionEl, json.meta, 'loadAdminSolicitudes');
}

async function updateSolicitudEstado(id, estado) {
  const { ok } = await apiCall('PATCH', `/admin/solicitudes/${id}`, { estado }, true);
  if (ok) {
    showToast('Estado actualizado', 'success');
    loadAdminSolicitudes(adminPageSolicitudes);
  } else {
    showToast('Error al actualizar', 'error');
  }
}

/* --- Admin: Productos / Inventario --- */
async function loadAdminProductos(page = 1) {
  const tbody = document.getElementById('productos-tbody');
  const paginacionEl = document.getElementById('productos-paginacion');
  if (!tbody) return;
  tbody.innerHTML = '<tr><td colspan="7" style="text-align:center"><span class="mc-spinner"></span></td></tr>';

  const params = new URLSearchParams();
  const filtro = document.getElementById('admin-filtro-producto-estado')?.value || '';
  if (filtro) params.set('estado', filtro);
  params.set('page', page);

  const { ok, json } = await apiCall('GET', '/admin/productos?' + params.toString(), null, true);

  if (!ok || !json?.data) {
    tbody.innerHTML = '<tr><td colspan="7">Error al cargar</td></tr>';
    return;
  }

  // KPIs globales calculados en el servidor.
  adminPageProductos = json.meta?.current_page || 1;
  const elDisp = document.getElementById('kpi-productos-disponibles');
  const elRes = document.getElementById('kpi-reservas-activas');
  if (elDisp && json.kpis) elDisp.textContent = json.kpis.disponibles;
  if (elRes && json.kpis) elRes.textContent = json.kpis.reservados;

  if (json.data.length === 0) {
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:var(--mc-text-muted)">Sin productos</td></tr>';
    if (paginacionEl) paginacionEl.innerHTML = '';
    return;
  }

  tbody.innerHTML = json.data.map(p => `
    <tr>
      <td>${p.id}</td>
      <td>${esc(p.marca)}</td>
      <td>${esc(p.modelo)}</td>
      <td>${formatPrice(p.precio)}</td>
      <td>${p.meses_garantia}m</td>
      <td><span class="mc-status mc-status-${p.estado_stock}">${p.estado_stock}</span></td>
      <td>
        <div style="display:flex;gap:.35rem">
          <button class="mc-btn mc-btn-sm mc-btn-outline" onclick="openEditProductModal(${p.id})"><i class="fa-solid fa-pen"></i></button>
          <button class="mc-btn mc-btn-sm mc-btn-danger" onclick="deleteProduct(${p.id})"><i class="fa-solid fa-trash"></i></button>
        </div>
      </td>
    </tr>
  `).join('');

  if (paginacionEl && json.meta) renderPagination(paginacionEl, json.meta, 'loadAdminProductos');
}

async function deleteProduct(id) {
  if (!confirm('¿Eliminar esta lavadora del inventario?')) return;
  const { ok, json } = await apiCall('DELETE', `/admin/productos/${id}`, null, true);
  if (ok) {
    showToast('Lavadora eliminada', 'success');
    loadAdminProductos(adminPageProductos);
  } else {
    showToast(json?.message || 'No se puede eliminar', 'error');
  }
}

function openEditProductModal(id) {
  const options = ['disponible', 'reservado', 'vendido'];
  const nuevo = prompt('Nuevo estado (disponible / reservado / vendido):');
  if (nuevo && options.includes(nuevo)) {
    apiCall('PATCH', `/admin/productos/${id}`, { estado_stock: nuevo }, true).then(({ ok }) => {
      if (ok) {
        showToast('Producto actualizado', 'success');
        loadAdminProductos(adminPageProductos);
        loadCatalog(currentPage);
      } else {
        showToast('Error al actualizar', 'error');
      }
    });
  }
}

async function createProduct(e) {
  e.preventDefault();
  const form = e.target;
  const btn = form.querySelector('button[type="submit"]');
  btn.disabled = true;
  btn.innerHTML = '<span class="mc-spinner"></span> Guardando lavadora...';

  const formData = new FormData();
  formData.append('marca', form.marca.value.trim());
  formData.append('modelo', form.modelo.value.trim());
  formData.append('precio', form.precio.value);
  formData.append('meses_garantia', form.meses_garantia.value);

  /*
   * Sin esto el alta ignoraba el selector del panel y todo producto nuevo se
   * guardaba con el valor por defecto de la BD ('reacondicionado'), aunque
   * se hubiera marcado "Nuevo".
   */
  if (form.condicion?.value) formData.append('condicion', form.condicion.value);
  if (form.garantia_tipo?.value?.trim()) formData.append('garantia_tipo', form.garantia_tipo.value.trim());

  if (form.capacidad_kg?.value) formData.append('capacidad_kg', form.capacidad_kg.value);
  if (form.rpm?.value) formData.append('rpm', form.rpm.value);
  if (form.eficiencia_energetica?.value) formData.append('eficiencia_energetica', form.eficiencia_energetica.value);
  if (form.descripcion?.value?.trim()) formData.append('descripcion', form.descripcion.value.trim());
  if (form.notas_tecnicas?.value?.trim()) formData.append('notas_tecnicas', form.notas_tecnicas.value.trim());

  const fileInput = document.getElementById('admin-images-input');
  if (fileInput && fileInput.files.length > 0) {
    Array.from(fileInput.files).slice(0, 5).forEach((file) => {
      formData.append('imagenes[]', file);
    });
  }

  const { ok, json } = await apiCall('POST', '/admin/productos', formData, true);

  if (ok) {
    showToast('Lavadora añadida al inventario', 'success');
    form.reset();
    const previewContainer = document.getElementById('admin-image-previews');
    if (previewContainer) previewContainer.innerHTML = '';
    loadAdminProductos();
    loadCatalog(1);
  } else {
    const errors = json?.errors ? Object.values(json.errors).flat().join(', ') : (json?.message || 'Error al guardar');
    showToast(errors, 'error');
  }
  btn.disabled = false;
  btn.innerHTML = '<i class="fa-solid fa-plus"></i> Añadir lavadora al catálogo';
}

async function submitBuyOrder(e) {
  e.preventDefault();
  if (!selectedReserveProduct) return;

  const form = e.target;
  const btn = form.querySelector('button[type="submit"]');
  const errorEl = document.getElementById('buy-order-error');
  const resultEl = document.getElementById('buy-order-result');

  btn.disabled = true;
  btn.innerHTML = '<span class="mc-spinner"></span> Procesando pedido...';
  if (errorEl) errorEl.textContent = '';

  const body = {
    producto_id: selectedReserveProduct.id,
    cliente_nombre: form.cliente_nombre.value.trim(),
    cliente_telefono: form.cliente_telefono.value.trim(),
    cliente_email: form.cliente_email?.value?.trim() || null,
    cliente_direccion: form.cliente_direccion.value.trim(),
    cliente_localidad: form.cliente_localidad?.value?.trim() || 'Alicante / Vega Baja',
    metodo_pago: form.metodo_pago.value,
  };

  const { ok, json } = await apiCall('POST', '/checkout/comprar', body);

  if (ok && json?.data) {
    if (json.data.checkout_url) {
      // Pago con tarjeta: redirigir a la pasarela segura de Stripe.
      window.location.href = json.data.checkout_url;
      return;
    }
    showToast('¡Pedido realizado con éxito!', 'success');
    form.style.display = 'none';
    if (resultEl) {
      resultEl.style.display = 'block';
      resultEl.innerHTML = `
        <div style="padding:1.25rem;background:rgba(22,163,74,.1);border:1.5px solid var(--mc-success);border-radius:var(--mc-radius);text-align:center">
          <h4 style="color:var(--mc-success);margin-bottom:.5rem"><i class="fa-solid fa-circle-check"></i> ¡Pedido #${json.data.pedido_id} Confirmado!</h4>
          <p style="font-size:.9rem;color:var(--mc-text-secondary);margin-bottom:.75rem">
            Transacción: <strong>${json.data.transaction_id}</strong><br>
            Método de pago: <strong>${json.data.metodo_pago.toUpperCase()}</strong> (${json.data.estado_pago})
          </p>
          <p style="font-size:.85rem;color:var(--mc-text)">Te contactaremos por teléfono para coordinar la hora exacta de entrega e instalación en tu domicilio.</p>
        </div>
      `;
    }
    loadCatalog(currentPage);
    if (document.getElementById('hy-mini-showcase')) {
      loadMiniShowcase(selectedShowcaseCondicion);
    }
  } else {
    const msg = json?.message || 'Error al procesar el pedido.';
    if (errorEl) errorEl.textContent = msg;
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-credit-card"></i> Confirmar Compra Directa';
  }
}

/* --- Admin: Pedidos --- */
async function loadAdminPedidos(page = 1) {
  const tbody = document.getElementById('pedidos-tbody');
  const paginacionEl = document.getElementById('pedidos-paginacion');
  if (!tbody) return;
  tbody.innerHTML = '<tr><td colspan="7" style="text-align:center"><span class="mc-spinner"></span></td></tr>';

  const { ok, json } = await apiCall('GET', '/admin/pedidos?page=' + page, null, true);

  if (!ok || !json?.data) {
    tbody.innerHTML = '<tr><td colspan="7">Error al cargar pedidos</td></tr>';
    return;
  }

  // LengthAwarePaginator serializa current_page/last_page en la raíz si no pasa por JsonResource
  const meta = json.meta || json;
  adminPagePedidos = meta?.current_page || 1;

  if (json.data.length === 0) {
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:var(--mc-text-muted)">Sin pedidos registrados</td></tr>';
    if (paginacionEl) paginacionEl.innerHTML = '';
    return;
  }

  tbody.innerHTML = json.data.map(p => {
    /* La lavadora vendida es lo primero que pregunta el taller al ver un
       pedido: el controlador ya la cargaba con with('producto'), pero la
       tabla no la pintaba. */
    const lavadora = p.producto
      ? `${esc(p.producto.marca)} ${esc(p.producto.modelo)}`
      : `<span style="color:var(--mc-text-muted)">Producto #${p.producto_id}</span>`;

    const pagoClase = p.estado_pago === 'pagado' ? 'finalizada'
      : (p.estado_pago === 'fallido' ? 'fallido' : 'pendiente');

    return `
    <tr>
      <td>#${p.id}</td>
      <td>${esc(p.cliente_nombre)}<br><small><a href="tel:${p.cliente_telefono}">${p.cliente_telefono}</a></small></td>
      <td>${esc(p.cliente_direccion)} (${esc(p.cliente_localidad)})</td>
      <td>${lavadora}</td>
      <td>${formatPrice(p.total)} (${esc((p.metodo_pago || '').toUpperCase())})</td>
      <td>
        <select onchange="updatePedidoEstado(${p.id}, 'estado_pago', this.value)" class="mc-select" style="padding:.35rem .5rem;font-size:.8rem;width:auto">
          <option value="pendiente" ${p.estado_pago === 'pendiente' ? 'selected' : ''}>Pendiente</option>
          <option value="pagado" ${p.estado_pago === 'pagado' ? 'selected' : ''}>Pagado</option>
          <option value="fallido" ${p.estado_pago === 'fallido' ? 'selected' : ''}>Fallido</option>
        </select>
        <br><small class="mc-status mc-status-${pagoClase}" style="margin-top:.25rem;display:inline-block">${p.estado_pago}</small>
      </td>
      <td>
        <select onchange="updatePedidoEstado(${p.id}, 'estado_envio', this.value)" class="mc-select" style="padding:.35rem .5rem;font-size:.8rem;width:auto">
          <option value="pendiente" ${p.estado_envio === 'pendiente' ? 'selected' : ''}>Pendiente</option>
          <option value="en_reparto" ${p.estado_envio === 'en_reparto' ? 'selected' : ''}>En reparto</option>
          <option value="entregado" ${p.estado_envio === 'entregado' ? 'selected' : ''}>Entregado</option>
        </select>
      </td>
    </tr>
  `;
  }).join('');

  if (paginacionEl && meta?.last_page) renderPagination(paginacionEl, meta, 'loadAdminPedidos');
}

async function updatePedidoEstado(id, campo, valor) {
  const body = {};
  body[campo] = valor;
  const { ok } = await apiCall('PATCH', `/admin/pedidos/${id}`, body, true);
  if (ok) {
    showToast('Pedido actualizado', 'success');
    loadAdminPedidos(adminPagePedidos);
  } else {
    showToast('Error al actualizar', 'error');
  }
}

/* --- Admin: Control Horario, Cuadrante y Plantilla --- */
let horarioMesActual = new Date().toISOString().slice(0, 7);
let horarioCuadranteData = null;
let adminEmpleadosLista = [];

function formatMinutosCortos(min) {
  const m = Math.max(0, Math.round(min || 0));
  const h = Math.floor(m / 60);
  const r = String(m % 60).padStart(2, '0');
  return `${h}h ${r}m`;
}

function formatMesNombre(ym) {
  const [y, m] = ym.split('-').map(Number);
  const meses = [
    'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
    'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre',
  ];
  return `${meses[(m - 1 + 12) % 12]} ${y}`;
}

function cambiarMesHorario(delta) {
  const [y, m] = horarioMesActual.split('-').map(Number);
  const d = new Date(y, m - 1 + delta, 1);
  horarioMesActual = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
  loadAdminHorario();
}

async function loadAdminHorario() {
  const titulo = document.getElementById('horario-mes-titulo');
  if (titulo) titulo.textContent = formatMesNombre(horarioMesActual);

  const hoyBody = document.getElementById('horario-hoy-tbody');
  if (hoyBody) {
    hoyBody.innerHTML = '<tr><td colspan="4" style="text-align:center"><span class="mc-spinner"></span></td></tr>';
  }

  const { ok, json } = await apiCall('GET', `/admin/cuadrante?mes=${encodeURIComponent(horarioMesActual)}`, null, true);
  if (!ok || !json) {
    if (hoyBody) hoyBody.innerHTML = '<tr><td colspan="4">Error al cargar control horario</td></tr>';
    return;
  }

  horarioCuadranteData = json;
  renderAlertasRevision(json.pendientes_revision || []);
  renderHoyEnVivo(json.hoy_en_vivo || []);
  renderCuadranteMensual(json);
}

function renderAlertasRevision(pendientes) {
  const box = document.getElementById('horario-alertas-revision');
  const lista = document.getElementById('horario-alertas-lista');
  if (!box || !lista) return;

  if (pendientes.length === 0) {
    box.hidden = true;
    lista.innerHTML = '';
    return;
  }

  box.hidden = false;
  lista.innerHTML = pendientes.map(p => `
    <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;padding:.6rem .75rem;background:var(--mc-surface);border-radius:var(--mc-radius);border:1px solid var(--mc-border)">
      <div>
        <strong>${esc(p.nombre_completo)}</strong> · Día <strong>${esc(p.fecha)}</strong>
        (entrada ${esc(p.hora_entrada || '--:--')}, sin cierre)
      </div>
      <button type="button" class="mc-btn mc-btn-primary mc-btn-sm" onclick="openCorregirModalById(${Number(p.id)})">
        <i class="fa-solid fa-pen-to-square"></i> Corregir hora
      </button>
    </div>
  `).join('');
}

function linkMapsHtml(gps) {
  if (!gps || gps.latitud === null || gps.longitud === null) return '';
  const lat = Number(gps.latitud).toFixed(6);
  const lng = Number(gps.longitud).toFixed(6);
  return ` <a href="https://www.google.com/maps?q=${lat},${lng}" target="_blank" rel="noopener noreferrer" title="Ver ubicación en Google Maps" style="text-decoration:none">📍</a>`;
}

function renderHoyEnVivo(items) {
  const tbody = document.getElementById('horario-hoy-tbody');
  if (!tbody) return;

  if (items.length === 0) {
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--mc-text-muted)">No hay empleados activos registrados.</td></tr>';
    return;
  }

  const estadoMap = {
    en_curso: ['En jornada', 'finalizada'],
    en_pausa: ['En pausa', 'pendiente'],
    completada: ['Completada', 'finalizada'],
    fuera_turno: ['Sin fichar', 'vendido'],
    vacaciones: ['Ausencia / Vac.', 'en_proceso'],
    pendiente_revision: ['Revisar', 'fallido'],
  };

  tbody.innerHTML = items.map(e => {
    const [lbl, cls] = estadoMap[e.estado_hoy] || ['Sin fichar', 'vendido'];
    const alertaHora = e.abierta_tras_hora
      ? `<div style="margin-top:.3rem;font-size:.75rem;font-weight:700;color:var(--mc-warning)"><i class="fa-solid fa-bell"></i> Abierta tras su hora (${esc(e.hora_salida_habitual)})</div>`
      : '';

    const entradaTxt = e.hora_entrada
      ? `Ent: <strong>${esc(e.hora_entrada)}</strong>${linkMapsHtml(e.gps_entrada)}${e.notas_entrada ? ` <small style="color:var(--mc-text-muted)">(${esc(e.notas_entrada)})</small>` : ''}`
      : '<span style="color:var(--mc-text-muted)">Sin entrada</span>';

    const salidaTxt = e.hora_salida
      ? ` · Sal: <strong>${esc(e.hora_salida)}</strong>${linkMapsHtml(e.gps_salida)}`
      : '';

    const telClean = (e.telefono || '').replace(/\D+/g, '');
    const necesitaAviso = e.estado_hoy === 'fuera_turno' || e.abierta_tras_hora || e.estado_hoy === 'pendiente_revision';
    const waTexto = e.estado_hoy === 'fuera_turno'
      ? `Hola ${e.nombre_completo.split(' ')[0]}, recuerda fichar la entrada en Control Horario cuando puedas.`
      : `Hola ${e.nombre_completo.split(' ')[0]}, tienes la jornada de hoy aún abierta en la app, ¿ya has terminado?`;
    const waBtn = (telClean && necesitaAviso)
      ? `<a href="https://wa.me/34${telClean}?text=${encodeURIComponent(waTexto)}" target="_blank" rel="noopener noreferrer" class="mc-btn mc-btn-whatsapp mc-btn-sm"><i class="fa-brands fa-whatsapp"></i> Avisar</a>`
      : '';

    const corregirBtn = e.jornada_id
      ? `<button type="button" class="mc-btn mc-btn-secondary mc-btn-sm" onclick="openCorregirModalById(${Number(e.jornada_id)})">Ajustar</button>`
      : '';

    return `
      <tr>
        <td>
          <strong>${esc(e.nombre_completo)}</strong>
          <div style="font-size:.78rem;color:var(--mc-text-secondary)">${esc(e.puesto)}</div>
        </td>
        <td>
          <span class="mc-status mc-status-${cls}">${lbl}</span>
          ${alertaHora}
        </td>
        <td>${entradaTxt}${salidaTxt}</td>
        <td><div style="display:flex;gap:.4rem;flex-wrap:wrap">${waBtn}${corregirBtn}</div></td>
      </tr>
    `;
  }).join('');
}

function renderCuadranteMensual(data) {
  const thead = document.getElementById('horario-cuadrante-thead');
  const tbody = document.getElementById('horario-cuadrante-tbody');
  const ausenciasBox = document.getElementById('horario-ausencias-mes');
  if (!thead || !tbody) return;

  const diasMes = data.dias_en_mes || 30;
  let headHtml = '<tr><th scope="col">Empleado / Saldo</th>';
  for (let d = 1; d <= diasMes; d += 1) {
    headHtml += `<th scope="col">${d}</th>`;
  }
  headHtml += '<th scope="col">Horas Mes</th><th scope="col">Informes</th></tr>';
  thead.innerHTML = headHtml;

  const emps = data.empleados_cuadrante || [];
  if (emps.length === 0) {
    tbody.innerHTML = `<tr><td colspan="${diasMes + 3}" style="padding:1.5rem;color:var(--mc-text-muted)">Sin empleados activos.</td></tr>`;
    return;
  }

  const simboloEstado = {
    vacaciones: 'V',
    baja_medica: 'B',
    asuntos_propios: 'A',
    completada: '✓',
    en_curso: '●',
    en_pausa: '⏸',
    pendiente_revision: '!',
    finde: '',
    sin_registro: '·',
  };

  const ausenciasTotalesMes = [];

  tbody.innerHTML = emps.map(emp => {
    (emp.ausencias_mes || []).forEach(a => ausenciasTotalesMes.push({ ...a, empleado: emp.nombre_completo }));

    const celdas = (emp.dias || []).map(dia => {
      const sim = simboloEstado[dia.estado] ?? '·';
      const click = dia.ausencia_id
        ? `onclick="confirmDeleteAusenciaById(${Number(dia.ausencia_id)})"`
        : `onclick="openAusenciaModal(${Number(emp.id)}, '${esc(dia.fecha)}')"`;
      return `<td><button type="button" class="mc-dia-btn mc-dia-${dia.estado}" title="${esc(dia.fecha)}: ${esc(dia.estado)}" ${click}>${sim}</button></td>`;
    }).join('');

    return `
      <tr>
        <th scope="row">
          <div>${esc(emp.nombre_completo)}</div>
          <small style="font-weight:500;color:var(--mc-text-secondary)">${emp.dias_restantes} / ${emp.dias_vacaciones_anuales} días vac.</small>
        </th>
        ${celdas}
        <td style="font-weight:700;padding:.45rem .75rem;white-space:nowrap">${formatMinutosCortos(emp.minutos_mes)}</td>
        <td style="padding:.45rem .5rem;white-space:nowrap">
          <div style="display:flex;gap:.35rem">
            <button type="button" class="mc-btn mc-btn-secondary mc-btn-sm" onclick="openInformePdf(${Number(emp.id)})" title="Abrir informe A4 para imprimir o guardar en PDF">📄 PDF</button>
            <button type="button" class="mc-btn mc-btn-secondary mc-btn-sm" onclick="downloadInformeCsv(${Number(emp.id)})" title="Descargar informe del mes para Excel (CSV)">📊 Excel</button>
          </div>
        </td>
      </tr>
    `;
  }).join('');

  if (ausenciasBox) {
    if (ausenciasTotalesMes.length === 0) {
      ausenciasBox.innerHTML = '<p style="font-size:.85rem;color:var(--mc-text-muted)">No hay vacaciones ni bajas apuntadas este mes. Haz clic en cualquier día del cuadrante para añadir una.</p>';
    } else {
      ausenciasBox.innerHTML = `
        <h4 style="font-size:.9rem;margin-bottom:.5rem">Ausencias apuntadas este mes</h4>
        <div style="display:flex;flex-direction:column;gap:.4rem">
          ${ausenciasTotalesMes.map(a => `
            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;padding:.5rem .75rem;background:var(--mc-bg-alt);border-radius:var(--mc-radius);font-size:.85rem">
              <span><strong>${esc(a.empleado)}</strong> · ${esc(a.tipo.replace('_', ' '))} (${esc(a.fecha_inicio)} al ${esc(a.fecha_fin)} · ${a.dias_computados}d)${a.motivo ? ` — ${esc(a.motivo)}` : ''}</span>
              <button type="button" class="mc-btn mc-btn-danger mc-btn-sm" onclick="deleteAusencia(${a.id})">Eliminar</button>
            </div>
          `).join('')}
        </div>
      `;
    }
  }
}

function openAusenciaModal(empleadoId = null, fecha = null) {
  const dlg = document.getElementById('dialog-admin-ausencia');
  const select = document.getElementById('ausencia-empleado');
  const form = document.getElementById('form-admin-ausencia');
  if (!dlg || !select || !form) return;

  form.reset();
  const emps = horarioCuadranteData?.empleados_cuadrante || [];
  select.innerHTML = emps.map(e => `<option value="${e.id}">${esc(e.nombre_completo)}</option>`).join('');
  if (empleadoId) select.value = String(empleadoId);
  if (fecha) {
    form.fecha_inicio.value = fecha;
    form.fecha_fin.value = fecha;
  } else {
    const hoy = horarioCuadranteData?.hoy || new Date().toISOString().slice(0, 10);
    form.fecha_inicio.value = hoy;
    form.fecha_fin.value = hoy;
  }
  dlg.returnValue = '';
  dlg.showModal();
}

async function submitAusenciaForm(e) {
  e.preventDefault();
  const f = e.target;
  const body = {
    empleado_id: Number(f.empleado_id.value),
    tipo: f.tipo.value,
    fecha_inicio: f.fecha_inicio.value,
    fecha_fin: f.fecha_fin.value,
    motivo: f.motivo.value.trim() || null,
  };
  if (f.dias_computados.value) body.dias_computados = Number(f.dias_computados.value);

  const { ok, json } = await apiCall('POST', '/admin/vacaciones', body, true);
  if (ok) {
    document.getElementById('dialog-admin-ausencia')?.close();
    showToast('Ausencia apuntada en el cuadrante', 'success');
    loadAdminHorario();
  } else {
    showToast(json?.message || 'Error al guardar ausencia', 'error');
  }
}

function confirmDeleteAusenciaById(ausenciaId) {
  let info = null;
  for (const emp of (horarioCuadranteData?.empleados_cuadrante || [])) {
    const found = (emp.ausencias_mes || []).find(a => a.id === ausenciaId);
    if (found) {
      info = { ...found, nombre: emp.nombre_completo };
      break;
    }
  }
  const desc = info ? `${info.nombre} (${info.fecha_inicio} al ${info.fecha_fin})` : `#${ausenciaId}`;
  if (confirm(`¿Eliminar la ausencia de ${desc}?`)) {
    deleteAusencia(ausenciaId);
  }
}

async function deleteAusencia(id) {
  const { ok, json } = await apiCall('DELETE', `/admin/vacaciones/${id}`, null, true);
  if (ok) {
    showToast('Ausencia eliminada', 'success');
    loadAdminHorario();
  } else {
    showToast(json?.message || 'Error al eliminar', 'error');
  }
}

function openCorregirModalById(jornadaId) {
  const pendiente = (horarioCuadranteData?.pendientes_revision || []).find(p => p.id === jornadaId);
  const enVivo = (horarioCuadranteData?.hoy_en_vivo || []).find(e => e.jornada_id === jornadaId);
  const target = pendiente || enVivo;
  if (!target) return;

  openCorregirModal(
    jornadaId,
    target.nombre_completo,
    pendiente ? pendiente.fecha : (horarioCuadranteData?.hoy || ''),
    target.hora_entrada || '08:00',
    enVivo?.hora_salida || '',
    target.minutos_pausa || 0,
  );
}

function openCorregirModal(jornadaId, nombre, fecha, entrada, salida, pausa) {
  const dlg = document.getElementById('dialog-admin-corregir');
  const form = document.getElementById('form-admin-corregir');
  const resumen = document.getElementById('corregir-resumen');
  if (!dlg || !form) return;

  form.reset();
  form.jornada_id.value = jornadaId;
  form.hora_entrada.value = entrada || '08:00';
  form.hora_salida.value = salida || '15:00';
  form.minutos_pausa.value = pausa ?? 0;
  if (resumen) resumen.textContent = `Empleado: ${nombre} · Fecha: ${fecha}`;

  dlg.returnValue = '';
  dlg.showModal();
}

async function submitCorregirForm(e) {
  e.preventDefault();
  const f = e.target;
  const id = f.jornada_id.value;
  const { ok, json } = await apiCall('PUT', `/admin/jornadas/${id}/corregir`, {
    hora_entrada: f.hora_entrada.value,
    hora_salida: f.hora_salida.value,
    minutos_pausa: Number(f.minutos_pausa.value),
    motivo_justificacion: f.motivo_justificacion.value.trim(),
  }, true);

  if (ok) {
    document.getElementById('dialog-admin-corregir')?.close();
    showToast('Jornada ajustada y registrada en auditoría', 'success');
    loadAdminHorario();
  } else {
    const msg = json?.errors ? Object.values(json.errors).flat().join(' ') : (json?.message || 'Error al corregir');
    showToast(msg, 'error');
  }
}

async function openEmpleadosModal() {
  const dlg = document.getElementById('dialog-admin-empleados');
  if (!dlg) return;
  resetEmpleadoForm();
  await cargarListaEmpleadosAdmin();
  dlg.returnValue = '';
  dlg.showModal();
}

async function cargarListaEmpleadosAdmin() {
  const tbody = document.getElementById('admin-empleados-tbody');
  if (!tbody) return;
  tbody.innerHTML = '<tr><td colspan="5" style="text-align:center"><span class="mc-spinner"></span></td></tr>';

  const { ok, json } = await apiCall('GET', '/admin/empleados', null, true);
  if (!ok || !json?.data) {
    tbody.innerHTML = '<tr><td colspan="5">Error al cargar plantilla</td></tr>';
    return;
  }
  adminEmpleadosLista = json.data;
  tbody.innerHTML = adminEmpleadosLista.map(emp => `
    <tr>
      <td><strong>${esc(emp.nombre_completo)}</strong><br><small>${esc(emp.dni)}</small></td>
      <td>${esc(emp.puesto)}</td>
      <td>${esc(emp.hora_entrada_habitual || '--:--')} - ${esc(emp.hora_salida_habitual || '--:--')}</td>
      <td><span class="mc-status ${emp.activo ? 'mc-status-disponible' : 'mc-status-vendido'}">${emp.activo ? 'Activo' : 'Baja'}</span></td>
      <td>
        <div style="display:flex;gap:.35rem">
          <button type="button" class="mc-btn mc-btn-secondary mc-btn-sm" onclick="editarEmpleadoEnForm(${emp.id})">Editar</button>
          <button type="button" class="mc-btn ${emp.activo ? 'mc-btn-danger' : 'mc-btn-primary'} mc-btn-sm" onclick="toggleEmpleadoActivo(${emp.id}, ${emp.activo ? 'false' : 'true'})">
            ${emp.activo ? 'Baja' : 'Activar'}
          </button>
        </div>
      </td>
    </tr>
  `).join('');
}

function resetEmpleadoForm() {
  const form = document.getElementById('form-admin-empleado');
  const titulo = document.getElementById('emp-form-titulo');
  const btnReset = document.getElementById('btn-emp-reset-form');
  const pinHint = document.getElementById('emp-pin-hint');
  if (!form) return;

  form.reset();
  form.id.value = '';
  form.dias_vacaciones_anuales.value = 30;
  form.pin.required = true;
  if (titulo) titulo.textContent = 'Nuevo empleado';
  if (btnReset) btnReset.hidden = true;
  if (pinHint) pinHint.textContent = '*';
}

function editarEmpleadoEnForm(id) {
  const emp = adminEmpleadosLista.find(e => e.id === id);
  const form = document.getElementById('form-admin-empleado');
  if (!emp || !form) return;

  form.id.value = emp.id;
  form.nombre.value = emp.nombre;
  form.apellidos.value = emp.apellidos;
  form.dni.value = emp.dni;
  form.puesto.value = emp.puesto;
  form.telefono.value = emp.telefono || '';
  form.pin.value = '';
  form.pin.required = false;
  form.hora_entrada_habitual.value = emp.hora_entrada_habitual || '';
  form.hora_salida_habitual.value = emp.hora_salida_habitual || '';
  form.dias_vacaciones_anuales.value = emp.dias_vacaciones_anuales;

  const titulo = document.getElementById('emp-form-titulo');
  const btnReset = document.getElementById('btn-emp-reset-form');
  const pinHint = document.getElementById('emp-pin-hint');
  if (titulo) titulo.textContent = `Editando a ${emp.nombre_completo}`;
  if (btnReset) btnReset.hidden = false;
  if (pinHint) pinHint.textContent = '(dejar vacío para no cambiar)';
}

async function submitEmpleadoForm(e) {
  e.preventDefault();
  const f = e.target;
  const id = f.id.value;
  const body = {
    nombre: f.nombre.value.trim(),
    apellidos: f.apellidos.value.trim(),
    dni: f.dni.value.trim(),
    puesto: f.puesto.value.trim(),
    telefono: f.telefono.value.trim() || null,
    hora_entrada_habitual: f.hora_entrada_habitual.value || null,
    hora_salida_habitual: f.hora_salida_habitual.value || null,
    dias_vacaciones_anuales: Number(f.dias_vacaciones_anuales.value),
  };
  if (f.pin.value.trim()) {
    body.pin = f.pin.value.trim();
  }

  const { ok, json } = id
    ? await apiCall('PATCH', `/admin/empleados/${id}`, body, true)
    : await apiCall('POST', '/admin/empleados', body, true);

  if (ok) {
    showToast(id ? 'Empleado actualizado' : 'Empleado añadido', 'success');
    resetEmpleadoForm();
    await cargarListaEmpleadosAdmin();
    loadAdminHorario();
  } else {
    const msg = json?.errors ? Object.values(json.errors).flat().join(' ') : (json?.message || 'Error al guardar empleado');
    showToast(msg, 'error');
  }
}

async function toggleEmpleadoActivo(id, activo) {
  const { ok, json } = await apiCall('PATCH', `/admin/empleados/${id}`, { activo }, true);
  if (ok) {
    showToast(activo ? 'Empleado reactivado' : 'Empleado dado de baja', 'success');
    await cargarListaEmpleadosAdmin();
    loadAdminHorario();
  } else {
    showToast(json?.message || 'Error al cambiar estado', 'error');
  }
}

function abrirVisorImprimible(html, titulo) {
  const dlg = document.getElementById('dialog-admin-visor');
  const frame = document.getElementById('visor-imprimible-frame');
  const tituloEl = document.getElementById('dialog-visor-titulo');

  if (!dlg || !frame) {
    const win = window.open('', '_blank');
    if (win) {
      win.document.open();
      win.document.write(html);
      win.document.close();
    }
    return;
  }

  if (tituloEl) tituloEl.textContent = titulo;
  frame.srcdoc = html;
  dlg.returnValue = '';
  if (!dlg.open) {
    dlg.showModal();
  }
}

async function openCartelesQr() {
  const res = await fetch(`${API}/admin/carteles-qr`, {
    headers: { Authorization: `Bearer ${adminToken}` },
  });
  if (!res.ok) {
    showToast('No se pudieron cargar los carteles QR', 'error');
    return;
  }
  const html = await res.text();
  abrirVisorImprimible(html, 'Carteles QR — Tienda y Taller (A4)');
}

async function openInformePdf(empleadoId) {
  const params = new URLSearchParams({
    empleado_id: String(empleadoId),
    mes: horarioMesActual,
  });

  const res = await fetch(`${API}/admin/informes/imprimir?${params.toString()}`, {
    headers: { Authorization: `Bearer ${adminToken}` },
  });

  if (!res.ok) {
    showToast('No se pudo generar el informe oficial', 'error');
    return;
  }

  const html = await res.text();
  abrirVisorImprimible(html, `Registro Diario de Jornada (${horarioMesActual})`);
}

async function downloadInformeCsv(empleadoId) {
  const params = new URLSearchParams({
    empleado_id: String(empleadoId),
    mes: horarioMesActual,
  });

  const res = await fetch(`${API}/admin/informes/csv?${params.toString()}`, {
    headers: { Authorization: `Bearer ${adminToken}` },
  });

  if (!res.ok) {
    showToast('No se pudo descargar el archivo Excel (CSV)', 'error');
    return;
  }

  const blob = await res.blob();
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = `registro-horario-${empleadoId}-${horarioMesActual}.csv`;
  document.body.appendChild(link);
  link.click();
  link.remove();
  URL.revokeObjectURL(url);
}

function initServiceSelector() {
  const textarea = document.getElementById('descripcion_averia');
  const select = document.getElementById('form-tipo-aparato');

  if (select && select.tagName === 'SELECT') {
    select.addEventListener('change', () => {
      const label = select.options[select.selectedIndex]?.text || 'tu aparato';
      if (textarea) {
        textarea.placeholder = `Avería en ${label}: cuéntanos brevemente qué fallo notas o la marca...`;
      }
    });
  }

  document.querySelectorAll('.mc-service-btn, .hy-app-choice').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.mc-service-btn, .hy-app-choice').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const aparato = btn.dataset.aparato;
      if (select && aparato) select.value = aparato;
      if (textarea && btn.dataset.label) {
        textarea.placeholder = `Avería en ${btn.dataset.label}: cuéntanos brevemente qué fallo notas o la marca...`;
      }
    });
  });

  document.querySelectorAll('#hy-symptoms .hy-symptom-chip').forEach(chip => {
    chip.addEventListener('click', () => {
      document.querySelectorAll('#hy-symptoms .hy-symptom-chip').forEach(c => c.classList.remove('active'));
      chip.classList.add('active');
      if (textarea && chip.dataset.text) {
        textarea.value = chip.dataset.text;
        textarea.focus();
      }
    });
  });
}

/* ================================================================
   INIT
   ================================================================ */

document.addEventListener('DOMContentLoaded', () => {
  initTheme();
  initSmartNavbar();
  initMobileMenu();
  initSmoothScroll();
  initCatalogFilters();
  initServiceSelector();
  initAdmin();

  if (document.getElementById('hy-mini-showcase')) loadMiniShowcase('');
  loadCatalog(1);

  document.getElementById('contact-form')?.addEventListener('submit', submitContact);
  document.getElementById('btn-confirm-reserve')?.addEventListener('click', confirmReserve);
  document.getElementById('buy-order-form')?.addEventListener('submit', submitBuyOrder);
  document.getElementById('admin-create-product-form')?.addEventListener('submit', createProduct);
  /* Al cambiar de filtro se vuelve a la primera página: si no, se pide la
     página 3 de un resultado que ahora puede tener una sola. El listener
     recibe el evento, así que se envuelve para no pasarlo como página. */
  document.getElementById('admin-filtro-estado')?.addEventListener('change', () => loadAdminSolicitudes(1));
  document.getElementById('admin-filtro-producto-estado')?.addEventListener('change', () => loadAdminProductos(1));

  document.querySelectorAll('.mc-modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) overlay.classList.remove('active');
    });
  });

  document.getElementById('horario-mes-prev')?.addEventListener('click', () => cambiarMesHorario(-1));
  document.getElementById('horario-mes-next')?.addEventListener('click', () => cambiarMesHorario(1));
  document.getElementById('btn-abrir-ausencia')?.addEventListener('click', () => openAusenciaModal());
  document.getElementById('btn-abrir-empleados')?.addEventListener('click', openEmpleadosModal);
  document.getElementById('btn-abrir-carteles-qr')?.addEventListener('click', openCartelesQr);
  document.getElementById('btn-emp-reset-form')?.addEventListener('click', resetEmpleadoForm);
  document.getElementById('btn-visor-imprimir')?.addEventListener('click', () => {
    const frame = document.getElementById('visor-imprimible-frame');
    frame?.contentWindow?.focus();
    frame?.contentWindow?.print();
  });
  document.getElementById('dialog-admin-visor')?.addEventListener('close', (e) => {
    e.currentTarget.returnValue = '';
  });

  if (!('closedBy' in HTMLDialogElement.prototype)) {
    const outside = (e, dialog) => {
      const r = dialog.getBoundingClientRect();
      return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };
    for (const dialog of document.querySelectorAll('dialog[closedby="any"]')) {
      let pressedOutside = false;
      dialog.addEventListener('pointerdown', (e) => { pressedOutside = outside(e, dialog); });
      dialog.addEventListener('pointerup', (e) => { if (pressedOutside && outside(e, dialog)) dialog.close(); });
    }
  }

  document.getElementById('form-admin-ausencia')?.addEventListener('submit', submitAusenciaForm);
  document.getElementById('form-admin-corregir')?.addEventListener('submit', submitCorregirForm);
  document.getElementById('form-admin-empleado')?.addEventListener('submit', submitEmpleadoForm);

  document.querySelectorAll('[data-close-dialog]').forEach(btn => {
    btn.addEventListener('click', () => {
      const dlg = document.getElementById(btn.dataset.closeDialog);
      if (dlg) {
        dlg.returnValue = '';
        dlg.close();
      }
    });
  });
});

window.loadCatalog = loadCatalog;
window.openReserveModal = openReserveModal;
window.switchModalGalleryImage = switchModalGalleryImage;
window.confirmReserve = confirmReserve;
window.submitBuyOrder = submitBuyOrder;
window.loadAdminPedidos = loadAdminPedidos;
window.loadAdminSolicitudes = loadAdminSolicitudes;
window.loadAdminProductos = loadAdminProductos;
window.loadAdminHorario = loadAdminHorario;
window.openAusenciaModal = openAusenciaModal;
window.confirmDeleteAusenciaById = confirmDeleteAusenciaById;
window.deleteAusencia = deleteAusencia;
window.openCorregirModal = openCorregirModal;
window.openCorregirModalById = openCorregirModalById;
window.openInformePdf = openInformePdf;
window.downloadInformeCsv = downloadInformeCsv;
window.editarEmpleadoEnForm = editarEmpleadoEnForm;
window.toggleEmpleadoActivo = toggleEmpleadoActivo;
window.updatePedidoEstado = updatePedidoEstado;
window.updateSolicitudEstado = updateSolicitudEstado;
window.deleteProduct = deleteProduct;
window.openEditProductModal = openEditProductModal;
window.openModal = openModal;
window.closeModal = closeModal;
