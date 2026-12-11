<?php
// Abre la sesión para saber si la persona ya se autenticó.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Evita pedir las credenciales de nuevo si ya hay una sesion activa.
if (!empty($_SESSION["usuario_id"]) || !empty($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

// Recibe el mensaje que validar.php envia cuando el acceso falla.
$error = $_GET["error"] ?? "";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <!-- Configuración de idioma, adaptación a móvil y título de la página. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | Portafolio</title>
    <link rel="stylesheet" href="CSS/style.css">
    <style>
        /* Centra el formulario y mantiene el fondo del diseño del portafolio. */
        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 20px;
            background: linear-gradient(135deg, #fff8fc, #f8eafa, #fceaf3);
            color: #493447;
            font-family: "Trebuchet MS", "Segoe UI", sans-serif;
        }

        /* Tarjeta que contiene el acceso. */
        .login-box {
            width: 100%;
            max-width: 430px;
            padding: 32px;
            border: 1px solid #efd6ec;
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 18px 55px rgba(48, 27, 49, 0.18);
        }

        /* Estilos de los campos y sus etiquetas. */
        .login-box h1 {
            margin-bottom: 22px;
            color: #74366f;
            font-size: 1.65rem;
            text-align: center;
        }

        .login-box label {
            display: block;
            margin-bottom: 6px;
            color: #512366;
            font-weight: 600;
        }

        .login-box input {
            display: block;
            width: 100%;
            margin-bottom: 15px;
            padding: 11px 13px;
            border: 1px solid #d9c6d9;
            border-radius: 9px;
            font: inherit;
        }

        /* Botón para enviar las credenciales. */
        .login-box button {
            width: 100%;
            padding: 12px;
            border: 0;
            border-radius: 10px;
            background: #8b3a7d;
            color: #fff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        /* Mensajes de error y enlace para volver al portafolio. */
        .login-box p {
            margin-bottom: 16px;
            color: #a12646;
        }

        .login-box .back-link {
            display: block;
            margin-top: 18px;
            color: #74366f;
            text-align: center;
        }
    </style>
</head>
<body>
    <main class="login-box">
        <h1>Iniciar sesión</h1>
        <!-- Muestra el error escapado para que el texto de la URL no se interprete como HTML. -->
        <?php if ($error !== ""): ?>
            <p><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></p>
        <?php endif; ?>
        <!-- Envía el usuario y la contraseña a validar.php. -->
        <form action="validar.php" method="POST">
            <label for="usuario">Usuario o correo electrónico</label>
            <input type="text" id="usuario" name="usuario" autocomplete="username" required>
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>
            <button type="submit">Entrar</button>
        </form>
        <a class="back-link" href="index.php">Volver al portafolio</a>
    </main>
</body>
</html>
