<?php
/**
 * LEGACY endpoint: rider locations for old clients.
 * Requires an admin Bearer token; new clients should use api/get_admin_data.php.
 */

require_once __DIR__ . '/api/_bootstrap.php';

current_user($pdo, ['admin']);

$stmt = $pdo->query("
    SELECT
        id AS id_repartidor,
        COALESCE(nombre_completo, username) AS nombre_completo,
        latitud, longitud,
        COALESCE(estado, 'No disponible') AS estado,
        ultima_actualizacion AS ultimo_update,
        activo
    FROM usuarios
    WHERE rol = 'repartidor'
    ORDER BY id
");

http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
