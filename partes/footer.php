<?php
if (!defined('ACCESO_PERMITIDO')) {
    http_response_code(403);
    exit('Acceso denegado');
}
?>
</main>
<footer class="footer">
    <div class="contenedor">
        <p><strong>SaldoClaro</strong> · Control de gastos personales &copy; <?= date('Y') ?></p>
    </div>
</footer>
</body>
</html>