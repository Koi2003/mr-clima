# Control Horario, Fichajes y Vacaciones Implementation Plan

> **For Antigravity:** REQUIRED WORKFLOW: Use `.agent/workflows/execute-plan.md` to execute this plan in single-flow mode.

**Goal:** Implementar un sistema completo, ágil y legal de control horario móvil (`/fichar`), cuadrante mensual de vacaciones de taller en `/admin` y generación de informes oficiales PDF/Excel para Mister Clima S.L.

**Architecture:** Backend en Laravel 12 con tablas MySQL (`empleados`, `jornadas`, `fichajes`, `vacaciones_ausencias`, `auditoria_fichajes`), API REST segura con autenticación biométrica/PIN, interfaz móvil responsive en Blade con soporte PWA/Capacitor, integración en el panel `/admin` existente, tarea programada a las 22:00 para olvidos y exportación oficial a PDF para la Inspección de Trabajo.

**Tech Stack:** Laravel 12, PHP 8.2+, MySQL, Blade, Tailwind 4 (`resources/css/app.css`), Vanilla JS (`WebAuthn` / Sensor de huella + `Geolocation API`), Capacitor Android, Pest/PHPUnit.

---

### Task 1: Migraciones y Modelos de Base de Datos

**Files:**
- Create: `database/migrations/2026_11_13_000001_create_empleados_table.php`
- Create: `database/migrations/2026_11_13_000002_create_jornadas_table.php`
- Create: `database/migrations/2026_11_13_000003_create_fichajes_table.php`
- Create: `database/migrations/2026_11_13_000004_create_vacaciones_ausencias_table.php`
- Create: `database/migrations/2026_11_13_000005_create_auditoria_fichajes_table.php`
- Create: `app/Models/Empleado.php`
- Create: `app/Models/Jornada.php`
- Create: `app/Models/Fichaje.php`
- Create: `app/Models/VacacionAusencia.php`
- Create: `app/Models/AuditoriaFichaje.php`
- Test: `tests/Feature/ModelosFichajeTest.php`

**Step 1: Escribir el test que valida los modelos y relaciones**

```php
// tests/Feature/ModelosFichajeTest.php
test('crea empleado y registra jornada con fichajes y relaciones', function () {
    $empleado = \App\Models\Empleado::create([
        'nombre' => 'Juan',
        'apellidos' => 'Pérez',
        'dni' => '48123456Q',
        'telefono' => '685949486',
        'puesto' => 'Técnico Climatización',
        'pin' => '1234',
        'dias_vacaciones_anuales' => 30,
        'activo' => true,
    ]);

    expect($empleado->id)->not->toBeNull();
    expect($empleado->verificarPin('1234'))->toBeTrue();

    $jornada = $empleado->jornadas()->create([
        'fecha' => '2026-11-13',
        'hora_entrada' => '08:00:00',
        'estado' => 'en_curso',
    ]);

    $fichaje = $jornada->fichajes()->create([
        'empleado_id' => $empleado->id,
        'tipo' => 'entrada',
        'fecha_hora_servidor' => now(),
        'latitud' => 38.0772,
        'longitud' => -0.7931,
        'gps_estado' => 'ok',
        'origen' => 'app_movil',
    ]);

    expect($jornada->fichajes)->toHaveCount(1);
    expect($fichaje->empleado->id)->toBe($empleado->id);
});
```

**Step 2: Ejecutar test para verificar fallo**
Run: `& "C:\xampp\php\php.exe" artisan test --filter=ModelosFichajeTest`
Expected: FAIL (tabla o clase `Empleado` no encontrada).

**Step 3: Crear migraciones y modelos**
Crear las tablas con sus claves foráneas, índices, campos nulos y mutadores (`pin_hash`, métodos auxiliares de cálculo de jornada).

**Step 4: Ejecutar migraciones y test para verificar pase**
Run: `& "C:\xampp\php\php.exe" artisan migrate` y `& "C:\xampp\php\php.exe" artisan test --filter=ModelosFichajeTest`
Expected: PASS (1 passed).

**Step 5: Commit**
```bash
git add database/migrations/ app/Models/ tests/Feature/ModelosFichajeTest.php
git commit -m "feat(fichajes): modelos y migraciones de control horario y vacaciones"
```

---

### Task 2: API de Fichaje y Lógica de Negocio (Backend)

**Files:**
- Create: `app/Http/Controllers/Api/FichajeApiController.php`
- Modify: `routes/api.php`
- Test: `tests/Feature/FichajeApiTest.php`

**Step 1: Escribir tests para endpoints de la API móvil**
- `POST /api/fichajes/login` (valida empleado_id y PIN, retorna api_token)
- `GET /api/fichajes/estado` (retorna si está fuera de turno, trabajando o en vacaciones)
- `POST /api/fichajes` (registra 'entrada', 'pausa_inicio', 'pausa_fin' o 'salida' con GPS y calcula horas)

**Step 2: Ejecutar test para verificar fallo**
Run: `& "C:\xampp\php\php.exe" artisan test --filter=FichajeApiTest`
Expected: FAIL (rutas 404).

**Step 3: Implementar `FichajeApiController` y registrar rutas**
- Validar tipo de fichaje permitido según el estado actual (evitar doble entrada o pausar si ya está en pausa).
- Calcular automáticamente `minutos_pausa` y `minutos_trabajados` al finalizar.
- Guardar `fecha_hora_servidor` inmutable.

**Step 4: Ejecutar test para verificar pase**
Run: `& "C:\xampp\php\php.exe" artisan test --filter=FichajeApiTest`
Expected: PASS (tests en verde).

**Step 5: Commit**
```bash
git add app/Http/Controllers/Api/FichajeApiController.php routes/api.php tests/Feature/FichajeApiTest.php
git commit -m "feat(fichajes): endpoints API para login, estado y registro de fichajes con GPS"
```

---

### Task 3: Pantalla Móvil `/fichar` (Blade, Tailwind 4 y JS)

**Files:**
- Create: `resources/views/fichajes/index.blade.php`
- Modify: `routes/web.php`
- Modify: `resources/js/fichajes.js`
- Modify: `resources/css/app.css`
- Test: `tests/Feature/FichajeWebTest.php`

**Step 1: Test de respuesta de ruta web**
Validar que `GET /fichar` responda con código 200 y contenga los elementos del sistema de fichaje.

**Step 2: Implementar la vista móvil siguiendo el diseño FigCraft**
- **Pantalla 01:** Selector de empleado + teclado numérico 3x4 + soporte para `navigator.credentials` (huella).
- **Pantalla 02:** Estado Fuera de Turno + botón gigante verde "INICIAR JORNADA" + indicador GPS.
- **Pantalla 03:** Cronómetro en vivo + botón ámbar "PAUSA" + botón rojo "FINALIZAR JORNADA".
- **Pantalla 04:** Modo Vacaciones relajante cuando el operario tenga días concedidos.

**Step 3: Compilar assets**
Run: `npm run build`
Verificar que no haya errores de compilación con Tailwind 4.

**Step 4: Commit**
```bash
git add resources/views/fichajes/ resources/js/fichajes.js routes/web.php public/build/
git commit -m "feat(fichajes): vista web responsive para moviles con soporte PIN y huella"
```

---

### Task 4: Panel de Control `/admin` - Cuadrante del Taller y Vacaciones

**Files:**
- Modify: `resources/views/admin.blade.php`
- Create: `app/Http/Controllers/Api/Admin/ControlHorarioAdminController.php`
- Modify: `routes/api.php`
- Test: `tests/Feature/AdminControlHorarioTest.php`

**Step 1: Escribir tests de administración**
- Listar los 4 técnicos y sus fichajes del mes.
- Registrar un periodo de vacaciones para un técnico.
- Ajustar una jornada incompleta o con olvido requiriendo justificación para `auditoria_fichajes`.

**Step 2: Implementar `ControlHorarioAdminController`**
- Endpoints: `GET /api/admin/cuadrante?mes=YYYY-MM`, `POST /api/admin/vacaciones`, `PUT /api/admin/jornadas/{id}/corregir`.

**Step 3: Añadir la pestaña del Cuadrante en `admin.blade.php`**
- Maquetar la tabla de 4 filas (Pantalla 05 de FigCraft).
- Modal "+ Apuntar Vacaciones".
- Alerta visual si una jornada está en estado `pendiente_revision`.

**Step 4: Ejecutar tests**
Run: `& "C:\xampp\php\php.exe" artisan test --filter=AdminControlHorarioTest`
Expected: PASS.

**Step 5: Commit**
```bash
git add app/Http/Controllers/Api/Admin/ControlHorarioAdminController.php resources/views/admin.blade.php routes/api.php tests/Feature/AdminControlHorarioTest.php
git commit -m "feat(admin): cuadrante de vacaciones y gestion de fichajes en panel admin"
```

---

### Task 5: Generación de PDF Oficial para Gestoría y Exportación Excel

**Files:**
- Create: `app/Services/InformeLaboralPdfService.php`
- Create: `resources/views/pdf/informe_fichajes_mes.blade.php`
- Modify: `app/Http/Controllers/Api/Admin/ControlHorarioAdminController.php`
- Test: `tests/Feature/InformeFichajesTest.php`

**Step 1: Test de generación de informe**
Validar que `GET /api/admin/informes/pdf?empleado_id=1&mes=2026-11` genere un documento con el CIF B53870739, desglose diario y totales de horas.

**Step 2: Crear plantilla oficial para la Inspección de Trabajo**
- Cabecera con datos fiscales de Mister Clima S.L.
- Tabla del 1 al 31 con columnas: Día, Entrada, Salida, Tiempo Pausas, Horas Ordinarias, Incidencias (Vacaciones/Baja).
- Resumen total mensual y firmas de ambas partes.

**Step 3: Implementar exportación a CSV/Excel**
- Formato compatible con hojas de cálculo para la gestoría.

**Step 4: Commit**
```bash
git add app/Services/InformeLaboralPdfService.php resources/views/pdf/ tests/Feature/InformeFichajesTest.php
git commit -m "feat(fichajes): generacion de informe oficial mensual en PDF y Excel para gestoria"
```

---

### Task 6: Tarea Programada para Cierre de Olvidos a las 22:00

**Files:**
- Create: `app/Console/Commands/CerrarFichajesOlvidados.php`
- Modify: `routes/console.php`
- Test: `tests/Feature/CerrarFichajesOlvidadosTest.php`

**Step 1: Test del comando Artisan**
- Simular una jornada abierta a las 22:01.
- Ejecutar comando `fichajes:cerrar-olvidos`.
- Verificar que el estado pasa a `pendiente_revision`.

**Step 2: Implementar el comando**
- Buscar jornadas `en_curso` o `en_pausa` de días anteriores o del día actual pasadas las 22:00.
- Marcar `estado = 'pendiente_revision'` para revisión en el panel `/admin`.

**Step 3: Commit**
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

**Step 1: Crear `manifest.json` y Service Worker ligero**
- Configurar nombre: "Mr. Clima Fichaje", icono, color `#BC4A1F`, display `standalone`.

**Step 2: Añadir configuración de Capacitor**
- `capacitor.config.json` apuntando a `misterclima.es/fichar`.
- Instrucciones paso a paso en `DOCS_APK.md` para compilar el APK en Android Studio.

**Step 3: Commit**
```bash
git add public/manifest.json public/sw.js capacitor.config.json DOCS_APK.md
git commit -m "feat(fichajes): soporte PWA y configuracion de empaquetado APK con Capacitor"
```
