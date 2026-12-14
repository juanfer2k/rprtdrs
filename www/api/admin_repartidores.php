<?php
/**
 * /api/admin_repartidores.php  (admin only)
 *
 * Actions: list | create | update_user | toggle | change_password | delete
 */

require_once __DIR__ . '/_bootstrap.php';

current_user($pdo, ['admin']);

$action = isset($_GET['action']) ? (string) $_GET['action'] : '';
$body   = read_json_body();

switch ($action) {

    // ── List ─────────────────────────────────────────────────────────────────
    case 'list':
        $rows = $pdo->query("
            SELECT
                id                                  AS uid,
                id                                  AS id_repartidor,
                username,
                COALESCE(nombre_completo, username)  AS nombre_completo,
                COALESCE(telefono, '')               AS telefono,
                COALESCE(email, '')                  AS email,
                COALESCE(estado, 'No disponible')    AS estado,
                activo,
                ultima_actualizacion,
                latitud,
                longitud,
                COALESCE(foto_url, '')               AS foto_url
            FROM usuarios
            WHERE rol = 'repartidor'
            ORDER BY id
        ")->fetchAll(PDO::FETCH_ASSOC);
        json_out(['repartidores' => $rows]);

    // ── Create ───────────────────────────────────────────────────────────────
    case 'create':
        $nombre   = trim((string) ($body['nombre_completo'] ?? ''));
        $username = trim((string) ($body['username'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        $telefono = trim((string) ($body['telefono'] ?? '')) ?: null;
        $email    = trim((string) ($body['email'] ?? '')) ?: null;

        if ($nombre === '' || $username === '' || $password === '') {
            json_fail('nombre_completo, username y password son obligatorios');
        }
        if (!valid_username($username)) {
            json_fail('Usuario no válido: 3-50 caracteres (letras, números, . _ -)');
        }
        validate_password($password);
        if (!valid_email($email)) {
            json_fail('Email no válido');
        }

        $check = $pdo->prepare('SELECT id FROM usuarios WHERE username = ? LIMIT 1');
        $check->execute([$username]);
        if ($check->fetch()) {
            json_fail("El usuario '$username' ya existe", 409);
        }

        $pdo->prepare("
            INSERT INTO usuarios (username, password_hash, rol, api_token, activo, nombre_completo, telefono, email, estado)
            VALUES (?, ?, 'repartidor', ?, 1, ?, ?, ?, 'No disponible')
        ")->execute([
            $username,
            password_hash($password, PASSWORD_DEFAULT),
            bin2hex(random_bytes(32)),
            $nombre,
            $telefono,
            $email,
        ]);

        json_out(['id' => (int) $pdo->lastInsertId()]);

    // ── Update profile ───────────────────────────────────────────────────────
    case 'update_user':
        $uid      = (int) ($body['uid'] ?? 0);
        $nombre   = trim((string) ($body['nombre_completo'] ?? '')) ?: null;
        $username = trim((string) ($body['username'] ?? ''));
        $telefono = trim((string) ($body['telefono'] ?? '')) ?: null;
        $email    = trim((string) ($body['email'] ?? '')) ?: null;

        if (!$uid) {
            json_fail('uid requerido');
        }
        if ($username !== '' && !valid_username($username)) {
            json_fail('Usuario no válido: 3-50 caracteres (letras, números, . _ -)');
        }
        if (!valid_email($email)) {
            json_fail('Email no válido');
        }

        if ($username !== '') {
            $chk = $pdo->prepare('SELECT id FROM usuarios WHERE username = ? AND id != ? LIMIT 1');
            $chk->execute([$username, $uid]);
            if ($chk->fetch()) {
                json_fail("El usuario '$username' ya está en uso", 409);
            }
        }

        $stmt = $pdo->prepare("
            UPDATE usuarios
            SET nombre_completo = ?, telefono = ?, email = ?,
                username = COALESCE(NULLIF(?, ''), username)
            WHERE id = ? AND rol = 'repartidor'
        ");
        $stmt->execute([$nombre, $telefono, $email, $username, $uid]);
        json_out(['message' => 'Perfil actualizado']);

    // ── Activate / deactivate ────────────────────────────────────────────────
    case 'toggle':
        $uid    = (int) ($body['uid'] ?? $body['id_repartidor'] ?? 0);
        $activo = (int) ($body['activo'] ?? 0) === 1 ? 1 : 0;
        if (!$uid) {
            json_fail('uid requerido');
        }

        $stmt = $pdo->prepare("SELECT activo FROM usuarios WHERE id = ? AND rol = 'repartidor' LIMIT 1");
        $stmt->execute([$uid]);
        $current = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$current) {
            json_fail('Repartidor no encontrado', 404);
        }
        if ((int) $current['activo'] === $activo) {
            json_out(['message' => 'Sin cambios']);
        }

        $pdo->prepare('UPDATE usuarios SET activo = ? WHERE id = ?')->execute([$activo, $uid]);
        // Deactivating must also kill the rider's current session.
        if ($activo === 0) {
            rotate_api_token($pdo, $uid);
        }
        json_out(['message' => $activo ? 'Repartidor activado' : 'Repartidor desactivado']);

    // ── Change password ──────────────────────────────────────────────────────
    case 'change_password':
        $uid      = (int) ($body['uid'] ?? $body['id_repartidor'] ?? 0);
        $password = (string) ($body['password'] ?? '');
        if (!$uid || $password === '') {
            json_fail('uid y password requeridos');
        }
        validate_password($password);

        $stmt = $pdo->prepare("UPDATE usuarios SET password_hash = ? WHERE id = ? AND rol = 'repartidor'");
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $uid]);
        if (!$stmt->rowCount()) {
            json_fail('Usuario no encontrado', 404);
        }
        // Force re-login everywhere with the new password.
        rotate_api_token($pdo, $uid);
        json_out(['message' => 'Contraseña actualizada']);

    // ── Delete ───────────────────────────────────────────────────────────────
    case 'delete':
        $uid = (int) ($body['uid'] ?? $body['id_repartidor'] ?? 0);
        if (!$uid) {
            json_fail('uid requerido');
        }

        $stmt = $pdo->prepare("SELECT foto_url FROM usuarios WHERE id = ? AND rol = 'repartidor' LIMIT 1");
        $stmt->execute([$uid]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$target) {
            json_fail('Repartidor no encontrado', 404);
        }

        $pdo->beginTransaction();
        try {
            if (db_table_exists($pdo, 'posiciones_historial')) {
                $pdo->prepare('DELETE FROM posiciones_historial WHERE id_repartidor = ?')->execute([$uid]);
            }
            if (db_table_exists($pdo, 'repartidores')) {
                $pdo->prepare('DELETE FROM repartidores WHERE id_repartidor = ?')->execute([$uid]);
            }
            $pdo->prepare("DELETE FROM usuarios WHERE id = ? AND rol = 'repartidor'")->execute([$uid]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        if (!empty($target['foto_url']) && str_starts_with((string) $target['foto_url'], 'uploads/')) {
            $photo = __DIR__ . '/../' . $target['foto_url'];
            if (is_file($photo)) {
                @unlink($photo);
            }
        }

        json_out(['message' => 'Repartidor eliminado']);

    default:
        json_fail('Acción no válida');
}
