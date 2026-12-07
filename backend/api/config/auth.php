<?php
/**
 * Middleware de autenticación por token propietario (Bearer Token).
 * Verifica la existencia del token en la base de datos y su expiración.
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/helpers.php';

function obtenerHeaderAuthorization(): string
{
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        return trim((string)$_SERVER['HTTP_AUTHORIZATION']);
    }

    if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return trim((string)$_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    }

    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            foreach ($headers as $key => $value) {
                if (strtolower((string)$key) === 'authorization') {
                    return trim((string)$value);
                }
            }
        }
    }

    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (is_array($headers)) {
            foreach ($headers as $key => $value) {
                if (strtolower((string)$key) === 'authorization') {
                    return trim((string)$value);
                }
            }
        }
    }

    return '';
}

function autenticarUsuario(PDO $pdo): array
{
    $authHeader = obtenerHeaderAuthorization();

    if ($authHeader === '' || !preg_match('/^Bearer\s+(\S+)$/i', $authHeader, $matches)) {
        responderJson([
            'success' => false,
            'message' => 'Token de autenticación no proporcionado o con formato inválido.'
        ], 401);
    }

    $token = $matches[1];

    try {
        $stmt = $pdo->prepare(
            "SELECT id, nombre_de_usuario, foto, fecha_registro
             FROM usuarios
             WHERE token = :token
               AND token_expiracion IS NOT NULL
               AND token_expiracion > NOW()
             LIMIT 1"
        );
        $stmt->execute([':token' => $token]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            responderJson([
                'success' => false,
                'message' => 'Token inválido o expirado. Inicia sesión nuevamente.'
            ], 401);
        }

        return [
            'id'                => (int)$usuario['id'],
            'nombre_de_usuario' => (string)$usuario['nombre_de_usuario'],
            'foto'              => $usuario['foto'] !== null ? (string)$usuario['foto'] : '',
            'fecha_registro'    => (string)$usuario['fecha_registro'],
            'token'             => $token,
        ];
    } catch (PDOException $e) {
        error_log('Error en autenticación PDO: ' . $e->getMessage());
        responderJson([
            'success' => false,
            'message' => 'Error interno al validar la sesión.'
        ], 500);
    }
}
