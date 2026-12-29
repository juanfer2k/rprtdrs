<?php
// Prevent stale HTML/PHP responses in aggressive browser caches.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Repartidores</title>
    <script>
        // Apply saved theme before first paint (no flash).
        (function () {
            var t = localStorage.getItem('retro-theme') || 'light';
            document.documentElement.setAttribute('data-retro-theme', t);
        })();
    </script>
    <link rel="stylesheet" href="style-retro.css?v=1103" />
    <style>

        :root {
            --bg: #f0f4f8; --surface: #ffffff; --surface-dark: #e8ecf0;
            --surface-2: #f7f9fb; --surface-3: #dde3ea;
            --ink: #1d2939; --muted: #5a6b7d;
            --brand-primary: #0066cc; --brand-secondary: #0055aa;
            --green: #00aa55; --red: #cc0000; --amber: #ddaa00; --blue: #0066ff;
            --border-thin: 1px; --border-medium: 2px; --border-thick: 4px;
            --radius-sm: 2px; --radius-md: 4px; --radius-lg: 8px;
        }
        [data-retro-theme="dark"] {
            --bg: #0b0f14; --surface: #121820; --surface-dark: #0f141b;
            --surface-2: #1a222d; --surface-3: #232d3a;
            --ink: #e6edf5; --muted: #98a6b7;
            --brand-primary: #2dd4bf; --brand-secondary: #14b8a6;
            --green: #4ade80; --red: #f87171; --amber: #fbbf24; --blue: #60a5fa;
        }
        * { box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            margin: 0; overflow: auto; background: var(--bg); color: var(--ink);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Flat top bar */
        .login-topbar {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 16px; background: var(--surface-dark);
            border-bottom: var(--border-thick) solid var(--brand-primary);
        }
        .login-topbar .brand {
            display: inline-flex; align-items: center; gap: 8px;
            text-decoration: none; color: var(--ink);
        }
        .login-topbar .brand img {
            width: 36px; height: 36px; object-fit: contain;
            background: var(--surface); border: var(--border-thin) solid var(--muted);
            padding: 3px;
        }
        .login-topbar .brand span {
            font-size: 1.05rem; font-weight: 700; color: var(--brand-primary);
        }
        .login-topbar .spacer { margin-left: auto; }

        /* Flat page content, left aligned */
        .login-main {
            padding: 28px 16px;
            max-width: 560px;
        }
        .login-title {
            font-size: 1.6rem; margin: 0 0 4px; letter-spacing: -.02em;
        }
        .login-sub {
            margin: 0 0 20px; color: var(--muted); font-size: .85rem;
        }
        .login-box {
            background: var(--surface);
            border: var(--border-medium) solid var(--muted);
            padding: 20px 18px;
        }
        .login-box h2 {
            margin: 0 0 16px; font-size: 1rem;
            padding-bottom: 10px; border-bottom: var(--border-thin) solid var(--surface-dark);
        }
        .field { margin-bottom: 12px; }
        .field label {
            display: block; margin-bottom: 4px;
            font-size: .7rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: .06em; color: var(--muted);
        }
        .field input {
            width: 100%; box-sizing: border-box; padding: 10px 12px;
            border: var(--border-thin) solid var(--muted);
            background: var(--surface); color: var(--ink);
            font-size: .95rem; border-radius: 0;
        }
        .field input:focus { outline: 0; border-color: var(--brand-primary); box-shadow: 0 0 0 1px var(--brand-primary); }

        .btn-login {
            width: 100%; padding: 11px 12px; margin-top: 4px;
            background: var(--brand-primary); color: #fff;
            border: var(--border-thin) solid var(--brand-primary);
            font-size: .95rem; font-weight: 700; cursor: pointer;
            border-radius: 0;
        }
        .btn-login:hover { background: var(--brand-secondary); }
        .btn-login:disabled { opacity: .6; cursor: wait; }

        #alert {
            display: none; margin-bottom: 12px; padding: 8px 10px;
            border: var(--border-thin) solid var(--red);
            background: rgba(204,0,0,.08); color: var(--red);
            font-size: .82rem;
        }

        .login-links {
            margin-top: 16px; display: flex; flex-direction: column; gap: 6px;
            font-size: .8rem; color: var(--muted);
        }
        .login-links a { color: var(--brand-primary); text-decoration: none; }
        .login-links a:hover { text-decoration: underline; }
    </style>
    <link rel="stylesheet" href="style-ui.css?v=1200" />
</head>

<body>
    <header class="login-topbar">
        <a href="login.php" class="brand" title="Inicio">
            <img src="assets/imgs/logo.png" alt="Logo" id="login-logo">
            <span>Repartidores</span>
        </a>
        <div class="spacer"></div>
        <label class="theme-switch" title="Cambiar tema día/noche">
            <input type="checkbox" id="retro-switch">
            <span class="theme-track"><span class="theme-knob"></span></span>
            <span class="theme-text" id="retro-switch-label">DÍA</span>
        </label>
    </header>

    <main class="login-main">
        <h1 class="login-title">Repartidores</h1>
        <p class="login-sub">El Cerrito, Valle del Cauca — acceso al sistema</p>

        <div class="login-box">
            <h2>Identifícate</h2>

            <div id="alert" role="alert"></div>

            <form id="login-form">
                <div class="field">
                    <label for="username">Usuario</label>
                    <input type="text" id="username" required placeholder="admin" autocomplete="username">
                </div>
                <div class="field">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" required placeholder="••••••••" autocomplete="current-password">
                </div>
                <button type="submit" class="btn-login" id="btn-login">Entrar</button>
            </form>
        </div>

        <div class="login-links">
            <span>¿Eres repartidor? <a href="repartidor.html">Accede a la app</a></span>
            <span>¿Eres admin? <a href="panel.php">Accede al panel</a></span>
        </div>
    </main>

    <script>
        // ── Analog 60-70s theme switch ────────────────────────────────────────
        (function () {
            var html = document.documentElement;
            var cb = document.getElementById('retro-switch');

            var label = document.getElementById('retro-switch-label');
            function applyTheme(theme) {
                html.setAttribute('data-retro-theme', theme);
                localStorage.setItem('retro-theme', theme);
                if (cb) cb.checked = (theme === 'dark');
                if (label) label.textContent = (theme === 'dark') ? 'NOCHE' : 'DÍA';
            }

            var current = localStorage.getItem('retro-theme') || 'light';
            applyTheme(current);

            if (cb) {
                cb.addEventListener('change', function () {
                    applyTheme(cb.checked ? 'dark' : 'light');
                });
            }
        })();

        // ── Login ─────────────────────────────────────────────────────────────
        (function () {
            var form = document.getElementById('login-form');
            var alertBox = document.getElementById('alert');
            var btn = document.getElementById('btn-login');

            function showError(msg) {
                alertBox.textContent = msg;
                alertBox.style.display = 'block';
            }

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                alertBox.style.display = 'none';

                var user = document.getElementById('username').value.trim();
                var pass = document.getElementById('password').value.trim();
                if (!user || !pass) {
                    showError('Completa usuario y contraseña');
                    return;
                }

                btn.disabled = true;
                btn.textContent = 'Entrando…';

                try {
                    var res = await fetch('api/login.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        cache: 'no-store',
                        body: JSON.stringify({ username: user, password: pass })
                    });
                    var data = await res.json();

                    if (data.status === 'success') {
                        localStorage.setItem('api_token', data.token);
                        localStorage.setItem('rol', data.rol);
                        if (data.id_repartidor) {
                            localStorage.setItem('repartidor_id', data.id_repartidor);
                        } else {
                            localStorage.setItem('repartidor_id', data.id);
                        }
                        if (data.rol === 'admin') {
                            localStorage.setItem('admin_token', data.token);
                            window.location.href = 'panel.php';
                        } else if (data.rol === 'repartidor') {
                            window.location.href = 'repartidor.html';
                        } else {
                            showError('Rol no reconocido');
                        }
                    } else {
                        showError(data.message || 'Credenciales incorrectas');
                    }
                } catch (err) {
                    showError('Error de conexión con el servidor');
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Entrar';
                }
            });
        })();
    </script>
</body>
</html>
