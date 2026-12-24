# Empaquetar y probar el APK

La app Android es un WebView (Capacitor) que carga `www/`. Este documento deja el
checklist completo para compilar, instalar y probar el APK con el monitoreo web.

## 0. Qué incluye el APK

- `www/repartidor.html`: app del repartidor (GPS, pedidos, caja, compañeros).
- `www/panel.php`, `admin.php`, `contabilidad.php`, `historial.php`: monitoreo
  web para el administrador (se abren en el navegador, no dentro del APK).
- `capacitor.config.json` usa `webDir: "www"` y **no** tiene `server.url`: el
  APK carga los archivos empaquetados. Para volver a cargar la web remota,
  agrega de nuevo:
  ```json
  "server": { "url": "https://elcerritovalle.org/rprtdrs/", "cleartext": false }
  ```

## 1. Requisitos

- Node 18+ y npm.
- JDK 17 y Android SDK (Android Studio o command-line tools).
- Un dispositivo Android con depuración USB, o un emulador.
- Proyecto Android de Capacitor (`android/`). Este checkout solo trae
  `android/app/src/main/assets/public` (salida de build); necesitas el
  proyecto Gradle completo para compilar.

## 2. Dependencias

En la raíz del proyecto:

```bash
npm init -y                     # solo si no existe package.json
npm install @capacitor/core @capacitor/cli @capacitor/android
npm install @capacitor-community/background-geolocation
npx cap sync android
```

Si el proyecto Android no existe todavía:

```bash
npx cap add android
```

## 3. Permisos Android

En `android/app/src/main/AndroidManifest.xml`:

```xml
<uses-permission android:name="android.permission.ACCESS_COARSE_LOCATION" />
<uses-permission android:name="android.permission.ACCESS_FINE_LOCATION" />
<uses-permission android:name="android.permission.FOREGROUND_SERVICE" />
<uses-permission android:name="android.permission.FOREGROUND_SERVICE_LOCATION" />
<uses-permission android:name="android.permission.POST_NOTIFICATIONS" />
<uses-permission android:name="android.permission.INTERNET" />
```

No se necesita `ACCESS_BACKGROUND_LOCATION`: el plugin usa un *foreground
service* con notificación persistente. Detalles en
`INSTRUCCIONES_BACKGROUND.md`.

## 4. Compilar

```bash
# Copiar www/ al proyecto Android
npx cap copy android

# Debug (para probar)
cd android
./gradlew assembleDebug

# Release (firmado)
./gradlew assembleRelease
```

Salidas:

- `android/app/build/outputs/apk/debug/app-debug.apk`
- `android/app/build/outputs/apk/release/app-release.apk`

Instalar por USB:

```bash
adb install -r app/build/outputs/apk/debug/app-debug.apk
```

## 5. Apuntar el APK al servidor correcto

La app resuelve la API así:

1. `localStorage.api_base_url` (override manual).
2. Si corre como app nativa: `https://elcerritovalle.org/rprtdrs/`.
3. Navegador: el origen actual.

Por defecto el APK habla con producción. Para probar contra el servidor local
(por ejemplo `http://192.168.0.103:8080/`):

1. Compila en **debug** y abre la app.
2. Conecta el teléfono y abre `chrome://inspect` en Chrome de escritorio.
3. Inspecciona el WebView y ejecuta:
   ```js
   localStorage.setItem('api_base_url', 'http://192.168.0.103:8080/');
   location.reload();
   ```
4. Android bloquea HTTP sin cifrar por defecto. Para pruebas locales agrega
   `android:usesCleartextTraffic="true"` al `<application>` **solo en el
   manifest de debug**. Nunca lo dejes en release: producción es HTTPS.
5. Para volver a producción: `localStorage.removeItem('api_base_url')` y
   recarga.

## 6. Checklist de prueba

| Prueba | Esperado |
|---|---|
| Login rider | Entra a `repartidor.html` con su usuario |
| Permiso de ubicación | Se concede una vez; el rastreo arranca al elegir estado |
| Estado "Disponible" | El monitor web lo muestra en verde en ≤ 15 s |
| Segundo plano | Apaga la pantalla 2 min; el rider sigue actualizando en el monitor |
| Compañeros | El rider ve a los demás en el mapa y en la lista |
| Pedidos | Ve sus pedidos; "En camino" y "Entregado" actualizan el estado |
| Caja | Puede registrar un gasto/costo y ve los totales del día |
| Cerrar sesión | Detiene el GPS y borra el token |
| Modo "No disponible" | Detiene el servicio y la notificación |
| Monitor web | `panel.php` refresca flota y pedidos cada 5 s |
| Contabilidad | `contabilidad.php` muestra resumen, libro y exporta CSV |
| Historial | `historial.php` filtra por fecha, rider y estado |

## 7. Monitoreo web

- Monitor: `https://elcerritovalle.org/rprtdrs/panel.php`
- Salud del servicio: `https://elcerritovalle.org/rprtdrs/api/health.php`
  (200 = app y BD OK, 503 = degradado).
- Contabilidad: `https://elcerritovalle.org/rprtdrs/contabilidad.php`
- Historial: `https://elcerritovalle.org/rprtdrs/historial.php`

Para un chequeo automático de disponibilidad, apunta tu monitor (UptimeRobot,
cron, etc.) a `api/health.php` y alerta si devuelve 503 o timeout.

## 8. Problemas comunes

| Síntoma | Causa / solución |
|---|---|
| El APK muestra la web vieja | Tiene `server.url` en `capacitor.config.json`: quítalo y `npx cap copy android`. |
| GPS no sigue en segundo plano | Falta el plugin, los permisos o la exclusión de batería (Xiaomi/Huawei/Oppo). |
| "No autorizado" en la app | Token rotado al cambiar contraseña o desactivar al rider: vuelve a iniciar sesión. |
| No conecta al servidor local | HTTP bloqueado (cleartext) o IP incorrecta; usa la IP LAN, no `localhost`. |
| Cambios web sin recompilar APK | Vuelve a agregar `server.url` (la app carga la web remota). |
| Pantalla en blanco tras build | Revisa `adb logcat`; normalmente falta `npx cap copy android`. |
