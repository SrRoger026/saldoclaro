<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autenticado'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once 'conexion.php';

$usuario_id = (int)$_SESSION['usuario_id'];
$busqueda = trim($_GET['q'] ?? '');
$tipoFiltro = $_GET['tipo'] ?? '';
$categoriaFiltro = (int)($_GET['categoria_id'] ?? 0);
$desde = $_GET['desde'] ?? '';
$hasta = $_GET['hasta'] ?? '';

if (!in_array($tipoFiltro, ['ingreso', 'egreso'], true)) {
    $tipoFiltro = '';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
    $desde = '';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
    $hasta = '';
}

$sql = "
    SELECT m.id, m.tipo, m.monto, m.descripcion, m.fecha, c.nombre AS categoria
    FROM movimientos m
    INNER JOIN categorias c ON m.categoria_id = c.id
    WHERE m.usuario_id = ?
";
$tipos = "i";
$params = [$usuario_id];

if ($busqueda !== '') {
    $sql .= " AND m.descripcion LIKE ?";
    $tipos .= "s";
    $params[] = '%' . $busqueda . '%';
}
if ($tipoFiltro !== '') {
    $sql .= " AND m.tipo = ?";
    $tipos .= "s";
    $params[] = $tipoFiltro;
}
if ($categoriaFiltro > 0) {
    $sql .= " AND m.categoria_id = ?";
    $tipos .= "i";
    $params[] = $categoriaFiltro;
}
if ($desde !== '') {
    $sql .= " AND m.fecha >= ?";
    $tipos .= "s";
    $params[] = $desde;
}
if ($hasta !== '') {
    $sql .= " AND m.fecha <= ?";
    $tipos .= "s";
    $params[] = $hasta;
}

$sql .= " ORDER BY m.fecha DESC, m.id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($tipos, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$movimientos = [];
$totalIngresos = 0.0;
$totalEgresos = 0.0;

while ($fila = $res->fetch_assoc()) {
    $fila['id'] = (int)$fila['id'];
    $fila['monto'] = (float)$fila['monto'];
    if ($fila['tipo'] === 'ingreso') {
        $totalIngresos += $fila['monto'];
    } else {
        $totalEgresos += $fila['monto'];
    }
    $movimientos[] = $fila;
}
$stmt->close();

echo json_encode([
    'ok' => true,
    'total_registros' => count($movimientos),
    'ingresos' => $totalIngresos,
    'egresos' => $totalEgresos,
    'movimientos' => $movimientos
], JSON_UNESCAPED_UNICODE);