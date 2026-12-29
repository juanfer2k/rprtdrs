<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login - Repartidores</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style-retro.css" />
    <style>
        /* ── Login Specific ── */
        body { min-height: 100vh; background: var(--bg); color: var(--ink); padding: 20px; }
        .login-wrapper { width: 100%; max-width: 400px; }

        .logo-link { display: block; text-align: center; margin-bottom: 20px; }
        .logo-link .logo-img { width: 64px; height: 64px; margin: 0 auto; border-radius: var(--radius-md); object-fit: contain; background: var(--surface); border: var(--border-thin) solid var(--muted); padding: 6px; transition: border-color .12s; }
        .logo-link .logo-img:hover { border-color: var(--brand-primary); }
        .logo-text { display: block; text-align: center; font-size: 1.3rem; font-weight: 700; color: var(--brand-primary); letter-spacing: -.02em; margin-top: 8px; }

        .card { border: var(--border-thin) solid var(--surface-dark); border-radius: var(--radius-sm); background: var(--surface); color: var(--ink); }
        .card .card-body { padding: 20px 16px; }
        .card .card-title { font-size: 1rem; font-weight: 600; margin-bottom: 16px; padding-bottom: 10px; border-bottom: var(--border-thin) solid var(--surface-dark); text-align: center; }

        .form-control { width: 100%; padding: 10px 12px; border-radius: var(--radius-sm); border: var(--border-thin) solid var(--muted); background: var(--surface); color: var(--ink); font-size: .95rem; margin-bottom: 10px; transition: border-color .12s; }
        .form-control:focus { outline: 0; border-color: var(--brand-primary); }
        .form-control::placeholder { color: var(--muted); opacity: 1; }

        .btn { width: 100%; padding: 10px 12px; border-radius: var(--radius-sm); border: var(--border-thin) solid transparent; font-weight: 600; font-size: .9rem; cursor: pointer; background: transparent; color: var(--muted); transition: all .12s; white-space: nowrap; }
        .btn-primary { background: var(--brand-primary); color: #fff; border-color: var(--border-thin); }
        .btn-primary:hover { background: var(--brand-secondary); border-color: var(--border-thin); }
        .btn:focus-visible { outline: 1px solid var(--brand-primary); outline-offset: 1px; }

        .link { color: var(--muted); text-decoration: none; font-size: .85rem; display: block; text-align: center; margin-top: 10px; }
        .link:hover { color: var(--brand-primary); }

        .toast { background: rgba(29,41,57,0.9); border: var(--border-thin) solid var(--muted); }
    </style>
</head>

<body>
    <div class="login-wrapper">
        <a href="index.php" class="logo-link">
            <img src="assets/imgs/logo.png" alt="Logo" class="logo-img" id="login-logo">
            <span class="logo-text">Repartidores</span>
        </a>

        <div class="card">
            <h3 class="card-title">Identifícate</h3>

            <form id="login-form">
                <div>
                    <label class="form-label">Usuario</label>
                    <input type="text" id="username" class="form-control" required placeholder="admin" autocomplete="username">
                </div>
                <div>
                    <label class="form-label">Contraseña</label>
                    <input type="password" id="password" class="form-control" required placeholder="password" autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary">Entrar</button>
            </form>
        </div>

        <p class="link" id="link-repartidor" style="display:none;">¿Eres repartidor? <a href="repartidor.html">Accede a la app</a></p>
        <p class="link" id="link-admin" style="display:none;">¿Eres admin? <a href="panel.php">Accede al panel</a></p>
    </div>

    <script>
        // Initialize login form
        document.getElementById('login-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            var user = document.getElementById('username').value.trim();
            var pass = document.getElementById('password').value.trim();
            var alert = document.getElementById('alert');
            if (alert) alert.style.display = 'none';

            if (!user || !pass) {
                if (alert) { alert.textContent = 'Completa usuario y contraseña'; alert.style.display = 'block'; }
                return;
            }

            try {
                var res = await fetch('api/login.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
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
                        localStorage.setItem('repartidor_id', data.id_repartidor);
                        window.location.href = 'repartidor.html';
                    } else {
                        if (alert) { alert.textContent = 'Rol no reconocido'; alert.style.display = 'block'; }
                    }
                } else {
                    if (alert) { alert.textContent = data.message || 'Credenciales incorrectas'; alert.style.display = 'block'; }
                }
            } catch (err) {
                if (alert) { alert.textContent = 'Error de conexión'; alert.style.display = 'block'; }
            }
        });

        // Animate logo on load
        var logo = document.getElementById('login-logo');
        if (logo) { logo.style.transition = 'transform .3s ease'; logo.style.transform = 'scale(0)'; setTimeout(function(){ logo.style.transform = 'scale(1)'; }, 100); }
    </script>
</body>
</html>