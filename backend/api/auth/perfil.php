<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('GET');

$usuario = autenticarUsuario($pdo);

responderJson([
    'success' => true,
    'data'    => [
        'id'                => $usuario['id'],
        'nombre_de_usuario' => $usuario['nombre_de_usuario'],
        'foto'              => $usuario['foto'],
        'fecha_registro'    => $usuario['fecha_registro'],
    ]
], 200);
