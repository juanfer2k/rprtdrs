<?php
/**
 * Selects the database connection file.
 *
 * Production keeps conex.php on the server (never committed).
 * Local development can use conex.local.php with APP_ENV=local.
 */
ini_set('display_errors', '0');
error_reporting(E_ALL);

$appEnv = strtolower((string) getenv('APP_ENV'));
$localEnvs = ['local', 'xampp', 'dev'];

$localFile = __DIR__ . '/conex.local.php';
$prodFile  = __DIR__ . '/conex.php';

$target = (in_array($appEnv, $localEnvs, true) && is_file($localFile)) ? $localFile : $prodFile;

if (!is_file($target)) {
    error_log('[rprtdrs] Database configuration file is missing: ' . basename($target));
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['status' => 'error', 'message' => 'Configuración de base de datos no disponible']);
    exit;
}

require_once $target;
