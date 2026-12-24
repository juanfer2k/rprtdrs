<?php
/**
 * GET /api/get_admin_data.php
 * Headers: Authorization: Bearer <admin api_token>
 *
 * Live fleet + active orders for panel.php.
 */

require_once __DIR__ . '/_bootstrap.php';

current_user($pdo, ['admin']);

$repartidores = $pdo->query("
    SELECT
        id                              AS id_repartidor,
        COALESCE(nombre_completo, username) AS nombre_completo,
        latitud, longitud,
        COALESCE(estado, 'No disponible') AS estado,
        ultima_actualizacion,
        TIMESTAMPDIFF(SECOND, ultima_actualizacion, NOW()) AS segundos_desde_actualizacion,
        activo
    FROM usuarios
    WHERE rol = 'repartidor' AND activo = 1
    ORDER BY id
")->fetchAll(PDO::FETCH_ASSOC);

// Active orders. The table is optional in older installations.
$pedidos = [];
if (db_table_exists($pdo, 'pedidos')) {
    try {
        $pedidos = $pdo->query("
            SELECT id_pedido, cliente_nombre, direccion_entrega, estado, id_repartidor
            FROM pedidos
            WHERE estado != 'entregado'
            ORDER BY fecha_creacion DESC
            LIMIT 200
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('[rprtdrs] get_admin_data pedidos: ' . $e->getMessage());
    }
}

json_out([
    'repartidores' => $repartidores,
    'pedidos'      => $pedidos,
    'server_time'  => gmdate('c'),
]);
