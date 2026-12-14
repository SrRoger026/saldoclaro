<?php
define('ACCESO_PERMITIDO', true);
require_once 'partes/guardia.php';
require_once 'conexion.php';

$usuario_id = (int)$_SESSION['usuario_id'];

// Filtro opcional por mes (YYYY-MM) o 'todos'
$mesSeleccionado = $_GET['mes'] ?? date('Y-m');
if ($mesSeleccionado !== 'todos' && !preg_match('/^\d{4}-\d{2}$/', $mesSeleccionado)) {
    $mesSeleccionado = date('Y-m');
}

// Obtener meses disponibles con movimientos del usuario para el selector
$mesesDisponibles = [];
$stmtMeses = $conn->prepare("
    SELECT DISTINCT DATE_FORMAT(fecha, '%Y-%m') AS ym
    FROM movimientos
    WHERE usuario_id = ?
    ORDER BY ym DESC
");
$stmtMeses->bind_param("i", $usuario_id);
$stmtMeses->execute();
$resMeses = $stmtMeses->get_result();
while ($fila = $resMeses->fetch_assoc()) {
    $mesesDisponibles[] = $fila['ym'];
}
$stmtMeses->close();

if (!in_array(date('Y-m'), $mesesDisponibles, true)) {
    array_unshift($mesesDisponibles, date('Y-m'));
}

// Consultar totales agrupados por categoría y tipo
$desgloseEgresos = [];
$desgloseIngresos = [];
$totalIngresos = 0.0;
$totalEgresos = 0.0;

if ($mesSeleccionado === 'todos') {
    $stmtRes = $conn->prepare("
        SELECT c.nombre AS categoria, m.tipo, SUM(m.monto) AS total, COUNT(m.id) AS cantidad
        FROM movimientos m
        INNER JOIN categorias c ON m.categoria_id = c.id
        WHERE m.usuario_id = ?
        GROUP BY c.id, c.nombre, m.tipo
        ORDER BY total DESC
    ");
    $stmtRes->bind_param("i", $usuario_id);
} else {
    $inicioMes = $mesSeleccionado . '-01';
    $finMes = date('Y-m-t', strtotime($inicioMes));
    $stmtRes = $conn->prepare("
        SELECT c.nombre AS categoria, m.tipo, SUM(m.monto) AS total, COUNT(m.id) AS cantidad
        FROM movimientos m
        INNER JOIN categorias c ON m.categoria_id = c.id
        WHERE m.usuario_id = ? AND m.fecha BETWEEN ? AND ?
        GROUP BY c.id, c.nombre, m.tipo
        ORDER BY total DESC
    ");
    $stmtRes->bind_param("iss", $usuario_id, $inicioMes, $finMes);
}

$stmtRes->execute();
$res = $stmtRes->get_result();
while ($fila = $res->fetch_assoc()) {
    $monto = (float)$fila['total'];
    if ($fila['tipo'] === 'ingreso') {
        $totalIngresos += $monto;
        $desgloseIngresos[] = $fila;
    } else {
        $totalEgresos += $monto;
        $desgloseEgresos[] = $fila;
    }
}
$stmtRes->close();

$balance = $totalIngresos - $totalEgresos;

require_once 'partes/header.php';
?>

<section class="tarjeta">
    <div class="encabezado-seccion">
        <div>
            <h1>Resumen financiero</h1>
            <p class="subtitulo">Visualiza la distribución de tus ingresos y gastos por categoría.</p>
        </div>

        <form method="GET" action="resumen.php" class="acciones-form" style="align-items: center;">
            <div class="campo">
                <select name="mes" onchange="this.form.submit()">
                    <option value="todos" <?= $mesSeleccionado === 'todos' ? 'selected' : '' ?>>Todo el historial</option>
                    <?php foreach ($mesesDisponibles as $ym): ?>
                        <option value="<?= htmlspecialchars($ym) ?>" <?= $mesSeleccionado === $ym ? 'selected' : '' ?>>
                            Período: <?= htmlspecialchars($ym) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>

    <div class="resumen-grid">
        <div class="stat-card">
            <div class="stat-label">Total Ingresos</div>
            <div class="stat-valor texto-ingreso">$<?= number_format($totalIngresos, 2) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Egresos</div>
            <div class="stat-valor texto-egreso">$<?= number_format($totalEgresos, 2) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Balance del período</div>
            <div class="stat-valor <?= $balance >= 0 ? 'texto-ingreso' : 'texto-egreso' ?>">
                $<?= number_format($balance, 2) ?>
            </div>
        </div>
    </div>

    <div class="desglose-grid">
        <div class="desglose-bloque">
            <h2 style="font-size: 1.1rem; margin-bottom: 1rem;">Gastos por categoría</h2>
            <?php if (empty($desgloseEgresos)): ?>
                <p style="color: var(--texto-sec); font-size: 0.92rem;">Sin egresos registrados en este período.</p>
            <?php else: ?>
                <?php foreach ($desgloseEgresos as $item): ?>
                    <?php $pct = $totalEgresos > 0 ? round(((float)$item['total'] / $totalEgresos) * 100, 1) : 0; ?>
                    <div class="barra-item">
                        <div class="barra-info">
                            <span><strong><?= htmlspecialchars($item['categoria']) ?></strong> (<?= (int)$item['cantidad'] ?>)</span>
                            <span class="texto-egreso"><strong>$<?= number_format((float)$item['total'], 2) ?></strong> · <?= $pct ?>%</span>
                        </div>
                        <div class="barra-fondo">
                            <div class="barra-relleno barra-egreso" style="width: <?= $pct ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="desglose-bloque">
            <h2 style="font-size: 1.1rem; margin-bottom: 1rem;">Ingresos por categoría</h2>
            <?php if (empty($desgloseIngresos)): ?>
                <p style="color: var(--texto-sec); font-size: 0.92rem;">Sin ingresos registrados en este período.</p>
            <?php else: ?>
                <?php foreach ($desgloseIngresos as $item): ?>
                    <?php $pct = $totalIngresos > 0 ? round(((float)$item['total'] / $totalIngresos) * 100, 1) : 0; ?>
                    <div class="barra-item">
                        <div class="barra-info">
                            <span><strong><?= htmlspecialchars($item['categoria']) ?></strong> (<?= (int)$item['cantidad'] ?>)</span>
                            <span class="texto-ingreso"><strong>$<?= number_format((float)$item['total'], 2) ?></strong> · <?= $pct ?>%</span>
                        </div>
                        <div class="barra-fondo">
                            <div class="barra-relleno barra-ingreso" style="width: <?= $pct ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once 'partes/footer.php'; ?>