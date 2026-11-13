# Documento de Diseño: Sistema de Control Horario, Fichajes y Vacaciones
**Empresa:** Mister Clima S.L.  
**Fecha:** 13 de Noviembre de 2026  
**Estado:** Validado y Aprobado  
**Maqueta visual:** `docs/designs/misterclima-fichajes.figcraft` (5 pantallas completas)

---

## 1. Resumen Ejecutivo y Objetivos

El objetivo es dotar a Mister Clima S.L. de un sistema propio, ligero y 100% legal de **registro de jornada laboral y gestión de vacaciones** para sus 4 técnicos de climatización y electrodomésticos, sin cuotas mensuales de software externo (SaaS) ni complicaciones de Apple App Store.

### Requisitos Clave Aprobados
* **Plantilla:** 4 trabajadores con teléfonos Android. Comienzan su jornada en la oficina de Almoradí preparando rutas.
* **Acceso Móvil Ultrarrápido:** Autenticación por **Huella Dactilar (biometría local del móvil)** con respaldo de **PIN de 4 dígitos**.
* **Tipo de Jornada:** Jornada continua con pausas flexibles (Iniciar jornada al llegar a la oficina → Tomar Pausa / Desayuno / Comida → Finalizar jornada al terminar el día).
* **Geolocalización:** Registro de coordenadas GPS en el instante del clic. Comportamiento **flexible**: si no hay señal GPS (sótano o garaje), se registra con aviso y no bloquea al técnico.
* **Cierres por Olvido:** Si a las 22:00 una jornada sigue abierta, se detiene y marca como *"Pendiente de revisión"* para que el administrador ajuste la salida acordada.
* **Gestión de Vacaciones (Cero burocracia):** Acordadas en persona en el taller; el administrador las apunta directamente en el cuadrante mensual del panel `/admin`. La app del técnico entra en *"Modo Vacaciones"* automáticamente (desactivando el botón de fichar).
* **Informes Legales:** Generación de **PDF mensual oficial** por trabajador con el formato requerido por la Inspección de Trabajo (Estatuto de los Trabajadores art. 34.9 / RD-ley 8/2019) y exportación a **Excel**.

---

## 2. Arquitectura Técnica

```mermaid
flowchart TD
    subgraph "Móviles Técnicos (Android)"
        A[App Móvil / APK Capacitor o PWA<br>misterclima.es/fichar]
        A -->|Biometría / PIN| B[Autenticación Local + Token API]
        A -->|GPS al pulsar| C[Petición POST /api/fichajes]
    end

    subgraph "Servidor Mister Clima (Laravel 12)"
        C --> D[FichajeController & JornadaService]
        D --> E[(Base de Datos MySQL)]
        D --> F[Comando Cron 22:00: Revisión de Olvidos]
        G[Panel /admin<br>Laravel Blade + Tailwind 4] --> E
        G --> H[Generador PDF Gestoría & Excel]
    end

    subgraph "Tu Padre (Administrador)"
        I[PC Taller / Móvil] --> G
        I -->|Cuadrante Taller| G
    end
```

### Stack y Componentes
* **Backend:** Laravel 12 sobre PHP 8.2+ y MySQL (`misclim`), respetando estrictamente las directrices de `AGENTS.md`.
* **Frontend Móvil:** Vista Blade responsive en `/fichar` estilizada con las variables corporativas de `resources/css/app.css` (`--mc-primary: #BC4A1F`, superficies cálidas `#FAF7F3`, acentos verde `#2E7D32` y teal `#1F5F63`).
* **Empaquetado APK:** Capacitor configurado con `server.url = "https://misterclima.es/fichar"`, permitiendo generar el archivo `MrClima-Fichaje.apk` desde Android Studio para su distribución directa.
* **Panel de Control:** Sección integrada en `resources/views/admin.blade.php` bajo la pestaña *"Control Horario y Cuadrante"*.

---

## 3. Modelo de Datos (MySQL)

### Tabla `empleados`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | Clave primaria |
| `nombre` | VARCHAR(100) | Nombre de pila (ej: "Juan") |
| `apellidos` | VARCHAR(150) | Apellidos completos |
| `dni` | VARCHAR(20) UNIQUE | DNI / NIE para informes legales |
| `telefono` | VARCHAR(25) | Teléfono de contacto |
| `puesto` | VARCHAR(100) | Ej: "Técnico Climatización Ruta 1" |
| `pin_hash` | VARCHAR(255) | PIN de 4 dígitos encriptado con bcrypt |
| `api_token` | VARCHAR(80) UNIQUE | Token seguro de sesión en el móvil |
| `dias_vacaciones_anuales` | INT DEFAULT 30 | Bolsa anual de días (por convenio) |
| `activo` | BOOLEAN DEFAULT TRUE | Permite desactivar sin borrar historial |
| `created_at / updated_at` | TIMESTAMPS | Marcas de tiempo estándar |

### Tabla `jornadas`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | Clave primaria |
| `empleado_id` | BIGINT UNSIGNED (FK) | Relación con `empleados.id` |
| `fecha` | DATE | Fecha de la jornada (ej: 2026-11-13) |
| `hora_entrada` | TIME | Hora del primer fichaje |
| `hora_salida` | TIME NULL | Hora del fichaje de finalización |
| `minutos_pausa` | INT DEFAULT 0 | Suma total de minutos en pausas/descansos |
| `minutos_trabajados` | INT DEFAULT 0 | Horas reales trabajadas (netas) |
| `estado` | ENUM('en_curso', 'en_pausa', 'completada', 'pendiente_revision') | Estado de la jornada |
| `notas_admin` | TEXT NULL | Motivo si fue ajustada por el administrador |

### Tabla `fichajes`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | Clave primaria |
| `jornada_id` | BIGINT UNSIGNED (FK) | Relación con `jornadas.id` |
| `empleado_id` | BIGINT UNSIGNED (FK) | Empleado que ficha |
| `tipo` | ENUM('entrada', 'pausa_inicio', 'pausa_fin', 'salida') | Tipo de pulsación |
| `fecha_hora_servidor` | DATETIME | Hora oficial del servidor (inviolable) |
| `latitud` | DECIMAL(10, 8) NULL | Coordenada GPS latitud |
| `longitud` | DECIMAL(11, 8) NULL | Coordenada GPS longitud |
| `precision_gps` | FLOAT NULL | Margen de error en metros (ej: 5.2m) |
| `gps_estado` | ENUM('ok', 'sin_cobertura', 'permiso_denegado') | Indicador de calidad |
| `origen` | ENUM('app_movil', 'panel_admin') | Dispositivo de registro |

### Tabla `vacaciones_ausencias`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | Clave primaria |
| `empleado_id` | BIGINT UNSIGNED (FK) | Empleado |
| `tipo` | ENUM('vacaciones', 'baja_medica', 'asuntos_propios') | Tipo de ausencia |
| `fecha_inicio` | DATE | Primer día libre |
| `fecha_fin` | DATE | Último día libre |
| `dias_computados` | INT | Días hábiles/naturales consumidos |
| `motivo` | VARCHAR(255) NULL | Notas internas (ej: "Vacaciones de verano") |
| `created_by` | BIGINT UNSIGNED (FK) | Administrador que lo registró |

### Tabla `auditoria_fichajes` (Requisito Inspección de Trabajo)
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | Clave primaria |
| `jornada_id` | BIGINT UNSIGNED (FK) | Jornada modificada |
| `admin_user_id` | BIGINT UNSIGNED (FK) | Usuario admin que realizó el cambio |
| `campo_modificado` | VARCHAR(50) | Ej: "hora_salida" |
| `valor_anterior` | VARCHAR(100) | Valor antes del ajuste |
| `valor_nuevo` | VARCHAR(100) | Valor nuevo fijado |
| `motivo_justificacion` | TEXT | Razón legal obligatoria (ej: "Aviso de olvido al terminar ruta") |
| `created_at` | TIMESTAMP | Momento exacto de la modificación |

---

## 4. Pantallas y Flujos de Usuario (Diseño FigCraft)

### Pantalla 01: Acceso con PIN y Biometría
* Al abrir la app, solicita automáticamente la huella dactilar mediante la API estándar de biometría local.
* Alternativa táctil con teclado numérico 3x4 y avatar del empleado.

### Pantalla 02: Iniciar Jornada (Oficina Almoradí)
* Saludo al técnico y estado visible: `FUERA DE TURNO`.
* Contador de horas acumuladas de la semana (`32h 15m / 40h`).
* Botón central gigante verde: **"INICIAR JORNADA"** con semáforo de GPS.

### Pantalla 03: Jornada en Curso (Trabajando / Pausa)
* Cronómetro en vivo de alto contraste: `03:45:12`.
* Botón secundario ámbar: **"☕ TOMAR PAUSA / DESAYUNO"** (cambia a *"Reanudar"*).
* Botón principal rojo: **"■ FINALIZAR JORNADA"**.

### Pantalla 04: Modo Vacaciones (Móvil)
* Si el empleado tiene vacaciones registradas en esa fecha, la app muestra una pantalla de descanso relajante con el periodo y los días restantes de su bolsa anual, deshabilitando el botón de fichar.

### Pantalla 05: Cuadrante del Taller (Panel Admin)
* Vista mensual con los 4 técnicos en filas horizontales.
* Bloques de colores: Verde (Trabajo), Azul/Teal (Vacaciones), Ámbar (Bajas).
* Botón **"+ Apuntar Vacaciones"** para marcar periodos en 3 clics.
* Botón **"📄 PDF Gestoría"** para descargar el informe mensual listo para firmar.

---

## 5. Casos Límite y Reglas de Negocio

1. **Sin cobertura GPS:** Si el navegador/móvil no responde en 4 segundos, se envía `gps_estado = 'sin_cobertura'` y se registra el fichaje con la hora del servidor.
2. **Olvido a las 22:00:** El comando programado `php artisan fichajes:cerrar-olvidos` se ejecuta diariamente a las 22:00. Cualquier jornada que siga en estado `en_curso` o `en_pausa` cambia a `pendiente_revision`.
3. **Modificaciones del Administrador:** Tu padre puede ajustar una hora de entrada o salida desde `/admin`. Al guardar, el formulario exige un motivo breve y genera una fila en `auditoria_fichajes`.
4. **Formato PDF Oficial:** Estructurado con cabecera de Mister Clima S.L. (CIF B53870739), datos del trabajador, tabla del 1 al 31 con columnas (Día, Entrada, Salida, Pausas, Horas Ordinarias, Horas Extra/Incidencias) y pie con recuadro para firma doble (Empresa y Trabajador).
