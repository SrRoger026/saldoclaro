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
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim(mb_strtolower($_POST['correo'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = "Ingresa tu correo y contraseña.";
    } else {
        $stmt = $conn->prepare("SELECT id, nombre, password_hash FROM usuarios WHERE correo = ?");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $res = $stmt->get_result();
        $usuario = $res->fetch_assoc();
        $stmt->close();

        if ($usuario && password_verify($password, $usuario['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int)$usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            header('Location: index.php');
            exit;
        } else {
            $error = "Correo o contraseña incorrectos.";
        }
    }
}

require_once 'partes/header.php';
?>

<section class="tarjeta auth-card">
    <div class="encabezado-seccion">
        <div>
            <h1>Iniciar sesión</h1>
            <p class="subtitulo">Accede a tu cuenta de SaldoClaro.</p>
        </div>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alerta-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" class="auth-form">
        <div class="campo">
            <label for="correo">Correo electrónico</label>
            <input type="email" id="correo" name="correo" required value="<?= htmlspecialchars($correo) ?>">
        </div>

        <div class="campo">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit" class="btn btn-primario" style="width: 100%;">Entrar</button>
    </form>

    <p class="auth-pie">¿Aún no tienes cuenta? <a href="registro.php">Crea una aquí</a></p>
</section>

<?php require_once 'partes/footer.php'; ?>