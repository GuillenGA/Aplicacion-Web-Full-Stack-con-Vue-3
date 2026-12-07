<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('GET');

$usuario = autenticarUsuario($pdo);

try {
    $stmt = $pdo->prepare(
        "SELECT id, nombre, apellido, telefono, email, direccion, notas, foto, fecha_creacion
         FROM contactos
         WHERE usuario_id = :usuario_id
         ORDER BY id DESC"
    );
    $stmt->execute([':usuario_id' => $usuario['id']]);
    $filas = $stmt->fetchAll();

    $contactos = array_map(static function (array $row): array {
        return [
            'id'             => (int)$row['id'],
            'nombre'         => (string)$row['nombre'],
            'apellido'       => $row['apellido'] !== null ? (string)$row['apellido'] : '',
            'telefono'       => (string)$row['telefono'],
            'email'          => $row['email'] !== null ? (string)$row['email'] : '',
            'direccion'      => $row['direccion'] !== null ? (string)$row['direccion'] : '',
            'notas'          => $row['notas'] !== null ? (string)$row['notas'] : '',
            'foto'           => $row['foto'] !== null ? (string)$row['foto'] : '',
            'fecha_creacion' => (string)$row['fecha_creacion'],
        ];
    }, $filas);

    responderJson([
        'success' => true,
        'data'    => $contactos,
    ], 200);
} catch (PDOException $e) {
    error_log('Error en listar.php: ' . $e->getMessage());
    responderJson([
        'success' => false,
        'message' => 'Error interno al obtener los contactos.'
    ], 500);
}
