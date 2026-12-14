<?php
define('ACCESO_PERMITIDO', true);
require_once 'partes/guardia.php';
require_once 'conexion.php';

$usuario_id = (int)$_SESSION['usuario_id'];
$mensaje = '';
$error = '';
$editando = null;

// Eliminar categoría (POST) - solo las creadas por el usuario autenticado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmtCheck = $conn->prepare("SELECT COUNT(*) FROM movimientos WHERE categoria_id = ?");
        $stmtCheck->bind_param("i", $id);
        $stmtCheck->execute();
        $stmtCheck->bind_result($totalMovs);
        $stmtCheck->fetch();
        $stmtCheck->close();

        if ($totalMovs > 0) {
            $error = "No puedes eliminar esta categoría porque tiene {$totalMovs} movimiento(s) registrado(s).";
        } else {
            $stmtDel = $conn->prepare("DELETE FROM categorias WHERE id = ? AND usuario_id = ?");
            $stmtDel->bind_param("ii", $id, $usuario_id);
            if ($stmtDel->execute() && $stmtDel->affected_rows > 0) {
                $mensaje = "Categoría eliminada correctamente.";
            } else {
                $error = "Solo puedes eliminar tus propias categorías personalizadas.";
            }
            $stmtDel->close();
        }
    }
}

// Guardar nueva o actualizar existente (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardar') {
    $id = (int)($_POST['id'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $tipo = $_POST['tipo'] ?? '';

    if ($nombre === '' || mb_strlen($nombre) > 60) {
        $error = "El nombre de la categoría es obligatorio (máximo 60 caracteres).";
    } elseif (!in_array($tipo, ['ingreso', 'egreso'], true)) {
        $error = "Selecciona un tipo válido (ingreso o egreso).";
    } else {
        if ($id > 0) {
            $stmtUpd = $conn->prepare("UPDATE categorias SET nombre = ?, tipo = ? WHERE id = ? AND usuario_id = ?");
            $stmtUpd->bind_param("ssii", $nombre, $tipo, $id, $usuario_id);
            if ($stmtUpd->execute() && $stmtUpd->affected_rows > 0) {
                $mensaje = "Categoría actualizada correctamente.";
            } else {
                $error = "No tienes permiso para editar esta categoría o no hubo cambios.";
            }
            $stmtUpd->close();
        } else {
            $stmtIns = $conn->prepare("INSERT INTO categorias (usuario_id, nombre, tipo) VALUES (?, ?, ?)");
            $stmtIns->bind_param("iss", $usuario_id, $nombre, $tipo);
            if ($stmtIns->execute()) {
                $mensaje = "Categoría agregada correctamente.";
            } else {
                $error = "Error al guardar la categoría.";
            }
            $stmtIns->close();
        }
    }
}

// Cargar datos si se pidió editar (?editar=ID) - solo si pertenece al usuario actual
if (isset($_GET['editar'])) {
    $idEditar = (int)$_GET['editar'];
    if ($idEditar > 0) {
        $stmtEdit = $conn->prepare("SELECT id, nombre, tipo FROM categorias WHERE id = ? AND usuario_id = ?");
        $stmtEdit->bind_param("ii", $idEditar, $usuario_id);
        $stmtEdit->execute();
        $resEdit = $stmtEdit->get_result();
        $editando = $resEdit->fetch_assoc();
        $stmtEdit->close();
    }
}

// Listar categorías base del sistema (NULL) + propias del usuario autenticado
$categorias = [];
$stmtList = $conn->prepare("SELECT id, usuario_id, nombre, tipo FROM categorias WHERE usuario_id IS NULL OR usuario_id = ? ORDER BY tipo ASC, nombre ASC");
$stmtList->bind_param("i", $usuario_id);
$stmtList->execute();
$res = $stmtList->get_result();
while ($fila = $res->fetch_assoc()) {
    $categorias[] = $fila;
}
$stmtList->close();

require_once 'partes/header.php';
?>

<section class="tarjeta">
    <div class="encabezado-seccion">
        <div>
            <h1>Categorías</h1>
            <p class="subtitulo">Organiza tus ingresos y egresos para clasificar cada movimiento.</p>
        </div>
    </div>

    <?php if ($mensaje !== ''): ?>
        <div class="alerta-exito"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alerta-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="categorias.php" class="form-grid">
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id" value="<?= $editando ? (int)$editando['id'] : 0 ?>">

        <div class="campo">
            <label for="nombre"><?= $editando ? 'Editar nombre de categoría' : 'Nueva categoría' ?></label>
            <input
                type="text"
                id="nombre"
                name="nombre"
                maxlength="60"
                required
                placeholder="Ej. Freelance, Gasolina, Salud..."
                value="<?= $editando ? htmlspecialchars($editando['nombre']) : '' ?>"
            >
        </div>

        <div class="campo">
            <label for="tipo">Tipo</label>
            <select id="tipo" name="tipo" required>
                <option value="egreso" <?= ($editando && $editando['tipo'] === 'egreso') ? 'selected' : '' ?>>Egreso (Gasto)</option>
                <option value="ingreso" <?= ($editando && $editando['tipo'] === 'ingreso') ? 'selected' : '' ?>>Ingreso</option>
            </select>
        </div>

        <div class="acciones-form">
            <button type="submit" class="btn btn-primario">
                <?= $editando ? 'Guardar cambios' : 'Agregar' ?>
            </button>
            <?php if ($editando): ?>
                <a href="categorias.php" class="btn btn-secundario">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="tabla-contenedor">
        <table class="tabla">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Tipo</th>
                    <th style="width: 190px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categorias)): ?>
                    <tr>
                        <td colspan="3" style="text-align: center; color: var(--texto-sec); padding: 1.5rem;">
                            No hay categorías registradas todavía.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categorias as $cat): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($cat['nombre']) ?></strong></td>
                            <td>
                                <?php if ($cat['tipo'] === 'ingreso'): ?>
                                    <span class="badge badge-ingreso">Ingreso</span>
                                <?php else: ?>
                                    <span class="badge badge-egreso">Egreso</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($cat['usuario_id'] !== null): ?>
                                    <div class="acciones-form">
                                        <a href="categorias.php?editar=<?= (int)$cat['id'] ?>" class="btn btn-secundario btn-sm">Editar</a>
                                        <form method="POST" action="categorias.php" onsubmit="return confirm('¿Eliminar la categoría «<?= htmlspecialchars($cat['nombre'], ENT_QUOTES) ?>»?');">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                                            <button type="submit" class="btn btn-peligro btn-sm">Eliminar</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span style="font-size: 0.82rem; color: var(--texto-sec);">Base del sistema</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once 'partes/footer.php'; ?>