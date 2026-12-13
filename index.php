<?php
require_once 'conexion.php';

$resultado = $conn->query("SHOW TABLES");
$num_tablas = $resultado ? $resultado->num_rows : 0;

require_once 'partes/header.php';
?>

<section class="tarjeta">
    <h1>Bienvenido a SaldoClaro</h1>
    <p>Entorno inicial preparado y conectado a MySQL.</p>
    <div class="alerta-exito">
        Conexión correcta · Tablas detectadas en la base de datos: <strong><?= $num_tablas ?></strong>
    </div>
</section>

<?php require_once 'partes/footer.php'; ?>