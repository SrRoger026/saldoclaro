<?php
if (!defined('ACCESO_PERMITIDO')) {
    http_response_code(403);
    exit('Acceso denegado');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}