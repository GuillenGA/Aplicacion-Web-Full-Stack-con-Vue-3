<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');

$usuario = autenticarUsuario($pdo);

$nombre    = sanitizarTexto($_POST['nombre'] ?? '');
$apellido  = sanitizarTexto($_POST['apellido'] ?? '');
$telefono  = sanitizarTexto($_POST['telefono'] ?? '');
$email     = sanitizarEmail($_POST['email'] ?? '');
$direccion = sanitizarTexto($_POST['direccion'] ?? '');
$notas     = sanitizarTexto($_POST['notas'] ?? '');

if ($nombre === '' || $telefono === '') {
    responderJson([
        'success' => false,
        'message' => 'Los campos nombre y teléfono son obligatorios.'
    ], 400);
}

if (mb_strlen($nombre) > 100) {
    responderJson([
        'success' => false,
        'message' => 'El nombre no puede superar los 100 caracteres.'
    ], 400);
}

if (mb_strlen($apellido) > 100) {
    responderJson([
        'success' => false,
        'message' => 'El apellido no puede superar los 100 caracteres.'
    ], 400);
}

if (mb_strlen($telefono) > 20 || !preg_match('/^[0-9+\-\s()]{7,20}$/', $telefono)) {
    responderJson([
        'success' => false,
        'message' => 'El teléfono debe contener entre 7 y 20 caracteres numéricos válidos.'
    ], 400);
}

if ($email !== '') {
    if (mb_strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        responderJson([
            'success' => false,
            'message' => 'El correo electrónico no tiene un formato válido.'
        ], 400);
    }
}

if (mb_strlen($direccion) > 255) {
    responderJson([
        'success' => false,
        'message' => 'La dirección no puede superar los 255 caracteres.'
    ], 400);
}

if (!isset($_FILES['foto']) || ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    responderJson([
        'success' => false,
        'message' => 'La foto del contacto es obligatoria.'
    ], 400);
}

$resultadoFoto = guardarImagenSubida($_FILES['foto'], 'contactos');
if (!$resultadoFoto['ok']) {
    responderJson([
        'success' => false,
        'message' => $resultadoFoto['message']
    ], 400);
}

$urlFoto = $resultadoFoto['url'];

try {
    $stmt = $pdo->prepare(
        "INSERT INTO contactos (usuario_id, nombre, apellido, telefono, email, direccion, notas, foto)
         VALUES (:usuario_id, :nombre, :apellido, :telefono, :email, :direccion, :notas, :foto)"
    );
    $stmt->execute([
        ':usuario_id' => $usuario['id'],
        ':nombre'     => $nombre,
        ':apellido'   => $apellido !== '' ? $apellido : null,
        ':telefono'   => $telefono,
        ':email'      => $email !== '' ? $email : null,
        ':direccion'  => $direccion !== '' ? $direccion : null,
        ':notas'      => $notas !== '' ? $notas : null,
        ':foto'       => $urlFoto,
    ]);

    $nuevoId = (int)$pdo->lastInsertId();

    responderJson([
        'success' => true,
        'message' => 'Contacto creado correctamente',
        'data'    => [
            'id'        => $nuevoId,
            'nombre'    => $nombre,
            'apellido'  => $apellido,
            'telefono'  => $telefono,
            'email'     => $email,
            'direccion' => $direccion,
            'notas'     => $notas,
            'foto'      => $urlFoto,
        ],
    ], 201);
} catch (PDOException $e) {
    error_log('Error en crear.php: ' . $e->getMessage());
    eliminarImagenLocal($urlFoto, 'contactos');
    responderJson([
        'success' => false,
        'message' => 'Error interno al crear el contacto.'
    ], 500);
}
