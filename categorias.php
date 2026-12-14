<?php
require_once 'conexion.php';

$mensaje = '';
$error = '';
$editando = null;

// Eliminar categoría (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        // Verificar si tiene movimientos asociados
        $stmtCheck = $conn->prepare("SELECT COUNT(*) FROM movimientos WHERE categoria_id = ?");
        $stmtCheck->bind_param("i", $id);
        $stmtCheck->execute();
        $stmtCheck->bind_result($totalMovs);
        $stmtCheck->fetch();
        $stmtCheck->close();

        if ($totalMovs > 0) {
            $error = "No puedes eliminar esta categoría porque tiene {$totalMovs} movimiento(s) registrado(s).";
        } else {
            $stmtDel = $conn->prepare("DELETE FROM categorias WHERE id = ?");
            $stmtDel->bind_param("i", $id);
            if ($stmtDel->execute()) {
                $mensaje = "Categoría eliminada correctamente.";
            } else {
                $error = "No se pudo eliminar la categoría.";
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
            $stmtUpd = $conn->prepare("UPDATE categorias SET nombre = ?, tipo = ? WHERE id = ?");
            $stmtUpd->bind_param("ssi", $nombre, $tipo, $id);
            if ($stmtUpd->execute()) {
                $mensaje = "Categoría actualizada correctamente.";
            } else {
                $error = "Error al actualizar la categoría.";
            }
            $stmtUpd->close();
        } else {
            $stmtIns = $conn->prepare("INSERT INTO categorias (usuario_id, nombre, tipo) VALUES (NULL, ?, ?)");
            $stmtIns->bind_param("ss", $nombre, $tipo);
            if ($stmtIns->execute()) {
                $mensaje = "Categoría agregada correctamente.";
            } else {
                $error = "Error al guardar la categoría.";
            }
            $stmtIns->close();
        }
    }
}

// Cargar datos si se pidió editar (?editar=ID)
if (isset($_GET['editar'])) {
    $idEditar = (int)$_GET['editar'];
    if ($idEditar > 0) {
        $stmtEdit = $conn->prepare("SELECT id, nombre, tipo FROM categorias WHERE id = ?");
        $stmtEdit->bind_param("i", $idEditar);
        $stmtEdit->execute();
        $resEdit = $stmtEdit->get_result();
        $editando = $resEdit->fetch_assoc();
        $stmtEdit->close();
    }
}

// Listar todas las categorías ordenadas por tipo y nombre
$categorias = [];
$res = $conn->query("SELECT id, nombre, tipo FROM categorias ORDER BY tipo ASC, nombre ASC");
if ($res) {
    while ($fila = $res->fetch_assoc()) {
        $categorias[] = $fila;
    }
}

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
                                <div class="acciones-form">
                                    <a href="categorias.php?editar=<?= (int)$cat['id'] ?>" class="btn btn-secundario btn-sm">Editar</a>
                                    <form method="POST" action="categorias.php" onsubmit="return confirm('¿Eliminar la categoría «<?= htmlspecialchars($cat['nombre'], ENT_QUOTES) ?>»?');">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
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