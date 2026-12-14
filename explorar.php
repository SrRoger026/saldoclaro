<?php
define('ACCESO_PERMITIDO', true);
require_once 'partes/guardia.php';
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

// Cargar categorías para el filtro
$categorias = [];
$stmtCats = $conn->prepare("SELECT id, nombre, tipo FROM categorias WHERE usuario_id IS NULL OR usuario_id = ? ORDER BY tipo ASC, nombre ASC");
$stmtCats->bind_param("i", $usuario_id);
$stmtCats->execute();
$resCats = $stmtCats->get_result();
while ($fila = $resCats->fetch_assoc()) {
    $categorias[] = $fila;
}
$stmtCats->close();

// Construir consulta dinámica segura con prepared statements
$sql = "
    SELECT m.id, m.tipo, m.monto, m.descripcion, m.fecha, c.nombre AS categoria_nombre
    FROM movimientos m
    INNER JOIN categorias c ON m.categoria_id = c.id
    WHERE m.usuario_id = ?
";
$tiposParams = "i";
$valoresParams = [$usuario_id];

if ($busqueda !== '') {
    $sql .= " AND m.descripcion LIKE ?";
    $tiposParams .= "s";
    $valoresParams[] = '%' . $busqueda . '%';
}
if ($tipoFiltro !== '') {
    $sql .= " AND m.tipo = ?";
    $tiposParams .= "s";
    $valoresParams[] = $tipoFiltro;
}
if ($categoriaFiltro > 0) {
    $sql .= " AND m.categoria_id = ?";
    $tiposParams .= "i";
    $valoresParams[] = $categoriaFiltro;
}
if ($desde !== '') {
    $sql .= " AND m.fecha >= ?";
    $tiposParams .= "s";
    $valoresParams[] = $desde;
}
if ($hasta !== '') {
    $sql .= " AND m.fecha <= ?";
    $tiposParams .= "s";
    $valoresParams[] = $hasta;
}

$sql .= " ORDER BY m.fecha DESC, m.id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($tiposParams, ...$valoresParams);
$stmt->execute();
$res = $stmt->get_result();

$resultados = [];
$sumaIngresos = 0.0;
$sumaEgresos = 0.0;

while ($fila = $res->fetch_assoc()) {
    $resultados[] = $fila;
    if ($fila['tipo'] === 'ingreso') {
        $sumaIngresos += (float)$fila['monto'];
    } else {
        $sumaEgresos += (float)$fila['monto'];
    }
}
$stmt->close();

require_once 'partes/header.php';
?>

<section class="tarjeta">
    <div class="encabezado-seccion">
        <div>
            <h1>Explorar movimientos</h1>
            <p class="subtitulo">Los resultados y totales se actualizan en tiempo real conforme escribes o cambias filtros.</p>
        </div>
    </div>

    <form method="GET" action="explorar.php" class="filtros-grid">
        <div class="campo">
            <label for="q">Buscar descripción</label>
            <input type="text" id="q" name="q" placeholder="Ej. súper, salario..." value="<?= htmlspecialchars($busqueda) ?>">
        </div>

        <div class="campo">
            <label for="tipo">Tipo</label>
            <select id="tipo" name="tipo">
                <option value="">Todos</option>
                <option value="ingreso" <?= $tipoFiltro === 'ingreso' ? 'selected' : '' ?>>Ingresos</option>
                <option value="egreso" <?= $tipoFiltro === 'egreso' ? 'selected' : '' ?>>Egresos</option>
            </select>
        </div>

        <div class="campo">
            <label for="categoria_id">Categoría</label>
            <select id="categoria_id" name="categoria_id">
                <option value="0">Todas</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= $categoriaFiltro === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="desde">Desde</label>
            <input type="date" id="desde" name="desde" value="<?= htmlspecialchars($desde) ?>">
        </div>

        <div class="campo">
            <label for="hasta">Hasta</label>
            <input type="date" id="hasta" name="hasta" value="<?= htmlspecialchars($hasta) ?>">
        </div>

        <div class="acciones-form">
            <button type="submit" class="btn btn-primario">Filtrar</button>
            <a href="explorar.php" class="btn btn-secundario">Limpiar</a>
        </div>
    </form>

    <div class="resumen-grid">
        <div class="stat-card">
            <div class="stat-label">Resultados</div>
            <div class="stat-valor"><?= count($resultados) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Ingresos filtrados</div>
            <div class="stat-valor texto-ingreso">$<?= number_format($sumaIngresos, 2) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Egresos filtrados</div>
            <div class="stat-valor texto-egreso">$<?= number_format($sumaEgresos, 2) ?></div>
        </div>
    </div>

    <div class="tabla-contenedor">
        <table class="tabla">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Descripción</th>
                    <th>Categoría</th>
                    <th>Tipo</th>
                    <th>Monto</th>
                    <th style="width: 100px;">Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($resultados)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--texto-sec); padding: 1.5rem;">
                            No se encontraron movimientos con esos filtros.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($resultados as $mov): ?>
                        <tr>
                            <td><?= htmlspecialchars($mov['fecha']) ?></td>
                            <td><strong><?= htmlspecialchars($mov['descripcion']) ?></strong></td>
                            <td><?= htmlspecialchars($mov['categoria_nombre']) ?></td>
                            <td>
                                <?php if ($mov['tipo'] === 'ingreso'): ?>
                                    <span class="badge badge-ingreso">Ingreso</span>
                                <?php else: ?>
                                    <span class="badge badge-egreso">Egreso</span>
                                <?php endif; ?>
                            </td>
                            <td class="<?= $mov['tipo'] === 'ingreso' ? 'texto-ingreso' : 'texto-egreso' ?>">
                                <strong><?= $mov['tipo'] === 'ingreso' ? '+' : '-' ?>$<?= number_format((float)$mov['monto'], 2) ?></strong>
                            </td>
                            <td>
                                <a href="index.php?editar=<?= (int)$mov['id'] ?>" class="btn btn-secundario btn-sm">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const inputBusqueda = document.getElementById('q');
    const selectTipo = document.getElementById('tipo');
    const selectCategoria = document.getElementById('categoria_id');
    const inputDesde = document.getElementById('desde');
    const inputHasta = document.getElementById('hasta');
    const tbody = document.querySelector('.tabla tbody');
    const stats = document.querySelectorAll('.stat-valor');
    let timer = null;

    function escaparHTML(texto) {
        const div = document.createElement('div');
        div.textContent = texto;
        return div.innerHTML;
    }

    async function consultarAPI() {
        const params = new URLSearchParams({
            q: inputBusqueda.value.trim(),
            tipo: selectTipo.value,
            categoria_id: selectCategoria.value,
            desde: inputDesde.value,
            hasta: inputHasta.value
        });

        try {
            const resp = await fetch(`api.php?${params.toString()}`);
            if (!resp.ok) return;
            const datos = await resp.json();
            if (!datos.ok) return;

            if (stats.length >= 3) {
                stats[0].textContent = datos.total_registros;
                stats[1].textContent = '$' + datos.ingresos.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                stats[2].textContent = '$' + datos.egresos.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            if (datos.movimientos.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; color: var(--texto-sec); padding: 1.5rem;">No se encontraron movimientos con esos filtros.</td></tr>';
                return;
            }

            tbody.innerHTML = datos.movimientos.map(mov => {
                const esIngreso = mov.tipo === 'ingreso';
                const badge = esIngreso
                    ? '<span class="badge badge-ingreso">Ingreso</span>'
                    : '<span class="badge badge-egreso">Egreso</span>';
                const signo = esIngreso ? '+' : '-';
                const claseMonto = esIngreso ? 'texto-ingreso' : 'texto-egreso';
                const montoFmt = mov.monto.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                return `
                    <tr>
                        <td>${escaparHTML(mov.fecha)}</td>
                        <td><strong>${escaparHTML(mov.descripcion)}</strong></td>
                        <td>${escaparHTML(mov.categoria)}</td>
                        <td>${badge}</td>
                        <td class="${claseMonto}"><strong>${signo}$${montoFmt}</strong></td>
                        <td><a href="index.php?editar=${mov.id}" class="btn btn-secundario btn-sm">Editar</a></td>
                    </tr>
                `;
            }).join('');
        } catch (err) {
            console.error('Error al consultar api.php:', err);
        }
    }

    inputBusqueda.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(consultarAPI, 250);
    });

    [selectTipo, selectCategoria, inputDesde, inputHasta].forEach(el => {
        el.addEventListener('change', consultarAPI);
    });
});
</script>

<?php require_once 'partes/footer.php'; ?>