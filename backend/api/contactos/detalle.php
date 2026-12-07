<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('GET');

$usuario = autenticarUsuario($pdo);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    responderJson([
        'success' => false,
        'message' => 'El parámetro id es obligatorio y debe ser un número válido.'
    ], 400);
}

try {
    $stmt = $pdo->prepare(
        "SELECT id, nombre, apellido, telefono, email, direccion, notas, foto, fecha_creacion
         FROM contactos
         WHERE id = :id AND usuario_id = :usuario_id
         LIMIT 1"
    );
    $stmt->execute([
        ':id'         => $id,
        ':usuario_id' => $usuario['id'],
    ]);
    $row = $stmt->fetch();

    if (!$row) {
        responderJson([
            'success' => false,
            'message' => 'Contacto no encontrado o no tienes permiso para verlo.'
        ], 404);
    }

    responderJson([
        'success' => true,
        'data'    => [
            'id'             => (int)$row['id'],
            'nombre'         => (string)$row['nombre'],
            'apellido'       => $row['apellido'] !== null ? (string)$row['apellido'] : '',
            'telefono'       => (string)$row['telefono'],
            'email'          => $row['email'] !== null ? (string)$row['email'] : '',
            'direccion'      => $row['direccion'] !== null ? (string)$row['direccion'] : '',
            'notas'          => $row['notas'] !== null ? (string)$row['notas'] : '',
            'foto'           => $row['foto'] !== null ? (string)$row['foto'] : '',
            'fecha_creacion' => (string)$row['fecha_creacion'],
        ],
    ], 200);
} catch (PDOException $e) {
    error_log('Error en detalle.php: ' . $e->getMessage());
    responderJson([
        'success' => false,
        'message' => 'Error interno al consultar el contacto.'
    ], 500);
}
