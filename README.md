# Repartidores — Delivery Tracking

Real-time delivery tracking for **El Cerrito, Valle del Cauca**. Riders broadcast
their GPS position and status from a mobile app; dispatchers watch the fleet and
active orders on a live map.

| Surface | File | Who uses it |
|---|---|---|
| Admin monitor (map + fleet + orders) | `www/panel.php` | Dispatcher / admin |
| Accounting (ledger, summary, CSV) | `www/contabilidad.php` | Admin |
| Rider management (CRUD, passwords, activation) | `www/admin.php` | Admin |
| Rider app (GPS, status, assigned orders, profile) | `www/repartidor.html` | Delivery rider |
| Shared login | `www/login.php` | Both roles |

> ## ⚠️ Security notice
>
> The repository previously contained `conex.php` copies **with the production
> database password** under `android/app/src/main/assets/public/` (and
> `uploads/`). They have been removed in this revision, but they remain in the
> git history and possibly in already-built APKs.
>
> **Rotate the MySQL password for `elcerrit_rprtdrs` immediately**, update the
> server-only `conex.php`, and rebuild the APK. Deleting the files from the
> current commit is not enough while the old password is valid.

---

## 1. Stack

- **Backend:** PHP 8 (no framework), PDO/MySQL, no Composer.
- **Frontend:** vanilla HTML/CSS/JS, Bootstrap 5 and Leaflet from CDN.
- **Mobile:** Capacitor wraps `www/` into the Android APK (`org.elcerrito.rprtdrs`).
- **Database:** MySQL (`elcerrit_rprtdrs` in production).
- **Production URL:** <https://elcerritovalle.org/rprtdrs/>

No build step: edit the files and reload.

---

## 2. Repository layout

```
www/                      ← canonical web root (deployed by dp.sh)
├── api/                  JSON endpoints + _bootstrap.php (shared helpers)
│   ├── _bootstrap.php    auth, JSON, throttling, error handling (internal)
│   ├── login.php         POST credentials → api_token + role
│   ├── track.php         POST rider GPS + status (primary rider endpoint)
│   ├── fleet.php         live fleet for riders / colleagues
│   ├── get_admin_data.php GET fleet + active orders (admin)
│   ├── pedidos.php       orders: list / update / assign / create / history
│   ├── movimientos.php   ledger: summary / list / create / edit / CSV
│   ├── repartidor_perfil.php profile, password, photo
│   ├── admin_repartidores.php rider CRUD (admin)
│   └── health.php        public uptime/DB health check
├── panel.php             live map dashboard
├── contabilidad.php      ledger, per-rider totals, CSV export
├── historial.php         filterable order history
├── admin.php             rider management UI
├── repartidor.html       rider mobile app
├── login.php             shared login page
├── actualizar*.php       LEGACY aliases of api/track.php (token required)
├── obtener_ubicaciones.php LEGACY admin endpoint
├── manage_apk.php        APK download/delete (delete requires admin)
├── conex-switch.php      picks conex.php or conex.local.php
├── .htaccess             security headers + sensitive-file blocking
├── assets/               logos, icons, manifest images
└── uploads/              rider profile photos (never executable)

android/                  Capacitor Android project (APK build)
docs/                     background-geolocation notes
dp.sh                     production deploy script (run ON the server)
capacitor.config.json     Capacitor config (appId, server URL)
```

`www/` is the canonical source. The Android project packages it, and `dp.sh`
copies it to production. **Keep `www/` in sync with any root-level copies.**

---

## 3. Requirements

- PHP **8.0+** with `pdo_mysql`, `fileinfo`, `openssl`.
- MySQL 5.7+/8.0+ (MariaDB 10.4+ works).
- Apache with `.htaccess` support (production uses cPanel/shared hosting).
- Node 18+ only if you rebuild the Android APK.

---

## 4. Local development

```bash
# 1. Database (example with Docker)
docker run -d --name mysql-local -p 3307:3306 \
  -e MYSQL_ROOT_PASSWORD=secret -e MYSQL_DATABASE=elcerrit_rprtdrs mysql:8

# 2. Local connection file (never committed)
cat > www/conex.local.php <<'PHP'
<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=elcerrit_rprtdrs;charset=utf8mb4', 'root', 'secret', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
PHP

# 3. Serve the web root
APP_ENV=local php -S localhost:8080 -t www
```

Open <http://localhost:8080/login.php>.

> `conex-switch.php` loads `conex.local.php` only when `APP_ENV` is
> `local`, `xampp` or `dev` **and** the file exists. Otherwise it loads
> `conex.php` (production, kept on the server and never committed).

---

## 5. Database

The app uses the `usuarios` table as the source of truth for both admins and
riders. `repartidores` is a **legacy** table kept in sync by `track.php` when it
exists.

### Required columns

```sql
usuarios
  id, username, password_hash, rol ('admin'|'repartidor'), api_token,
  activo, nombre_completo, telefono, email, foto_url, estado,
  latitud, longitud, ultima_actualizacion

pedidos
  id_pedido, cliente_nombre, direccion_entrega, estado, id_repartidor,
  fecha_creacion

movimientos                     -- caja: ingresos, costos y gastos
  id, id_repartidor, tipo ('ingreso'|'costo'|'gasto'), concepto, monto,
  id_pedido, fecha, creado_en

posiciones_historial
  id_repartidor, latitud, longitud, <timestamp>
```

`pedidos` and `posiciones_historial` are optional: endpoints detect missing
tables and degrade gracefully.

### Recommended indexes

```sql
-- api_token is looked up on every authenticated request
CREATE UNIQUE INDEX idx_usuarios_api_token ON usuarios (api_token);
CREATE INDEX idx_usuarios_rol_activo ON usuarios (rol, activo);
CREATE INDEX idx_hist_repartidor ON posiciones_historial (id_repartidor);
CREATE INDEX idx_pedidos_estado ON pedidos (estado, fecha_creacion);
CREATE INDEX idx_pedidos_repartidor ON pedidos (id_repartidor, estado);
CREATE INDEX idx_mov_repartidor_fecha ON movimientos (id_repartidor, fecha);
CREATE INDEX idx_mov_fecha ON movimientos (fecha);
```

Check for duplicate tokens before creating the unique index:

```sql
SELECT api_token, COUNT(*) FROM usuarios GROUP BY api_token HAVING COUNT(*) > 1;
```

### First admin

```sql
INSERT INTO usuarios (username, password_hash, rol, api_token, activo, nombre_completo)
VALUES ('admin', '<bcrypt hash>', 'admin', '<64 hex chars>', 1, 'Administrador');
```

Generate the hash and token with PHP:

```bash
php -r 'echo password_hash("ChangeMe123!", PASSWORD_DEFAULT), PHP_EOL, bin2hex(random_bytes(32)), PHP_EOL;'
```

---

## 6. API

All endpoints return JSON:

```json
{ "status": "success", "...": "..." }
{ "status": "error", "message": "..." }
```

Authenticate with a Bearer token (the `api_token` returned by `login.php`):

```http
Authorization: Bearer <api_token>
```

| Method | Endpoint | Role | Purpose |
|---|---|---|---|
| POST | `api/login.php` | public | `{username,password}` → `{token, rol, id}` |
| POST | `api/track.php` | rider | `{lat,lng,estado}` → update position/status |
| GET | `api/fleet.php` | any | live fleet for the map / colleagues |
| GET | `api/movimientos.php?action=resumen&period=today\|week\|month\|all` | any | cash totals |
| GET | `api/movimientos.php?action=list&tipo=&q=&page=&limit=` | any | filtered ledger |
| GET | `api/movimientos.php?action=export` | any | ledger as CSV |
| POST | `api/movimientos.php?action=crear` | any | add `ingreso`/`costo`/`gasto` |
| POST | `api/movimientos.php?action=editar` | admin | edit a movement |
| POST | `api/movimientos.php?action=eliminar` | admin | delete a movement |
| GET | `api/get_admin_data.php` | admin | fleet + active orders |
| GET | `api/pedidos.php?action=todos` | admin | all active orders |
| GET | `api/pedidos.php?action=mis_pedidos` | rider | my assigned orders |
| POST | `api/pedidos.php?action=update_estado` | rider/admin | `{id_pedido,estado}` |
| POST | `api/pedidos.php?action=asignar` | admin | `{id_pedido,id_repartidor}` |
| POST | `api/pedidos.php?action=crear` | admin | `{cliente_nombre,direccion_entrega,id_repartidor?}` |
| GET | `api/pedidos.php?action=historial&period=...&estado=&q=&page=` | admin/rider | paginated order history |
| GET | `api/health.php` | public | uptime + DB health (200/503) |
| GET | `api/repartidor_perfil.php?action=get` | any | my profile |
| POST | `api/repartidor_perfil.php?action=update_profile` | any | `{telefono,email}` |
| POST | `api/repartidor_perfil.php?action=change_password` | any | `{password_actual,password_nueva}` → new token |
| POST | `api/repartidor_perfil.php?action=upload_photo` | any | multipart `foto` (JPG/PNG/WEBP ≤ 2 MB) |
| GET | `api/admin_repartidores.php?action=list` | admin | all riders |
| POST | `api/admin_repartidores.php?action=create` | admin | create rider |
| POST | `api/admin_repartidores.php?action=update_user` | admin | edit rider |
| POST | `api/admin_repartidores.php?action=toggle` | admin | activate/deactivate |
| POST | `api/admin_repartidores.php?action=change_password` | admin | reset rider password |
| POST | `api/admin_repartidores.php?action=delete` | admin | delete rider |

### Examples

```bash
# Login
curl -s -X POST https://elcerritovalle.org/rprtdrs/api/login.php \
  -H 'Content-Type: application/json' \
  -d '{"username":"repartidor1","password":"Secret123!"}'

# Send a position
curl -s -X POST https://elcerritovalle.org/rprtdrs/api/track.php \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"lat":3.68472,"lng":-76.31361,"estado":"Disponible"}'
```

Valid rider states: `Disponible`, `No disponible`, `En camino a recoger`,
`En camino a entrega`, `Pedido Entregado` (legacy aliases `libre`, `ocupado`,
`desconectado` are accepted). Unknown states are ignored.

### Caja, flota y segundo plano

- **Panel** (`panel.php`): flat responsive UI. Each rider card shows status,
  last location clock (`hace 12 s · 03:45:12`), assigned orders and
  income/cost/expense boxes. Period tabs (today/week/month), movement modal,
  order creation/assignment, search, pause/resume and 5 s auto-refresh.
- **Contabilidad** (`contabilidad.php`): global income/cost/expense/balance
  cards, per-rider summary table, filterable ledger (period or custom range,
  rider, type, text), pagination, create/edit/delete and CSV export.
- **Rider app** (`repartidor.html`): colleagues on the map and in a list
  (15 s), own cash box + expense form (30 s), GPS heartbeat every 20 s while
  tracking, and immediate refresh when the app returns to the foreground.
- **Background tracking:** the Capacitor `BackgroundGeolocation` plugin keeps
  a foreground service running so positions keep flowing to the dashboard and
  to colleagues even with the screen off. See
  `docs/INSTRUCCIONES_BACKGROUND.md`.

---

## 7. Security model

- **Static API tokens** stored in `usuarios.api_token`, sent as Bearer tokens.
  They are rotated automatically when a password changes or a rider is
  deactivated.
- **Roles** are enforced server-side (`admin` / `repartidor`) on every endpoint.
- **Passwords** use `password_hash()` (bcrypt) and a minimum of 8 characters.
- **Login throttling:** 10 failed attempts per IP+username / 15 min (HTTP 429).
  Password changes are throttled too.
- **SQL injection:** every query that contains user input uses prepared
  statements.
- **XSS:** dynamic HTML in the admin panel and rider app is escaped; rider
  names/order text are never injected into inline event handlers.
- **Uploads:** only real JPG/PNG/WEBP images (validated with `getimagesize`),
  max 2 MB, random file names, stored in `uploads/` with an `.htaccess` that
  disables script execution.
- **Error handling:** API responses never include DB messages or stack traces;
  details go to the server `error_log`.
- **Headers:** `nosniff`, `Referrer-Policy`, `X-Frame-Options`,
  `Permissions-Policy`, HSTS over HTTPS, no directory listing.
- **CORS:** `Access-Control-Allow-Origin: *` is intentional because auth uses
  Bearer tokens (not cookies) and the Capacitor WebView has its own origin.

### Known limitations

- Tokens live in `localStorage`; a successful XSS could steal them. Escaping is
  enforced, but a strict CSP is not possible while pages use inline scripts.
- Tokens never expire on their own. Rotate them by changing the password or
  deactivating the rider.
- HTTPS is terminated by the hosting provider; the app assumes it.

---

## 8. Deployment

`dp.sh` must run **on the production server** (it writes to
`/home2/elcerrit/public_html/rprtdrs`). It clones `master` from GitHub,
validates PHP syntax, rsyncs `www/`, preserves the server-only `conex.php`, and
fixes permissions.

```bash
# On the production server
bash dp.sh --dry-run   # preview
bash dp.sh             # deploy
```

After deploying:

1. Open <https://elcerritovalle.org/rprtdrs/login.php>.
2. Hard-refresh the admin panel and rider app (cached JS).
3. If you changed the APK, rebuild it (section 9).

`conex.php` is **never** in git. Keep a copy in a safe place; the deploy script
backs it up and restores it, but a lost `conex.php` takes the site down.

---

## 9. Android APK

The APK is a Capacitor WebView around `www/`. `capacitor.config.json` uses
`webDir: "www"` with no `server.url`, so the APK runs the bundled files.

```bash
npm install @capacitor/core @capacitor/cli @capacitor/android
npm install @capacitor-community/background-geolocation
npx cap copy android
cd android && ./gradlew assembleDebug
```

Full checklist (permissions, local API URL, cleartext for LAN testing, test
matrix): **`docs/APK.md`**. Background geolocation details:
`docs/INSTRUCCIONES_BACKGROUND.md`.

---

## 10. Troubleshooting

| Symptom | Cause / fix |
|---|---|
| `401` on every API call after deploying | `Authorization` stripped by CGI/FastCGI. The `SetEnvIf` rule in `www/.htaccess` restores it; on Apache < 2.4.13 also enable `CGIPassAuth On`. |
| `{"message":"Configuración de base de datos no disponible"}` | `conex.php` is missing on the server (it is never in git). Upload it by FTP. |
| `429 Demasiados intentos` | Login throttle: wait 15 min or clear `/tmp/rprtdrs_throttle` on the server. |
| Rider app says `No autorizado` after a password reset | Tokens are rotated on password change/deactivation: log in again. |
| Old APK gets `401` | It uses the legacy endpoints without a token: rebuild/update the APK. |
| Admin panel empty / `Acceso denegado` | Logged in with a rider account: the panel requires `rol = admin`. |
| Map shows no riders | Riders must send at least one position (`track.php`) and be `activo = 1`. |
| Rider disappears from the map in the APK | Android battery optimization: exclude the app (see `docs/INSTRUCCIONES_BACKGROUND.md`). |

---

## 11. Operations runbook

| Task | How |
|---|---|
| Create a rider | `admin.php` → **+ Nuevo** |
| Reset a rider password | `admin.php` → 🔑 (also revokes their session) |
| Deactivate a rider | `admin.php` toggle (also revokes their session) |
| Delete a rider | `admin.php` 🗑 (removes history + photo) |
| Assign an order | `api/pedidos.php?action=asignar` (admin) |
| Create an order | `api/pedidos.php?action=crear` (admin) |
| Revoke all sessions of a user | change their password or deactivate them |
| Rotate a leaked token | `UPDATE usuarios SET api_token = <new> WHERE id = <id>;` |

---

## 12. Audit changelog (this revision)

**Critical fixes**

- `repartidor.html` was truncated to 1 byte in the working copy; restored from
  `master` and hardened.
- `get_admin_data.php`, `obtener_ubicaciones.php`, `actualizar.php` and
  `actualizar_estado.php` were unauthenticated: anybody could read the fleet or
  spoof any rider. They now require a token and the correct role.
- `manage_apk.php` deleted files via a GET link with no auth; now POST + admin.
- Stored XSS in `panel.php` and `admin.php` through rider/order fields.
- Production DB credentials were committed in the Android asset copies of
  `conex.php`; the files are removed here (the password still needs rotating).
- Riders created from `admin.php` could not log in because `login.php` required
  a matching row in the legacy `repartidores` table. The check was removed.
- Login trimmed passwords, so passwords with leading/trailing spaces could
  never work. Passwords are no longer trimmed.

**Other fixes**

- History spam: unchanged positions are not logged more than once per minute.
- `update_estado` returned 404 when the order was already in that state.
- Riders can no longer cancel orders or update orders that are not theirs.
- Deactivating a rider or changing a password now revokes the old token.
- Rider app no longer logs out on a temporary network error; 401/403 only.
- Rider app retries a failed GPS update on the next tick.
- Toasts are rendered with `textContent` (no HTML injection).
- Phone photos validated by real MIME type and size; random file names.
- Password minimum raised from 6 to 8 characters.
- DB errors are logged instead of returned to the client.
- `conex-switch.php` fails with a clean JSON error when `conex.php` is missing.
- Deploy script: safe `mktemp` backup, PHP lint, `--dry-run`, excludes temp
  files, and no more `chmod 666` on `error_log`.

**Breaking changes**

- `get_admin_data.php` and `obtener_ubicaciones.php` now require an admin token.
- `actualizar.php` / `actualizar_estado.php` now require the rider Bearer token;
  very old APKs without a token receive `401` and must be updated.
- Passwords shorter than 8 characters must be reset.

---

## 13. Feature revision (Dec 2026)

- Flat dashboard CSS: solid surfaces, no decorative borders or outer margins,
  responsive drawer on mobile, touch-friendly buttons with focus states.
- Last-location clock in map popups and rider cards, computed from
  `TIMESTAMPDIFF` so it does not depend on the server timezone.
- Cash boxes (income / cost / expense / balance) with today-week-month periods,
  a movement modal and per-rider totals.
- Accounting page `contabilidad.php`: summary by rider, filterable/paginated
  ledger, create/edit/delete, custom date ranges and CSV export.
- New `api/movimientos.php` + `movimientos` table (auto-created, or apply
  `sql/movimientos.sql`).
- New `api/fleet.php`: riders see their colleagues in real time; only active
  riders are returned and coordinates are hidden after 24 h without updates.
- Rider app: colleague markers/list, own cash box and expense form, sync
  indicator, 20 s heartbeat, retry on reconnect and immediate refresh when the
  app becomes visible again.
- Background location stays handled by the Capacitor
  `BackgroundGeolocation` foreground service (see
  `docs/INSTRUCCIONES_BACKGROUND.md`).
- Order history page `historial.php` + `api/pedidos.php?action=historial`
  (date range, rider, state, search, pagination).
- Public `api/health.php` for uptime monitoring (200/503).
- Contrast pass on both themes: all text pairs now meet WCAG AA (4.5:1),
  including money cards, chips, badges, inputs, native options and dark tables.
- `capacitor.config.json` no longer forces the remote URL, so the APK can be
  tested with the bundled `www/`; see `docs/APK.md`.

---

## 14. Version & Deployment

### Version numbering
This project uses [Semantic Versioning](https://semver.org/). The version is stored in:
- `package.json` (frontend/node project) — e.g., `1.1.0`
- `android/app/build.gradle` (Android APK) — `versionCode` (integer) and `versionName` (string)

To bump a version:
1. Edit `package.json` → `version` field
2. Edit `android/app/build.gradle` → `versionCode` (increment by 1) and `versionName` (match package.json)
3. Rebuild the APK (see Section 9)
4. Commit both changes together

### Deploy website
Run the production deploy script **on the server**:
```bash
bash dp.sh          # actual deployment
bash dp.sh --dry-run  # preview only
```
After deploying, clear browser cache and verify at `https://elcerritovalle.org/rprtdrs/login.php`.

### Local development container (for live comparison)
To run the web app locally and compare it with the APK in real time:

#### 1. Start MySQL via Docker
```bash
docker run -d --name mysql-local -p 3307:3306 \
  -e MYSQL_ROOT_PASSWORD=secret -e MYSQL_DATABASE=elcerrit_rprtdrs mysql:8
```

#### 2. Create local connection config
```bash
cat > www/conex.local.php <<'PHP'
<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=elcerrit_rprtdrs;charset=utf8mb4', 'root', 'secret', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
PHP
```

#### 3. Start PHP development server
```bash
APP_ENV=local php -S localhost:8080 -t www
```
Open <http://localhost:8080/login.php>.

#### 4. Run the APK against the local server
- **Debug APK**: Build the debug APK (see Section 9), install it on a device/emulator
- **Configure API URL**: Open the rider app, go to Chrome inspection (`chrome://inspect`), and set:
  ```js
  localStorage.setItem('api_base_url', 'http://10.0.2.2:8080/');
  location.reload();
  ```
  Use `10.0.2.2` to refer to the host machine's localhost from an Android emulator.
- **Allow HTTP**: The debug APK needs `android:usesCleartextTraffic="true"` (already configured in debug builds). Add it to the `<application>` section if needed.
- Now the APK will talk to your local PHP server while you make changes, allowing live comparison.

#### 5. When done, restore production URL
```js
localStorage.removeItem('api_base_url');
location.reload();
```
