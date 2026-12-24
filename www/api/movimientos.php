<?php
/**
 * /api/movimientos.php
 * Headers: Authorization: Bearer <api_token>
 *
 * Mini sistema contable: ingresos, costos y gastos por repartidor.
 *
 *   GET  ?action=resumen&period=today|week|month|all  (o desde/hasta)
 *   GET  ?action=list&period=..&id_repartidor=..&tipo=..&q=..&page=1&limit=20
 *   GET  ?action=export  (mismos filtros que list, devuelve CSV)
 *   POST ?action=crear    {tipo,monto,concepto,id_repartidor?,fecha?}
 *   POST ?action=editar   {id,tipo,monto,concepto,id_repartidor?,fecha}  admin
 *   POST ?action=eliminar {id}                                          admin
 *
 * Los repartidores solo ven y crean sus propios movimientos (sin "ingreso").
 */

require_once __DIR__ . '/_bootstrap.php';

$user    = current_user($pdo);
$uid     = (int) $user['id'];
$isAdmin = (($user['rol'] ?? '') === 'admin');
$action  = isset($_GET['action']) ? (string) $_GET['action'] : 'resumen';
$body    = read_json_body();

function ensure_movimientos_table(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    if (db_table_exists($pdo, 'movimientos')) {
        $checked = true;
        return;
    }
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS movimientos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                id_repartidor INT NOT NULL,
                tipo ENUM('ingreso','costo','gasto') NOT NULL,
                concepto VARCHAR(160) NOT NULL,
                monto DECIMAL(12,2) NOT NULL,
                id_pedido INT NULL,
                fecha DATE NOT NULL,
                creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_mov_repartidor_fecha (id_repartidor, fecha),
                INDEX idx_mov_tipo_fecha (tipo, fecha),
                INDEX idx_mov_fecha (fecha)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $checked = true;
    } catch (Throwable $e) {
        error_log('[rprtdrs] movimientos table missing: ' . $e->getMessage());
        json_fail('La tabla de movimientos no está disponible. Ejecuta sql/movimientos.sql.', 503);
    }
}

ensure_movimientos_table($pdo);

// ─────────────────────────────────────────────────────────────────────────────
// Fechas y filtros
// ─────────────────────────────────────────────────────────────────────────────

/**
 * WHERE clause shared by list/export.
 *
 * @return array{0: list<string>, 1: list<mixed>}
 */
function ledger_filters(array $query, array $user, bool $isAdmin, string $from, string $to): array
{
    $where  = ['m.fecha BETWEEN ? AND ?'];
    $params = [$from, $to];

    if (!$isAdmin) {
        $where[] = 'm.id_repartidor = ?';
        $params[] = (int) $user['id'];
    } elseif (!empty($query['id_repartidor'])) {
        $where[] = 'm.id_repartidor = ?';
        $params[] = (int) $query['id_repartidor'];
    }

    $tipo = strtolower(trim((string) ($query['tipo'] ?? '')));
    if (in_array($tipo, ['ingreso', 'costo', 'gasto'], true)) {
        $where[] = 'm.tipo = ?';
        $params[] = $tipo;
    }

    $q = trim((string) ($query['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(m.concepto LIKE ? OR u.nombre_completo LIKE ? OR u.username LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }

    return [$where, $params];
}

function validate_movement_payload(array $body, bool $isAdmin, int $uid): array
{
    $tipo     = strtolower(trim((string) ($body['tipo'] ?? '')));
    $monto    = round((float) ($body['monto'] ?? 0), 2);
    $concepto = trim((string) ($body['concepto'] ?? ''));
    $fecha    = trim((string) ($body['fecha'] ?? date('Y-m-d')));
    $idRep    = $isAdmin ? (int) ($body['id_repartidor'] ?? 0) : $uid;

    if (!in_array($tipo, ['ingreso', 'costo', 'gasto'], true)) {
        json_fail('Tipo no válido (ingreso, costo o gasto)');
    }
    if (!is_finite($monto) || $monto <= 0 || $monto > 100000000) {
        json_fail('Monto no válido');
    }
    $conceptoLen = function_exists('mb_strlen') ? mb_strlen($concepto) : strlen($concepto);
    if ($concepto === '' || $conceptoLen > 160) {
        json_fail('Concepto requerido (máx. 160 caracteres)');
    }
    $date = DateTime::createFromFormat('!Y-m-d', $fecha);
    if (!$date || $date->format('Y-m-d') !== $fecha || $fecha > date('Y-m-d')) {
        json_fail('Fecha no válida');
    }
    if (!$isAdmin && $tipo === 'ingreso') {
        json_fail('Solo un administrador puede registrar ingresos', 403);
    }
    if (!$idRep) {
        json_fail('id_repartidor requerido');
    }
    return [$tipo, $monto, $concepto, $fecha, $idRep];
}

function assert_active_rider(PDO $pdo, int $idRep): void
{
    $chk = $pdo->prepare("SELECT id FROM usuarios WHERE id = ? AND rol = 'repartidor' AND activo = 1 LIMIT 1");
    $chk->execute([$idRep]);
    if (!$chk->fetch()) {
        json_fail('Repartidor no encontrado o inactivo', 404);
    }
}

function aggregate_totals(array $rows): array
{
    $totals = ['ingresos' => 0.0, 'costos' => 0.0, 'gastos' => 0.0, 'balance' => 0.0];
    foreach ($rows as $row) {
        $totals['ingresos'] += (float) $row['ingresos'];
        $totals['costos']   += (float) $row['costos'];
        $totals['gastos']   += (float) $row['gastos'];
    }
    foreach ($totals as $key => $value) {
        $totals[$key] = round($value, 2);
    }
    $totals['balance'] = round($totals['ingresos'] - $totals['costos'] - $totals['gastos'], 2);
    return $totals;
}

function csv_safe(string $value): string
{
    // Prevent spreadsheet formula injection.
    if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
        return "'" . $value;
    }
    return $value;
}

$aggregateSelect = "
    SUM(CASE WHEN tipo = 'ingreso' THEN monto ELSE 0 END) AS ingresos,
    SUM(CASE WHEN tipo = 'costo'   THEN monto ELSE 0 END) AS costos,
    SUM(CASE WHEN tipo = 'gasto'   THEN monto ELSE 0 END) AS gastos
";

// ─────────────────────────────────────────────────────────────────────────────
// Acciones
// ─────────────────────────────────────────────────────────────────────────────

switch ($action) {

    case 'resumen':
        [$period, $from, $to] = resolve_range($_GET);

        if ($isAdmin) {
            $where  = ['m.fecha BETWEEN ? AND ?'];
            $params = [$from, $to];
            if (!empty($_GET['id_repartidor'])) {
                $where[] = 'm.id_repartidor = ?';
                $params[] = (int) $_GET['id_repartidor'];
            }
            $stmt = $pdo->prepare("
                SELECT m.id_repartidor,
                       COALESCE(u.nombre_completo, u.username, CONCAT('Rider #', m.id_repartidor)) AS nombre_completo,
                       $aggregateSelect
                FROM movimientos m
                LEFT JOIN usuarios u ON u.id = m.id_repartidor
                WHERE " . implode(' AND ', $where) . "
                GROUP BY m.id_repartidor, nombre_completo
                ORDER BY nombre_completo
            ");
            $stmt->execute($params);
        } else {
            $stmt = $pdo->prepare("
                SELECT m.id_repartidor, $aggregateSelect
                FROM movimientos m
                WHERE m.id_repartidor = ? AND m.fecha BETWEEN ? AND ?
                GROUP BY m.id_repartidor
            ");
            $stmt->execute([$uid, $from, $to]);
        }

        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['nombre_completo'] = $row['nombre_completo']
                ?? ($user['nombre_completo'] ?? $user['username']);
            foreach (['ingresos', 'costos', 'gastos'] as $key) {
                $row[$key] = round((float) $row[$key], 2);
            }
            $row['balance'] = round($row['ingresos'] - $row['costos'] - $row['gastos'], 2);
            $rows[] = $row;
        }

        json_out([
            'period'       => $period,
            'desde'        => $from,
            'hasta'        => $to,
            'totales'      => aggregate_totals($rows),
            'repartidores' => $rows,
        ]);

    case 'list':
        [$period, $from, $to] = resolve_range($_GET);
        [$where, $params] = ledger_filters($_GET, $user, $isAdmin, $from, $to);

        $page  = max(1, (int) ($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int) ($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $whereSql = implode(' AND ', $where);

        $count = $pdo->prepare("
            SELECT COUNT(*)
            FROM movimientos m
            LEFT JOIN usuarios u ON u.id = m.id_repartidor
            WHERE $whereSql
        ");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT m.id, m.id_repartidor, m.tipo, m.concepto, m.monto, m.fecha, m.creado_en,
                   COALESCE(u.nombre_completo, u.username) AS repartidor_nombre
            FROM movimientos m
            LEFT JOIN usuarios u ON u.id = m.id_repartidor
            WHERE $whereSql
            ORDER BY m.fecha DESC, m.id DESC
            LIMIT $limit OFFSET $offset
        ");
        $stmt->execute($params);

        json_out([
            'period'      => $period,
            'desde'       => $from,
            'hasta'       => $to,
            'page'        => $page,
            'limit'       => $limit,
            'total'       => $total,
            'pages'       => max(1, (int) ceil($total / $limit)),
            'movimientos' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ]);

    case 'export':
        [$period, $from, $to] = resolve_range($_GET);
        [$where, $params] = ledger_filters($_GET, $user, $isAdmin, $from, $to);

        $stmt = $pdo->prepare("
            SELECT m.id, m.fecha, m.tipo, m.concepto, m.monto,
                   COALESCE(u.nombre_completo, u.username, CONCAT('Rider #', m.id_repartidor)) AS repartidor_nombre
            FROM movimientos m
            LEFT JOIN usuarios u ON u.id = m.id_repartidor
            WHERE " . implode(' AND ', $where) . "
            ORDER BY m.fecha ASC, m.id ASC
            LIMIT 10000
        ");
        $stmt->execute($params);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="movimientos_' . date('Ymd_His') . '.csv"');
        header('Cache-Control: no-store');

        echo "\xEF\xBB\xBF"; // BOM so Excel reads UTF-8
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Fecha', 'Repartidor', 'Tipo', 'Concepto', 'Monto']);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($out, [
                $row['id'],
                $row['fecha'],
                csv_safe((string) $row['repartidor_nombre']),
                $row['tipo'],
                csv_safe((string) $row['concepto']),
                $row['monto'],
            ]);
        }
        fclose($out);
        exit;

    case 'crear':
        [$tipo, $monto, $concepto, $fecha, $idRep] = validate_movement_payload($body, $isAdmin, $uid);
        assert_active_rider($pdo, $idRep);

        $stmt = $pdo->prepare("
            INSERT INTO movimientos (id_repartidor, tipo, concepto, monto, fecha)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$idRep, $tipo, $concepto, $monto, $fecha]);
        json_out(['id' => (int) $pdo->lastInsertId(), 'message' => 'Movimiento registrado']);

    case 'editar':
        if (!$isAdmin) {
            json_fail('Solo administradores', 403);
        }
        $id = (int) ($body['id'] ?? 0);
        if (!$id) {
            json_fail('id requerido');
        }
        [$tipo, $monto, $concepto, $fecha, $idRep] = validate_movement_payload($body, $isAdmin, $uid);
        assert_active_rider($pdo, $idRep);

        $stmt = $pdo->prepare("
            UPDATE movimientos
            SET id_repartidor = ?, tipo = ?, concepto = ?, monto = ?, fecha = ?
            WHERE id = ?
        ");
        $stmt->execute([$idRep, $tipo, $concepto, $monto, $fecha, $id]);

        $chk = $pdo->prepare('SELECT id FROM movimientos WHERE id = ?');
        $chk->execute([$id]);
        if (!$chk->fetch()) {
            json_fail('Movimiento no encontrado', 404);
        }
        json_out(['message' => 'Movimiento actualizado']);

    case 'eliminar':
        if (!$isAdmin) {
            json_fail('Solo administradores', 403);
        }
        $id = (int) ($body['id'] ?? 0);
        if (!$id) {
            json_fail('id requerido');
        }
        $stmt = $pdo->prepare('DELETE FROM movimientos WHERE id = ?');
        $stmt->execute([$id]);
        if (!$stmt->rowCount()) {
            json_fail('Movimiento no encontrado', 404);
        }
        json_out(['message' => 'Movimiento eliminado']);

    default:
        json_fail('Acción no válida');
}
