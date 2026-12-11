<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION["usuario_id"]) && empty($_SESSION["id_usuario"])) {
    header("Location: login.php?error=" . urlencode("Inicia sesión para descargar las evidencias"));
    exit;
}

$evidencias = [
    "proyecto-integrador" => "proyecto-integrador.pdf.pdf",
    "aplicaciones-moviles" => "aplicaciones-moviles.pdf.pdf",
    "sistemas-operativos" => "sistemas-operativos.pdf.pdf",
    "analisis-diseno-software" => "analisis-diseno-software.pdf.pdf",
];
$archivo = $evidencias[$_GET["archivo"] ?? ""] ?? null;

if ($archivo === null) {
    http_response_code(404);
    exit("Evidencia no encontrada");
}

$ruta = __DIR__ . DIRECTORY_SEPARATOR . "Evidencias" . DIRECTORY_SEPARATOR . $archivo;
if (!is_file($ruta) || !is_readable($ruta)) {
    http_response_code(404);
    exit("Evidencia no encontrada");
}

$nombre_descarga = preg_replace('/\.pdf\.pdf$/i', '.pdf', $archivo);
header("Content-Type: application/pdf");
header('Content-Disposition: attachment; filename="' . $nombre_descarga . '"');
header("Content-Length: " . filesize($ruta));
header("X-Content-Type-Options: nosniff");
readfile($ruta);
exit;
