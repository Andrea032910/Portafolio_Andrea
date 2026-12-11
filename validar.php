<?php
// Procesa el formulario de acceso; los errores vuelven a login.php y el acceso correcto al índice.
ob_start();
session_start();
require_once "db.php";

// Lee el identificador que escribió la persona y la contraseña enviada por el formulario.
$acceso = trim($_POST["usuario"] ?? "");
$password = $_POST["password"] ?? "";

// No se consulta la base de datos si falta cualquiera de los dos datos.
if ($acceso === "" || $password === "") {
    header("Location: login.php?error=" . urlencode("Completa usuario y contraseña"));
    exit;
}

// Busca por usuario, nombre completo o correo; los signos ? reciben valores sin pegarlos al SQL.
$sql = "SELECT id, Nombre, Usuario, Email, Password, id_rol, Estado
        FROM usuario
        WHERE Usuario = ? OR Nombre = ? OR Email = ?
        LIMIT 1";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("sss", $acceso, $acceso, $acceso);
$stmt->execute();
$res = $stmt->get_result();

// Solo se acepta una cuenta encontrada; después se comprueba su contraseña.
if ($res && $res->num_rows === 1) {
    $fila = $res->fetch_assoc();

    // Acepta contraseñas protegidas con hash y mantiene compatibilidad con cuentas antiguas sin hash.
    $password_ok = ($password === $fila["Password"]) || password_verify($password, $fila["Password"]);

    if ($password_ok) {
        // Las cuentas inactivas existen, pero no pueden iniciar sesión.
        if ((int)($fila["Estado"] ?? 1) !== 1) {
            header("Location: login.php?error=" . urlencode("Tu usuario está inactivo"));
            exit;
        }

        // Cambia el identificador de sesión para que no se reutilice el anterior al autenticarse.
        session_regenerate_id(true);
        // Guarda los datos necesarios para reconocer al usuario y mostrar su rol en las páginas privadas.
        $_SESSION["usuario_id"] = $fila["id"];
        $_SESSION["id_usuario"] = $fila["id"];
        $_SESSION["usuario"]    = $fila["Usuario"];
        $_SESSION["nombre"]     = $fila["Nombre"];
        $_SESSION["nombre_usuario"] = $fila["Usuario"];
        $_SESSION["id_rol"]     = $fila["id_rol"];

        // Todos los roles llegan al portafolio; el administrador abre el panel desde su enlace.
        header("Location: index.php");
        exit;
    }
}

// Si no hubo coincidencia o la contraseña no fue correcta, vuelve al índice y muestra el error.
header("Location: login.php?error=" . urlencode("Usuario o contraseña incorrectos"));
exit;