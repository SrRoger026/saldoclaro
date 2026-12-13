<?php
// Copia este archivo como conexion.php y coloca tus credenciales reales
$host = 'localhost';
$usuario = 'root';
$password = 'tu_password_aqui';
$base_datos = 'saldoclaro';

$conn = new mysqli($host, $usuario, $password, $base_datos);

if ($conn->connect_error) {
    die('Error de conexión a la base de datos: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4');