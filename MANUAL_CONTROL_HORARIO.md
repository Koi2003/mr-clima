# Manual de Uso — Control Horario y Vacaciones (Mister Clima S.L.)

Guía rápida para el día a día del responsable en el panel de administración (`/admin`) y para el personal de tienda, taller y calle desde el móvil (`/fichar`).

---

## 1. Direcciones de acceso

| Entorno | App móvil empleados | Panel de administración |
|---|---|---|
| **Producción (web real)** | `https://misterclima.es/fichar` | `https://misterclima.es/admin` |
| **Local (pruebas XAMPP)** | `http://localhost/Misclim/public/fichar` | `http://localhost/Misclim/public/admin` |

---

## 2. Puesta en marcha inicial (solo el primer día)

1. **Entrar al panel:** Abre `/admin`, inicia sesión con el correo de administrador (`admin@misterclima.es`) y abre la pestaña **Control Horario**.
2. **Cargar la plantilla real:**
   - Pulsa **Gestionar Empleados**.
   - Si están cargados los 4 empleados de ejemplo (`Juan Pérez`, `Pedro Gómez`, `Manuel Ruiz`, `Lucía Navarro`), pulsa **Baja** en cada uno para ocultarlos sin perder pruebas previas.
   - Rellena el formulario **Nuevo empleado** con los datos reales de cada trabajador:
     - **Nombre, Apellidos y DNI/NIE** (necesarios para el informe oficial mensual).
     - **Puesto** (ej. *Tienda*, *Taller Lavadoras*, *Técnico Climatización*).
     - **Teléfono móvil** (permite mandarle un WhatsApp en un toque si olvida fichar).
     - **PIN personal de 4 a 6 dígitos** (distinto para cada empleado; nunca reutilizar `1234` en producción).
     - **Entrada habitual y Salida habitual** (ej. `08:00` a `15:00`). Es clave para que los avisos de olvido sepan a qué hora suele salir cada uno.
     - **Días de vacaciones al año** (por defecto `30` naturales).
3. **Imprimir y colocar los carteles QR:**
   - En la barra superior de **Control Horario**, pulsa **Carteles QR** → **Imprimir / Guardar PDF**.
   - Salen dos carteles en tamaño A4 listos para plastificar:
     - **Cartel 1 — Tienda** (*Calle Rafael Alberti, 8 · Almoradí*): colocar junto al mostrador o entrada.
     - **Cartel 2 — Taller**: colocar junto a la puerta del taller o el cuadro de llaves de las furgonetas.
   - *Importante:* Imprime los carteles definitivos cuando la web ya esté en `https://misterclima.es`, para que el código QR apunte al dominio real y no a `localhost`.

---

## 3. Guía para los trabajadores (desde el móvil)

### Cómo instalar la app en el móvil
- **Android (opción recomendada con avisos en el teléfono):** Instalar el archivo `MrClima-Fichaje.apk` (siguiendo `DOCS_APK.md`) y aceptar los permisos de **Notificaciones** y **Ubicación**.
- **Android sin APK (Chrome):** Abrir `/fichar` y pulsar el botón **Instalar app** arriba a la derecha (o menú `⋮` → *Añadir a pantalla de inicio*).
- **iPhone (Safari):** Abrir `/fichar`, tocar **Compartir** y elegir **Añadir a pantalla de inicio**.

### Cómo fichar cada día
1. **Primera vez:** Tocar su nombre en la lista, escribir su **PIN** y pulsar **Entrar**.
   - La sesión queda guardada en su móvil para no pedir el PIN cada mañana.
   - Si su móvil tiene lector de huella o Face ID (bajo HTTPS), aparecerá la tarjeta **Acceso rápido con huella**: pulsando **Activar huella** podrá entrar en 1 segundo si alguna vez cambia de usuario.
2. **Al empezar a trabajar:** Pulsar el botón verde **INICIAR JORNADA**.
   - Si ha entrado escaneando el QR de Tienda o Taller, queda anotado automáticamente.
   - Si está en un sótano o local sin señal GPS, **no pasa nada**: tras 4 segundos registra la entrada igualmente como *sin cobertura* para no bloquearle el trabajo.
3. **Pausa de comida o almuerzo (si hace jornada partida o parada):**
   - Pulsar **TOMAR PAUSA / COMIDA** al parar (el reloj se congela).
   - Pulsar **REANUDAR JORNADA** al volver.
4. **Al terminar el día:** Pulsar el botón rojo **FINALIZAR JORNADA** y confirmar en **Sí, finalizar**.
5. **¿Se ha equivocado al fichar?** Abajo del todo tiene acceso directo para llamar al taller (`965 70 09 47`) o abrir WhatsApp (`685 94 94 86`) con el mensaje ya escrito. El trabajador no puede borrar ni trucar horas pasadas desde su móvil; solo el administrador puede ajustarlas dejando motivo.

---

## 4. Guía diaria para el responsable (`/admin` → Control Horario)

### A. Revisar quién está trabajando ahora mismo ("Hoy en vivo")
La primera tabla muestra el estado en tiempo real de toda la plantilla:
- **En jornada / En pausa / Completada / Vacaciones / Sin fichar**.
- Junto a las horas de entrada y salida verás:
  - El icono **📍**: al pulsarlo abre **Google Maps** en el punto exacto donde fichó (útil para técnicos en ruta).
  - La etiqueta **(QR Tienda)** o **(QR Taller)** si fichó escaneando el cartel.
  - Una alerta amarilla si ya ha pasado su hora habitual de salida y sigue con el turno abierto.
  - Botón **Avisar** (abre WhatsApp directo a su móvil) o **Ajustar** (para corregir la jornada).

### B. Cómo protege el sistema frente a olvidos de fichar/desfichar

1. **En el propio móvil (con `MrClima-Fichaje.apk`):** De lunes a viernes, si pasan 5 minutos de su hora habitual de entrada sin fichar, o 5 minutos de su hora de salida con la jornada aún abierta, le salta una notificación en el móvil. Si está de vacaciones o ya cerró turno, se silencia sola.
2. **A las 16:30 h (aviso por correo sin cortar horas extra):** El servidor comprueba quién tenía salida habitual hasta las 16:00 y sigue abierto. Envía un correo a `info@misterclima.es` avisando, **pero NO le cierra la jornada** por si de verdad se ha alargado reparando un aparato.
3. **A las 22:00 h (cierre a revisión):** Si a las diez de la noche alguien sigue abierto por olvido, el sistema pasa esa jornada a **Pendiente de revisión**, manda un correo resumen y la destaca arriba del todo en `/admin` con una banda de aviso.

### C. Cómo corregir un olvido ("Pendientes de revisión")
1. En la alerta amarilla superior (o pulsando **Ajustar** en la tabla), haz clic en **Corregir salida**.
2. Indica la **Hora de entrada real**, la **Hora de salida real**, los **Minutos de pausa** y escribe el **Motivo / justificación** (obligatorio, mínimo 5 caracteres, ej. *"Olvidó fichar salida al terminar ruta en Orihuela"*).
3. Al guardar, la jornada pasa a **Completada**, recalcula las horas netas y guarda el cambio en el registro inmutable de auditoría (`auditoria_fichajes`) con fecha, usuario administrador, valor anterior y valor nuevo, tal como exige la Inspección de Trabajo.

### D. Vacaciones, bajas médicas y asuntos propios
- **Para añadir:** Pulsa **Apuntar Ausencia** (o haz clic directamente sobre cualquier casilla vacía del cuadrante mensual `1–31`), elige empleado, tipo (*Vacaciones*, *Baja médica* o *Asuntos propios*), fecha de inicio y fin, y guarda.
  - El sistema bloquea solapamientos por error.
  - Mientras duren esas fechas, cuando el empleado abra `/fichar` verá la pantalla **¡Estás de vacaciones!** con el botón de fichar bloqueado y el resumen de días disfrutados y restantes.
- **Para borrar una ausencia apuntada por error:** Haz clic sobre el día marcado (`V`, `B` o `A`) en el cuadrante o pulsa **Eliminar** en el listado inferior de ausencias del mes.

---

## 5. Cierre de mes e Inspección de Trabajo (Informes PDF y Excel)

En el **Cuadrante mensual**, usa las flechas `<` y `>` para elegir el mes y mira la última columna (**Informes**) de cada trabajador:

- **Botón `📄 PDF`:** Abre en pantalla el **Registro Diario de Jornada** oficial en formato A4 vertical (Art. 34.9 del Estatuto de los Trabajadores — RD-ley 8/2019), con cabecera fiscal de **Mister Clima S.L. (`CIF B53870739`)**, desglose del día 1 al 31 (entradas, salidas, pausas, vacaciones y bajas), totales del mes y doble recuadro de **Firma de la empresa** y **Firma del trabajador**. Pulsa **Imprimir / Guardar PDF** para sacarlo en papel o guardarlo en PDF.
- **Botón `📊 Excel`:** Descarga al instante un archivo `.csv` preparado para Excel en España (con codificación UTF-8 BOM y punto y coma `;`) por si la gestoría pide los totales en hoja de cálculo.

> **Obligación legal:** Los registros mensuales firmados (en papel archivado o en PDF firmado) deben conservarse durante **4 años** a disposición de los trabajadores y de la Inspección de Trabajo y Seguridad Social.
