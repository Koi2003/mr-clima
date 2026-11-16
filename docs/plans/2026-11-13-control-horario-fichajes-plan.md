# Control Horario, Fichajes y Vacaciones Implementation Plan

> **For Antigravity:** REQUIRED WORKFLOW: Use `.agent/workflows/execute-plan.md` to execute this plan in single-flow mode.

**Goal:** Implementar un sistema completo, ágil y legal de control horario móvil (`/fichar`), cuadrante mensual de vacaciones y gestión de plantilla en `/admin`, más generación de informes oficiales PDF/Excel para Mister Clima S.L.

**Architecture:** Backend en Laravel 12 con tablas MySQL (`empleados`, `jornadas`, `fichajes`, `vacaciones_ausencias`, `auditoria_fichajes`), API REST segura con token SHA-256 + autenticación biométrica WebAuthn / PIN, interfaz móvil responsive en Blade compilada con Vite/Tailwind 4, integración en el panel `/admin` existente (con CRUD de empleados y cuadrante), tarea programada a las 22:00 para olvidos y exportación oficial A4 imprimible/PDF + CSV/Excel con BOM UTF-8.

**Tech Stack:** Laravel 12, PHP 8.2+, MySQL, Blade, Tailwind 4 (`resources/css/app.css`), Vite 7, Vanilla JS (`WebAuthn` / Sensor de huella + `Geolocation API`), Capacitor Android, PHPUnit.

---

### Task 1: Migraciones y Modelos de Base de Datos (Completada y Auditada)

**Files:**
- `database/migrations/2026_11_13_000001_create_empleados_table.php` (incluye `api_token` SHA-256 y `webauthn_credential_id`)
- `database/migrations/2026_11_13_000002_create_jornadas_table.php` (incluye restricción `unique(['empleado_id', 'fecha'])`)
- `database/migrations/2026_11_13_000003_create_fichajes_table.php`
- `database/migrations/2026_11_13_000004_create_vacaciones_ausencias_table.php`
- `database/migrations/2026_11_13_000005_create_auditoria_fichajes_table.php`
- `app/Models/Empleado.php` (`api_token`, `pin_hash` y `webauthn_credential_id` protegidos fuera de `$fillable`, token guardado en SHA-256, `porToken()`, `registrarCredencialBiometrica()`)
- `app/Models/Jornada.php` (`recalcularMinutos()` con cierre de pausa en salida y sin `abs()` en horas invertidas)
- `app/Models/Fichaje.php`
- `app/Models/VacacionAusencia.php`
- `app/Models/AuditoriaFichaje.php`
- `database/seeders/EmpleadoSeeder.php` (ejecutado en `DatabaseSeeder` solo en `local`/`testing`)
- Test: `tests/Feature/ModelosFichajeTest.php`

---

### Task 2: API de Fichaje, Biometría WebAuthn y Lógica de Negocio (Backend)

**Files:**
- Create: `app/Http/Controllers/Api/FichajeApiController.php`
- Modify: `routes/api.php`
- Test: `tests/Feature/FichajeApiTest.php`

**Step 1: Escribir tests para endpoints de la API móvil**
- `GET /api/fichajes/empleados`: lista empleados activos (solo `id`, `nombre`, `apellidos`, `puesto`, booleano `tiene_biometria`, nunca datos sensibles).
- `POST /api/fichajes/login`: valida `empleado_id` y `pin` (con `throttle:5,1`), devuelve token en claro generado con `$empleado->generarApiToken()`.
- `POST /api/fichajes/biometria/registrar`: autenticado con cabecera `Authorization: Bearer <token>` validada mediante `Empleado::porToken()`, guarda `webauthn_credential_id` con `$empleado->registrarCredencialBiometrica()`.
- `POST /api/fichajes/biometria/login`: autentica por `empleado_id` + `webauthn_credential_id` validado y emite nuevo token Bearer.
- `GET /api/fichajes/estado`: autenticado por Bearer token (`Empleado::porToken()`), devuelve estado actual (`fuera_turno`, `en_curso`, `en_pausa`, `completada`, `pendiente_revision`, `vacaciones`), datos de jornada de hoy, horas acumuladas de la semana y saldo anual de vacaciones.
- `POST /api/fichajes`: autenticado por Bearer token, registra `'entrada'`, `'pausa_inicio'`, `'pausa_fin'` o `'salida'` con GPS (`latitud`, `longitud`, `precision_gps`, `gps_estado`), valida transiciones de estado válidas, usa `fecha_hora_servidor` inmutable y llama a `$jornada->recalcularMinutos()`.

**Step 2: Ejecutar test para verificar fallo**
Run: `& "C:\xampp\php\php.exe" artisan test --filter=FichajeApiTest`
Expected: FAIL (rutas 404).

**Step 3: Implementar `FichajeApiController` y registrar rutas en `routes/api.php`**
- Validación estricta de transiciones de estado y bloqueo si el técnico está en vacaciones activas (`vacacionEnFecha`).
- Manejo seguro del token Bearer por cabecera usando `Empleado::porToken()`.

**Step 4: Ejecutar test para verificar pase**
Run: `& "C:\xampp\php\php.exe" artisan test --filter=FichajeApiTest`
Expected: PASS.

**Step 5: Commit**
```bash
git add app/Http/Controllers/Api/FichajeApiController.php routes/api.php tests/Feature/FichajeApiTest.php
git commit -m "feat(fichajes): endpoints API para login PIN/biometria, estado y registro GPS"
```

---

### Task 3: Pantalla Móvil `/fichar` (Blade, Vite, Tailwind 4 y JS)

**Files:**
- Create: `resources/views/fichajes/index.blade.php`
- Create: `resources/js/fichajes.js`
- Modify: `vite.config.js` (añadir `'resources/js/fichajes.js'` al array `input`)
- Modify: `routes/web.php` (añadir ruta `GET /fichar`)
- Modify: `resources/css/app.css` (solo si faltan utilidades/estilos propios para `/fichar`)
- Test: `tests/Feature/FichajeWebTest.php`

**Step 1: Test de respuesta de ruta web**
Validar que `GET /fichar` responda con código 200 y cargue la interfaz móvil de Mister Clima.

**Step 2: Registrar `resources/js/fichajes.js` en `vite.config.js`**
Asegurar que `laravel({ input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/fichajes.js'], ... })` incluye el nuevo entrypoint para que `npm run build` lo compile sin errores en producción.

**Step 3: Implementar la vista móvil y su lógica JS siguiendo las 4 pantallas móviles de FigCraft**
- **Pantalla 01:** Selector de empleado + teclado numérico 3x4 + botón/flujo automático de biometría local (`navigator.credentials` / WebAuthn).
- **Pantalla 02:** Estado Fuera de Turno + resumen semanal + botón gigante verde "INICIAR JORNADA" + indicador GPS no bloqueante.
- **Pantalla 03:** Cronómetro en vivo + botón ámbar "TOMAR PAUSA / DESAYUNO" ("Reanudar") + botón rojo "FINALIZAR JORNADA".
- **Pantalla 04:** Modo Vacaciones relajante cuando el operario tenga días asignados.

**Step 4: Compilar assets y pasar tests**
Run: `npm run build` y `& "C:\xampp\php\php.exe" artisan test --filter=FichajeWebTest`
Expected: Compilación limpia y PASS.

**Step 5: Commit**
```bash
git add resources/views/fichajes/ resources/js/fichajes.js resources/css/app.css vite.config.js routes/web.php public/build/ tests/Feature/FichajeWebTest.php
git commit -m "feat(fichajes): vista web responsive /fichar con soporte PIN y biometria"
```

---

### Task 4: Panel `/admin` — CRUD de Empleados, Cuadrante del Taller y Vacaciones

**Files:**
- Create: `app/Http/Controllers/Api/Admin/EmpleadoAdminController.php`
- Create: `app/Http/Controllers/Api/Admin/ControlHorarioAdminController.php`
- Modify: `resources/views/admin.blade.php`
- Modify: `resources/js/app.js`
- Modify: `routes/api.php`
- Test: `tests/Feature/AdminControlHorarioTest.php`

**Step 1: Escribir tests de administración**
- CRUD de empleados (`GET /api/admin/empleados`, `POST /api/admin/empleados`, `PATCH /api/admin/empleados/{empleado}`): alta de técnicos reales, edición de nombre/DNI/puesto/vacaciones anuales, cambio seguro de PIN y activación/desactivación.
- Cuadrante mensual (`GET /api/admin/cuadrante?mes=YYYY-MM`): devuelve los técnicos, sus jornadas del mes, las alertas en `pendiente_revision`, vacaciones activas y saldo restante.
- Registro y eliminación de ausencias (`POST /api/admin/vacaciones`, `DELETE /api/admin/vacaciones/{vacacion}`).
- Corrección auditada de jornadas (`PUT /api/admin/jornadas/{jornada}/corregir`): exige `motivo_justificacion`, actualiza horas, recalcula minutos y crea fila en `auditoria_fichajes`.

**Step 2: Implementar controladores bajo middleware `auth:sanctum`**
- Validar DNI, fechas, PIN de 4-6 dígitos y justificación obligatoria al editar jornadas.

**Step 3: Añadir pestañas/secciones en `admin.blade.php` y `resources/js/app.js`**
- Maquetar la tabla del cuadrante mensual (Pantalla 05 de FigCraft).
- Modal **"+ Apuntar Vacaciones"**.
- Modal / sección de **Gestión de Plantilla** (editar los 4 técnicos, cambiar PIN, dar de alta/baja).
- Banner/modal para resolver jornadas en estado `pendiente_revision`.

**Step 4: Compilar assets y ejecutar tests**
Run: `npm run build` y `& "C:\xampp\php\php.exe" artisan test --filter=AdminControlHorarioTest`
Expected: PASS.

**Step 5: Commit**
```bash
git add app/Http/Controllers/Api/Admin/ resources/views/admin.blade.php resources/js/app.js routes/api.php public/build/ tests/Feature/AdminControlHorarioTest.php
git commit -m "feat(admin): CRUD de plantilla, cuadrante de vacaciones y correccion auditada en panel admin"
```

---

### Task 5: Informe Oficial Mensual (Vista A4 Imprimible/PDF + Excel CSV)

**Files:**
- Create: `app/Services/InformeLaboralService.php`
- Create: `resources/views/pdf/informe_fichajes_mes.blade.php`
- Modify: `app/Http/Controllers/Api/Admin/ControlHorarioAdminController.php`
- Modify: `routes/api.php`
- Test: `tests/Feature/InformeFichajesTest.php`

**Step 1: Test de generación de informe y CSV**
- Validar que `GET /api/admin/informes/imprimir?empleado_id=X&mes=YYYY-MM` devuelva la vista oficial A4 con razón social **Mister Clima S.L.**, CIF **B53870739**, dirección fiscal, datos del trabajador, desglose día 1 al último del mes, totales y recuadro de firma doble.
- Validar que `GET /api/admin/informes/csv?empleado_id=X&mes=YYYY-MM` devuelva `Content-Type: text/csv; charset=UTF-8` con BOM UTF-8 (`\xEF\xBB\xBF`) y separador `;` para abrir directo en Excel en España.

**Step 2: Crear servicio `InformeLaboralService` y vista `informe_fichajes_mes.blade.php`**
- Sin añadir paquetes externos (`DomPDF`/`TCPDF`) respetando `AGENTS.md`: diseño A4 optimizado con `@page { size: A4 portrait; margin: 12mm; }` y `@media print` listo para guardar como PDF o imprimir desde cualquier navegador con 1 clic.
- Incluir los días marcados como vacaciones/baja médica en el desglose diario para que no computen como ausencias injustificadas.

**Step 3: Ejecutar tests**
Run: `& "C:\xampp\php\php.exe" artisan test --filter=InformeFichajesTest`
Expected: PASS.

**Step 4: Commit**
```bash
git add app/Services/InformeLaboralService.php resources/views/pdf/ app/Http/Controllers/Api/Admin/ControlHorarioAdminController.php routes/api.php tests/Feature/InformeFichajesTest.php
git commit -m "feat(fichajes): informe oficial mensual A4 imprimible y exportacion Excel CSV"
```

---

### Task 6: Tarea Programada para Cierre de Olvidos a las 22:00

**Files:**
- Create: `app/Console/Commands/CerrarFichajesOlvidados.php`
- Modify: `routes/console.php`
- Test: `tests/Feature/CerrarFichajesOlvidadosTest.php`

**Step 1: Test del comando Artisan**
- Simular jornadas abiertas (`en_curso` y `en_pausa`) de fecha anterior o del día actual pasadas las 22:00.
- Ejecutar `fichajes:cerrar-olvidos` y verificar que pasan a estado `pendiente_revision` sin alterar jornadas ya `completada`.

**Step 2: Implementar el comando y programarlo en `routes/console.php`**
- Programar diariamente a las `22:00` en `Europe/Madrid` mediante `$schedule->command('fichajes:cerrar-olvidos')->dailyAt('22:00')`.

**Step 3: Ejecutar tests**
Run: `& "C:\xampp\php\php.exe" artisan test --filter=CerrarFichajesOlvidadosTest`
Expected: PASS.

**Step 4: Commit**
```bash
git add app/Console/Commands/CerrarFichajesOlvidados.php routes/console.php tests/Feature/CerrarFichajesOlvidadosTest.php
git commit -m "feat(fichajes): comando cron diario para marcar jornadas olvidadas a revision"
```

---

### Task 7: Configuración PWA y Empaquetado APK con Capacitor

**Files:**
- Create: `public/manifest.json`
- Create: `public/sw.js`
- Create: `capacitor.config.json`
- Create: `DOCS_APK.md`
- Modify: `resources/views/fichajes/index.blade.php` (enlazar `manifest.json` y registrar `sw.js`)

**Step 1: Crear `manifest.json` y Service Worker ligero**
- Configurar nombre: `"Mr. Clima Fichaje"`, `start_url: "/fichar"`, color `#BC4A1F`, `background_color: "#FAF7F3"`, `display: "standalone"`.

**Step 2: Añadir configuración de Capacitor y guía de compilación**
- `capacitor.config.json` apuntando a `https://misterclima.es/fichar`.
- Instrucciones claras en `DOCS_APK.md` para generar el `.apk` desde Android Studio sin dependencias extra en el repositorio Laravel.

**Step 3: Verificar y hacer commit**
```bash
git add public/manifest.json public/sw.js capacitor.config.json DOCS_APK.md resources/views/fichajes/index.blade.php
git commit -m "feat(fichajes): soporte PWA y configuracion de empaquetado APK con Capacitor"
```
