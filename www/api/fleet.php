<?php
/**
 * GET /api/fleet.php
 * Headers: Authorization: Bearer <api_token>
 *
 * Live fleet visible to both roles: riders need to see their colleagues on
 * the map, the admin panel uses the richer get_admin_data.php.
 * Only active riders are returned; coordinates older than 24 h are hidden.
 */

require_once __DIR__ . '/_bootstrap.php';

current_user($pdo);

$stmt = $pdo->query("
    SELECT
        id                                  AS id_repartidor,
        COALESCE(nombre_completo, username)  AS nombre_completo,
        COALESCE(estado, 'No disponible')    AS estado,
        latitud, longitud, ultima_actualizacion,
        TIMESTAMPDIFF(SECOND, ultima_actualizacion, NOW()) AS segundos_desde_actualizacion
    FROM usuarios
    WHERE rol = 'repartidor' AND activo = 1
    ORDER BY id
");

$rows = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $fresh = !empty($row['ultima_actualizacion'])
        && (time() - (int) strtotime((string) $row['ultima_actualizacion']) < 86400);
    if (!$fresh) {
        $row['latitud'] = null;
        $row['longitud'] = null;
    }
    $rows[] = $row;
}

json_out([
    'repartidores' => $rows,
    'server_time'  => gmdate('c'),
]);
