<?php
session_start();
date_default_timezone_set('America/Guayaquil');

// Configuración de la base de datos
define('DB_HOST', getenv('DB_HOST') ?: '');
define('DB_USER', getenv('DB_USER') ?: ''); // Cambiar en producción
define('DB_PASS', getenv('DB_PASS') ?: '');     // Cambiar en producción
define('DB_NAME', getenv('DB_NAME') ?: ''); // Cambiar en producción

// Conexión a la base de datos usando PDO
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error de conexión a la base de datos: " . $e->getMessage());
}

// Configuración general
define('APP_NAME', 'Sistema de Ingreso Técnico - Lucmatek');

// URL base de la aplicación (útil para redirecciones y códigos QR)
// Detectar http o https
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$domain = $_SERVER['HTTP_HOST'];
$folder = dirname($_SERVER['PHP_SELF']);
$base_url = $protocol . "://" . $domain . $folder . "/";

define('APP_URL', $base_url);
?>