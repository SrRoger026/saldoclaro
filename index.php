<?php
require_once 'conexion.php';

$mensaje = '';
$error = '';
$editando = null;

// Usuario temporal para Iteración 1 (se reemplazará por $_SESSION['usuario_id'] en Iteración 2)
$usuario_id = 0;
$resUser = $conn->query("SELECT id FROM usuarios ORDER BY id ASC LIMIT 1");
if ($resUser && $filaUser = $resUser->fetch_assoc()) {
    $usuario_id = (int)$filaUser['id'];
} else {
    $hashDemo = password_hash('Demo1234!', PASSWORD_DEFAULT);
    $stmtDemo = $conn->prepare("INSERT INTO usuarios (nombre, correo, password_hash) VALUES ('Usuario Demo', 'demo@saldoclaro.local', ?)");
    $stmtDemo->bind_param("s", $hashDemo);
    if ($stmtDemo->execute()) {
        $usuario_id = (int)$stmtDemo->insert_id;
    }
    $stmtDemo->close();
}

// Eliminar movimiento (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmtDel = $conn->prepare("DELETE FROM movimientos WHERE id = ? AND usuario_id = ?");
        $stmtDel->bind_param("ii", $id, $usuario_id);
        if ($stmtDel->execute() && $stmtDel->affected_rows > 0) {
            $mensaje = "Movimiento eliminado correctamente.";
        } else {
            $error = "No se pudo eliminar el movimiento.";
        }
        $stmtDel->close();
    }
}

// Guardar nuevo o actualizar movimiento existente (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardar') {
    $id = (int)($_POST['id'] ?? 0);
    $categoria_id = (int)($_POST['categoria_id'] ?? 0);
    $monto = (float)($_POST['monto'] ?? 0);
    $descripcion = trim($_POST['descripcion'] ?? '');
    $fecha = $_POST['fecha'] ?? '';

    // Obtener el tipo real desde la categoría seleccionada
    $tipo = '';
    if ($categoria_id > 0) {
        $stmtCat = $conn->prepare("SELECT tipo FROM categorias WHERE id = ?");
        $stmtCat->bind_param("i", $categoria_id);
        $stmtCat->execute();
        $stmtCat->bind_result($tipoCat);
        if ($stmtCat->fetch()) {
            $tipo = $tipoCat;
        }
        $stmtCat->close();
    }

    if ($tipo === '') {
        $error = "Selecciona una categoría válida.";
    } elseif ($monto <= 0 || $monto > 99999999.99) {
        $error = "Ingresa un monto mayor a 0.";
    } elseif ($descripcion === '' || mb_strlen($descripcion) > 255) {
        $error = "La descripción es obligatoria (máximo 255 caracteres).";
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        $error = "Selecciona una fecha válida.";
    } else {
        if ($id > 0) {
            $stmtUpd = $conn->prepare("UPDATE movimientos SET categoria_id = ?, tipo = ?, monto = ?, descripcion = ?, fecha = ? WHERE id = ? AND usuario_id = ?");
            $stmtUpd->bind_param("isdssii", $categoria_id, $tipo, $monto, $descripcion, $fecha, $id, $usuario_id);
            if ($stmtUpd->execute()) {
                $mensaje = "Movimiento actualizado correctamente.";
            } else {
                $error = "Error al actualizar el movimiento.";
            }
            $stmtUpd->close();
        } else {
            $stmtIns = $conn->prepare("INSERT INTO movimientos (usuario_id, categoria_id, tipo, monto, descripcion, fecha) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtIns->bind_param("iisdss", $usuario_id, $categoria_id, $tipo, $monto, $descripcion, $fecha);
            if ($stmtIns->execute()) {
                $mensaje = "Movimiento registrado correctamente.";
            } else {
                $error = "Error al registrar el movimiento.";
            }
            $stmtIns->close();
        }
    }
}

// Cargar datos si se pidió editar (?editar=ID)
if (isset($_GET['editar'])) {
    $idEditar = (int)$_GET['editar'];
    if ($idEditar > 0) {
        $stmtEdit = $conn->prepare("SELECT id, categoria_id, monto, descripcion, fecha FROM movimientos WHERE id = ? AND usuario_id = ?");
        $stmtEdit->bind_param("ii", $idEditar, $usuario_id);
        $stmtEdit->execute();
        $resEdit = $stmtEdit->get_result();
        $editando = $resEdit->fetch_assoc();
        $stmtEdit->close();
    }
}

// Cargar categorías para el selector
$categorias = [];
$resCats = $conn->query("SELECT id, nombre, tipo FROM categorias ORDER BY tipo ASC, nombre ASC");
if ($resCats) {
    while ($fila = $resCats->fetch_assoc()) {
        $categorias[] = $fila;
    }
}

// Listar movimientos del usuario con el nombre de su categoría
$movimientos = [];
$totalIngresos = 0.0;
$totalEgresos = 0.0;

$stmtMovs = $conn->prepare("
    SELECT m.id, m.tipo, m.monto, m.descripcion, m.fecha, c.nombre AS categoria_nombre
    FROM movimientos m
    INNER JOIN categorias c ON m.categoria_id = c.id
    WHERE m.usuario_id = ?
    ORDER BY m.fecha DESC, m.id DESC
");
$stmtMovs->bind_param("i", $usuario_id);
$stmtMovs->execute();
$resMovs = $stmtMovs->get_result();
while ($fila = $resMovs->fetch_assoc()) {
    $movimientos[] = $fila;
    if ($fila['tipo'] === 'ingreso') {
        $totalIngresos += (float)$fila['monto'];
    } else {
        $totalEgresos += (float)$fila['monto'];
    }
}
$stmtMovs->close();

$balance = $totalIngresos - $totalEgresos;

require_once 'partes/header.php';
?>

<section class="tarjeta">
    <div class="encabezado-seccion">
        <div>
            <h1>Movimientos</h1>
            <p class="subtitulo">Registra y controla tus ingresos y gastos diarios.</p>
        </div>
    </div>

    <div class="resumen-grid">
        <div class="stat-card">
            <div class="stat-label">Ingresos</div>
            <div class="stat-valor texto-ingreso">$<?= number_format($totalIngresos, 2) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Egresos</div>
            <div class="stat-valor texto-egreso">$<?= number_format($totalEgresos, 2) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Saldo actual</div>
            <div class="stat-valor <?= $balance >= 0 ? 'texto-ingreso' : 'texto-egreso' ?>">
                $<?= number_format($balance, 2) ?>
            </div>
        </div>
    </div>

    <?php if ($mensaje !== ''): ?>
        <div class="alerta-exito"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alerta-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php" class="form-movimientos">
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id" value="<?= $editando ? (int)$editando['id'] : 0 ?>">

        <div class="campo">
            <label for="categoria_id">Categoría</label>
            <select id="categoria_id" name="categoria_id" required>
                <option value="">Selecciona...</option>
                <?php foreach ($categorias as $cat): ?>
                    <option
                        value="<?= (int)$cat['id'] ?>"
                        <?= ($editando && (int)$editando['categoria_id'] === (int)$cat['id']) ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($cat['nombre']) ?> (<?= $cat['tipo'] === 'ingreso' ? 'Ingreso' : 'Egreso' ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="monto">Monto ($)</label>
            <input
                type="number"
                id="monto"
                name="monto"
                step="0.01"
                min="0.01"
                max="99999999.99"
                required
                placeholder="0.00"
                value="<?= $editando ? htmlspecialchars($editando['monto']) : '' ?>"
            >
        </div>

        <div class="campo">
            <label for="fecha">Fecha</label>
            <input
                type="date"
                id="fecha"
                name="fecha"
                required
                value="<?= $editando ? htmlspecialchars($editando['fecha']) : date('Y-m-d') ?>"
            >
        </div>

        <div class="campo">
            <label for="descripcion">Descripción</label>
            <input
                type="text"
                id="descripcion"
                name="descripcion"
                maxlength="255"
                required
                placeholder="Ej. Súper semanal, Quincena..."
                value="<?= $editando ? htmlspecialchars($editando['descripcion']) : '' ?>"
            >
        </div>

        <div class="acciones-form">
            <button type="submit" class="btn btn-primario">
                <?= $editando ? 'Guardar' : 'Registrar' ?>
            </button>
            <?php if ($editando): ?>
                <a href="index.php" class="btn btn-secundario">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="tabla-contenedor">
        <table class="tabla">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Descripción</th>
                    <th>Categoría</th>
                    <th>Tipo</th>
                    <th>Monto</th>
                    <th style="width: 175px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($movimientos)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--texto-sec); padding: 1.5rem;">
                            Aún no has registrado ningún movimiento.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($movimientos as $mov): ?>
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
                                <div class="acciones-form">
                                    <a href="index.php?editar=<?= (int)$mov['id'] ?>" class="btn btn-secundario btn-sm">Editar</a>
                                    <form method="POST" action="index.php" onsubmit="return confirm('¿Eliminar este movimiento?');">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?= (int)$mov['id'] ?>">
                                        <button type="submit" class="btn btn-peligro btn-sm">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once 'partes/footer.php'; ?>