<?php
// Cierra por completo la sesión y luego vuelve al índice, que pedirá autenticación de nuevo.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Elimina todos los datos guardados en la sesión actual.
$_SESSION = [];

// Borra también la cookie del navegador que identifica esa sesión.
if (ini_get("session.use_cookies")) {
    $cookie = session_get_cookie_params();
    setcookie(
        session_name(),
        "",
        time() - 42000,
        $cookie["path"],
        $cookie["domain"],
        $cookie["secure"],
        $cookie["httponly"]
    );
}

// Invalida la sesión en el servidor.
session_destroy();
// Evita que el navegador muestre desde caché páginas privadas visitadas antes de salir.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");
// El índice detecta que ya no hay sesión y muestra el formulario de acceso.
header("Location: index.php");
exit;