<?php
/**
 * Conexión a la base de datos MySQL/MariaDB mediante PDO.
 * Soporta variables de entorno (para AlwaysData, Railway, Render, VPS)
 * con valores por defecto para desarrollo local (XAMPP/Laragon).
 */

// Desactivar salida de errores crudos en respuestas JSON
ini_set('display_errors', '0');
error_reporting(E_ALL);

$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'agenda_contactos';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

try {
    $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log('Error de conexión PDO: ' . $e->getMessage());
    http_response_code(500);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode([
        'success' => false,
        'message' => 'Error de conexión con la base de datos.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
