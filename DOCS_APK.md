# Guía para generar `MrClima-Fichaje.apk` (Android) y uso como PWA

Esta guía explica cómo instalar la app de fichajes en los móviles del personal de **Mister Clima S.L.** de dos formas complementarias:

1. **Instalación inmediata como PWA (Android e iPhone)** sin compilar nada.
2. **Empaquetado como aplicación nativa `MrClima-Fichaje.apk` (Android)** con **Capacitor**, que activa además los **recordatorios locales automáticos** en el propio teléfono (`+5 min` de la entrada y `+5 min` de la salida habitual de Lunes a Viernes, silenciados en vacaciones).

> **Por qué se compila fuera de `htdocs`:** Siguiendo las reglas del proyecto (`AGENTS.md`), el repositorio principal de Laravel se mantiene limpio y sin dependencias extra de Node/Android. El proyecto envoltorio de Capacitor se crea en una carpeta aparte del PC y carga directamente `https://misterclima.es/fichar`.

---

## Opción A — Instalación rápida como PWA (Android / iOS)

Funciona en cuanto la web esté publicada con HTTPS en `https://misterclima.es/fichar`:

- **En Android (Chrome / Edge):**
  1. Abrir `https://misterclima.es/fichar` (o escanear el cartel QR de Tienda o Taller).
  2. Pulsar el botón **"Instalar app"** de la cabecera (o menú `⋮` → *Añadir a pantalla de inicio / Instalar aplicación*).
- **En iPhone (Safari):**
  1. Abrir `https://misterclima.es/fichar` en Safari.
  2. Tocar el icono **Compartir** (cuadrado con flecha hacia arriba) → **Añadir a pantalla de inicio**.

---

## Opción B — Generar el archivo instalable `MrClima-Fichaje.apk`

### 1. Requisitos en tu PC

- **Node.js 20+** instalado.
- **Android Studio** instalado (incluye Android SDK y JDK 17/21).

### 2. Crear la carpeta aislada del empaquetador (fuera de `htdocs`)

Abre PowerShell y ejecuta estos comandos en una carpeta de trabajo separada (por ejemplo en `Documentos`):

```powershell
mkdir "$HOME\Documents\MrClima-APK"
cd "$HOME\Documents\MrClima-APK"

npm init -y
npm install @capacitor/core @capacitor/cli @capacitor/android @capacitor/local-notifications
```

### 3. Copiar la configuración y carpeta mínima de respaldo

Copia el archivo `capacitor.config.json` de este repositorio y crea una carpeta `www` mínima (Capacitor exige que exista aunque cargue `https://misterclima.es/fichar`):

```powershell
Copy-Item "C:\xampp\htdocs\Misclim\capacitor.config.json" "$HOME\Documents\MrClima-APK\capacitor.config.json"
mkdir "$HOME\Documents\MrClima-APK\www"
Set-Content "$HOME\Documents\MrClima-APK\www\index.html" '<!doctype html><html lang="es"><meta charset="utf-8"><title>Mr. Clima Fichaje</title><p>Conectando con misterclima.es...</p></html>'

npx cap add android
npx cap sync android
```

### 4. Permisos en `AndroidManifest.xml`

Abre `android/app/src/main/AndroidManifest.xml` dentro de `MrClima-APK` y verifica que antes de `<application ...>` estén declarados los permisos de ubicación (para el GPS al fichar) y notificaciones locales:

```xml
<uses-permission android:name="android.permission.INTERNET" />
<uses-permission android:name="android.permission.ACCESS_COARSE_LOCATION" />
<uses-permission android:name="android.permission.ACCESS_FINE_LOCATION" />
<uses-permission android:name="android.permission.POST_NOTIFICATIONS" />
<uses-permission android:name="android.permission.RECEIVE_BOOT_COMPLETED" />
<uses-permission android:name="android.permission.SCHEDULE_EXACT_ALARM" />
```

> **Nota sobre la huella dactilar:** El acceso rápido con huella usa WebAuthn del navegador seguro sobre HTTPS (`https://misterclima.es`). Si en algún dispositivo WebView restringe WebAuthn embebido, el teclado PIN de 4 a 6 dígitos sigue funcionando siempre y mantiene la sesión iniciada en el móvil.

### 5. Compilar el `.apk` desde Android Studio

1. Ejecuta `npx cap open android` para abrir el proyecto en Android Studio.
2. Espera a que termine la sincronización de Gradle.
3. Para generar un APK firmado para instalar en los móviles de la plantilla:
   - Menú **Build → Generate Signed App Bundle or APK…**
   - Elige **APK** → **Create new…** para crear tu almacén de claves (`mrclima-fichajes.jks`, guárdalo en `Documentos\MrClima-Datos\` junto al resto de credenciales y **nunca** dentro de `htdocs`).
   - Selecciona la variante `release` y pulsa **Create**.
4. Renombra el archivo generado (`app-release.apk`) a `MrClima-Fichaje.apk`.

### 6. Instalación y puesta en marcha en los móviles

1. Envía `MrClima-Fichaje.apk` por WhatsApp interno o cable a cada trabajador con Android y ábrelo (aceptando *"Instalar aplicaciones desconocidas"* una sola vez).
2. Al iniciar sesión por primera vez:
   - El móvil pedirá permiso de **Notificaciones** y **Ubicación mientras se usa la app**: pulsar **Permitir**.
   - Automáticamente [fichajes.js](./resources/js/fichajes.js) lee `horario_habitual` desde `/api/fichajes/estado` y programa en el móvil los recordatorios locales:
     - **Entrada:** Lunes a Viernes, 5 minutos después de su `hora_entrada_habitual` (si aún no ha iniciado jornada).
     - **Salida:** 5 minutos después de su `hora_salida_habitual` cuando tiene una jornada `en_curso` o `en_pausa`.
     - **Vacaciones o jornada ya cerrada:** cancela las alarmas pendientes para no molestar.
3. Imprime también desde `/admin` → **Control Horario** → **Carteles QR** las dos hojas A4 (**Tienda — Calle Rafael Alberti, 8** y **Taller**) y colócalas junto a la puerta como recordatorio visual físico.
