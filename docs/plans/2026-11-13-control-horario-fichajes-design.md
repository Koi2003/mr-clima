# Documento de Diseño: Sistema de Control Horario, Fichajes y Vacaciones
**Empresa:** Mister Clima S.L.  
**Fecha:** 17 de Noviembre de 2026 (Actualizado tras refinamiento UX y anti-olvidos)  
**Estado:** Validado y Aprobado  
**Maqueta visual de referencia:** `docs/designs/misterclima-fichajes.figcraft`

---

## 1. Resumen Ejecutivo y Contexto Real del Negocio

El objetivo es dotar a Mister Clima S.L. de un sistema propio, ligero y 100% legal de **registro de jornada laboral y gestión de vacaciones** para su plantilla, sin cuotas mensuales de software externo (SaaS) ni dependencias de Apple App Store.

### Realidad Operativa y Requisitos Clave Aprobados
* **Plantilla mixta (4 trabajadores con Android):**
  - Personal fijo en **tienda/oficina** (Calle Rafael Alberti, 8 — Almoradí).
  - Personal fijo en un **segundo taller** situado a unos **700 m** de la tienda.
  - **Técnicos en ruta** (salen desde la oficina tras coordinar avisos hacia domicilios).
  - *Criterio de diseño:* todos los textos usan **Personal / Empleados** y el `puesto` real configurable en `/admin`, sin asumir "furgón" ni "solo técnicos".
* **Acceso Móvil Estilo App Propia (`/fichar`):**
  - Primer acceso: elige su nombre → introduce **PIN de 4-6 dígitos** → vincula **Huella dactilar** local (WebAuthn, sin almacenar datos biométricos en el servidor).
  - Día a día: entra directo a su pantalla de fichaje con la sesión recordada (con botón discreto *"Cambiar de usuario"* para volver a entrar con huella o PIN).
* **Tipo de Jornada y Confirmación Segura:**
  - Jornada continua con pausas flexibles (`Iniciar Jornada` → `Tomar Pausa / Comida` / `Reanudar` → `Finalizar Jornada`).
  - Las pausas van en **1 toque**; **"Finalizar Jornada"** pide confirmación rápida de 1 segundo (*"¿Finalizar la jornada de hoy?"*) para evitar cierres accidentales en el bolsillo.
* **Geolocalización Discreta y Flexible:**
  - Registra coordenadas al pulsar fichar; si no hay señal GPS (sótano/garaje), registra el fichaje con `gps_estado = 'sin_cobertura'` sin bloquear al trabajador.
  - En `/admin` se muestra únicamente un icono discreto **`📍`** con enlace a Google Maps (sin etiquetas automáticas de "En Tienda/Ruta" para no etiquetar mal al trabajador del taller de a 700 m).
  - Si entra escaneando el cartel QR de la tienda o taller (`/fichar?punto=tienda` o `?punto=taller`), añade `"QR Tienda"` / `"QR Taller"` en notas automáticamente.
* **Pack Anti-Olvidos Adaptado al Horario Real (salidas habituales 14:00–16:00):**
  - Cada empleado tiene `hora_entrada_habitual` y `hora_salida_habitual` configurables en `/admin` (sin inventar horarios fijos globales).
  - **Notificaciones locales en el APK Android:** 5 min tras su entrada habitual (si no ha entrado) y 5 min tras su salida habitual (si sigue abierto), silenciadas automáticamente si ya fichó o está de vacaciones.
  - **Aviso temprano a las 16:30 (sin cerrar horas extra):** si algún empleado con salida habitual `<= 16:00` sigue en jornada abierta, aparece en naranja en `/admin` y se envía 1 correo por Brevo a `config('mrclima.email_avisos')`, sin cerrarle la sesión por si está haciendo horas extra.
  - **Cierre formal a las 22:00:** cualquier jornada que siga abierta a las 22:00 pasa automáticamente a `pendiente_revision` y notifica por Brevo para ajustarla con justificación auditada.
  - **Carteles QR imprimibles:** generados en `/admin` en formato A4 SVG vectorial (sin librerías externas) para pegar en la puerta de la tienda y del taller.
* **Gestión de Vacaciones (Cero burocracia):**
  - Acordadas en persona en tienda/taller; el administrador las marca en un **cuadrante visual día a día (1 al 31)** dentro de `/admin`.
  - La app del móvil pasa automáticamente a *"Modo Vacaciones"* esos días.
* **Informes Legales:**
  - Vista A4 oficial imprimible/guardable en **PDF** desde el navegador (RD-ley 8/2019, CIF B53870739, desglose día 1-31 y doble firma) + descarga **Excel (CSV con BOM UTF-8 y `;`)**.

---

## 2. Arquitectura Técnica

```mermaid
flowchart TD
    subgraph "Móviles Personal (Android)"
        A[App Móvil / PWA o APK Capacitor<br>misterclima.es/fichar]
        A -->|Día 1: PIN + Huella WebAuthn| B[Token Bearer SHA-256 en dispositivo]
        A -->|Horario habitual| N[Notificaciones Locales APK]
        A -->|GPS al pulsar / QR punto| C[API Laravel /api/fichajes]
    end

    subgraph "Servidor Mister Clima (Laravel 12)"
        C --> D[FichajeApiController]
        D --> E[(Base de Datos MySQL)]
        F1[Cron 16:30: Aviso abiertos tras turno] -->|Brevo Mail| M[Email Avisos Taller]
        F2[Cron 22:00: Marcar pendiente_revision] -->|Brevo Mail| M
        G[Panel /admin — 4ª Pestaña Control Horario] --> E
        G --> H[Vista A4 PDF + CSV Excel + Carteles QR SVG]
    end
```

---

## 3. Modelo de Datos (MySQL)

### Tablas Base (implementadas en Tarea 1 + ampliación incremental de horarios)
1. **`empleados`:** `nombre`, `apellidos`, `dni`, `telefono`, `puesto`, `pin_hash`, `api_token` (SHA-256), `webauthn_credential_id` (SHA-256), `dias_vacaciones_anuales`, **`hora_entrada_habitual` (TIME nullable)**, **`hora_salida_habitual` (TIME nullable)**, `activo`.
2. **`jornadas`:** única por `(empleado_id, fecha)`, `hora_entrada`, `hora_salida`, `minutos_pausa`, `minutos_trabajados`, `estado` (`en_curso`, `en_pausa`, `completada`, `pendiente_revision`), `notas_admin`.
3. **`fichajes`:** `jornada_id`, `empleado_id`, `tipo` (`entrada`, `pausa_inicio`, `pausa_fin`, `salida`), `fecha_hora_servidor`, `latitud`, `longitud`, `precision_gps`, `gps_estado` (`ok`, `sin_cobertura`, `permiso_denegado`), `origen` (`app_movil`, `panel_admin`), `notas`.
4. **`vacaciones_ausencias`:** `empleado_id`, `tipo` (`vacaciones`, `baja_medica`, `asuntos_propios`), `fecha_inicio`, `fecha_fin`, `dias_computados`, `motivo`, `created_by`.
5. **`auditoria_fichajes`:** `jornada_id`, `admin_user_id`, `campo_modificado`, `valor_anterior`, `valor_nuevo`, `motivo_justificacion`, `created_at`.

---

## 4. Pantallas Definitivas

### App Móvil (`/fichar`)
* **Acceso inicial:** Lista de personal activo → Teclado numérico PIN + botón de Huella dactilar (WebAuthn).
* **Estado `fuera_turno`:** Saludo personal + progreso semanal + botón gigante verde **"INICIAR JORNADA"** + indicador GPS + último registro trabajado.
* **Estado `en_curso`:** Cronómetro en vivo + botón ámbar **"☕ TOMAR PAUSA / COMIDA"** (1 toque) + botón rojo **"■ FINALIZAR JORNADA"** (confirmación rápida de 1s).
* **Estado `en_pausa`:** Cronómetro congelado con badge ámbar *"EN PAUSA"* + botón principal verde **"▶ REANUDAR JORNADA"** + opción secundaria **"FINALIZAR JORNADA"**.
* **Estado `vacaciones`:** Pantalla de descanso con periodo activo, saldo anual restante y fecha de vuelta; fichaje desactivado.
* **Soporte:** Enlace discreto en el pie para llamar (`965 70 09 47`) o escribir por WhatsApp (`685 94 94 86`) si se ha fichado por error.

### Panel `/admin` (4ª Pestaña: `Control Horario`)
Integrado visualmente con `resources/css/app.css` y las 3 pestañas actuales (`Solicitudes Técnicas`, `Pedidos Cobrados / Envíos`, `Inventario de Productos`):
1. **Hoy en vivo y Avisos:** Tarjeta de quién está trabajando/pausa/vacaciones/sin fichar (con botón WhatsApp rápido y `📍` a Google Maps), aviso naranja si sigue abierto tras su hora habitual, y alertas de jornadas `pendiente_revision` con modal de corrección auditada.
2. **Cuadrante Mensual (Días 1 al 31):** Rejilla real por días del mes y fila por trabajador con bloques de color, edición/borrado al clicar una ausencia, saldo restante y botón **"+ Apuntar Ausencia"**.
3. **Plantilla, QR y Exportación:** Botón **"Gestionar Empleados"** (CRUD + horarios habituales + reset de PIN), botón **"Imprimir Carteles QR"** (Tienda y Taller 700 m) y botones **"📄 PDF Oficial"** + **"📊 Excel (CSV)"**.
