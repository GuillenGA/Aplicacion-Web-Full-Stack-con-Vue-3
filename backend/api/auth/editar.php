<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');

$usuarioActual = autenticarUsuario($pdo);

$nombreUsuario = sanitizarTexto($_POST['nombre_de_usuario'] ?? '');
$passwordNuevo = obtenerCadena($_POST['password'] ?? '');

if ($nombreUsuario === '') {
    responderJson([
        'success' => false,
        'message' => 'El nombre de usuario es obligatorio.'
    ], 400);
}

if (mb_strlen($nombreUsuario) < 3 || mb_strlen($nombreUsuario) > 50) {
    responderJson([
        'success' => false,
        'message' => 'El nombre de usuario debe tener entre 3 y 50 caracteres.'
    ], 400);
}

if ($passwordNuevo !== '' && mb_strlen($passwordNuevo) < 6) {
    responderJson([
        'success' => false,
        'message' => 'La nueva contraseña debe tener al menos 6 caracteres.'
    ], 400);
}

try {
    // Verificar que el nombre de usuario no esté ocupado por otro usuario
    $stmtCheck = $pdo->prepare(
        "SELECT id FROM usuarios
         WHERE nombre_de_usuario = :usuario AND id != :id
         LIMIT 1"
    );
    $stmtCheck->execute([
        ':usuario' => $nombreUsuario,
        ':id'      => $usuarioActual['id'],
    ]);

    if ($stmtCheck->fetch()) {
        responderJson([
            'success' => false,
            'message' => 'Ese nombre de usuario ya está en uso por otra cuenta.'
        ], 409);
    }

    $fotoAnterior = $usuarioActual['foto'];
    $urlFotoFinal = $fotoAnterior !== '' ? $fotoAnterior : null;
    $subioNuevaFoto = false;

    if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $resultadoFoto = guardarImagenSubida($_FILES['foto'], 'usuarios');
        if (!$resultadoFoto['ok']) {
            responderJson([
                'success' => false,
                'message' => $resultadoFoto['message']
            ], 400);
        }
        $urlFotoFinal = $resultadoFoto['url'];
        $subioNuevaFoto = true;
    }

    if ($passwordNuevo !== '') {
        $passwordHash = password_hash($passwordNuevo, PASSWORD_DEFAULT);
        $stmtUpdate = $pdo->prepare(
            "UPDATE usuarios
             SET nombre_de_usuario = :usuario,
                 password = :password,
                 foto = :foto
             WHERE id = :id"
        );
        $stmtUpdate->execute([
            ':usuario'  => $nombreUsuario,
            ':password' => $passwordHash,
            ':foto'     => $urlFotoFinal,
            ':id'       => $usuarioActual['id'],
        ]);
    } else {
        $stmtUpdate = $pdo->prepare(
            "UPDATE usuarios
             SET nombre_de_usuario = :usuario,
                 foto = :foto
             WHERE id = :id"
        );
        $stmtUpdate->execute([
            ':usuario' => $nombreUsuario,
            ':foto'    => $urlFotoFinal,
            ':id'      => $usuarioActual['id'],
        ]);
    }

    if ($subioNuevaFoto && $fotoAnterior !== '') {
        eliminarImagenLocal($fotoAnterior, 'usuarios');
    }

    $perfilActualizado = [
        'id'                => $usuarioActual['id'],
        'nombre_de_usuario' => $nombreUsuario,
        'foto'              => $urlFotoFinal !== null ? $urlFotoFinal : '',
        'fecha_registro'    => $usuarioActual['fecha_registro'],
    ];

    responderJson([
        'success' => true,
        'message' => 'Perfil actualizado correctamente',
        'data'    => $perfilActualizado,
        'usuario' => [
            'id'                => $perfilActualizado['id'],
            'nombre_de_usuario' => $perfilActualizado['nombre_de_usuario'],
            'foto'              => $perfilActualizado['foto'],
        ],
    ], 200);
} catch (PDOException $e) {
    error_log('Error en editar.php: ' . $e->getMessage());
    if (!empty($subioNuevaFoto) && !empty($urlFotoFinal)) {
        eliminarImagenLocal($urlFotoFinal, 'usuarios');
    }
    responderJson([
        'success' => false,
        'message' => 'Error interno al actualizar el perfil.'
    ], 500);
}
