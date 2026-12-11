<?php
// Recibe el formulario de registro, crea la cuenta y la deja con sesión iniciada.
ob_start();
session_start();
require_once "db.php";

// Recupera los campos enviados por el formulario; trim quita espacios al inicio y al final.
$nombre = trim($_POST["nombre"] ?? "");
$usuario = trim($_POST["usuario"] ?? "");
$correo = trim($_POST["correo"] ?? "");
$password = $_POST["password"] ?? "";
$confirmar = $_POST["confirmar_password"] ?? "";

// Devuelve a la vista de registro si falta algún dato obligatorio.
if ($nombre === "" || $usuario === "" || $correo === "" || $password === "" || $confirmar === "") {
    header("Location: index.php?vista=registro&error=" . urlencode("Completa todos los campos de registro"));
    exit;
}

// Exige una contraseña de ocho caracteres o más.
if (strlen($password) < 8) {
    header("Location: index.php?vista=registro&error=" . urlencode("La contraseña debe tener mínimo 8 dígitos"));
    exit;
}

// Evita guardar una cuenta si la confirmación no coincide con la contraseña.
if ($password !== $confirmar) {
    header("Location: index.php?vista=registro&error=" . urlencode("Las contraseñas no coinciden"));
    exit;
}

// Toda cuenta nueva comienza activa y con el rol estándar; solo un administrador puede cambiarlo.
$id_rol = 2;
$estado = 1;

// Guarda un hash, no la contraseña original, y usa una consulta preparada para insertar los datos.
$password_hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conexion->prepare("INSERT INTO usuario (Nombre, Usuario, Email, Password, id_rol, Estado) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssii", $nombre, $usuario, $correo, $password_hash, $id_rol, $estado);

if ($stmt->execute()) {
    // usuario.id se genera con AUTO_INCREMENT; insert_id obtiene ese valor para la nueva sesión.
    $usuario_id = (int)$conexion->insert_id;
    if ($usuario_id <= 0) {
        header("Location: login.php?error=" . urlencode("La cuenta se creó, pero no se pudo iniciar la sesión automáticamente"));
        exit;
    }

    // Inicia la sesión de la cuenta recién creada, igual que después de iniciar sesión.
    session_regenerate_id(true);
    $_SESSION["usuario_id"] = $usuario_id;
    $_SESSION["id_usuario"] = $usuario_id;
    $_SESSION["usuario"] = $usuario;
    $_SESSION["nombre_usuario"] = $usuario;
    $_SESSION["nombre"] = $nombre;
    $_SESSION["id_rol"] = $id_rol;

    // Al registrarse correctamente, entra al mismo índice privado que usa una cuenta existente.
    header("Location: index.php");
    exit;
} else {
    // Si MySQL no guardó el registro, vuelve a mostrar el formulario con un mensaje de error.
    header("Location: index.php?vista=registro&error=" . urlencode("No se pudo guardar el usuario"));
    exit;
}