<?php
if (!defined('ACCESO_PERMITIDO')) {
    http_response_code(403);
    exit('Acceso denegado');
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$pagina_actual = basename($_SERVER['PHP_SELF']);
$logueado = !empty($_SESSION['usuario_id']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SaldoClaro · Control de gastos personales</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=3">
</head>
<body>
<header class="topbar">
    <div class="contenedor topbar-contenido">
        <a href="index.php" class="brand">Saldo<span>Claro</span></a>
        <nav class="nav">
            <?php if ($logueado): ?>
                <a href="index.php" class="<?= $pagina_actual === 'index.php' ? 'activo' : '' ?>">Movimientos</a>
                <a href="resumen.php" class="<?= $pagina_actual === 'resumen.php' ? 'activo' : '' ?>">Resumen</a>
                <a href="explorar.php" class="<?= $pagina_actual === 'explorar.php' ? 'activo' : '' ?>">Explorar</a>
                <a href="categorias.php" class="<?= $pagina_actual === 'categorias.php' ? 'activo' : '' ?>">Categorías</a>
                <span class="nav-usuario">Hola, <strong><?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario') ?></strong></span>
                <a href="logout.php" class="nav-salir">Salir</a>
            <?php else: ?>
                <a href="login.php" class="<?= $pagina_actual === 'login.php' ? 'activo' : '' ?>">Iniciar sesión</a>
                <a href="registro.php" class="<?= $pagina_actual === 'registro.php' ? 'activo' : '' ?>">Crear cuenta</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="contenedor">