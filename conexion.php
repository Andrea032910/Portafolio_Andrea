<?php
// Esta conexión PDO se conserva para páginas o pruebas que todavía la utilicen.
// La conexión principal del portafolio y del panel está en db.php (MySQLi).
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuración del servidor y de la base de datos local.
$host = "localhost";
$db = "roles";
$user = "root";
$pass = "";

try {
    // PDO lanza una excepción si ocurre un error al conectarse o consultar.
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

} catch (PDOException $e) {
    // El detalle se guarda en el registro del servidor y no se muestra al visitante.
    error_log($e->getMessage());
    exit("Error de conexión con el servidor.");
}

// Muestra una confirmación técnica solo si se abre este archivo directamente en el navegador.
if(basename($_SERVER["SCRIPT_FILENAME"]) === basename(__FILE__)) {
    echo "<h2>¡Bienvenido al servidor!</h2>";
    echo "<p>Conexión a la base de datos <b>" . htmlspecialchars($db) . "</b> establecida correctamente.</p>";
}
?>