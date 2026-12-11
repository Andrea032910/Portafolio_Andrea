<?php
// Datos que permiten conectarse a la base de datos local de Laragon.
$host = "localhost";
$user = "root";
$pass = "";
$db = "roles";

// Abre la conexión que usan el registro, el inicio de sesión y el panel.
$conexion = mysqli_connect($host, $user, $pass, $db);

// Si no hay conexión, se detiene la página porque las operaciones necesitan MySQL.
if (!$conexion) {
    die("Error de conexion: " . mysqli_connect_error());
}

// Usa UTF-8 para guardar y leer correctamente nombres y textos con acentos.
mysqli_set_charset($conexion, "utf8mb4");
?>