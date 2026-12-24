<?php
/**
 * POST /api/track.php
 * Headers: Authorization: Bearer <api_token>
 * Body: { "lat": 3.68, "lng": -76.31, "estado": "Disponible" }
 *
 * Primary rider endpoint: updates the rider's live position/status and keeps
 * a position history. Old field names (latitud/longitud) are still accepted.
 */

require_once __DIR__ . '/_bootstrap.php';

$user = current_user($pdo, ['repartidor']);
$uid  = (int) $user['id'];
$data = read_json_body();

$lat = $data['lat'] ?? $data['latitud'] ?? null;
$lng = $data['lng'] ?? $data['longitud'] ?? null;

if (!is_numeric($lat) || !is_numeric($lng)) {
    json_fail('Coordenadas lat/lng requeridas');
}

$lat = round((float) $lat, 7);
$lng = round((float) $lng, 7);

if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ($lat === 0.0 && $lng === 0.0)) {
    json_fail('Coordenadas fuera de rango');
}

$estadosValidos = [
    'Disponible', 'No disponible', 'En camino a recoger', 'En camino a entrega',
    'Pedido Entregado', 'libre', 'ocupado', 'desconectado',
];
$estado = isset($data['estado']) ? trim((string) $data['estado']) : null;
if ($estado === '' || ($estado !== null && !in_array($estado, $estadosValidos, true))) {
    $estado = null; // ignore unknown states instead of storing arbitrary text
}

// Previous position: used to avoid writing a history row every 15 seconds.
$prevStmt = $pdo->prepare('SELECT latitud, longitud, ultima_actualizacion FROM usuarios WHERE id = ? LIMIT 1');
$prevStmt->execute([$uid]);
$prev = $prevStmt->fetch(PDO::FETCH_ASSOC);

$moved = true;
$recent = false;
if ($prev && $prev['latitud'] !== null && $prev['longitud'] !== null) {
    // ~11 m at the equator: ignore GPS jitter.
    $moved = abs((float) $prev['latitud'] - $lat) > 0.0001 || abs((float) $prev['longitud'] - $lng) > 0.0001;
    if (!empty($prev['ultima_actualizacion'])) {
        $lastTs = strtotime((string) $prev['ultima_actualizacion']);
        $recent = $lastTs !== false && (time() - $lastTs) < 60;
    }
}

try {
    if ($estado !== null) {
        $pdo->prepare('UPDATE usuarios SET latitud = ?, longitud = ?, estado = ?, ultima_actualizacion = NOW() WHERE id = ?')
            ->execute([$lat, $lng, $estado, $uid]);
    } else {
        $pdo->prepare('UPDATE usuarios SET latitud = ?, longitud = ?, ultima_actualizacion = NOW() WHERE id = ?')
            ->execute([$lat, $lng, $uid]);
    }
} catch (PDOException $e) {
    // e.g. estado is a strict ENUM that does not know the new value:
    // keep the position, drop only the status.
    error_log('[rprtdrs] track estado update failed: ' . $e->getMessage());
    $estado = null;
    $pdo->prepare('UPDATE usuarios SET latitud = ?, longitud = ?, ultima_actualizacion = NOW() WHERE id = ?')
        ->execute([$lat, $lng, $uid]);
}

// Keep legacy deployments (repartidores table) in sync when it exists.
if (db_table_exists($pdo, 'repartidores')) {
    try {
        if ($estado !== null) {
            $pdo->prepare('UPDATE repartidores SET latitud = ?, longitud = ?, estado = ?, ultima_actualizacion = NOW() WHERE id_repartidor = ?')
                ->execute([$lat, $lng, $estado, $uid]);
        } else {
            $pdo->prepare('UPDATE repartidores SET latitud = ?, longitud = ?, ultima_actualizacion = NOW() WHERE id_repartidor = ?')
                ->execute([$lat, $lng, $uid]);
        }
    } catch (PDOException $e) {
        error_log('[rprtdrs] legacy repartidores sync failed: ' . $e->getMessage());
    }
}

// Position history: skip unchanged coordinates within the same minute.
if (($moved || !$recent) && db_table_exists($pdo, 'posiciones_historial')) {
    try {
        $pdo->prepare('INSERT INTO posiciones_historial (id_repartidor, latitud, longitud) VALUES (?, ?, ?)')
            ->execute([$uid, $lat, $lng]);
    } catch (PDOException $e) {
        error_log('[rprtdrs] history insert failed: ' . $e->getMessage());
    }
}

json_out([
    'message'     => 'Sincronizado correctamente',
    'estado'      => $estado,
    'server_time' => gmdate('c'),
]);
