<?php
// El panel requiere una sesión para saber qué cuenta está solicitando la página.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Evita que el navegador restaure desde caché el panel después de cerrar sesión.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Carga la conexión MySQLi compartida con el inicio de sesión y el registro.
require_once "db.php";

// Un ID de sesión y el rol 1 son necesarios para ver o modificar la lista de cuentas.
$rol_sesion = (int)($_SESSION["id_rol"] ?? $_SESSION["rol"] ?? 0);
$sesion_activa = !empty($_SESSION["usuario_id"]) || !empty($_SESSION["id_usuario"]);
$es_admin = $sesion_activa && ($rol_sesion === 1);

if (!$es_admin) {
    // Si no es administrador, regresa al índice sin ejecutar ninguna acción del panel.
    header("Location: index.php");
    exit;
}

// El panel muestra cinco cuentas por página; el número llega por URL o por formulario.
$registros_por_pagina = 5;
$pagina = max(1, (int)($_POST["pagina"] ?? $_GET["pagina"] ?? 1));

/* Cambia entre activo e inactivo cuando el administrador mueve el switch de una cuenta. */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["toggle_id"])) {
    $id_toggle = (int)$_POST["toggle_id"];
    // Si el checkbox viene marcado es 1 (Activo); si no, es 0 (Inactivo)
    $nuevo_estado = isset($_POST["estado_check"]) ? 1 : 0;

    if ($id_toggle > 0) {
        // Actualiza únicamente la cuenta cuyo ID llegó desde el switch.
        $stmt = $conexion->prepare("UPDATE usuario SET Estado = ? WHERE id = ?");
        $stmt->bind_param("ii", $nuevo_estado, $id_toggle);
        $stmt->execute();
    }

    header("Location: admin.php?pagina=" . $pagina);
    exit;
}

/* Elimina la cuenta indicada por el enlace de acción del panel. */
if (isset($_GET["eliminar"])) {
    $id_eliminar = (int)$_GET["eliminar"];

    if ($id_eliminar > 0) {
        // La consulta preparada trata el ID como dato, no como parte del SQL.
        $stmt = $conexion->prepare("DELETE FROM usuario WHERE id = ?");
        $stmt->bind_param("i", $id_eliminar);
        $stmt->execute();
    }

    header("Location: admin.php?pagina=" . $pagina);
    exit;
}

/* Guarda el formulario de edición; la contraseña es opcional para conservar la actual. */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["guardar_edicion"])) {
    $id_editar = (int)$_POST["id"];
    $nombre = trim($_POST["nombre"] ?? "");
    $usuario = trim($_POST["usuario"] ?? "");
    $password = $_POST["password"] ?? "";
    $id_rol = (int)($_POST["id_rol"] ?? 2);
    $estado = (int)($_POST["estado"] ?? 1);

    if ($id_editar > 0) {
        if ($password !== "" && strlen($password) < 8) {
            // Si se escribió una contraseña nueva, conserva la regla mínima del registro.
            header("Location: admin.php?pagina=" . $pagina . "&error=" . urlencode("La nueva contraseña debe tener mínimo 8 caracteres"));
            exit;
        }

        if ($password !== "") {
            // Protege la nueva contraseña antes de guardarla en la base de datos.
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conexion->prepare("UPDATE usuario SET Nombre = ?, Usuario = ?, Password = ?, id_rol = ?, Estado = ? WHERE id = ?");
            $stmt->bind_param("sssiii", $nombre, $usuario, $password_hash, $id_rol, $estado, $id_editar);
        } else {
            // Si el campo de contraseña está vacío, actualiza el resto sin tocarla.
            $stmt = $conexion->prepare("UPDATE usuario SET Nombre = ?, Usuario = ?, id_rol = ?, Estado = ? WHERE id = ?");
            $stmt->bind_param("ssiii", $nombre, $usuario, $id_rol, $estado, $id_editar);
        }
        $stmt->execute();
    }

    header("Location: admin.php?pagina=" . $pagina);
    exit;
}

/* Si se eligió Editar, carga los datos de esa cuenta en el formulario. */
$usuario_editar = null;
if (isset($_GET["editar"])) {
    $id_editar = (int)$_GET["editar"];

    if ($id_editar > 0) {
        $stmt = $conexion->prepare("SELECT id, Nombre, Usuario, id_rol, Estado FROM usuario WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id_editar);
        $stmt->execute();
        $res_edit = $stmt->get_result();
        $usuario_editar = $res_edit ? $res_edit->fetch_assoc() : null;
    }
}

/* Calcula el total de cuentas y obtiene solamente las filas de la página elegida. */
$resultado_total = $conexion->query("SELECT COUNT(*) AS total FROM usuario");
$total_usuarios = (int)$resultado_total->fetch_assoc()["total"];
$total_paginas = max(1, (int)ceil($total_usuarios / $registros_por_pagina));
$pagina = min($pagina, $total_paginas);
// OFFSET le dice a MySQL cuántas filas anteriores debe saltar para esta página.
$offset = ($pagina - 1) * $registros_por_pagina;

$stmt = $conexion->prepare(
    "SELECT id, Nombre, Usuario, id_rol, Estado FROM usuario ORDER BY id ASC LIMIT ? OFFSET ?"
);
$stmt->bind_param("ii", $registros_por_pagina, $offset);
$stmt->execute();
$resultado = $stmt->get_result();
// Estos valores se muestran debajo de la tabla para indicar el rango visible.
$primer_registro = $total_usuarios > 0 ? $offset + 1 : 0;
$ultimo_registro = min($offset + $registros_por_pagina, $total_usuarios);
$primera_pagina_visible = max(1, $pagina - 2);
$ultima_pagina_visible = min($total_paginas, $pagina + 2);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel</title>
    <style>
        /* Estilos propios del panel: fondo, botones, formulario de edición, tabla y paginación. */
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            padding: 24px;
            background: linear-gradient(135deg, #fdf2f8 0%, #f5ebff 55%, #fce7f3 100%);
            min-height: 100vh;
            color: #3b1d4a;
        }

        h2 {
            text-align: center;
            letter-spacing: 1px;
            color: #6b2166;
            margin: 0 0 18px;
        }

        .barra-usuarios {
            max-width: 1100px;
            margin: 0 auto 12px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn-volver,
        .btn-nuevo {
            display: inline-block;
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: bold;
            text-decoration: none;
        }

        .btn-volver {
            border: 1px solid #8b3a7d;
            background: #fff;
            color: #8b3a7d;
        }

        .btn-nuevo {
            background: #8b3a7d;
            color: #fff;
        }

        .btn-volver:hover {
            background: #f7eaf5;
        }

        .btn-nuevo:hover {
            background: #6f2d64;
        }

        .mensaje-error {
            max-width: 1100px;
            margin: 0 auto 12px;
            padding: 10px 14px;
            border-radius: 8px;
            background: #fff0f2;
            color: #9e2438;
            text-align: center;
        }

        .nota-seguridad {
            max-width: 1100px;
            margin: 0 auto 10px;
            color: #6d5a72;
            font-size: 13px;
        }

        /* El contenedor permite desplazar la tabla horizontalmente en pantallas pequeñas. */
        .tabla-contenedor {
            max-width: 1100px;
            margin: 0 auto;
            padding: 8px;
            overflow-x: auto;
            border: 1px solid #ead3e8;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.9);
            box-shadow: 0 8px 22px rgba(81, 35, 102, 0.1);
        }

        /* La barra separa el resumen de filas de los botones de página. */
        .paginacion {
            max-width: 1100px;
            margin: 14px auto 0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .paginacion-info {
            color: #6d5a72;
            font-size: 13px;
        }

        .paginacion-controles {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .paginacion-controles a,
        .paginacion-controles span {
            min-width: 36px;
            padding: 8px 10px;
            border: 1px solid #e4c5df;
            border-radius: 8px;
            background: #fff;
            color: #6b2166;
            text-align: center;
            text-decoration: none;
            font-size: 13px;
        }

        .paginacion-controles a:hover {
            background: #f7eaf5;
        }

        .paginacion-controles .pagina-actual {
            border-color: #8b3a7d;
            background: #8b3a7d;
            color: #fff;
            font-weight: bold;
        }

        .paginacion-controles .pagina-deshabilitada {
            color: #b7a9b9;
            background: #f6f2f6;
        }

        /* Caja del formulario que aparece al elegir editar una cuenta. */
        .caja-editar {
            max-width: 420px;
            margin: 0 auto 24px auto;
            background-color: rgba(255, 255, 255, 0.94);
            border: 2px solid #e7b8dc;
            border-radius: 12px;
            padding: 20px;
        }

        .caja-editar h3 {
            margin: 0 0 14px 0;
            color: #6b2166;
            text-align: center;
        }

        .caja-editar label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #6b2166;
            font-size: 14px;
        }

        .caja-editar input,
        .caja-editar select {
            width: 100%;
            padding: 8px 10px;
            margin-bottom: 12px;
            border-radius: 8px;
            border: 1px solid #d8a2cc;
        }

        .btn-guardar,
        .btn-cancelar {
            box-sizing: border-box;
            width: 100%;
            padding: 10px;
            min-height: 38px;
            font-size: 13px;
            line-height: 16px;
        }

        .btn-guardar {
            border: none;
            border-radius: 8px;
            background-color: #8b3a7d;
            color: #ffffff;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-cancelar {
            display: block;
            margin: 8px 0 0;
            border: 1px solid #8b3a7d;
            border-radius: 8px;
            background: #fff;
            color: #8b3a7d;
            font-weight: bold;
            text-align: center;
            text-decoration: none;
        }

        .btn-cancelar:hover {
            background: #f7eaf5;
        }

        /* Tabla con la información básica y las acciones para cada cuenta. */
        table {
            width: 100%;
            min-width: 760px;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 14px;
        }

        th {
            background-color: #8b3a7d;
            color: #ffffff;
            font-weight: 600;
            padding: 10px 8px;
            text-align: center;
            border: 1px solid #8b3a7d;
        }

        td {
            background-color: rgba(255, 255, 255, 0.88);
            color: #3b1d4a;
            padding: 9px 8px;
            border: 1px solid #f0cde6;
            text-align: center;
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        tbody tr:nth-child(even) td {
            background: #fcf6fc;
        }

        a.accion {
            display: inline-block;
            color: #6b2166;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
        }

        a.accion:hover {
            text-decoration: underline;
        }

        /* Switch visual para activar o desactivar una cuenta. */
        .estado-contenedor {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .form-switch {
            margin: 0;
            display: inline-flex;
            align-items: center;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 24px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #d8b4e2;
            transition: 0.25s;
            border-radius: 24px;
        }

        .slider::before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: #ffffff;
            transition: 0.25s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: #9d3b89;
        }

        input:checked + .slider::before {
            transform: translateX(20px);
        }

        .texto-estado {
            font-weight: 600;
            font-size: 13px;
            min-width: 56px;
            text-align: left;
        }

        @media (max-width: 600px) {
            /* Reduce los márgenes del panel para aprovechar el espacio de un celular. */
            body {
                padding: 14px;
            }

            .caja-editar {
                padding: 16px;
            }
        }
    </style>
</head>
<body>
    <!-- Título del panel y aviso de validación, si alguna acción devolvió un error. -->
    <h2>PANEL</h2>
    <?php if (!empty($_GET["error"])): ?>
        <p class="mensaje-error"><?= htmlspecialchars($_GET["error"]) ?></p>
    <?php endif; ?>
    <div class="barra-usuarios">
        <a class="btn-volver" href="index.php">← Volver al inicio</a>
        <a class="btn-nuevo" href="index.php?vista=registro#login-box">+ Nuevo usuario</a>
    </div>

    <!-- El formulario solo aparece después de seleccionar una cuenta para editar. -->
    <?php if ($usuario_editar): ?>
        <div class="caja-editar">
            <h3>Editar usuario #<?= htmlspecialchars((string)$usuario_editar["id"]) ?></h3>
            <form method="POST" action="admin.php">
                <input type="hidden" name="id" value="<?= (int)$usuario_editar["id"] ?>">
                <input type="hidden" name="pagina" value="<?= $pagina ?>">

                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars((string)$usuario_editar["Nombre"]) ?>" required>

                <label for="usuario">Usuario</label>
                <input type="text" id="usuario" name="usuario" value="<?= htmlspecialchars((string)$usuario_editar["Usuario"]) ?>" required>

                <label for="password">Nueva contraseña (opcional)</label>
                <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" placeholder="Déjala vacía para conservar la actual">

                <label for="id_rol">Rol</label>
                <select id="id_rol" name="id_rol">
                    <option value="1" <?= ((int)$usuario_editar["id_rol"] === 1) ? "selected" : "" ?>>Administrador</option>
                    <option value="2" <?= ((int)$usuario_editar["id_rol"] !== 1) ? "selected" : "" ?>>Usuario estándar</option>
                </select>

                <label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <option value="1" <?= ((int)$usuario_editar["Estado"] === 1) ? "selected" : "" ?>>Activo</option>
                    <option value="0" <?= ((int)$usuario_editar["Estado"] === 0) ? "selected" : "" ?>>Inactivo</option>
                </select>

                <button type="submit" name="guardar_edicion" class="btn-guardar">Guardar cambios</button>
                <a href="admin.php?pagina=<?= $pagina ?>" class="btn-cancelar">Cancelar</a>
            </form>
        </div>
    <?php endif; ?>

    <!-- Las contraseñas no se muestran; para cambiarlas hay que escribir una nueva. -->
    <p class="nota-seguridad">Las contraseñas se guardan protegidas y no se muestran. Puedes asignar una nueva al editar.</p>
    <!-- La tabla se llena desde la consulta paginada que se preparó arriba. -->
    <div class="tabla-contenedor">
        <!-- Cada fila representa una cuenta; la consulta de arriba limita cuántas se muestran. -->
        <table>
            <colgroup>
                <col style="width: 12%">
                <col style="width: 21%">
                <col style="width: 14%">
                <col style="width: 15%">
                <col style="width: 16%">
                <col style="width: 11%">
                <col style="width: 11%">
            </colgroup>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Usuario</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Editar</th>
                    <th>Eliminar</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($resultado && $resultado->num_rows > 0): ?>
                    <?php while ($fila = $resultado->fetch_assoc()): ?>
                        <?php
                        // Convierte los valores numéricos de rol y estado en etiquetas legibles.
                        $rol_texto = ((int)($fila["id_rol"] ?? 2) === 1) ? "Administrador" : "Usuario estándar";
                        $esta_activo = (int)($fila["Estado"] ?? 1) === 1;
                        $estado_texto = $esta_activo ? "Activo" : "Inactivo";
                        ?>
                        <tr>
                            <td><?= htmlspecialchars((string)$fila["id"]) ?></td>
                            <td><?= htmlspecialchars((string)$fila["Nombre"]) ?></td>
                            <td><?= htmlspecialchars((string)$fila["Usuario"]) ?></td>
                            <td><?= $rol_texto ?></td>
                            <td>
                                <div class="estado-contenedor">
                                    <!-- Al cambiar el switch, este formulario envía el nuevo estado al servidor. -->
                                    <form class="form-switch" method="POST" action="admin.php">
                                        <input type="hidden" name="toggle_id" value="<?= (int)$fila["id"] ?>">
                                        <input type="hidden" name="pagina" value="<?= $pagina ?>">
                                        <label class="switch" title="Cambiar estado de usuario">
                                            <input type="checkbox" name="estado_check" value="1" <?= $esta_activo ? "checked" : "" ?> onchange="this.form.submit()">
                                            <span class="slider"></span>
                                        </label>
                                    </form>
                                    <span class="texto-estado"><?= $estado_texto ?></span>
                                </div>
                            </td>
                            <!-- Editar carga el formulario superior; eliminar pide confirmación antes de borrar. -->
                            <td><a class="accion" href="admin.php?editar=<?= urlencode((string)$fila["id"]) ?>&pagina=<?= $pagina ?>">✏️ Editar</a></td>
                            <td><a class="accion" href="admin.php?eliminar=<?= urlencode((string)$fila["id"]) ?>&pagina=<?= $pagina ?>" onclick="return confirm('¿Deseas eliminar este usuario?');">🚫 Eliminar</a></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">No hay usuarios registrados.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <!-- Muestra el rango visible y permite saltar a otra página con flechas o números. -->
    <div class="paginacion">
        <span class="paginacion-info">
            Mostrando <?= $primer_registro ?>–<?= $ultimo_registro ?> de <?= $total_usuarios ?> usuarios
        </span>
        <nav class="paginacion-controles" aria-label="Paginación de usuarios">
            <?php if ($pagina > 1): ?>
                <a href="admin.php?pagina=1" aria-label="Primera página">&laquo;</a>
            <?php else: ?>
                <span class="pagina-deshabilitada" aria-disabled="true">&laquo;</span>
            <?php endif; ?>

            <?php // Dibuja únicamente los números cercanos a la página actual para mantener compacta la barra. ?>
            <?php for ($numero_pagina = $primera_pagina_visible; $numero_pagina <= $ultima_pagina_visible; $numero_pagina++): ?>
                <?php if ($numero_pagina === $pagina): ?>
                    <span class="pagina-actual" aria-current="page"><?= $numero_pagina ?></span>
                <?php else: ?>
                    <a href="admin.php?pagina=<?= $numero_pagina ?>"><?= $numero_pagina ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($pagina < $total_paginas): ?>
                <a href="admin.php?pagina=<?= $total_paginas ?>" aria-label="Última página">&raquo;</a>
            <?php else: ?>
                <span class="pagina-deshabilitada" aria-disabled="true">&raquo;</span>
            <?php endif; ?>
        </nav>
    </div>
    <script>
        // Si el navegador restaura esta página desde memoria, vuelve a cargarla y verifica la sesión.
        window.addEventListener("pageshow", function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
</body>
</html>