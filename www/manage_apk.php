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
    <link rel="stylesheet" href="style.css">
    <style>
        body { text-align: center; padding-top: 50px; }
        .message { margin-bottom: 20px; font-size: 1.2em; }
        a { color: #00796b; }
        button { padding: 8px 16px; border: 0; border-radius: 8px; background: #b91c1c; color: #fff; cursor: pointer; }
    </style>
</head>
<body>
    <div class="message">
        <?php if ($exists): ?>
            APK disponible (<?= number_format($size / 1048576, 2) ?> MB).
            <a href="repartidores.apk">Descargar</a>
        <?php else: ?>
            No hay APK en el servidor.
        <?php endif; ?>
    </div>

    <?php if ($exists): ?>
        <button id="btn-delete">Eliminar APK</button>
    <?php endif; ?>

    <p><a href="admin.php">Volver al Panel de Administración</a></p>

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
