<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');

$usuario = autenticarUsuario($pdo);

$input = leerCuerpoJson();
$idRaw = $input['id'] ?? ($_POST['id'] ?? null);
$id = filter_var($idRaw, FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    responderJson([
        'success' => false,
        'message' => 'El id del contacto es obligatorio y debe ser válido.'
    ], 400);
}

try {
    // Verificar propiedad antes de eliminar
    $stmtCheck = $pdo->prepare(
        "SELECT id, foto
         FROM contactos
         WHERE id = :id AND usuario_id = :usuario_id
         LIMIT 1"
    );
    $stmtCheck->execute([
        ':id'         => $id,
        ':usuario_id' => $usuario['id'],
    ]);
    $contacto = $stmtCheck->fetch();

    if (!$contacto) {
        responderJson([
            'success' => false,
            'message' => 'Contacto no encontrado o no tienes permiso para eliminarlo.'
        ], 404);
    }

    $stmtDelete = $pdo->prepare(
        "DELETE FROM contactos
         WHERE id = :id AND usuario_id = :usuario_id"
    );
    $stmtDelete->execute([
        ':id'         => $id,
        ':usuario_id' => $usuario['id'],
    ]);

    if (!empty($contacto['foto'])) {
        eliminarImagenLocal((string)$contacto['foto'], 'contactos');
    }

    responderJson([
        'success' => true,
        'message' => 'Contacto eliminado correctamente'
    ], 200);
} catch (PDOException $e) {
    error_log('Error en eliminar.php: ' . $e->getMessage());
    responderJson([
        'success' => false,
        'message' => 'Error interno al eliminar el contacto.'
    ], 500);
}
