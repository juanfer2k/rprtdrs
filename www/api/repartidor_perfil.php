<?php
/**
 * /api/repartidor_perfil.php
 * Headers: Authorization: Bearer <api_token>
 *
 * Actions:
 *   get              read my profile
 *   update_profile   change phone / email
 *   change_password  rotate password + API token
 *   upload_photo     multipart "foto" (jpg/png/webp, max 2 MB)
 */

require_once __DIR__ . '/_bootstrap.php';

$user   = current_user($pdo);
$uid    = (int) $user['id'];
$action = isset($_GET['action']) ? (string) $_GET['action'] : '';

/** Select the profile, tolerating older schemas without optional columns. */
function load_profile(PDO $pdo, int $uid): array
{
    try {
        $stmt = $pdo->prepare('SELECT id, username, nombre_completo, telefono, email, foto_url, estado FROM usuarios WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $stmt = $pdo->prepare('SELECT id, username, nombre_completo, estado FROM usuarios WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    if (!$row) {
        json_fail('Perfil no encontrado', 404);
    }
    foreach (['telefono', 'email', 'foto_url'] as $optional) {
        $row[$optional] = $row[$optional] ?? null;
    }
    return $row;
}

switch ($action) {

    case 'get':
        json_out(['perfil' => load_profile($pdo, $uid)]);

    case 'update_profile':
        $body     = read_json_body();
        $telefono = trim((string) ($body['telefono'] ?? '')) ?: null;
        $email    = trim((string) ($body['email'] ?? '')) ?: null;

        if ($telefono !== null && strlen($telefono) > 30) {
            json_fail('Teléfono demasiado largo');
        }
        if (!valid_email($email)) {
            json_fail('Email no válido');
        }

        $pdo->prepare('UPDATE usuarios SET telefono = ?, email = ? WHERE id = ?')
            ->execute([$telefono, $email, $uid]);
        json_out(['message' => 'Perfil actualizado']);

    case 'change_password':
        $body      = read_json_body();
        $pwdActual = (string) ($body['password_actual'] ?? '');
        $pwdNueva  = (string) ($body['password_nueva'] ?? '');

        if ($pwdActual === '' || $pwdNueva === '') {
            json_fail('Faltan campos');
        }
        validate_password($pwdNueva);

        $throttleKey = 'pwd:' . $uid;
        throttle_check($throttleKey, 5, 900);

        $stmt = $pdo->prepare('SELECT password_hash FROM usuarios WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || !password_verify($pwdActual, (string) $row['password_hash'])) {
            throttle_hit($throttleKey, 900);
            json_fail('Contraseña actual incorrecta', 403);
        }

        throttle_clear($throttleKey);
        $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($pwdNueva, PASSWORD_DEFAULT), $uid]);

        // Invalidate every other session and hand the new token to this client.
        $newToken = rotate_api_token($pdo, $uid);
        json_out(['message' => 'Contraseña actualizada', 'token' => $newToken]);

    case 'upload_photo':
        if (!isset($_FILES['foto']) || !is_array($_FILES['foto'])) {
            json_fail('No se recibió foto válida');
        }
        $file = $_FILES['foto'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            json_fail('No se recibió foto válida');
        }
        if ((int) $file['size'] > 2 * 1024 * 1024) {
            json_fail('La foto no puede superar 2 MB');
        }

        $info = @getimagesize($file['tmp_name']);
        $mime = $info['mime'] ?? '';
        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extMap[$mime])) {
            json_fail('Formato no permitido (usa JPG, PNG o WEBP)');
        }
        $ext = $extMap[$mime];

        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            json_fail('No se pudo preparar la carpeta de subidas', 500);
        }

        $fileName = 'perfil_user_' . $uid . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
            json_fail('Error al guardar la imagen', 500);
        }
        @chmod($uploadDir . $fileName, 0644);

        // Remove the previous photo (only inside uploads/).
        $old = $pdo->prepare('SELECT foto_url FROM usuarios WHERE id = ? LIMIT 1');
        $old->execute([$uid]);
        $oldRow = $old->fetch(PDO::FETCH_ASSOC);
        if (!empty($oldRow['foto_url']) && str_starts_with((string) $oldRow['foto_url'], 'uploads/')) {
            $previous = __DIR__ . '/../' . $oldRow['foto_url'];
            if (is_file($previous)) {
                @unlink($previous);
            }
        }

        $fotoUrl = 'uploads/' . $fileName;
        $pdo->prepare('UPDATE usuarios SET foto_url = ? WHERE id = ?')->execute([$fotoUrl, $uid]);
        json_out(['foto_url' => $fotoUrl]);

    default:
        json_fail('Acción no válida');
}
