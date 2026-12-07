<?php
/**
 * Pruebas automatizadas de la API REST — Agenda de Contactos.
 *
 * Recorre el flujo completo del contrato de la API (registro, login, perfil,
 * CRUD de contactos, aislamiento entre usuarios, validaciones, seguridad y logout)
 * e imprime un resumen con las pruebas aprobadas y fallidas.
 *
 * Uso:
 *   php backend/tests/api_test.php [URL_BASE_API]
 *
 * Ejemplos:
 *   php backend/tests/api_test.php http://localhost/agenda/api
 *   php backend/tests/api_test.php https://agenda-gabriel.alwaysdata.net/api
 *
 * Requisitos: PHP 7.4+ con la extensión curl.
 * Nota: crea dos usuarios de prueba (prueba_xxxx) que quedan registrados en la BD;
 * los contactos de prueba sí se eliminan al terminar.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo se ejecuta desde la línea de comandos.');
}

if (!function_exists('curl_init')) {
    fwrite(STDERR, "Se requiere la extensión curl de PHP.\n");
    exit(1);
}

$baseUrl = rtrim($argv[1] ?? 'http://localhost/api', '/');

// ---------------------------------------------------------------------------
// Utilidades
// ---------------------------------------------------------------------------

$aprobadas = 0;
$fallidas = 0;
$omitidas = 0;

/**
 * Realiza una petición HTTP y devuelve código, cabeceras y JSON decodificado.
 *
 * @param array{json?: array, form?: array, token?: string, headers?: array} $opciones
 */
function peticion(string $metodo, string $url, array $opciones = []): array
{
    $ch = curl_init($url);
    $headers = $opciones['headers'] ?? [];

    if (isset($opciones['token'])) {
        $headers[] = 'Authorization: Bearer ' . $opciones['token'];
    }

    if (isset($opciones['json'])) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($opciones['json']));
    } elseif (isset($opciones['form'])) {
        // Al pasar un arreglo, curl envía multipart/form-data con su boundary
        curl_setopt($ch, CURLOPT_POSTFIELDS, $opciones['form']);
    }

    $cabecerasRespuesta = [];
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $metodo,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HEADERFUNCTION => static function ($ch, string $linea) use (&$cabecerasRespuesta): int {
            $partes = explode(':', $linea, 2);
            if (count($partes) === 2) {
                $cabecerasRespuesta[strtolower(trim($partes[0]))] = trim($partes[1]);
            }
            return strlen($linea);
        },
    ]);

    $cuerpo = curl_exec($ch);
    $error = curl_error($ch);
    $codigo = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($cuerpo === false) {
        fwrite(STDERR, "No se pudo conectar con {$url}: {$error}\n");
        exit(1);
    }

    return [
        'status'  => $codigo,
        'headers' => $cabecerasRespuesta,
        'body'    => $cuerpo,
        'json'    => json_decode((string)$cuerpo, true),
    ];
}

function verificar(string $descripcion, bool $condicion, string $detalle = ''): void
{
    global $aprobadas, $fallidas;
    if ($condicion) {
        $aprobadas++;
        echo "  \033[32m✔\033[0m {$descripcion}\n";
    } else {
        $fallidas++;
        echo "  \033[31m✘\033[0m {$descripcion}" . ($detalle !== '' ? " — {$detalle}" : '') . "\n";
    }
}

function omitir(string $descripcion, string $motivo): void
{
    global $omitidas;
    $omitidas++;
    echo "  \033[33m-\033[0m {$descripcion} (omitida: {$motivo})\n";
}

function seccion(string $titulo): void
{
    echo "\n\033[1m{$titulo}\033[0m\n";
}

function resumen(array $respuesta): string
{
    $mensaje = $respuesta['json']['message'] ?? substr((string)$respuesta['body'], 0, 120);
    return "HTTP {$respuesta['status']}: {$mensaje}";
}

function esJsonEstandar(array $respuesta): bool
{
    return is_array($respuesta['json']) && array_key_exists('success', $respuesta['json']);
}

/** Crea un archivo temporal con una imagen PNG válida de 1x1 px. */
function crearImagenPng(): string
{
    $ruta = tempnam(sys_get_temp_dir(), 'img') . '.png';
    file_put_contents($ruta, base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFBQIAX8jx0gAAAABJRU5ErkJggg=='
    ));
    return $ruta;
}

/** Crea un archivo de texto disfrazado con extensión .png (debe ser rechazado). */
function crearImagenFalsa(): string
{
    $ruta = tempnam(sys_get_temp_dir(), 'txt') . '.png';
    file_put_contents($ruta, "<?php echo 'esto no es una imagen'; ?>");
    return $ruta;
}

$imagenValida = crearImagenPng();
$imagenFalsa = crearImagenFalsa();
$sufijo = substr(bin2hex(random_bytes(4)), 0, 8);
$usuarioA = 'prueba_a_' . $sufijo;
$usuarioB = 'prueba_b_' . $sufijo;
$password = 'Secreta123';

echo "Probando API en: {$baseUrl}\n";

// ---------------------------------------------------------------------------
// 1. CORS y métodos HTTP
// ---------------------------------------------------------------------------
seccion('1. CORS y métodos HTTP');

$r = peticion('OPTIONS', "{$baseUrl}/contactos/listar.php", [
    'headers' => ['Origin: https://ejemplo.github.io', 'Access-Control-Request-Method: GET'],
]);
verificar('Preflight OPTIONS responde 200', $r['status'] === 200, resumen($r));
verificar(
    'Access-Control-Allow-Origin presente',
    ($r['headers']['access-control-allow-origin'] ?? '') === '*'
);
verificar(
    'Access-Control-Allow-Headers incluye Authorization',
    stripos($r['headers']['access-control-allow-headers'] ?? '', 'authorization') !== false
);

$r = peticion('GET', "{$baseUrl}/auth/login.php");
verificar('GET en login.php responde 405 (método no permitido)', $r['status'] === 405, resumen($r));

// ---------------------------------------------------------------------------
// 2. Registro de usuarios
// ---------------------------------------------------------------------------
seccion('2. Registro de usuarios (POST /auth/registrar.php)');

$r = peticion('POST', "{$baseUrl}/auth/registrar.php", ['form' => []]);
verificar('Registro sin datos responde 400', $r['status'] === 400 && esJsonEstandar($r), resumen($r));

$r = peticion('POST', "{$baseUrl}/auth/registrar.php", [
    'form' => ['nombre_de_usuario' => $usuarioA, 'password' => '123'],
]);
verificar('Contraseña menor a 6 caracteres responde 400', $r['status'] === 400, resumen($r));

$r = peticion('POST', "{$baseUrl}/auth/registrar.php", [
    'form' => ['nombre_de_usuario[]' => $usuarioA, 'password' => $password],
]);
verificar(
    'Campo enviado como arreglo responde JSON 400 (no error 500)',
    $r['status'] === 400 && esJsonEstandar($r),
    resumen($r)
);

$r = peticion('POST', "{$baseUrl}/auth/registrar.php", [
    'form' => [
        'nombre_de_usuario' => $usuarioA,
        'password'          => $password,
        'foto'              => new CURLFile($imagenFalsa, 'image/png', 'falsa.png'),
    ],
]);
verificar('Archivo que no es imagen real es rechazado (400)', $r['status'] === 400, resumen($r));

$r = peticion('POST', "{$baseUrl}/auth/registrar.php", [
    'form' => [
        'nombre_de_usuario' => $usuarioA,
        'password'          => $password,
        'foto'              => new CURLFile($imagenValida, 'image/png', 'perfil.png'),
    ],
]);
verificar('Registro válido con foto responde 201', $r['status'] === 201 && ($r['json']['success'] ?? false) === true, resumen($r));

$r = peticion('POST', "{$baseUrl}/auth/registrar.php", [
    'form' => ['nombre_de_usuario' => $usuarioA, 'password' => $password],
]);
verificar('Usuario duplicado responde 409', $r['status'] === 409, resumen($r));

$r = peticion('POST', "{$baseUrl}/auth/registrar.php", [
    'form' => ['nombre_de_usuario' => $usuarioB, 'password' => $password],
]);
verificar('Registro de un segundo usuario (sin foto) responde 201', $r['status'] === 201, resumen($r));

// ---------------------------------------------------------------------------
// 3. Login y token
// ---------------------------------------------------------------------------
seccion('3. Inicio de sesión (POST /auth/login.php)');

$r = peticion('POST', "{$baseUrl}/auth/login.php", ['json' => ['nombre_de_usuario' => $usuarioA, 'password' => 'incorrecta']]);
verificar('Contraseña incorrecta responde 401', $r['status'] === 401, resumen($r));

$r = peticion('POST', "{$baseUrl}/auth/login.php", ['json' => ['nombre_de_usuario' => $usuarioA, 'password' => $password]]);
$tokenA = (string)($r['json']['token'] ?? '');
verificar('Login válido responde 200', $r['status'] === 200, resumen($r));
verificar('Token de 64 caracteres hexadecimales', (bool)preg_match('/^[a-f0-9]{64}$/', $tokenA));
verificar('La respuesta no incluye la contraseña', strpos((string)$r['body'], 'password') === false);
verificar(
    'URL pública de la foto de perfil devuelta',
    (bool)preg_match('#^https?://.+/uploads/usuarios/usr_[a-f0-9]+\.png$#', (string)($r['json']['usuario']['foto'] ?? ''))
);

$r = peticion('POST', "{$baseUrl}/auth/login.php", ['json' => ['nombre_de_usuario' => $usuarioB, 'password' => $password]]);
$tokenB = (string)($r['json']['token'] ?? '');
verificar('Login del segundo usuario responde 200', $r['status'] === 200 && $tokenB !== '', resumen($r));

if ($tokenA === '' || $tokenB === '') {
    echo "\nNo se obtuvieron tokens; no es posible continuar con las pruebas protegidas.\n";
    exit(1);
}

// ---------------------------------------------------------------------------
// 4. Perfil y protección por token
// ---------------------------------------------------------------------------
seccion('4. Perfil y protección por token (GET /auth/perfil.php)');

$r = peticion('GET', "{$baseUrl}/auth/perfil.php");
verificar('Sin token responde 401', $r['status'] === 401, resumen($r));

$r = peticion('GET', "{$baseUrl}/auth/perfil.php", ['token' => str_repeat('0', 64)]);
verificar('Token inexistente responde 401', $r['status'] === 401, resumen($r));

$r = peticion('GET', "{$baseUrl}/auth/perfil.php", ['headers' => ['Authorization: Basic abc123']]);
verificar('Esquema distinto a Bearer responde 401', $r['status'] === 401, resumen($r));

$r = peticion('GET', "{$baseUrl}/auth/perfil.php", ['token' => $tokenA]);
verificar(
    'Perfil con token válido devuelve al usuario correcto',
    $r['status'] === 200 && ($r['json']['data']['nombre_de_usuario'] ?? '') === $usuarioA,
    resumen($r)
);

// ---------------------------------------------------------------------------
// 5. CRUD de contactos
// ---------------------------------------------------------------------------
seccion('5. CRUD de contactos');

$contactoBase = [
    'nombre'    => 'Contacto',
    'apellido'  => 'De Prueba',
    'telefono'  => '961 123 4567',
    'email'     => 'prueba@correo.com',
    'direccion' => 'Calle Falsa 123',
    'notas'     => 'Creado por api_test.php',
];

$r = peticion('POST', "{$baseUrl}/contactos/crear.php", ['token' => $tokenA, 'form' => $contactoBase]);
verificar('Crear contacto sin foto responde 400 (foto obligatoria)', $r['status'] === 400, resumen($r));

$r = peticion('POST', "{$baseUrl}/contactos/crear.php", [
    'token' => $tokenA,
    'form'  => array_merge($contactoBase, ['telefono' => 'abc', 'foto' => new CURLFile($imagenValida, 'image/png', 'c.png')]),
]);
verificar('Teléfono inválido responde 400', $r['status'] === 400, resumen($r));

$r = peticion('POST', "{$baseUrl}/contactos/crear.php", [
    'token' => $tokenA,
    'form'  => array_merge($contactoBase, ['email' => 'no-es-correo', 'foto' => new CURLFile($imagenValida, 'image/png', 'c.png')]),
]);
verificar('Email inválido responde 400', $r['status'] === 400, resumen($r));

$r = peticion('POST', "{$baseUrl}/contactos/crear.php", [
    'form' => array_merge($contactoBase, ['foto' => new CURLFile($imagenValida, 'image/png', 'c.png')]),
]);
verificar('Crear contacto sin token responde 401', $r['status'] === 401, resumen($r));

$r = peticion('POST', "{$baseUrl}/contactos/crear.php", [
    'token' => $tokenA,
    'form'  => array_merge($contactoBase, ['foto' => new CURLFile($imagenValida, 'image/png', 'c.png')]),
]);
$idContacto = (int)($r['json']['data']['id'] ?? 0);
$fotoContacto = (string)($r['json']['data']['foto'] ?? '');
verificar('Crear contacto válido responde 201 con id', $r['status'] === 201 && $idContacto > 0, resumen($r));
verificar(
    'Foto del contacto guardada en /uploads/contactos/',
    (bool)preg_match('#/uploads/contactos/cnt_[a-f0-9]+\.png$#', $fotoContacto)
);

$r = peticion('POST', "{$baseUrl}/contactos/crear.php", [
    'token' => $tokenA,
    'form'  => array_merge($contactoBase, [
        'nombre' => '<script>alert(1)</script>',
        'foto'   => new CURLFile($imagenValida, 'image/png', 'c.png'),
    ]),
]);
$idXss = (int)($r['json']['data']['id'] ?? 0);
verificar(
    'Texto con HTML se guarda escapado (protección XSS)',
    $r['status'] === 201 && strpos((string)($r['json']['data']['nombre'] ?? ''), '<script>') === false,
    resumen($r)
);

$r = peticion('GET', "{$baseUrl}/contactos/listar.php", ['token' => $tokenA]);
$idsListados = array_map(static fn ($c) => (int)$c['id'], $r['json']['data'] ?? []);
verificar('Listar contactos responde 200', $r['status'] === 200, resumen($r));
verificar('El contacto creado aparece en el listado', in_array($idContacto, $idsListados, true));

$r = peticion('GET', "{$baseUrl}/contactos/detalle.php?id={$idContacto}", ['token' => $tokenA]);
verificar(
    'Detalle devuelve los datos del contacto',
    $r['status'] === 200 && ($r['json']['data']['telefono'] ?? '') === $contactoBase['telefono'],
    resumen($r)
);

$r = peticion('GET', "{$baseUrl}/contactos/detalle.php?id=abc", ['token' => $tokenA]);
verificar('Detalle con id no numérico responde 400', $r['status'] === 400, resumen($r));

$r = peticion('POST', "{$baseUrl}/contactos/actualizar.php", [
    'token' => $tokenA,
    'form'  => array_merge($contactoBase, ['id' => (string)$idContacto, 'nombre' => 'Contacto Editado']),
]);
verificar(
    'Actualizar sin foto nueva conserva la foto anterior',
    $r['status'] === 200
        && ($r['json']['data']['nombre'] ?? '') === 'Contacto Editado'
        && ($r['json']['data']['foto'] ?? '') === $fotoContacto,
    resumen($r)
);

// ---------------------------------------------------------------------------
// 6. Aislamiento entre usuarios
// ---------------------------------------------------------------------------
seccion('6. Aislamiento entre usuarios (el usuario B intenta acceder a datos de A)');

$r = peticion('GET', "{$baseUrl}/contactos/listar.php", ['token' => $tokenB]);
$idsB = array_map(static fn ($c) => (int)$c['id'], $r['json']['data'] ?? []);
verificar('B no ve los contactos de A en su listado', $r['status'] === 200 && !in_array($idContacto, $idsB, true), resumen($r));

$r = peticion('GET', "{$baseUrl}/contactos/detalle.php?id={$idContacto}", ['token' => $tokenB]);
verificar('B no puede ver el detalle de un contacto de A (404)', $r['status'] === 404, resumen($r));

$r = peticion('POST', "{$baseUrl}/contactos/actualizar.php", [
    'token' => $tokenB,
    'form'  => array_merge($contactoBase, ['id' => (string)$idContacto, 'nombre' => 'Hackeado']),
]);
verificar('B no puede editar un contacto de A (404)', $r['status'] === 404, resumen($r));

$r = peticion('POST', "{$baseUrl}/contactos/eliminar.php", ['token' => $tokenB, 'json' => ['id' => $idContacto]]);
verificar('B no puede eliminar un contacto de A (404)', $r['status'] === 404, resumen($r));

$r = peticion('GET', "{$baseUrl}/contactos/detalle.php?id={$idContacto}", ['token' => $tokenA]);
verificar('El contacto de A sigue intacto', ($r['json']['data']['nombre'] ?? '') === 'Contacto Editado', resumen($r));

// ---------------------------------------------------------------------------
// 7. Eliminación
// ---------------------------------------------------------------------------
seccion('7. Eliminación de contactos (POST /contactos/eliminar.php)');

$r = peticion('POST', "{$baseUrl}/contactos/eliminar.php", ['token' => $tokenA, 'json' => ['id' => $idContacto]]);
verificar('Eliminar contacto propio responde 200', $r['status'] === 200, resumen($r));

$r = peticion('GET', "{$baseUrl}/contactos/detalle.php?id={$idContacto}", ['token' => $tokenA]);
verificar('El contacto eliminado ya no existe (404)', $r['status'] === 404, resumen($r));

if ($idXss > 0) {
    peticion('POST', "{$baseUrl}/contactos/eliminar.php", ['token' => $tokenA, 'json' => ['id' => $idXss]]);
}

// ---------------------------------------------------------------------------
// 8. Edición de perfil
// ---------------------------------------------------------------------------
seccion('8. Edición de perfil (POST /auth/editar.php)');

$r = peticion('POST', "{$baseUrl}/auth/editar.php", ['token' => $tokenA, 'form' => ['nombre_de_usuario' => $usuarioB]]);
verificar('No se puede usar un nombre de usuario ocupado (409)', $r['status'] === 409, resumen($r));

$nuevoNombreA = $usuarioA . '_ed';
$r = peticion('POST', "{$baseUrl}/auth/editar.php", ['token' => $tokenA, 'form' => ['nombre_de_usuario' => $nuevoNombreA]]);
verificar(
    'Editar nombre de usuario responde 200',
    $r['status'] === 200 && ($r['json']['data']['nombre_de_usuario'] ?? '') === $nuevoNombreA,
    resumen($r)
);

// ---------------------------------------------------------------------------
// 9. Seguridad del servidor
// ---------------------------------------------------------------------------
seccion('9. Seguridad del servidor');

$r = peticion('GET', "{$baseUrl}/auth/perfil.php", ['token' => $tokenA]);
verificar(
    'Cabecera X-Content-Type-Options: nosniff en respuestas JSON',
    strtolower($r['headers']['x-content-type-options'] ?? '') === 'nosniff'
);

$r = peticion('POST', "{$baseUrl}/auth/login.php", [
    'json' => ['nombre_de_usuario' => "' OR '1'='1", 'password' => "' OR '1'='1"],
]);
verificar('Intento de inyección SQL en login es rechazado (401)', $r['status'] === 401, resumen($r));

$r = peticion('GET', "{$baseUrl}/contactos/listar.php", ['token' => $tokenA]);
verificar('Las respuestas no exponen errores de PHP/SQL', stripos((string)$r['body'], 'SQLSTATE') === false && stripos((string)$r['body'], 'Fatal error') === false);

// Las reglas .htaccess solo aplican en Apache (AlwaysData, XAMPP, etc.)
$r = peticion('GET', "{$baseUrl}/config/database.php");
$esApache = stripos($r['headers']['server'] ?? '', 'apache') !== false;
if ($esApache) {
    verificar('La carpeta config/ no es accesible por HTTP (403)', $r['status'] === 403, "HTTP {$r['status']}");
    $r = peticion('GET', "{$baseUrl}/uploads/contactos/script.php");
    verificar('No se pueden ejecutar scripts dentro de uploads/ (403)', $r['status'] === 403, "HTTP {$r['status']}");
} else {
    omitir('Bloqueo de config/ y uploads/ por .htaccess', 'el servidor no es Apache');
}

// ---------------------------------------------------------------------------
// 10. Cierre de sesión
// ---------------------------------------------------------------------------
seccion('10. Cierre de sesión (POST /auth/logout.php)');

$r = peticion('POST', "{$baseUrl}/auth/logout.php", ['token' => $tokenA, 'json' => []]);
verificar('Logout responde 200', $r['status'] === 200, resumen($r));

$r = peticion('GET', "{$baseUrl}/auth/perfil.php", ['token' => $tokenA]);
verificar('El token queda invalidado después del logout (401)', $r['status'] === 401, resumen($r));

peticion('POST', "{$baseUrl}/auth/logout.php", ['token' => $tokenB, 'json' => []]);

@unlink($imagenValida);
@unlink($imagenFalsa);

// ---------------------------------------------------------------------------
// Resumen
// ---------------------------------------------------------------------------
$total = $aprobadas + $fallidas;
echo "\n\033[1mResultado:\033[0m {$aprobadas}/{$total} pruebas aprobadas";
echo $omitidas > 0 ? ", {$omitidas} omitida(s)" : '';
echo "\n";

exit($fallidas > 0 ? 1 : 0);
