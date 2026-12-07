<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');

$usuario = autenticarUsuario($pdo);

try {
    $stmt = $pdo->prepare(
        "UPDATE usuarios
         SET token = NULL,
             token_expiracion = NULL
         WHERE id = :id"
    );
    $stmt->execute([':id' => $usuario['id']]);

    responderJson([
        'success' => true,
        'message' => 'Sesión cerrada correctamente'
    ], 200);
} catch (PDOException $e) {
    error_log('Error en logout.php: ' . $e->getMessage());
    responderJson([
        'success' => false,
        'message' => 'Error interno al cerrar la sesión.'
    ], 500);
}
