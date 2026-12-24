<?php
/**
 * Shared bootstrap for every JSON API endpoint.
 *
 * Responsibilities:
 *  - never leak PHP errors or database details to the client
 *  - consistent JSON + security headers
 *  - Bearer-token authentication / role checks
 *  - JSON body parsing
 *  - file-based throttling (login / password changes)
 *
 * This file is internal: api/.htaccess denies direct HTTP access to "_*.php".
 */

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// The business runs in El Cerrito, Valle del Cauca. Pin the timezone so
// "today"/"this week" mean the same in PHP, MySQL DATE columns and the UI.
date_default_timezone_set('America/Bogota');

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, max-age=0');
    header('Referrer-Policy: no-referrer');
    // Bearer-token auth (no cookies), so a wildcard origin is safe and keeps the
    // Capacitor app (https://localhost / capacitor://localhost) working.
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Access-Control-Max-Age: 86400');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/** Last-resort handler: log the real error, return a generic message. */
set_exception_handler(static function (Throwable $e): void {
    error_log('[rprtdrs] Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['status' => 'error', 'message' => 'Error interno del servidor'], JSON_UNESCAPED_UNICODE);
    exit;
});

// Fatal errors (e.g. missing DB config) must not print a stack trace either.
register_shutdown_function(static function (): void {
    $err = error_get_last();
    if ($err === null || !in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        return;
    }
    error_log('[rprtdrs] Fatal: ' . $err['message'] . ' in ' . $err['file'] . ':' . $err['line']);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['status' => 'error', 'message' => 'Error interno del servidor'], JSON_UNESCAPED_UNICODE);
});

require_once __DIR__ . '/../conex-switch.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    error_log('[rprtdrs] conex.php did not define a PDO $pdo');
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Configuración de base de datos no disponible'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ─────────────────────────────────────────────────────────────────────────────
// JSON helpers
// ─────────────────────────────────────────────────────────────────────────────

function json_out(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode(array_merge(['status' => 'success'], $payload), JSON_UNESCAPED_UNICODE);
    exit;
}

function json_fail(string $message, int $status = 400): void
{
    http_response_code($status);
    echo json_encode(['status' => 'error', 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

/** Read the JSON request body once (also usable for form fallbacks). */
function read_json_body(): array
{
    static $body = null;
    if ($body !== null) {
        return $body;
    }
    $raw = file_get_contents('php://input');
    $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
    $body = is_array($decoded) ? $decoded : [];
    return $body;
}

// ─────────────────────────────────────────────────────────────────────────────
// Authentication
// ─────────────────────────────────────────────────────────────────────────────

function bearer_token(): ?string
{
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

    if ($auth === '' && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        foreach ($headers as $name => $value) {
            if (strcasecmp((string) $name, 'Authorization') === 0) {
                $auth = (string) $value;
                break;
            }
        }
    }

    $auth = trim((string) $auth);
    if ($auth !== '') {
        return stripos($auth, 'Bearer ') === 0 ? trim(substr($auth, 7)) : $auth;
    }

    // Legacy clients send the token inside the JSON body or a multipart form.
    $body = read_json_body();
    $token = isset($body['token']) ? trim((string) $body['token']) : '';
    if ($token === '' && isset($_POST['token'])) {
        $token = trim((string) $_POST['token']);
    }
    return $token !== '' ? $token : null;
}

/**
 * Return the authenticated user or stop the request with 401/403.
 *
 * @param list<string>|null $roles Allowed roles (null = any active user).
 */
function current_user(PDO $pdo, ?array $roles = null): array
{
    $token = bearer_token();
    if ($token === null || $token === '') {
        json_fail('No autorizado: token faltante', 401);
    }

    $stmt = $pdo->prepare('SELECT id, username, nombre_completo, rol, api_token FROM usuarios WHERE api_token = ? AND activo = 1 LIMIT 1');
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        json_fail('No autorizado: token inválido', 401);
    }
    if ($roles !== null && !in_array((string) $user['rol'], $roles, true)) {
        json_fail('Acceso denegado', 403);
    }
    return $user;
}

// ─────────────────────────────────────────────────────────────────────────────
// Rate limiting (file based, works on shared hosting without APCu)
// ─────────────────────────────────────────────────────────────────────────────

function client_ip(): string
{
    // REMOTE_ADDR is the only value the client cannot spoof. Do not trust
    // X-Forwarded-For unless a trusted proxy is configured.
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

/**
 * Read (and lock) the throttle bucket for a key.
 *
 * @return array{0: array{count:int, reset:int}, 1: resource|null}
 */
function throttle_read(string $key, int $window): array
{
    $fresh = ['count' => 0, 'reset' => time() + $window];
    $dir = rtrim(sys_get_temp_dir(), '/') . '/rprtdrs_throttle';
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        return [$fresh, null];
    }
    $file = $dir . '/' . hash('sha256', $key) . '.json';
    $fp = @fopen($file, 'c+');
    if ($fp === false) {
        return [$fresh, null];
    }
    flock($fp, LOCK_EX);
    $raw = stream_get_contents($fp);
    $data = json_decode(is_string($raw) ? $raw : '', true);
    $now = time();
    if (!is_array($data) || !isset($data['reset']) || (int) $data['reset'] < $now) {
        $data = ['count' => 0, 'reset' => $now + $window];
    }
    $data['count'] = (int) $data['count'];
    $data['reset'] = (int) $data['reset'];
    return [$data, $fp];
}

function throttle_check(string $key, int $max = 10, int $window = 900): void
{
    [$data, $fp] = throttle_read($key, $window);
    if (is_resource($fp)) {
        flock($fp, LOCK_UN);
        fclose($fp);
    }
    if ($data['count'] >= $max) {
        header('Retry-After: ' . max(1, $data['reset'] - time()));
        json_fail('Demasiados intentos. Intenta de nuevo más tarde.', 429);
    }
}

function throttle_hit(string $key, int $window = 900): void
{
    [$data, $fp] = throttle_read($key, $window);
    if (!is_resource($fp)) {
        return;
    }
    $data['count']++;
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

function throttle_clear(string $key): void
{
    $dir = rtrim(sys_get_temp_dir(), '/') . '/rprtdrs_throttle';
    $file = $dir . '/' . hash('sha256', $key) . '.json';
    if (is_file($file)) {
        @unlink($file);
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// Misc helpers
// ─────────────────────────────────────────────────────────────────────────────

function db_table_exists(PDO $pdo, string $table): bool
{
    static $cache = [];
    if (array_key_exists($table, $cache)) {
        return $cache[$table];
    }
    try {
        $stmt = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1');
        $stmt->execute([$table]);
        return $cache[$table] = (bool) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
}

function valid_email(?string $email): bool
{
    return $email === null || $email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function valid_username(string $username): bool
{
    return (bool) preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username);
}

// ─────────────────────────────────────────────────────────────────────────────
// Date ranges (shared by ledger and order history)
// ─────────────────────────────────────────────────────────────────────────────

function parse_date_param(?string $value): ?string
{
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        json_fail('Fecha no válida (usa YYYY-MM-DD)');
    }
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        json_fail('Fecha no válida (usa YYYY-MM-DD)');
    }
    return $value;
}

/** @return array{0:string,1:string,2:string} [period, from, to] */
function period_bounds(string $period): array
{
    $today = new DateTimeImmutable('today');
    switch ($period) {
        case 'week':
            $start = $today->modify('monday this week');
            break;
        case 'month':
            $start = $today->modify('first day of this month');
            break;
        case 'all':
            return ['all', '2000-01-01', $today->format('Y-m-d')];
        case 'today':
        default:
            $period = 'today';
            $start = $today;
    }
    return [$period, $start->format('Y-m-d'), $today->format('Y-m-d')];
}

/** Period tabs or an explicit desde/hasta range. */
function resolve_range(array $query): array
{
    $desde = parse_date_param($query['desde'] ?? null);
    $hasta = parse_date_param($query['hasta'] ?? null);
    if ($desde !== null || $hasta !== null) {
        $desde = $desde ?? $hasta;
        $hasta = $hasta ?? $desde;
        if ($desde > $hasta) {
            json_fail('El rango de fechas está invertido');
        }
        $days = (new DateTimeImmutable($desde))->diff(new DateTimeImmutable($hasta))->days;
        if ($days > 366) {
            json_fail('Rango máximo: 366 días');
        }
        return ['custom', $desde, $hasta];
    }
    return period_bounds((string) ($query['period'] ?? 'today'));
}

/** Minimum password policy used everywhere. */
const MIN_PASSWORD_LENGTH = 8;

function validate_password(string $password): void
{
    if (strlen($password) < MIN_PASSWORD_LENGTH) {
        json_fail('La contraseña debe tener al menos ' . MIN_PASSWORD_LENGTH . ' caracteres');
    }
}

/** Rotate the user's API token (invalidates every other session). */
function rotate_api_token(PDO $pdo, int $userId): string
{
    $token = bin2hex(random_bytes(32));
    $pdo->prepare('UPDATE usuarios SET api_token = ? WHERE id = ?')->execute([$token, $userId]);
    return $token;
}
