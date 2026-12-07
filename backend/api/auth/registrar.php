<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

exigirMetodo('POST');

$nombreUsuario = sanitizarTexto($_POST['nombre_de_usuario'] ?? '');
$password = obtenerCadena($_POST['password'] ?? '');

if ($nombreUsuario === '' || trim($password) === '') {
    responderJson([
        'success' => false,
        'message' => 'El nombre de usuario y la contraseña son obligatorios.'
    ], 400);
}

if (mb_strlen($nombreUsuario) < 3 || mb_strlen($nombreUsuario) > 50) {
    responderJson([
        'success' => false,
        'message' => 'El nombre de usuario debe tener entre 3 y 50 caracteres.'
    ], 400);
}

if (mb_strlen($password) < 6) {
    responderJson([
        'success' => false,
        'message' => 'La contraseña debe tener al menos 6 caracteres.'
    ], 400);
}

try {
    // Verificar si el nombre de usuario ya existe
    $stmtCheck = $pdo->prepare(
        "SELECT id FROM usuarios WHERE nombre_de_usuario = :usuario LIMIT 1"
    );
    $stmtCheck->execute([':usuario' => $nombreUsuario]);

    if ($stmtCheck->fetch()) {
        responderJson([
            'success' => false,
            'message' => 'El nombre de usuario ya está registrado.'
        ], 409);
    }

    // Procesar foto opcional
    $urlFoto = null;
    if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $resultadoFoto = guardarImagenSubida($_FILES['foto'], 'usuarios');
        if (!$resultadoFoto['ok']) {
            responderJson([
                'success' => false,
                'message' => $resultadoFoto['message']
            ], 400);
        }
        $urlFoto = $resultadoFoto['url'];
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmtInsert = $pdo->prepare(
        "INSERT INTO usuarios (nombre_de_usuario, password, foto)
         VALUES (:usuario, :password, :foto)"
    );
    $stmtInsert->execute([
        ':usuario'  => $nombreUsuario,
        ':password' => $passwordHash,
        ':foto'     => $urlFoto,
    ]);

    responderJson([
        'success' => true,
        'message' => 'Usuario registrado correctamente'
    ], 201);
} catch (PDOException $e) {
    error_log('Error en registrar.php: ' . $e->getMessage());
    if (!empty($urlFoto)) {
        eliminarImagenLocal($urlFoto, 'usuarios');
    }
    responderJson([
        'success' => false,
        'message' => 'Error interno al registrar el usuario.'
    ], 500);
}
