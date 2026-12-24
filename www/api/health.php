<?php
/**
 * GET /api/health.php
 *
 * Public, read-only health check for uptime monitoring (no sensitive data).
 * Returns 200 when the app and the database respond, 503 otherwise.
 */

declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$db = false;
try {
    require __DIR__ . '/../conex-switch.php';
    if (isset($pdo) && $pdo instanceof PDO) {
        $pdo->query('SELECT 1');
        $db = true;
    }
} catch (Throwable $e) {
    error_log('[rprtdrs] health check: ' . $e->getMessage());
}

http_response_code($db ? 200 : 503);
echo json_encode([
    'status' => $db ? 'ok' : 'degraded',
    'db'     => $db,
    'php'    => PHP_VERSION,
    'time'   => gmdate('c'),
], JSON_UNESCAPED_UNICODE);
