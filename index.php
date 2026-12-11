<?php
// Este es el punto de entrada del portafolio; la sesión habilita sus controles y descargas.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// La sesión conserva quién inició sesión mientras se navega entre páginas.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Se aceptan ambos nombres de ID porque el proyecto tuvo versiones anteriores con nombres de sesión distintos.
$sesion_activa = !empty($_SESSION['usuario_id']) || !empty($_SESSION['id_usuario']);
// El nombre corto (Usuario) es el que se muestra en el menú, no el nombre completo.
$nombre_sesion = $_SESSION['usuario'] ?? $_SESSION['nombre_usuario'] ?? $_SESSION['nombre'] ?? 'Usuario';
$rol_sesion = $_SESSION['id_rol'] ?? $_SESSION['rol'] ?? null;
// El rol 1 corresponde a administración; solo esa cuenta ve el enlace del panel.
$es_admin = $sesion_activa && ((int)$rol_sesion === 1);
// El texto del rol se convierte en una etiqueta entendible para mostrarla junto al usuario.
$rol_actual = $es_admin ? 'Administrador' : 'usuario_estandar';
// Los errores, avisos y enlaces de login/registro hacen que se abra la ventana de acceso.
$mostrar_acceso = !empty($_GET['error']) || !empty($_GET['ok']) || isset($_GET['vista']);

if ($sesion_activa) {
    // Se consulta el usuario vigente en la base de datos para no mostrar un nombre antiguo guardado en sesión.
    require_once __DIR__ . '/db.php';
    $usuario_id = (int)($_SESSION['usuario_id'] ?? $_SESSION['id_usuario'] ?? 0);

    if ($usuario_id > 0) {
        // La consulta preparada busca el nombre corto usando el ID de la sesión.
        $stmt_usuario = $conexion->prepare('SELECT Usuario FROM usuario WHERE id = ? LIMIT 1');
        $stmt_usuario->bind_param('i', $usuario_id);
        $stmt_usuario->execute();
        $resultado_usuario = $stmt_usuario->get_result();
        $usuario_sesion = $resultado_usuario ? $resultado_usuario->fetch_assoc() : null;

        if ($usuario_sesion) {
            $nombre_sesion = $usuario_sesion['Usuario'];
            $_SESSION['usuario'] = $nombre_sesion;
            $_SESSION['nombre_usuario'] = $nombre_sesion;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portafolio web</title>
    <!-- Carga la hoja visual del portafolio y la biblioteca de iconos usados en el menú y las tarjetas. -->
    <link rel="stylesheet" href="CSS/style.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        .auth-required main,
        .auth-required footer {
            pointer-events: none;
        }

        /* AJUSTES DEL PORTAFOLIO: afinan algunas secciones sin reemplazar la hoja principal CSS/style.css. */
        /* SOBRE MÍ: centra el contenido y usa el mismo ancho que el resto de las secciones. */
        .sobremi {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 60px 20px !important;
            text-align: center !important;
        }

        .sobre-encabezado {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            max-width: 1120px !important;
            margin: 0 auto 32px auto !important;
        }

        .sobre-encabezado h2 {
            font-size: 2.3rem !important;
            margin: 10px 0 !important;
        }

        .sobre-presentacion {
            max-width: 820px !important;
            font-size: 1.02rem !important;
            line-height: 1.6 !important;
            margin: 0 auto !important;
        }

        .materias-titulo {
            max-width: 1120px !important;
            margin: 0 auto 24px auto !important;
        }

        .materias-titulo h3 {
            font-size: 1.65rem !important;
            margin-bottom: 6px !important;
        }

        .materias-titulo p {
            font-size: 0.96rem !important;
        }

        /* Materias: distribuye las tres tarjetas en columnas del mismo tamaño. */
        .materias-contenedor {
            display: grid !important;
            grid-template-columns: repeat(3, 1fr) !important;
            gap: 24px !important;
            width: 100% !important;
            max-width: 1120px !important;
            margin: 0 auto !important;
        }

        .materia-card {
            width: 100% !important;
            max-width: 100% !important;
            padding: 26px 24px !important;
            text-align: left !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: flex-start !important;
        }

        .materia-card h4 {
            font-size: 1.12rem !important;
            margin: 14px 0 8px 0 !important;
        }

        .materia-card p {
            font-size: 0.92rem !important;
            line-height: 1.5 !important;
        }

        /* Navegación: mantiene el menú fijo y visible mientras se recorre el portafolio. */
        header, .navbar {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100% !important;
            z-index: 99999 !important;
            background-color: #ffffff !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08) !important;
        }

        /* Al usar un enlace del menú, deja espacio para que el encabezado no tape el título. */
        section {
            scroll-margin-top: 80px !important;
        }

        /* Actividades: centra la sección y las tarjetas de trabajos académicos. */
        #actividades {
            width: 100% !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            padding: 35px 20px !important;
        }

        #actividades > div:last-child,
        #actividades .actividades-contenedor,
        #actividades .proyectos-contenedor,
        #actividades .cards-container,
        #actividades .grid {
            display: grid !important;
            grid-template-columns: repeat(4, 1fr) !important;
            gap: 18px !important;
            width: 100% !important;
            max-width: 1120px !important;
            margin: 0 auto !important;
            padding: 0 !important;
            justify-content: center !important;
        }

        #actividades article,
        #actividades .card,
        #actividades .actividad-card,
        #actividades > div:last-child > div {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: space-between !important;
        }

        /* Mantiene las imágenes de actividades con proporción uniforme. */
        #actividades img {
            width: 100% !important;
            height: 155px !important;
            object-fit: cover !important;
            object-position: center !important;
            display: block !important;
        }

        /* Reduce el texto de las tarjetas para que títulos y acciones queden ordenados. */
        #actividades h3,
        #actividades h4 {
            font-size: 1rem !important;
            line-height: 1.25 !important;
            margin-bottom: 6px !important;
        }

        #actividades article p,
        #actividades .card p,
        #actividades .actividad-card p {
            font-size: 0.82rem !important;
            line-height: 1.35 !important;
            margin-bottom: 12px !important;
        }

        #actividades a,
        #actividades button {
            padding: 8px 12px !important;
            font-size: 0.82rem !important;
        }

        /* Inicio: asegura que la presentación principal cubra al menos el alto de la pantalla. */
        #inicio, .inicio, .hero {
            min-height: 100vh !important;
            box-sizing: border-box !important;
        }

        /* Contacto: aplica el mismo ancho y alineación a las variantes de nombre de esa sección. */
        section[id*="contact"],
        section[class*="contact"] {
            width: 100% !important;
            max-width: 100% !important;
            min-height: calc(100vh - 77px) !important;
            margin: 0 !important;
            padding: 30px 20px !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
        }

        /* Ajusta el tamaño del encabezado y la descripción de contacto. */
        section[id*="contact"] h2,
        section[class*="contact"] h2 {
            font-size: 1.9rem !important;
            margin: 4px 0 !important;
        }

        section[id*="contact"] > p,
        section[class*="contact"] > p {
            margin-bottom: 14px !important;
            font-size: 0.9rem !important;
        }

        /* Da espacio al contenedor del formulario para que no quede demasiado estrecho. */
        section[id*="contact"] div:has(> form),
        section[class*="contact"] div:has(> form),
        section[id*="contact"] > div:last-of-type,
        section[class*="contact"] > div:last-of-type {
            max-width: 900px !important;
            width: 100% !important;
            padding: 20px 28px !important;
            margin: 0 auto !important;
        }

        /* Hace más compactos los campos del formulario de contacto. */
        section[id*="contact"] form input,
        section[class*="contact"] form input {
            padding: 7px 12px !important;
            margin-bottom: 8px !important;
            font-size: 0.85rem !important;
        }

        section[id*="contact"] form textarea,
        section[class*="contact"] form textarea {
            height: 60px !important;
            min-height: 60px !important;
            padding: 7px 12px !important;
            margin-bottom: 10px !important;
            font-size: 0.85rem !important;
        }

        section[id*="contact"] form label,
        section[class*="contact"] form label {
            font-size: 0.82rem !important;
            margin-bottom: 2px !important;
        }

        section[id*="contact"] form button,
        section[class*="contact"] form button,
        section[id*="contact"] form input[type="submit"] {
            padding: 9px 18px !important;
            font-size: 0.88rem !important;
        }

        /* Mapa del pie de página: ocupa el ancho disponible con una altura controlada. */
        .footer-mapa iframe {
            display: block;
            width: 100%;
            height: 160px;
            border: 0;
            border-radius: 12px;
        }

        /* Fondo oscuro que cubre el sitio cuando se abre el formulario de acceso o registro. */
        .auth-overlay {
            position: fixed;
            inset: 0;
            z-index: 100000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow-y: auto;
            background: rgba(48, 27, 49, 0.62);
            backdrop-filter: blur(5px);
        }

        .auth-overlay[hidden] {
            display: none !important;
        }

        /* Tarjeta central compartida por el formulario de inicio de sesión y el de registro. */
        .login-box {
            position: relative;
            width: 100%;
            max-width: 430px;
            max-height: calc(100vh - 40px);
            overflow-y: auto;
            padding: 32px;
            border: 1px solid #efd6ec;
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 18px 55px rgba(48, 27, 49, 0.25);
            color: #493447;
        }

        .login-box h2 {
            margin: 0 36px 22px 0;
            color: #74366f;
            font-size: 1.65rem;
            text-align: center;
        }

        .login-box label {
            display: block;
            margin: 0 0 6px;
            color: #512366;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .login-box input[type="text"],
        .login-box input[type="email"],
        .login-box input[type="password"] {
            display: block;
            width: 100%;
            margin: 0 0 15px;
            padding: 11px 13px;
            border: 1px solid #e6d5e7;
            border-radius: 10px;
            background: #fff;
            color: #493447;
            font: inherit;
        }

        .login-box input:focus {
            outline: 2px solid rgba(201, 75, 150, 0.22);
            border-color: #c94b96;
        }

        .login-box button[type="submit"] {
            width: 100%;
            padding: 12px;
            border: 0;
            border-radius: 10px;
            background: linear-gradient(135deg, #8b3a7d, #c94b96);
            color: #fff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        .login-box button[type="submit"]:hover {
            filter: brightness(0.94);
        }

        /* Botón de cierre visible solo cuando ya hay una sesión iniciada. */
        .auth-close {
            position: absolute;
            top: 14px;
            right: 16px;
            width: 36px;
            height: 36px;
            border: 0;
            border-radius: 50%;
            background: #f8eef7;
            color: #74366f;
            font-size: 1.4rem;
            cursor: pointer;
        }

        /* Mensajes breves para explicar errores de acceso o confirmar acciones. */
        .error-msg,
        .ok-msg {
            margin: 0 0 16px;
            padding: 10px 12px;
            border-radius: 9px;
            font-size: 0.9rem;
            text-align: center;
        }

        .error-msg {
            background: #fff0f2;
            color: #9e2438;
        }

        .ok-msg {
            background: #edf9f0;
            color: #24633b;
        }

        .cambiar-vista {
            margin-top: 18px;
            color: #665466;
            font-size: 0.9rem;
            text-align: center;
        }

        .login-box .cambiar-vista button {
            display: inline;
            width: auto;
            padding: 0;
            border: 0;
            background: transparent;
            color: #a33678;
            font: inherit;
            font-weight: 700;
            text-decoration: underline;
            cursor: pointer;
        }

        /* Esta clase permite alternar entre el formulario de inicio y el registro. */
        .oculto {
            display: none;
        }

        /* En teléfonos, reduce el espacio interior de la ventana para que quepa en pantalla. */
        @media (max-width: 480px) {
            .login-box {
                padding: 28px 22px;
            }
        }

        /* Las cuadrículas fijas del diseño de escritorio se reorganizan en tabletas. */
        @media (max-width: 950px) {
            .materias-contenedor {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }

            #actividades > div:last-child,
            #actividades .actividades-contenedor,
            #actividades .proyectos-contenedor,
            #actividades .cards-container,
            #actividades .grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
        }

        @media (max-width: 768px) {
            .navbar {
                height: 72px !important;
                padding: 0 18px !important;
            }

            .Logo {
                font-size: 1.3rem !important;
            }

            .Hamburguesa {
                display: flex !important;
                width: 44px !important;
                height: 44px !important;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 5px;
                border: 0 !important;
                border-radius: 10px;
                background: #57336c !important;
                z-index: 100001;
            }

            .Hamburguesa span {
                display: block;
                width: 22px;
                height: 2px;
                border-radius: 2px;
                background: #fff;
                transition: transform 0.2s ease, opacity 0.2s ease;
            }

            .Hamburguesa.active span:first-child {
                transform: translateY(7px) rotate(45deg);
            }

            .Hamburguesa.active span:nth-child(2) {
                opacity: 0;
            }

            .Hamburguesa.active span:last-child {
                transform: translateY(-7px) rotate(-45deg);
            }

            .navmenu {
                position: fixed !important;
                top: 72px !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                max-height: calc(100vh - 72px);
                max-height: calc(100dvh - 72px);
                overflow-y: auto;
                display: flex !important;
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 0 !important;
                padding: 10px 20px 20px !important;
                background: #fff !important;
                box-shadow: 0 12px 20px rgba(48, 27, 49, 0.16) !important;
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transform: translateY(-8px);
                transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s ease;
            }

            .navmenu.active {
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
                transform: translateY(0);
            }

            .navmenu > li {
                display: flex !important;
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 8px !important;
                width: 100%;
                padding: 8px 0;
                border-bottom: 1px solid #f0e5f1;
            }

            .navmenu li a {
                display: block;
                padding: 9px 8px !important;
                color: #57336c !important;
                text-align: center;
            }

            .navmenu .btn-auth {
                text-align: center;
            }

            #inicio,
            .inicio,
            .hero {
                min-height: auto !important;
                padding: 105px 20px 50px !important;
                gap: 28px !important;
                flex-direction: column !important;
                text-align: center;
                scroll-margin-top: 72px !important;
            }

            .inicio-contenido {
                width: 100% !important;
                max-width: 600px !important;
            }

            .inicio-texto {
                text-align: center !important;
                overflow-wrap: anywhere;
            }

            .inicio-foto {
                flex: 0 0 auto !important;
                width: min(62vw, 230px) !important;
                height: min(62vw, 230px) !important;
            }

            .sobremi,
            #actividades,
            .habilidades,
            section[id*="contact"],
            section[class*="contact"] {
                padding: 48px 18px !important;
                scroll-margin-top: 72px !important;
            }

            .materias-contenedor,
            #actividades > div:last-child,
            #actividades .actividades-contenedor,
            #actividades .proyectos-contenedor,
            #actividades .cards-container,
            #actividades .grid {
                grid-template-columns: minmax(0, 1fr) !important;
                gap: 18px !important;
            }

            .materia-card,
            #actividades article,
            #actividades .card,
            #actividades .actividad-card {
                min-width: 0 !important;
            }

            #actividades img {
                height: 180px !important;
            }

            .contactos-contenedor {
                grid-template-columns: minmax(0, 1fr) !important;
                width: 100% !important;
                padding: 0 !important;
                gap: 18px !important;
            }

            .contactos-info-tarjeta,
            .contactos-form-tarjeta {
                width: 100% !important;
                min-width: 0 !important;
                padding: 20px !important;
            }

            section[id*="contact"] form input,
            section[class*="contact"] form input,
            section[id*="contact"] form textarea,
            section[class*="contact"] form textarea {
                width: 100% !important;
                max-width: 100% !important;
            }

            .footer-contenedor {
                grid-template-columns: minmax(0, 1fr) !important;
                gap: 28px !important;
            }
        }

        @media (max-width: 400px) {
            .navbar {
                padding: 0 12px !important;
            }

            .sobremi,
            #actividades,
            .habilidades,
            section[id*="contact"],
            section[class*="contact"] {
                padding-right: 14px !important;
                padding-left: 14px !important;
            }

            .materia-card,
            .contactos-info-tarjeta,
            .contactos-form-tarjeta {
                padding: 17px !important;
            }
        }
    </style>
</head>
<body class="<?= $sesion_activa ? 'authenticated' : 'auth-required' ?>">
    <!-- El portafolio siempre se muestra; los enlaces de navegación requieren una sesión. -->
    <header class="navbar">
        <!-- El logo regresa visualmente al comienzo de la página. -->
        <a href="#" class="Logo">AV <span> Andrea</span> </a>
        <!-- Este botón abre o cierra el menú compacto en pantallas pequeñas. -->
        <button class="Hamburguesa" id="btn-hambur" type="button" aria-label="Abrir menú" aria-controls="nav-menu" aria-expanded="false">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <!-- Enlaces a las secciones y acciones disponibles para la cuenta autenticada. -->
        <ul class="navmenu" id="nav-menu">
            <?php if ($sesion_activa): ?>
            <li><a href="#inicio">Inicio</a></li>
            <li><a href="#sobremi">Sobre mi</a></li>
            <li><a href="#actividades">Actividades</a></li>
            <li><a href="#habilidades">Habilidades</a></li>
            <li><a href="#contactos">Contactos</a></li>
            <?php endif; ?>
            <!-- Muestra el nombre de la cuenta y, si tiene rol administrador, el enlace al panel. -->
            <?php if ($sesion_activa): ?>
            <li style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span class="btn-auth" style="cursor: default;">
                    <i class="bx bx-user"></i>
                    <?= htmlspecialchars((string)$nombre_sesion, ENT_QUOTES, 'UTF-8') ?>
                    (<?= htmlspecialchars($rol_actual) ?>)
                </span>
                <?php if ($es_admin): ?>
                    <a href="admin.php" style="background: #8b3a7d; color: #ffffff; padding: 6px 12px; border-radius: 8px; font-size: 13px; font-weight: bold; text-decoration: none;">
                        Panel
                    </a>
                <?php endif; ?>
                <a href="destruirsesion.php" style="color: #c94b96; font-size: 14px; font-weight: bold; text-decoration: none;">
                    Salir
                </a>
            </li>
            <?php else: ?>
            <li style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <a class="btn-auth" href="login.php">Iniciar sesión</a>
                <a class="btn-auth" href="#login-box" onclick="mostrarAcceso('registro')">Registrarme</a>
            </li>
            <?php endif; ?>
        </ul>
    </header>

    <!-- Contenido principal: cada sección tiene un ID que usa el menú para desplazarse hasta ella. -->
    <main <?= $sesion_activa ? '' : 'inert' ?>>
        <!-- Presentación, materias favoritas, actividades, habilidades y contacto. -->
        <section id="inicio" class="inicio">
           <!-- Presentación breve y enlaces a redes sociales. -->
           <div class="inicio-contenido">
            <p class="inicio-etiqueta">portafolio personal</p>
            <h1> Hola soy <span>Andrea</span></h1>
            <p class="inicio-texto">Soy estudiante de Ingenieria de Tecnologias de la información e innovacción digital y me interesa analisis y Diseño de Sotfware, Desarrollo de aplicaciones moviles y Topicos de Calidad para el Diseño de Sotfware
                en este espacio comparto mis proyecto, Actividades y todo lo que voy aprendiendo en el camino
            </p>
            <a href="./Evidencias/Curriculum.png" target="_blank" rel="noopener noreferrer" class="btn-inicio">
                <i class="bx bx-file"></i> CV
            </a>

            <!-- Redes sociales con iconos -->
            <div class="inicio-redes">
                <a href="https://www.instagram.com/andrea.vdgo" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                    <i class="bx bxl-instagram"></i>
                    <span>Instagram</span>
                </a>

                <a href="https://web.facebook.com/andrea.verdugo.18007218" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
                    <i class="bx bxl-facebook"></i>
                    <span>Facebook</span>
                </a>

                <a href="https://www.tiktok.com/@andyverdugo?_r=1&_t=ZS-9BDz8BUQMtx" target="_blank" rel="noopener noreferrer" aria-label="TikTok">
                    <i class="bx bxl-tiktok"></i>
                    <span>TikTok</span>
                </a>
            </div>
           </div>
           <!-- Foto principal del portafolio, ubicada junto a la presentación. -->
           <div class="inicio-foto">
            <img src="Imagenes/Foto Andrea.jpeg" alt=" Foto de Andrea" >
           </div>
        </section>

        <!-- Presentación personal y materias favoritas. -->
        <section id="sobremi" class="sobremi">
            <!-- Datos personales y una breve descripción de la estudiante. -->
            <div class="sobre-encabezado">
                <span class="sobre-etiqueta">
                    <i class="bx bx-heart"></i> UN POCO SOBRE MÍ
                </span>

                <h2>¡Conóceme <span>mejor!</span></h2>

                <p class="sobre-presentacion">
                    Mi nombre es <strong>Andrea Verdugo Rincón</strong>, actualmente
                    tengo 19 años y soy estudiante de la carrera de Ingeniería en
                    Tecnologías de la Información e Innovación Digital.
                    Me considero una persona responsable, creativa y con ganas
                    de aprender cosas nuevas. En mis tiempos libres me gusta
                    cocinar y hornear, porque disfruto preparar cosas deliciosas
                    y dejar volar mi creatividad.
                </p>
            </div>

            <!-- MATERIAS FAVORITAS -->
            <div class="materias-titulo">
                <h3>Mis materias <span>favoritas</span></h3>
                <p>Las áreas que más disfruto aprender durante mi carrera.</p>
            </div>

            <!-- Tarjetas de las tres materias favoritas; cada una tiene icono, número y descripción. -->
            <div class="materias-contenedor">
                <article class="materia-card materia-rosa">
                    <div class="materia-icono">
                        <i class="bx bx-code-alt"></i>
                    </div>
                    <span class="materia-numero">01</span>
                    <h4>Análisis y Desarrollo de Software</h4>
                    <p>
                        Me gusta porque aprendo a organizar ideas y planear
                        soluciones antes de desarrollar un programa.
                    </p>
                </article>

                <article class="materia-card materia-lila">
                    <div class="materia-icono">
                        <i class="bx bx-layer"></i>
                    </div>
                    <span class="materia-numero">02</span>
                    <h4>Topicos de Calidad y Diseño de Software</h4>
                    <p>
                        Me interesa porque puedo crear estructuras y diseños
                        que hagan que un programa funcione mejor.
                    </p>
                </article>

                <article class="materia-card materia-rosa">
                    <div class="materia-icono">
                        <i class="bx bx-mobile-alt"></i>
                    </div>
                    <span class="materia-numero">03</span>
                    <h4>Aplicaciones Móviles</h4>
                    <p>
                        Me gusta porque puedo aprender a crear aplicaciones
                        útiles y fáciles de utilizar en el celular.
                    </p>
                </article>
            </div>
        </section>

        <!-- Trabajos académicos con imágenes y enlaces para descargar evidencias. -->
        <section id="actividades" class="actividades">
            <div class="actividades-encabezado">
                <span class="actividades-etiqueta">
                    <i class="bx bx-book-heart"></i>
                    MI TRABAJO ACADÉMICO
                </span>

                <h2>Mis <span>actividades</span></h2>

                <p>
                    Conoce algunos de los proyectos, prácticas y trabajos
                    que he realizado durante mi formación académica.
                </p>
            </div>

            <!-- Cada tarjeta combina una imagen, una explicación y la descarga de su evidencia. -->
            <div class="actividades-grid">
                <article class="actividad-card">
                    <div class="actividad-imagen">
                        <img src="Imagenes/proyecto.integrador.jpg" alt="Proyecto Integrador">
                        <span class="actividad-numero">01</span>
                    </div>
                    <div class="actividad-info">
                        <span class="actividad-categoria">
                            <i class="bx bx-folder"></i> PROYECTOS
                        </span>
                        <h3>Proyecto Integrador</h3>
                        <p>
                            Proyectos donde integro los conocimientos adquiridos
                            en diferentes materias para desarrollar soluciones.
                        </p>
                        <a href="descargar.php?archivo=proyecto-integrador"
                           class="boton-descarga"
                           download="Proyecto-Integrador.pdf">
                            <i class="bx bx-download"></i>
                            Descargar evidencia
                        </a>
                    </div>
                </article>

                <article class="actividad-card">
                    <div class="actividad-imagen">
                        <img src="Imagenes/Desarrollomoviles.jpg" alt="Aplicaciones Móviles">
                        <span class="actividad-numero">02</span>
                    </div>
                    <div class="actividad-info">
                        <span class="actividad-categoria">
                            <i class="bx bx-mobile-alt"></i> DESARROLLO
                        </span>
                        <h3>Desarrollo de Aplicaciones Móviles</h3>
                        <p>
                            Prácticas y actividades relacionadas con el diseño
                            y desarrollo de aplicaciones para celulares.
                        </p>
                        <a href="descargar.php?archivo=aplicaciones-moviles"
                           class="boton-descarga"
                           download="Aplicaciones-Moviles.pdf">
                            <i class="bx bx-download"></i>
                            Descargar evidencia
                        </a>
                    </div>
                </article>

                <article class="actividad-card">
                    <div class="actividad-imagen">
                        <img src="Imagenes/image.png" alt="Sistemas Operativos">
                        <span class="actividad-numero">03</span>
                    </div>
                    <div class="actividad-info">
                        <span class="actividad-categoria">
                            <i class="bx bx-laptop"></i> TECNOLOGÍA
                        </span>
                        <h3>Sistemas Operativos</h3>
                        <p>
                            Actividades sobre el funcionamiento, características
                            y herramientas de los sistemas operativos.
                        </p>
                        <a href="descargar.php?archivo=sistemas-operativos"
                           class="boton-descarga"
                           download="Sistemas-Operativos.pdf">
                            <i class="bx bx-download"></i>
                            Descargar evidencia
                        </a>
                    </div>
                </article>

                <article class="actividad-card">
                    <div class="actividad-imagen">
                        <img src="Imagenes/desarrollo.sofware.jpg" alt="Análisis de Desarrollo de Software">
                        <span class="actividad-numero">04</span>
                    </div>
                    <div class="actividad-info">
                        <span class="actividad-categoria">
                            <i class="bx bx-code-alt"></i> INGENIERÍA DE SOFTWARE
                        </span>
                        <h3>Análisis y Diseño de Software</h3>
                        <p>
                            Diagramas, modelos y actividades para representar
                            la estructura y el funcionamiento de un sistema.
                        </p>
                        <a href="descargar.php?archivo=analisis-diseno-software"
                           class="boton-descarga"
                           download="Analisis-Diseno-Software.pdf">
                            <i class="bx bx-download"></i>
                            Descargar evidencia
                        </a>
                    </div>
                </article>
            </div>
        </section>

        <!-- Habilidades técnicas y personales representadas con porcentajes. -->
        <section id="habilidades" class="habilidades">
            <div class="habilidades-encabezado">
                <span class="habilidades-etiqueta">
                    <i class="bx bx-star"></i> CONOCIMIENTOS
                </span>
                <h2>Mis <span>Habilidades</span></h2>
                <p>
                    Conocimientos en desarrollo web, estructuración de bases de datos y habilidades blandas.
                </p>
            </div>

            <!-- Las dos primeras tarjetas muestran conocimientos técnicos mediante barras de progreso. -->
            <div class="habilidades-contenedor">
                <div class="habilidades-caja">
                    <h3>Desarrollo Web</h3>

                    <div class="barra-habilidad">
                        <div class="info-habilidad">
                            <span>HTML</span>
                            <span>50%</span>
                        </div>
                        <div class="barra-fondo">
                            <div class="barra-progreso html-progreso"></div>
                        </div>
                    </div>

                    <div class="barra-habilidad">
                        <div class="info-habilidad">
                            <span>CSS3</span>
                            <span>45%</span>
                        </div>
                        <div class="barra-fondo">
                            <div class="barra-progreso css-progreso"></div>
                        </div>
                    </div>

                    <div class="barra-habilidad">
                        <div class="info-habilidad">
                            <span>JavaScript Moderno</span>
                            <span>40%</span>
                        </div>
                        <div class="barra-fondo">
                            <div class="barra-progreso js-progreso"></div>
                        </div>
                    </div>
                </div>

                <div class="habilidades-caja">
                    <h3>Bases de Datos</h3>

                    <div class="barra-habilidad">
                        <div class="info-habilidad">
                            <span>SQL</span>
                            <span>60%</span>
                        </div>
                        <div class="barra-fondo">
                            <div class="barra-progreso sql-progreso"></div>
                        </div>
                    </div>

                    <div class="barra-habilidad">
                        <div class="info-habilidad">
                            <span>Modelo Relacional</span>
                            <span>75%</span>
                        </div>
                        <div class="barra-fondo">
                            <div class="barra-progreso mr-progreso"></div>
                        </div>
                    </div>

                    <div class="barra-habilidad">
                        <div class="info-habilidad">
                            <span>Modelo Entidad-Relación</span>
                            <span>70%</span>
                        </div>
                        <div class="barra-fondo">
                            <div class="barra-progreso mer-progreso"></div>
                        </div>
                    </div>
                </div>

                <!-- La tercera tarjeta enumera habilidades personales con iconos SVG y porcentajes. -->
                <div class="card">
                    <h2>Herramientas Blandas</h2>
                    <hr class="divider">

                    <ul class="soft-skills-list">
                        <li class="soft-skill-item">
                            <div class="skill-left">
                                <svg class="skill-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                </svg>
                                <span class="skill-text">Comunicación efectiva</span>
                            </div>
                            <span class="skill-badge">85%</span>
                        </li>

                        <li class="soft-skill-item">
                            <div class="skill-left">
                                <svg class="skill-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                                </svg>
                                <span class="skill-text">Resolución de problemas</span>
                            </div>
                            <span class="skill-badge">85%</span>
                        </li>

                        <li class="soft-skill-item">
                            <div class="skill-left">
                                <svg class="skill-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                                <span class="skill-text">Trabajo en equipo</span>
                            </div>
                            <span class="skill-badge">90%</span>
                        </li>

                        <li class="soft-skill-item">
                            <div class="skill-left">
                                <svg class="skill-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                                </svg>
                                <span class="skill-text">Liderazgo en proyectos</span>
                            </div>
                            <span class="skill-badge">80%</span>
                        </li>

                        <li class="soft-skill-item">
                            <div class="skill-left">
                                <svg class="skill-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M9 18h6"></path>
                                    <path d="M10 22h4"></path>
                                    <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1.3.5 2.6 1.5 3.5.8.8 1.3 1.5 1.5 2.5"></path>
                                </svg>
                                <span class="skill-text">Pensamiento crítico</span>
                            </div>
                            <span class="skill-badge">80%</span>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- Datos de contacto y formulario de mensaje. -->
        <section id="contactos" class="contactos">
            <div class="contactos-encabezado">
                <span class="contactos-etiqueta">
                    <i class="bx bx-heart"></i> ¡ME ENCANTARÍA CONOCERTE!
                </span>
                <h2>Contáctame</h2>
                <p>¿Tienes un proyecto en mente o quieres saludar? ¡Escríbeme!</p>
            </div>

            <!-- Columna izquierda: ubicación y medios para encontrar a Andrea. -->
            <div class="contactos-contenedor">
                <div class="contactos-info-tarjeta">
                    <h3>Ubicación</h3>

                    <div class="info-item">
                        <div class="icono-circulo"><i class='bx bx-map-pin'></i></div>
                        <p>Palmitas, Angostura, Sinaloa, México</p>
                    </div>

                    <div class="info-item">
                        <div class="icono-circulo"><i class='bx bx-envelope'></i></div>
                        <p>andreaaverdugo27@gmail.com</p>
                    </div>

                    <div class="info-item">
                        <div class="icono-circulo"><i class='bx bx-phone'></i></div>
                        <p>+52 (667) 359 6705</p>
                    </div>

                    <div class="redes-tarjeta">
                        <a href="https://web.facebook.com/andrea.verdugo.18007218" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class='bx bxl-facebook'></i></a>
                        <a href="https://www.tiktok.com/@andyverdugo?_r=1&_t=ZS-9BDz8BUQMtx" target="_blank" rel="noopener noreferrer" aria-label="TikTok"><i class='bx bxl-tiktok'></i></a>
                        <a href="https://www.instagram.com/andrea.vdgo" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class='bx bxl-instagram'></i></a>
                    </div>
                </div>

                <!-- Columna derecha: formulario que envía el mensaje al servicio configurado. -->
                <div class="contactos-form-tarjeta">
                    <!-- Este formulario envía el mensaje al servicio Formspree indicado en action. -->
                    <form action="https://formspree.io/f/mqppozko" method="POST">
                        <div class="campo">
                            <label for="nombre">Nombre</label>
                            <input type="text" id="nombre" name="Nombre" placeholder="Tu nombre..." required>
                        </div>

                        <div class="campo">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="Correo" placeholder="tucorreo@email.com" required>
                        </div>

                        <div class="campo">
                            <label for="asunto">Asunto</label>
                            <input type="text" id="asunto" name="Asunto" placeholder="¿De qué trata tu mensaje?" required>
                        </div>

                        <div class="campo">
                            <label for="mensaje">Mensaje</label>
                            <textarea id="mensaje" name="Mensaje" rows="4" placeholder="Escribe tu mensaje aquí..." required></textarea>
                        </div>

                        <button type="submit" class="btn-enviar">Enviar</button>
                    </form>

                </div>
            </div>

            <div class="contactos-pie">
                <p><i class="bx bx-heart"></i> Gracias por visitar mi portafolio.</p>
            </div>
        </section>
    </main>

    <!-- Pie con redes sociales, autoría y mapa de ubicación. -->
    <footer class="footer" <?= $sesion_activa ? '' : 'inert' ?>>
        <div class="footer-contenedor">
            <!-- Grupo de enlaces a redes sociales. -->
            <div class="footer-columna">
                <h3>Redes Sociales</h3>
                <div class="footer-redes">
                    <a href="https://web.facebook.com/andrea.verdugo.18007218" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="bx bxl-facebook"></i></a>
                    <a href="https://www.instagram.com/andrea.vdgo" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="bx bxl-instagram"></i></a>
                    <a href="https://www.tiktok.com/@andyverdugo?_r=1&_t=ZS-9BDz8BUQMtx" target="_blank" rel="noopener noreferrer" aria-label="TikTok"><i class="bx bxl-tiktok"></i></a>
                </div>
            </div>

            <!-- Créditos del portafolio y año mostrado en el pie. -->
            <div class="footer-columna">
                <h3>Organización</h3>
                <p class="desarrollador-nombre" style="color: #512366 !important; font-weight: bold;">Andrea Verdugo</p>
                <p class="footer-anio" style="color: #616277 !important;">© 2026</p>
            </div>

            <!-- Mapa incrustado de la ubicación indicada en la sección de contacto. -->
            <div class="footer-columna footer-mapa">
                <h3>Ubicación</h3>
                <iframe
                    src="https://maps.google.com/maps?q=Palmitas%2C%20Angostura%2C%20Sinaloa%2C%20Mexico&z=13&output=embed"
                    title="Mapa de Palmitas, Angostura, Sinaloa"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen>
                </iframe>
            </div>
        </div>
    </footer>
    <!-- Se conserva la ventana para los formularios de registro y compatibilidad con enlaces anteriores. -->
    <div class="auth-overlay" id="auth-overlay" <?= $mostrar_acceso ? '' : 'hidden' ?>>
        <!-- role=dialog indica que esta tarjeta funciona como ventana sobre el contenido. -->
        <div class="login-box" id="login-box" role="dialog" aria-modal="true" aria-labelledby="auth-title">
            <?php if ($sesion_activa): ?>
            <button type="button" class="auth-close" aria-label="Cerrar" onclick="ocultarAcceso()">&times;</button>
            <?php endif; ?>
            <?php if (!empty($_GET["error"])): ?>
                <!-- htmlspecialchars evita que el mensaje de la URL se interprete como código HTML. -->
                <p class="error-msg"><?= htmlspecialchars($_GET["error"], ENT_QUOTES, "UTF-8") ?></p>
            <?php endif; ?>
            <?php if (!empty($_GET["ok"])): ?>
                <p class="ok-msg"><?= htmlspecialchars($_GET["ok"], ENT_QUOTES, "UTF-8") ?></p>
            <?php endif; ?>

            <!-- Formulario que envía las credenciales a validar.php. -->
            <div id="vista-login">
                <h2 id="auth-title">Iniciar sesión</h2>
                <!-- validar.php compara estos datos con una cuenta activa de la base de datos. -->
                <form action="validar.php" method="POST">
                    <label for="usuario">Usuario o correo electrónico</label>
                    <input type="text" id="usuario" name="usuario" autocomplete="username" required>
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                    <button type="submit">Entrar</button>
                </form>
                <div class="cambiar-vista">
                    ¿No tienes cuenta? <button type="button" onclick="mostrarRegistro()">Crear cuenta</button>
                </div>
            </div>

            <!-- Formulario que envía los datos de una cuenta nueva a guardar.php. -->
            <div id="vista-registro" class="oculto">
                <h2 id="register-title">Crear cuenta</h2>
                <!-- guardar.php revisa estos campos, protege la contraseña y crea la nueva cuenta. -->
                <form action="guardar.php" method="POST">
                    <label for="reg_nombre">Nombre completo</label>
                    <input type="text" id="reg_nombre" name="nombre" autocomplete="name" required>
                    <label for="reg_usuario">Nombre de usuario</label>
                    <input type="text" id="reg_usuario" name="usuario" autocomplete="username" required>
                    <label for="reg_correo">Correo electrónico</label>
                    <input type="email" id="reg_correo" name="correo" autocomplete="email" required>
                    <label for="reg_password">Contraseña (mínimo 8 caracteres)</label>
                    <input type="password" id="reg_password" name="password" minlength="8" autocomplete="new-password" required>
                    <label for="reg_confirmar">Confirmar contraseña</label>
                    <input type="password" id="reg_confirmar" name="confirmar_password" minlength="8" autocomplete="new-password" required>
                    <button type="submit">Registrarme</button>
                </form>
                <div class="cambiar-vista">
                    ¿Ya tienes cuenta? <a href="login.php">Iniciar sesión</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        const botonMenu = document.getElementById("btn-hambur");
        const menuNavegacion = document.getElementById("nav-menu");

        function cerrarMenu() {
            menuNavegacion.classList.remove("active");
            botonMenu.classList.remove("active");
            botonMenu.setAttribute("aria-expanded", "false");
            botonMenu.setAttribute("aria-label", "Abrir menú");
        }

        botonMenu.addEventListener("click", function () {
            const menuAbierto = menuNavegacion.classList.toggle("active");
            botonMenu.classList.toggle("active", menuAbierto);
            botonMenu.setAttribute("aria-expanded", String(menuAbierto));
            botonMenu.setAttribute("aria-label", menuAbierto ? "Cerrar menú" : "Abrir menú");
        });

        menuNavegacion.addEventListener("click", function (event) {
            if (event.target.closest("a")) {
                cerrarMenu();
            }
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape") {
                cerrarMenu();
            }
        });

        window.addEventListener("resize", function () {
            if (window.innerWidth > 768) {
                cerrarMenu();
            }
        });

        // Abre la ventana y muestra la vista solicitada: inicio de sesión o creación de cuenta.
        function mostrarAcceso(vista) {
            document.getElementById("auth-overlay").hidden = false;
            if (vista === "registro") {
                mostrarRegistro();
            } else {
                mostrarLogin();
            }
        }
        // Cierra la ventana para una sesión activa y limpia parámetros temporales de la dirección.
        function ocultarAcceso() {
            document.getElementById("auth-overlay").hidden = true;
            if (window.location.search || window.location.hash) {
                window.history.replaceState(null, "", window.location.pathname);
            }
        }
        // Oculta el login, muestra el registro y deja el cursor en el primer campo.
        function mostrarRegistro() {
            document.getElementById("vista-login").classList.add("oculto");
            document.getElementById("vista-registro").classList.remove("oculto");
            document.getElementById("reg_nombre").focus();
        }
        // Oculta el registro, muestra el login y deja el cursor en el campo de usuario.
        function mostrarLogin() {
            document.getElementById("vista-registro").classList.add("oculto");
            document.getElementById("vista-login").classList.remove("oculto");
            document.getElementById("usuario").focus();
        }
        // Permite cerrar la ventana haciendo clic fuera de la tarjeta, pero no si se requiere autenticación.
        document.getElementById("auth-overlay").addEventListener("click", function (event) {
            if (event.target === this && <?= $sesion_activa ? 'true' : 'false' ?>) {
                ocultarAcceso();
            }
        });
        // Escape también cierra la ventana solamente cuando la persona ya inició sesión.
        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && !document.getElementById("auth-overlay").hidden && <?= $sesion_activa ? 'true' : 'false' ?>) {
                ocultarAcceso();
            }
        });
        // Si un enlace pidió login o registro, abre esa vista al cargar el índice.
        const vistaInicial = new URLSearchParams(window.location.search).get("vista");
        if (vistaInicial === "registro" || vistaInicial === "login") {
            mostrarAcceso(vistaInicial);
        }

        const seccionHabilidades = document.getElementById("habilidades");
        const barrasHabilidades = document.querySelectorAll("#habilidades .barra-progreso");
        const iniciarAnimacionHabilidades = function () {
            barrasHabilidades.forEach(function (barra) {
                barra.classList.remove("animar");
                void barra.offsetWidth;
                barra.classList.add("animar");
            });
        };

        if ("IntersectionObserver" in window) {
            const observadorHabilidades = new IntersectionObserver(function (entradas) {
                entradas.forEach(function (entrada) {
                    if (entrada.isIntersecting) {
                        iniciarAnimacionHabilidades();
                    }
                });
            }, { threshold: 0.2 });
            observadorHabilidades.observe(seccionHabilidades);
        } else {
            requestAnimationFrame(iniciarAnimacionHabilidades);
        }
    </script>
</body>
</html>