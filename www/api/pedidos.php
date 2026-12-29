<?php
/**
 * /api/pedidos.php
 * Headers: Authorization: Bearer <api_token>
 *
 * Actions (GET ?action=... / POST ?action=...):
 *   mis_pedidos   rider: orders assigned to me (default)
 *   todos         admin: every active order
 *   update_estado rider/admin: change an order state
 *   asignar       admin: assign an order to a rider
 *   crear         admin: create an order
 */

require_once __DIR__ . '/_bootstrap.php';

$user   = current_user($pdo);
$uid    = (int) $user['id'];
$isAdmin = ($user['rol'] ?? '') === 'admin';
$action = isset($_GET['action']) ? (string) $_GET['action'] : 'mis_pedidos';
$body   = read_json_body();

if (!db_table_exists($pdo, 'pedidos')) {
    json_fail('La tabla de pedidos no está disponible', 503);
}

$estadosOk = ['pendiente', 'en camino', 'entregado', 'cancelado'];

switch ($action) {

    case 'mis_pedidos':
        $stmt = $pdo->prepare("
            SELECT id_pedido, cliente_nombre, direccion_entrega, estado, fecha_creacion
            FROM pedidos
            WHERE id_repartidor = ?
            ORDER BY FIELD(estado, 'en camino', 'pendiente', 'entregado', 'cancelado'), fecha_creacion DESC
            LIMIT 20
        ");
        $stmt->execute([$uid]);
        json_out(['pedidos' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

    case 'todos':
        if (!$isAdmin) {
            json_fail('Solo administradores', 403);
        }
        $pedidos = $pdo->query("
            SELECT p.id_pedido, p.cliente_nombre, p.direccion_entrega, p.estado,
                   p.fecha_creacion, p.id_repartidor,
                   COALESCE(u.nombre_completo, u.username) AS repartidor_nombre
            FROM pedidos p
            LEFT JOIN usuarios u ON u.id = p.id_repartidor
            WHERE p.estado != 'entregado'
            ORDER BY p.fecha_creacion DESC
            LIMIT 200
        ")->fetchAll(PDO::FETCH_ASSOC);
        json_out(['pedidos' => $pedidos]);

    case 'update_estado':
        $idPedido   = (int) ($body['id_pedido'] ?? 0);
        $nuevoEstado = trim((string) ($body['estado'] ?? ''));

        if (!$idPedido || $nuevoEstado === '') {
            json_fail('id_pedido y estado requeridos');
        }
        if (!in_array($nuevoEstado, $estadosOk, true)) {
            json_fail('Estado no válido');
        }

        $stmt = $pdo->prepare('SELECT id_repartidor, estado FROM pedidos WHERE id_pedido = ? LIMIT 1');
        $stmt->execute([$idPedido]);
        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$pedido) {
            json_fail('Pedido no encontrado', 404);
        }

        if (!$isAdmin) {
            if ((int) $pedido['id_repartidor'] !== $uid) {
                json_fail('Sin permiso sobre este pedido', 403);
            }
            // A rider may only report progress, not cancel orders.
            if (!in_array($nuevoEstado, ['en camino', 'entregado'], true)) {
                json_fail('Estado no permitido para repartidores', 403);
            }
        }

        if ($pedido['estado'] === $nuevoEstado) {
            json_out(['message' => 'Sin cambios']);
        }

        $pdo->prepare('UPDATE pedidos SET estado = ? WHERE id_pedido = ?')
            ->execute([$nuevoEstado, $idPedido]);
        json_out(['message' => 'Estado actualizado']);

    case 'asignar':
        if (!$isAdmin) {
            json_fail('Solo administradores', 403);
        }
        $idPedido = (int) ($body['id_pedido'] ?? 0);
        $idRep    = (int) ($body['id_repartidor'] ?? 0);
        if (!$idPedido) {
            json_fail('id_pedido requerido');
        }
        if ($idRep) {
            $chk = $pdo->prepare("SELECT id FROM usuarios WHERE id = ? AND rol = 'repartidor' AND activo = 1 LIMIT 1");
            $chk->execute([$idRep]);
            if (!$chk->fetch()) {
                json_fail('Repartidor no encontrado o inactivo', 404);
            }
        }
        $pdo->prepare('UPDATE pedidos SET id_repartidor = ? WHERE id_pedido = ?')
            ->execute([$idRep ?: null, $idPedido]);
        json_out(['message' => 'Pedido asignado']);

    case 'crear':
        if (!$isAdmin) {
            json_fail('Solo administradores', 403);
        }
        $cliente   = trim((string) ($body['cliente_nombre'] ?? ''));
        $direccion = trim((string) ($body['direccion_entrega'] ?? ''));
        $idRep     = (int) ($body['id_repartidor'] ?? 0);
        if ($cliente === '' || $direccion === '') {
            json_fail('cliente_nombre y direccion_entrega son obligatorios');
        }
        if ($idRep) {
            $chk = $pdo->prepare("SELECT id FROM usuarios WHERE id = ? AND rol = 'repartidor' AND activo = 1 LIMIT 1");
            $chk->execute([$idRep]);
            if (!$chk->fetch()) {
                json_fail('Repartidor no encontrado o inactivo', 404);
            }
        }
        $pdo->prepare("
            INSERT INTO pedidos (cliente_nombre, direccion_entrega, estado, id_repartidor, fecha_creacion)
            VALUES (?, ?, 'pendiente', ?, NOW())
        ")->execute([$cliente, $direccion, $idRep ?: null]);
        json_out(['id_pedido' => (int) $pdo->lastInsertId()]);

    case 'clientes':
        $where  = ['1=1'];
        $params = [];
        if (!$isAdmin) {
            $where[] = 'p.id_repartidor = ?';
            $params[] = $uid;
        } elseif (!empty($_GET['id_repartidor'])) {
            $where[] = 'p.id_repartidor = ?';
            $params[] = (int) $_GET['id_repartidor'];
        }
        $whereSql = implode(' AND ', $where);
        $stmt = $pdo->prepare("
            SELECT COALESCE(p.cliente_nombre, 'Sin nombre') AS cliente_nombre,
                   COUNT(*) AS total_pedidos,
                   SUM(CASE WHEN p.estado = 'entregado' THEN 1 ELSE 0 END) AS entregados,
                   SUM(CASE WHEN p.estado = 'cancelado' THEN 1 ELSE 0 END) AS cancelados,
                   MAX(p.fecha_creacion) AS ultimo_pedido,
                   MAX(p.direccion_entrega) AS direccion
            FROM pedidos p
            WHERE $whereSql
            GROUP BY COALESCE(p.cliente_nombre, 'Sin nombre')
            ORDER BY total_pedidos DESC, ultimo_pedido DESC
            LIMIT 200
        ");
        $stmt->execute($params);
        json_out(['clientes' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

    case 'historial':
        [$period, $from, $to] = resolve_range($_GET);

        $page   = max(1, (int) ($_GET['page'] ?? 1));
        $limit  = min(100, max(1, (int) ($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $where  = ['p.fecha_creacion BETWEEN ? AND ?'];
        $params = [$from . ' 00:00:00', $to . ' 23:59:59'];

        if (!$isAdmin) {
            $where[] = 'p.id_repartidor = ?';
            $params[] = $uid;
        } elseif (!empty($_GET['id_repartidor'])) {
            $where[] = 'p.id_repartidor = ?';
            $params[] = (int) $_GET['id_repartidor'];
        }

        $estado = strtolower(trim((string) ($_GET['estado'] ?? '')));
        if ($estado === 'activos') {
            $where[] = "p.estado NOT IN ('entregado','cancelado')";
        } elseif (in_array($estado, $estadosOk, true)) {
            $where[] = 'p.estado = ?';
            $params[] = $estado;
        }

        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(p.cliente_nombre LIKE ? OR p.direccion_entrega LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like);
        }

        $whereSql = implode(' AND ', $where);

        $count = $pdo->prepare("SELECT COUNT(*) FROM pedidos p WHERE $whereSql");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT p.id_pedido, p.cliente_nombre, p.direccion_entrega, p.estado,
                   p.fecha_creacion, p.id_repartidor,
                   COALESCE(u.nombre_completo, u.username) AS repartidor_nombre
            FROM pedidos p
            LEFT JOIN usuarios u ON u.id = p.id_repartidor
            WHERE $whereSql
            ORDER BY p.fecha_creacion DESC, p.id_pedido DESC
            LIMIT $limit OFFSET $offset
        ");
        $stmt->execute($params);

        json_out([
            'period'  => $period,
            'desde'   => $from,
            'hasta'   => $to,
            'page'    => $page,
            'limit'   => $limit,
            'total'   => $total,
            'pages'   => max(1, (int) ceil($total / $limit)),
            'pedidos' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ]);

    default:
        json_fail('Acción no válida');
}
