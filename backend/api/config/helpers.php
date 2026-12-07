<?php
/**
 * Funciones auxiliares para respuestas JSON, sanitización y subida segura de imágenes.
 */

/**
 * Manejador global: cualquier excepción o error no capturado (por ejemplo, un TypeError
 * provocado por datos manipulados) responde con JSON genérico en lugar de una página vacía,
 * sin exponer detalles internos al cliente.
 */
set_exception_handler(static function (Throwable $e): void {
    error_log('Excepción no controlada: ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
});

function responderJson(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function exigirMetodo(string $metodoEsperado): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== strtoupper($metodoEsperado)) {
        responderJson([
            'success' => false,
            'message' => "Método HTTP no permitido. Se esperaba {$metodoEsperado}."
        ], 405);
    }
}

function leerCuerpoJson(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        responderJson([
            'success' => false,
            'message' => 'El cuerpo de la petición debe ser un JSON válido.'
        ], 400);
    }
    return $decoded;
}

/**
 * Convierte un valor recibido del cliente a cadena de forma segura.
 * Rechaza arreglos u objetos (ej. campo[]=x) devolviendo cadena vacía.
 */
function obtenerCadena($valor): string
{
    if ($valor === null || !is_scalar($valor)) {
        return '';
    }
    return (string)$valor;
}

function sanitizarTexto($valor): string
{
    $texto = obtenerCadena($valor);
    if ($texto === '') {
        return '';
    }
    $limpio = html_entity_decode(trim($texto), ENT_QUOTES, 'UTF-8');
    return htmlspecialchars($limpio, ENT_QUOTES, 'UTF-8');
}

function sanitizarEmail($valor): string
{
    return trim(obtenerCadena($valor));
}

/**
 * Obtiene la URL pública base del directorio /api (sin barra final).
 * Se puede sobreescribir con la variable de entorno API_BASE_URL si se desea.
 */
function obtenerUrlBaseApi(): string
{
    $envBase = getenv('API_BASE_URL');
    if ($envBase !== false && trim($envBase) !== '') {
        return rtrim(trim($envBase), '/');
    }

    $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
    $isHttps = (
        strtolower($forwardedProto) === 'https' ||
        (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    );
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $apiPath = '/api';

    if (preg_match('#^(.*?/api)(?:/|$)#', $scriptName, $matches)) {
        $apiPath = $matches[1];
    }

    return $scheme . '://' . $host . $apiPath;
}

/**
 * Valida y guarda una imagen en /api/uploads/{carpeta}/ y devuelve su URL pública completa.
 *
 * @param array  $archivo  Elemento de $_FILES['foto']
 * @param string $carpeta  'usuarios' o 'contactos'
 * @return array{ok: bool, url?: string, message?: string}
 */
function guardarImagenSubida(array $archivo, string $carpeta): array
{
    if (!in_array($carpeta, ['usuarios', 'contactos'], true)) {
        return ['ok' => false, 'message' => 'Carpeta de destino inválida.'];
    }

    $errorCode = $archivo['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($errorCode !== UPLOAD_ERR_OK) {
        $mensajes = [
            UPLOAD_ERR_INI_SIZE   => 'La imagen supera el tamaño máximo permitido por el servidor.',
            UPLOAD_ERR_FORM_SIZE  => 'La imagen supera el tamaño máximo permitido.',
            UPLOAD_ERR_PARTIAL    => 'La imagen se subió de forma incompleta.',
            UPLOAD_ERR_NO_FILE    => 'No se recibió ningún archivo de imagen.',
        ];
        return [
            'ok' => false,
            'message' => $mensajes[$errorCode] ?? 'Error al procesar la imagen subida.'
        ];
    }

    $maxBytes = 5 * 1024 * 1024; // 5 MB
    if (($archivo['size'] ?? 0) <= 0 || ($archivo['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'message' => 'La imagen debe pesar máximo 5 MB.'];
    }

    $tmpPath = $archivo['tmp_name'] ?? '';
    if (!is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'message' => 'Archivo de imagen inválido.'];
    }

    // Validar tipo MIME real del contenido binario
    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = (string)finfo_file($finfo, $tmpPath);
            finfo_close($finfo);
        }
    }
    if ($mime === '' && function_exists('getimagesize')) {
        $info = @getimagesize($tmpPath);
        if ($info !== false && isset($info['mime'])) {
            $mime = (string)$info['mime'];
        }
    }

    $mimesPermitidos = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!array_key_exists($mime, $mimesPermitidos)) {
        return [
            'ok' => false,
            'message' => 'Formato de imagen no permitido. Solo se aceptan JPG, PNG y WEBP.'
        ];
    }

    $extension = $mimesPermitidos[$mime];
    $prefijo = $carpeta === 'usuarios' ? 'usr_' : 'cnt_';
    $nombreArchivo = $prefijo . bin2hex(random_bytes(12)) . '.' . $extension;

    $dirDestino = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $carpeta;
    if (!is_dir($dirDestino) && !mkdir($dirDestino, 0755, true) && !is_dir($dirDestino)) {
        return ['ok' => false, 'message' => 'No se pudo crear el directorio de imágenes en el servidor.'];
    }

    $rutaDestino = $dirDestino . DIRECTORY_SEPARATOR . $nombreArchivo;
    if (!move_uploaded_file($tmpPath, $rutaDestino)) {
        return ['ok' => false, 'message' => 'No se pudo guardar la imagen en el servidor.'];
    }

    $urlPublica = obtenerUrlBaseApi() . '/uploads/' . $carpeta . '/' . $nombreArchivo;

    return [
        'ok'  => true,
        'url' => $urlPublica,
    ];
}

/**
 * Elimina físicamente una imagen previa si pertenece al directorio local de uploads.
 */
function eliminarImagenLocal(?string $urlImagen, string $carpeta): void
{
    if (empty($urlImagen) || !in_array($carpeta, ['usuarios', 'contactos'], true)) {
        return;
    }

    $path = parse_url($urlImagen, PHP_URL_PATH);
    if (!is_string($path) || strpos($path, "/uploads/{$carpeta}/") === false) {
        return;
    }

    $nombreArchivo = basename($path);
    if ($nombreArchivo === '' || $nombreArchivo === '.' || $nombreArchivo === '..') {
        return;
    }

    $rutaFisica = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $carpeta . DIRECTORY_SEPARATOR . $nombreArchivo;
    if (is_file($rutaFisica)) {
        @unlink($rutaFisica);
    }
}
