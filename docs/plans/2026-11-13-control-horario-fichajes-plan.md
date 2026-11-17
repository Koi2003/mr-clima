# Control Horario, Fichajes y Vacaciones Implementation Plan

> **For Antigravity:** REQUIRED WORKFLOW: Use `.agent/workflows/execute-plan.md` to execute this plan in single-flow mode.

**Goal:** Implementar el sistema completo de control horario móvil (`/fichar`), panel de administración con cuadrante mensual día 1-31, carteles QR, avisos automáticos por Brevo (16:30 y 22:00) e informes oficiales A4/CSV para todo el personal de Mister Clima S.L. (tienda, taller a 700 m y técnicos en calle).

**Architecture:** Backend en Laravel 12 con tablas MySQL (`empleados`, `jornadas`, `fichajes`, `vacaciones_ausencias`, `auditoria_fichajes`), API REST segura con tokens SHA-256 + WebAuthn/PIN, vista móvil responsive en Blade compilada con Vite/Tailwind 4, 4ª pestaña `Control Horario` en `admin.blade.php`, generación vectorial de QR SVG sin dependencias externas, cron dual (16:30 aviso no bloqueante + 22:00 cierre a revisión) vía Brevo, y soporte PWA + Capacitor Android con notificaciones locales.

**Tech Stack:** Laravel 12, PHP 8.2+, MySQL, Blade, Tailwind 4 (`resources/css/app.css`), Vite 7, Vanilla JS (`WebAuthn` + `Geolocation API`), Capacitor Android, PHPUnit.

---

### Task 1: Migraciones y Modelos de Base de Datos (Completada y Auditada)
- Commit `3a34dd3` y corrección de auditoría `48e252d` completados y verificados en MySQL + SQLite.

---

### Task 2: API de Fichaje, Biometría WebAuthn y Lógica de Negocio (Completada)
- Commit `616fa7d` completado y verificado (42 tests en verde).

---

### Task 3A: Horarios Habituales Configurables por Empleado (Ampliación Incremental)

**Files:**
- Create: `database/migrations/2026_11_17_000001_add_horarios_habituales_to_empleados_table.php`
- Modify: `app/Models/Empleado.php`
- Modify: `app/Http/Controllers/Api/FichajeApiController.php`
- Modify: `tests/Feature/FichajeApiTest.php`

**Step 1: Añadir test en `tests/Feature/FichajeApiTest.php`**
Verificar que `GET /api/fichajes/estado` devuelve `horario_habitual` con `hora_entrada` y `hora_salida` (nullable o `"HH:MM"`) del empleado para que el móvil pueda programar los recordatorios locales, y que no rompe el resto de campos.

**Step 2: Ejecutar test para verificar fallo**
Run: `& "C:\xampp\php\php.exe" artisan test --filter=FichajeApiTest`
Expected: FAIL porque la columna y el campo `horario_habitual` aún no existen.

**Step 3: Crear migración incremental y actualizar `Empleado` + `FichajeApiController`**
- Nueva migración añadiendo `hora_entrada_habitual` (`time()->nullable()`) y `hora_salida_habitual` (`time()->nullable()`) tras `dias_vacaciones_anuales`.
- Añadir ambos campos a `Empleado::$fillable`.
- En `FichajeApiController::estado()`, incluir:
  ```php
  'horario_habitual' => [
      'hora_entrada' => $empleado->hora_entrada_habitual ? substr((string) $empleado->hora_entrada_habitual, 0, 5) : null,
      'hora_salida' => $empleado->hora_salida_habitual ? substr((string) $empleado->hora_salida_habitual, 0, 5) : null,
  ],
  ```
- Si se recibe `?punto=tienda` o `?punto=taller` o `punto_qr` en `POST /api/fichajes`, validar (`nullable|string|in:tienda,taller`) y anteponer `"QR Tienda"` o `"QR Taller"` en `notas`.

**Step 4: Ejecutar migración en MySQL y correr tests**
Run: `& "C:\xampp\php\php.exe" artisan migrate` y `& "C:\xampp\php\php.exe" artisan test`
Expected: PASS en toda la suite.

**Step 5: Commit**
```bash
git add database/migrations/2026_11_17_000001_add_horarios_habituales_to_empleados_table.php app/Models/Empleado.php app/Http/Controllers/Api/FichajeApiController.php tests/Feature/FichajeApiTest.php
git commit -m "feat(fichajes): horarios habituales por empleado y soporte punto QR"
```

---

### Task 3B: Pantalla Móvil `/fichar` (Blade, Vite, Tailwind 4 y Vanilla JS)

**Files:**
- Create: `resources/views/fichajes/index.blade.php`
- Create: `resources/js/fichajes.js`
- Modify: `vite.config.js` (añadir `'resources/js/fichajes.js'` al array `input`)
- Modify: `routes/web.php` (añadir `Route::get('/fichar', ...)` con nombre `fichar.index`)
- Modify: `resources/css/app.css` (solo utilidades/componentes necesarios respetando tokens `--mc-*` y radios contenidos)
- Test: `tests/Feature/FichajeWebTest.php`

**Step 1: Escribir test de ruta web**
Crear `tests/Feature/FichajeWebTest.php`: verificar que `GET /fichar` y `GET /fichar?punto=tienda` responden `200`, no muestran textos exclusivos de "solo técnicos" ni "furgón", e incluyen los enlaces de soporte al taller (`965 70 09 47` / `685 94 94 86`).

**Step 2: Ejecutar test para verificar fallo**
Run: `& "C:\xampp\php\php.exe" artisan test --filter=FichajeWebTest`
Expected: FAIL (404).

**Step 3: Implementar `vite.config.js`, `routes/web.php`, `resources/views/fichajes/index.blade.php` y `resources/js/fichajes.js`**
- **Acceso estilo app propia:**
  - Si hay token en `localStorage`, llama directo a `GET /api/fichajes/estado` y muestra la pantalla del turno del empleado (con botón discreto *"Cambiar de usuario"*).
  - Si no hay token (o token caducado `401`), muestra lista de empleados activos (`GET /api/fichajes/empleados`), teclado numérico 3x4 para PIN y botón de **Huella dactilar** (WebAuthn local: si `tiene_biometria` y hay credencial local en el navegador, `navigator.credentials.get()` + `POST /api/fichajes/biometria/login`; tras primer login con PIN en dispositivos compatibles, ofrece vincular huella vía `navigator.credentials.create()` + `POST /api/fichajes/biometria/registrar`).
- **4 Estados visuales centrados con Flexbox/Grid y paleta `#FAF7F3` / `#BC4A1F` / `#1F5F63`:**
  1. `fuera_turno`: saludo personal, puesto real, barra semanal, botón grande verde **"INICIAR JORNADA"**, estado GPS flexible (timeout 4s, no bloqueante), badge si viene de QR (`punto=tienda|taller`), y resumen de la última jornada.
  2. `en_curso`: cronómetro en vivo incrementándose segundo a segundo desde `segundos_trabajados_hoy`, botón ámbar **"TOMAR PAUSA / COMIDA"** (1 toque) y botón rojo **"FINALIZAR JORNADA"** (abre modal/confirmación rápida *"¿Finalizar la jornada de hoy?"* antes de enviar).
  3. `en_pausa`: cronómetro congelado con badge ámbar *"EN PAUSA"*, botón principal verde **"REANUDAR JORNADA"** (1 toque) y botón secundario **"FINALIZAR JORNADA"** (con confirmación).
  4. `vacaciones`: tarjeta de descanso en verde petróleo `#1F5F63` con periodo, bolsa anual (disfrutadas / restantes / asuntos propios) y fecha de regreso; botones de fichar ocultos.
- **Pie discreto de soporte:** botones directos `tel:965700947` y `https://wa.me/34685949486` por si fichó por error.

**Step 4: Compilar assets y correr tests**
Run: `npm run build` y `& "C:\xampp\php\php.exe" artisan test`
Expected: Compilación Vite limpia y todos los tests en verde.

**Step 5: Commit**
```bash
git add vite.config.js routes/web.php resources/views/fichajes/ resources/js/fichajes.js resources/css/app.css public/build/ tests/Feature/FichajeWebTest.php
git commit -m "feat(fichajes): interfaz movil /fichar con huella, PIN, cronometro y modo vacaciones"
```

---

### Task 4: Panel `/admin` — Hoy en Vivo, Cuadrante Día 1-31, Plantilla y Carteles QR

**Files:**
- Create: `app/Http/Controllers/Api/Admin/EmpleadoAdminController.php`
- Create: `app/Http/Controllers/Api/Admin/ControlHorarioAdminController.php`
- Create: `app/Services/QrSvgGenerator.php`
- Create: `resources/views/admin/carteles-qr.blade.php`
- Modify: `resources/views/admin.blade.php`
- Modify: `resources/js/app.js`
- Modify: `routes/api.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/AdminControlHorarioTest.php`
- Test: `tests/Feature/QrSvgGeneratorTest.php`

**Step 1: Escribir tests de administración y generador QR**
- `QrSvgGeneratorTest`: verifica que `QrSvgGenerator::svg('https://misterclima.es/fichar?punto=tienda')` devuelve un `<svg ...>` válido con módulos binarios sin depender de librerías ni internet, y que la ruta `GET /admin/carteles-qr` (o protegida por sesión/token admin o endpoint autenticado) genera ambos carteles (Tienda y Taller).
  *(Nota de seguridad: proteger `GET /api/admin/carteles-qr` con `auth:sanctum` igual que los informes, abriéndolo en pestaña/descarga segura o pasando HTML imprimible tras fetch con Bearer token igual que el resto de `/admin` que usa SPA por fetch + Bearer token de Sanctum).*
- `AdminControlHorarioTest`:
  - CRUD completo de empleados (`GET /api/admin/empleados`, `POST /api/admin/empleados`, `PATCH /api/admin/empleados/{empleado}`), incluyendo `hora_entrada_habitual`, `hora_salida_habitual`, cambio de PIN y activar/desactivar.
  - Cuadrante mensual (`GET /api/admin/cuadrante?mes=YYYY-MM`): devuelve estado de hoy en vivo (incluyendo flag `abierta_tras_hora` si superó su `hora_salida_habitual`), listado de alertas en `pendiente_revision`, días reales 1..N del mes por empleado, ausencias activas y saldo anual.
  - Alta y borrado de ausencias (`POST /api/admin/vacaciones`, `DELETE /api/admin/vacaciones/{vacacion}`) validando solapamientos y cálculo de días.
  - Corrección auditada de jornada (`PUT /api/admin/jornadas/{jornada}/corregir`): exige `motivo_justificacion`, actualiza horas/estado a `completada`, recalcula minutos y crea registro en `auditoria_fichajes`.

**Step 2: Ejecutar tests para verificar fallo**
Run: `& "C:\xampp\php\php.exe" artisan test --filter="AdminControlHorarioTest|QrSvgGeneratorTest"`
Expected: FAIL.

**Step 3: Implementar backend + QR SVG + 4ª pestaña en `admin.blade.php` y `app.js`**
- Mantener intactas las 3 pestañas actuales en `admin.blade.php` (*Solicitudes Técnicas*, *Pedidos Cobrados / Envíos*, *Inventario de Productos*).
- Añadir 4ª pestaña **`Control Horario`** con los 3 bloques acordados:
  1. *Hoy en vivo y Avisos:* tarjeta por empleado (trabajando / en pausa / sin fichar / vacaciones / abierta tras su hora), enlace rápido `WhatsApp` pre-rellenado si falta por fichar o sigue abierto, icono discreto `📍` a Google Maps (`https://maps.google.com/?q=LAT,LNG`), y tarjetas ámbar para jornadas en `pendiente_revision` con modal de corrección auditada.
  2. *Cuadrante Mensual (días 1 al 31):* selector de mes, tabla horizontal con fila por empleado y columnas del día 1 al último del mes pintadas por tipo (Vacaciones, Baja médica, Asuntos propios, Fin de semana), clic en ausencia para editar/eliminar, saldo anual y botón **"+ Apuntar Ausencia"**.
  3. *Plantilla, QR y Exportación:* botón **"Gestionar Empleados"** (modal/tabla CRUD con horarios habituales y reset PIN), botón **"🖨️ Carteles QR (Tienda / Taller)"** (imprime A4 con QR vectorial SVG), y botones **"📄 PDF Oficial"** + **"📊 Excel (CSV)"** por empleado y mes.

**Step 4: Compilar assets y correr suite completa**
Run: `npm run build` y `& "C:\xampp\php\php.exe" artisan test`
Expected: PASS en toda la suite.

**Step 5: Commit**
```bash
git add app/Http/Controllers/Api/Admin/ app/Services/QrSvgGenerator.php resources/views/admin/ resources/views/admin.blade.php resources/js/app.js routes/api.php public/build/ tests/Feature/AdminControlHorarioTest.php tests/Feature/QrSvgGeneratorTest.php
git commit -m "feat(admin): control horario en vivo, cuadrante mensual 1-31, plantilla y carteles QR"
```

---

### Task 5: Informe Oficial Mensual (Vista A4 Imprimible/PDF + Excel CSV)

**Files:**
- Create: `app/Services/InformeLaboralService.php`
- Create: `resources/views/pdf/informe_fichajes_mes.blade.php`
- Modify: `app/Http/Controllers/Api/Admin/ControlHorarioAdminController.php`
- Modify: `routes/api.php`
- Test: `tests/Feature/InformeFichajesTest.php`

**Step 1: Escribir tests de informe oficial A4 y CSV**
- `GET /api/admin/informes/imprimir?empleado_id=X&mes=YYYY-MM` (protegido `auth:sanctum`): devuelve HTML A4 con **Mister Clima S.L.**, **CIF B53870739**, dirección `Calle Rafael Alberti, 8 — 03160 Almoradí (Alicante)`, datos del empleado (nombre y DNI), tabla del día 1 al último del mes (Entrada, Salida, Pausas, Horas Netas, Estado/Ausencia), totales mensuales y doble caja de firma (Empresa y Trabajador).
- `GET /api/admin/informes/csv?empleado_id=X&mes=YYYY-MM` (protegido `auth:sanctum`): devuelve CSV con BOM UTF-8 (`\xEF\xBB\xBF`) y separador `;` con todas las filas del mes.

**Step 2: Ejecutar test para verificar fallo**
Run: `& "C:\xampp\php\php.exe" artisan test --filter=InformeFichajesTest`
Expected: FAIL.

**Step 3: Implementar `InformeLaboralService` y vista `informe_fichajes_mes.blade.php`**
- CSS `@page { size: A4 portrait; margin: 12mm; }` y `@media print` para guardar como PDF o imprimir desde Chrome/Edge/Safari con calidad vectorial sin añadir dependencias Composer.
- Enlazar botones **"📄 PDF Oficial"** y **"📊 Excel (CSV)"** desde `resources/js/app.js` usando `fetch` con Bearer token (para abrir la vista imprimible en nueva ventana o descargar el CSV como Blob).

**Step 4: Ejecutar tests y compilar si se tocó `app.js`**
Run: `npm run build` y `& "C:\xampp\php\php.exe" artisan test`
Expected: PASS.

**Step 5: Commit**
```bash
git add app/Services/InformeLaboralService.php resources/views/pdf/ app/Http/Controllers/Api/Admin/ControlHorarioAdminController.php resources/js/app.js routes/api.php public/build/ tests/Feature/InformeFichajesTest.php
git commit -m "feat(fichajes): informe oficial mensual A4 imprimible/PDF y exportacion Excel CSV"
```

---

### Task 6: Avisos por Brevo (16:30) y Cierre de Olvidos (22:00)

**Files:**
- Create: `app/Mail/AvisoControlHorario.php`
- Create: `resources/views/emails/aviso-control-horario.blade.php`
- Create: `app/Console/Commands/AvisarJornadasAbiertas.php`
- Create: `app/Console/Commands/CerrarFichajesOlvidados.php`
- Modify: `routes/console.php`
- Test: `tests/Feature/ControlHorarioCronTest.php`

**Step 1: Escribir tests del flujo horario 16:30 y 22:00**
Usando `Mail::fake()`:
- `fichajes:avisar-abiertos`: detecta empleados con `hora_salida_habitual <= '16:00:00'` que sigan en estado `en_curso` o `en_pausa` hoy, envía correo `AvisoControlHorario` a `config('mrclima.email_avisos')`, y **NO** cierra ni modifica sus jornadas (por si hacen horas extra). Si no hay ninguno abierto tras su hora, no envía correo.
- `fichajes:cerrar-olvidos`: marca como `pendiente_revision` toda jornada abierta (`en_curso` / `en_pausa`) de días anteriores o de hoy tras las 22:00 (sin tocar `completada`) y envía correo `AvisoControlHorario` si hubo cierres.

**Step 2: Ejecutar test para verificar fallo**
Run: `& "C:\xampp\php\php.exe" artisan test --filter=ControlHorarioCronTest`
Expected: FAIL.

**Step 3: Implementar Mailable, comandos y schedule en `routes/console.php`**
- Cuidar invariante #18 de `AGENTS.md`: verificar que todos los colores hexadecimales inline de `aviso-control-horario.blade.php` llevan su `#` (ej. `#BC4A1F`, `#FAF7F3`, `#1F1B18`).
- En `routes/console.php`:
  - `$schedule->command('fichajes:avisar-abiertos')->dailyAt('16:30')->timezone('Europe/Madrid');`
  - `$schedule->command('fichajes:cerrar-olvidos')->dailyAt('22:00')->timezone('Europe/Madrid');`

**Step 4: Ejecutar tests + verificar caché de vistas**
Run: `& "C:\xampp\php\php.exe" artisan view:cache` y `& "C:\xampp\php\php.exe" artisan test`
Expected: PASS.

**Step 5: Commit**
```bash
git add app/Mail/AvisoControlHorario.php resources/views/emails/aviso-control-horario.blade.php app/Console/Commands/AvisarJornadasAbiertas.php app/Console/Commands/CerrarFichajesOlvidados.php routes/console.php tests/Feature/ControlHorarioCronTest.php
git commit -m "feat(fichajes): avisos diarios por Brevo a las 16:30 y cierre de olvidos a las 22:00"
```

---

### Task 7: PWA, Puente de Notificaciones Locales APK y Guía Capacitor

**Files:**
- Create: `public/manifest.json`
- Create: `public/sw.js`
- Create: `capacitor.config.json`
- Create: `DOCS_APK.md`
- Modify: `resources/views/fichajes/index.blade.php`
- Modify: `resources/js/fichajes.js`

**Step 1: Crear `manifest.json` y Service Worker ligero `sw.js`**
- `manifest.json`: `name: "Mr. Clima Fichaje"`, `start_url: "/fichar"`, `theme_color: "#BC4A1F"`, `background_color: "#FAF7F3"`, `display: "standalone"`, icono usando `images/logo-mrclima-isotipo.png`.
- `sw.js`: service worker ligero compatible con instalación PWA sin cachear respuestas mutantes de `/api/`.

**Step 2: Añadir puente opcional de notificaciones locales Capacitor en `fichajes.js`**
- Si `window.Capacitor?.Plugins?.LocalNotifications` está disponible (cuando corre dentro del `.apk`), al cargar `/api/fichajes/estado` programa/cancela recordatorios locales de Lunes a Viernes a `+5 min` de `horario_habitual.hora_entrada` (si está `fuera_turno`) y `+5 min` de `horario_habitual.hora_salida` (si está `en_curso` / `en_pausa`), y los cancela automáticamente en días de vacaciones o cuando ya completó el turno.

**Step 3: Añadir `capacitor.config.json`, `DOCS_APK.md` y actualizar `AGENTS.md`**
- Documentar en `DOCS_APK.md` el paso a paso exacto para compilar `MrClima-Fichaje.apk` con Capacitor + `@capacitor/local-notifications` en Android Studio sin añadir dependencias Node al repositorio principal de Laravel (`AGENTS.md`).
- Actualizar `AGENTS.md` sección 8 con el estado de lo implementado y las decisiones clave descubiertas (tienda + taller a 700 m + salidas habituales 14:00–16:00).

**Step 4: Verificación final completa**
Run: `npm run build`, `& "C:\xampp\php\php.exe" artisan view:cache`, `& "C:\xampp\php\php.exe" artisan test`
Expected: Compilación limpia, `view:cache` sin errores y 100% de tests en verde.

**Step 5: Commit**
```bash
git add public/manifest.json public/sw.js capacitor.config.json DOCS_APK.md resources/views/fichajes/index.blade.php resources/js/fichajes.js public/build/ AGENTS.md
git commit -m "feat(fichajes): soporte PWA, notificaciones locales APK Capacitor y documentacion"
```
