<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Authorization, Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

// Cabeceras de seguridad para todas las respuestas del API
header("X-Content-Type-Options: nosniff");      // El navegador no debe adivinar el tipo de contenido
header("X-Frame-Options: DENY");                // Las respuestas no pueden cargarse dentro de iframes
header("Referrer-Policy: no-referrer");         // No filtrar la URL de origen a terceros
header("Cache-Control: no-store");              // No guardar en caché respuestas con tokens o datos personales

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
