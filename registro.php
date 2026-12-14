<?php
define('ACCESO_PERMITIDO', true);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!empty($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'conexion.php';

$error = '';
$nombre = '';
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim(mb_strtolower($_POST['correo'] ?? ''));
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($nombre === '' || mb_strlen($nombre) > 100) {
        $error = "Ingresa tu nombre (máximo 100 caracteres).";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 120) {
        $error = "Ingresa un correo electrónico válido.";
    } elseif (strlen($password) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres.";
    } elseif ($password !== $password2) {
        $error = "Las contraseñas no coinciden.";
    } else {
        // Verificar si el correo ya existe
        $stmtCheck = $conn->prepare("SELECT id FROM usuarios WHERE correo = ?");
        $stmtCheck->bind_param("s", $correo);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            $error = "Ese correo ya está registrado. Intenta iniciar sesión.";
            $stmtCheck->close();
        } else {
            $stmtCheck->close();
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmtIns = $conn->prepare("INSERT INTO usuarios (nombre, correo, password_hash) VALUES (?, ?, ?)");
            $stmtIns->bind_param("sss", $nombre, $correo, $hash);

            if ($stmtIns->execute()) {
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = (int)$stmtIns->insert_id;
                $_SESSION['usuario_nombre'] = $nombre;
                $stmtIns->close();
                header('Location: index.php');
                exit;
            } else {
                $error = "No se pudo crear la cuenta. Intenta de nuevo.";
                $stmtIns->close();
            }
        }
    }
}

require_once 'partes/header.php';
?>

<section class="tarjeta auth-card">
    <div class="encabezado-seccion">
        <div>
            <h1>Crear cuenta</h1>
            <p class="subtitulo">Regístrate para llevar el control privado de tus finanzas.</p>
        </div>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alerta-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="registro.php" class="auth-form">
        <div class="campo">
            <label for="nombre">Nombre completo</label>
            <input type="text" id="nombre" name="nombre" maxlength="100" required value="<?= htmlspecialchars($nombre) ?>">
        </div>

        <div class="campo">
            <label for="correo">Correo electrónico</label>
            <input type="email" id="correo" name="correo" maxlength="120" required value="<?= htmlspecialchars($correo) ?>">
        </div>

        <div class="campo">
            <label for="password">Contraseña (mínimo 6 caracteres)</label>
            <input type="password" id="password" name="password" minlength="6" required>
        </div>

        <div class="campo">
            <label for="password2">Confirmar contraseña</label>
            <input type="password" id="password2" name="password2" minlength="6" required>
        </div>

        <button type="submit" class="btn btn-primario" style="width: 100%;">Registrarme</button>
    </form>

    <p class="auth-pie">¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a></p>
</section>

<?php require_once 'partes/footer.php'; ?>