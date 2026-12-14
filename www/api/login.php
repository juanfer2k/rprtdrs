<?php
/**
 * POST /api/login.php
 * Body: { "username": "...", "password": "..." }
 *
 * Returns the user's API token, role and id. Tokens are static per user
 * (stored in usuarios.api_token) and rotated on password change.
 */

require_once __DIR__ . '/_bootstrap.php';

$data = read_json_body();
if (!$data && isset($_POST['username'])) {
    $data = $_POST;
}

$username = trim((string) ($data['username'] ?? ''));
$password = (string) ($data['password'] ?? ''); // NEVER trim passwords

if ($username === '' || $password === '') {
    json_fail('Usuario y contraseña requeridos');
}

$throttleKey = 'login:' . client_ip() . ':' . strtolower($username);
throttle_check($throttleKey, 10, 900);

// Used when the user does not exist so both branches take similar time.
$dummyHash = '$2y$10$83ffbEQQWOA/YIHQbzRajOfI2IBtFNyesoQRKIprdy77t9tTcYUpu';

$stmt = $pdo->prepare('SELECT id, username, nombre_completo, password_hash, rol, api_token FROM usuarios WHERE username = ? AND activo = 1 LIMIT 1');
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$hash = $user ? (string) $user['password_hash'] : $dummyHash;
$passwordOk = password_verify($password, $hash);

if (!$user || !$passwordOk) {
    throttle_hit($throttleKey, 900);
    json_fail('Credenciales inválidas', 401);
}

throttle_clear($throttleKey);

// Upgrade old hashes transparently.
if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
    $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?')
        ->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
}

$token = trim((string) ($user['api_token'] ?? ''));
if ($token === '') {
    $token = rotate_api_token($pdo, (int) $user['id']);
}

json_out([
    'token'         => $token,
    'rol'           => $user['rol'],
    'id'            => (int) $user['id'],
    'id_repartidor' => (int) $user['id'],
    'nombre'        => $user['nombre_completo'] ?? $user['username'],
]);
