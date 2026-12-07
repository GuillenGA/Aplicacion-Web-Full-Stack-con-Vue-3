<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

exigirMetodo('POST');

$input = leerCuerpoJson();
$nombreUsuario = sanitizarTexto($input['nombre_de_usuario'] ?? '');
$password = obtenerCadena($input['password'] ?? '');

if ($nombreUsuario === '' || $password === '') {
    responderJson([
        'success' => false,
        'message' => 'Debes ingresar usuario y contraseña.'
    ], 400);
}

try {
    $stmt = $pdo->prepare(
        "SELECT id, nombre_de_usuario, password, foto
         FROM usuarios
         WHERE nombre_de_usuario = :usuario
         LIMIT 1"
    );
    $stmt->execute([':usuario' => $nombreUsuario]);
    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($password, (string)$usuario['password'])) {
        responderJson([
            'success' => false,
            'message' => 'Usuario o clave incorrectos.'
        ], 401);
    }

    $token = bin2hex(random_bytes(32));

    $stmtToken = $pdo->prepare(
        "UPDATE usuarios
         SET token = :token,
             token_expiracion = DATE_ADD(NOW(), INTERVAL 24 HOUR)
         WHERE id = :id"
    );
    $stmtToken->execute([
        ':token' => $token,
        ':id'    => (int)$usuario['id'],
    ]);

    responderJson([
        'success' => true,
        'message' => 'Inicio de sesión exitoso',
        'token'   => $token,
        'usuario' => [
            'id'                => (int)$usuario['id'],
            'nombre_de_usuario' => (string)$usuario['nombre_de_usuario'],
            'foto'              => $usuario['foto'] !== null ? (string)$usuario['foto'] : '',
        ]
    ], 200);
} catch (PDOException $e) {
    error_log('Error en login.php: ' . $e->getMessage());
    responderJson([
        'success' => false,
        'message' => 'Error interno al iniciar sesión.'
    ], 500);
}
