<?php
/**
 * Gestión del APK. Borrar requiere POST + token de administrador.
 */

declare(strict_types=1);

$file_path = __DIR__ . '/repartidores.apk';
$message = '';

if (($_GET['action'] ?? '') === 'delete') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => 'Método no permitido']);
        exit;
    }

    require_once __DIR__ . '/api/_bootstrap.php';
    current_user($pdo, ['admin']);

    if (!is_file($file_path)) {
        json_fail('El APK no existe en el servidor', 404);
    }
    if (!@unlink($file_path)) {
        json_fail('No se pudo eliminar el APK (permisos)', 500);
    }
    json_out(['message' => 'APK eliminado']);
}

$exists = is_file($file_path);
$size = $exists ? filesize($file_path) : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de APK</title>
    <script>
        (function () {
            var t = localStorage.getItem('retro-theme') || (localStorage.getItem('theme') === 'dark' ? 'dark' : 'light');
            document.documentElement.setAttribute('data-retro-theme', t);
        })();
    </script>
    <link rel="stylesheet" href="style-retro-pages.css?v=1103" />
    <link rel="stylesheet" href="style-ui.css?v=1201" />
</head>
<body>
    <header class="top-nav">
        <a href="admin.php" class="brand" title="Inicio">
            <img src="assets/imgs/logo.png" alt="Logo">
            <strong>Repartidores</strong>
        </a>
        <span class="nav-sub">/ APK</span>
        <div class="nav-actions" style="margin-left:auto;display:flex;gap:6px;align-items:center;">
            <a href="admin.php" class="btn btn-sm">⚙️ Gestión</a>
            <label class="theme-switch" title="Cambiar tema día/noche">
                <input type="checkbox" id="retro-switch">
                <span class="theme-track"><span class="theme-knob"></span></span>
                <span class="theme-text" id="retro-switch-label">DÍA</span>
            </label>
        </div>
    </header>

    <main class="apk-wrap">
        <div class="apk-card">
            <h1>📱 APK de Repartidores</h1>
            <?php if ($exists): ?>
                <p>APK disponible (<?= number_format($size / 1048576, 2) ?> MB).</p>
                <p><a href="repartidores.apk" class="btn btn-primary">⬇ Descargar APK</a></p>
                <p><button id="btn-delete" class="btn btn-danger">Eliminar APK</button></p>
            <?php else: ?>
                <p>No hay APK en el servidor.</p>
            <?php endif; ?>
            <p><a href="panel.php">Volver al monitor</a> · <a href="admin.php">Gestión</a></p>
        </div>
    </main>

    <script src="retro-theme.js?v=1103"></script>
    <script>
        const btn = document.getElementById('btn-delete');
        if (btn) {
            btn.addEventListener('click', async () => {
                if (!confirm('¿Eliminar el APK del servidor?')) return;
                const token = localStorage.getItem('api_token') || localStorage.getItem('admin_token') || '';
                try {
                    const res = await fetch('manage_apk.php?action=delete', {
                        method: 'POST',
                        headers: { 'Authorization': 'Bearer ' + token }
                    });
                    const data = await res.json();
                    alert(data.message || (data.status === 'success' ? 'Eliminado' : 'Error'));
                    if (data.status === 'success') location.reload();
                } catch (e) {
                    alert('Error de conexión');
                }
            });
        }
    </script>
</body>
</html>
