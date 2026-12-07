<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');

$usuario = autenticarUsuario($pdo);

$id        = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$nombre    = sanitizarTexto($_POST['nombre'] ?? '');
$apellido  = sanitizarTexto($_POST['apellido'] ?? '');
$telefono  = sanitizarTexto($_POST['telefono'] ?? '');
$email     = sanitizarEmail($_POST['email'] ?? '');
$direccion = sanitizarTexto($_POST['direccion'] ?? '');
$notas     = sanitizarTexto($_POST['notas'] ?? '');

if (!$id || $id <= 0) {
    responderJson([
        'success' => false,
        'message' => 'El id del contacto es obligatorio y debe ser válido.'
    ], 400);
}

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

try {
    // Verificar que el contacto exista y pertenezca al usuario autenticado
    $stmtExistente = $pdo->prepare(
        "SELECT id, foto
         FROM contactos
         WHERE id = :id AND usuario_id = :usuario_id
         LIMIT 1"
    );
    $stmtExistente->execute([
        ':id'         => $id,
        ':usuario_id' => $usuario['id'],
    ]);
    $contactoActual = $stmtExistente->fetch();

    if (!$contactoActual) {
        responderJson([
            'success' => false,
            'message' => 'Contacto no encontrado o no tienes permiso para editarlo.'
        ], 404);
    }

    $fotoAnterior = (string)$contactoActual['foto'];
    $urlFotoFinal = $fotoAnterior;
    $subioNuevaFoto = false;

    if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $resultadoFoto = guardarImagenSubida($_FILES['foto'], 'contactos');
        if (!$resultadoFoto['ok']) {
            responderJson([
                'success' => false,
                'message' => $resultadoFoto['message']
            ], 400);
        }
        $urlFotoFinal = $resultadoFoto['url'];
        $subioNuevaFoto = true;
    }

    $stmtUpdate = $pdo->prepare(
        "UPDATE contactos
         SET nombre = :nombre,
             apellido = :apellido,
             telefono = :telefono,
             email = :email,
             direccion = :direccion,
             notas = :notas,
             foto = :foto
         WHERE id = :id AND usuario_id = :usuario_id"
    );
    $stmtUpdate->execute([
        ':nombre'     => $nombre,
        ':apellido'   => $apellido !== '' ? $apellido : null,
        ':telefono'   => $telefono,
        ':email'      => $email !== '' ? $email : null,
        ':direccion'  => $direccion !== '' ? $direccion : null,
        ':notas'      => $notas !== '' ? $notas : null,
        ':foto'       => $urlFotoFinal,
        ':id'         => $id,
        ':usuario_id' => $usuario['id'],
    ]);

    if ($subioNuevaFoto && $fotoAnterior !== '') {
        eliminarImagenLocal($fotoAnterior, 'contactos');
    }

    responderJson([
        'success' => true,
        'message' => 'Contacto actualizado correctamente',
        'data'    => [
            'id'        => $id,
            'nombre'    => $nombre,
            'apellido'  => $apellido,
            'telefono'  => $telefono,
            'email'     => $email,
            'direccion' => $direccion,
            'notas'     => $notas,
            'foto'      => $urlFotoFinal,
        ],
    ], 200);
} catch (PDOException $e) {
    error_log('Error en actualizar.php: ' . $e->getMessage());
    if (!empty($subioNuevaFoto) && !empty($urlFotoFinal)) {
        eliminarImagenLocal($urlFotoFinal, 'contactos');
    }
    responderJson([
        'success' => false,
        'message' => 'Error interno al actualizar el contacto.'
    ], 500);
}
