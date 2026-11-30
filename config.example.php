<?php
// ============================================================================
// EJEMPLO DE CONFIGURACION - Portal de Ingreso Tecnico (Lucmatek)
// ============================================================================
// En la version publicada de este repositorio, NINGUNA credencial vive en el
// codigo. Todos los valores sensibles se leen de variables de entorno con
// getenv(). Este archivo documenta las variables requeridas y sirve como
// referencia para crear tu propio config.php / entorno.
//
// Variables de entorno requeridas:
//
//   Base de datos (MySQL / MariaDB)
//     DB_HOST   Servidor de base de datos        (ej. localhost)
//     DB_NAME   Nombre de la base de datos
//     DB_USER   Usuario de la base de datos
//     DB_PASS   Contrasena de la base de datos
//
//   Correo saliente (PHPMailer, SMTP con STARTTLS)
//     SMTP_HOST Servidor SMTP                    (ej. mail.tudominio.com)
//     SMTP_USER Usuario SMTP
//     SMTP_PASS Contrasena SMTP
//     SMTP_FROM Direccion remitente (From / Reply-To)
//
//   Firma electronica de documentos PDF (TCPDF)
//     FIRMA_CONTACTO  Correo de contacto que se incrusta en la firma
//                     digital del PDF (campo ContactInfo).
//
// Ejemplo (Linux, Apache con SetEnv o un archivo .env cargado por tu
// plataforma; NUNCA subas ese archivo al repositorio):
//
//   SetEnv DB_HOST "localhost"
//   SetEnv DB_NAME "ingresos"
//   SetEnv DB_USER "usuario_bd"
//   SetEnv DB_PASS "********"
//   SetEnv SMTP_HOST "mail.tudominio.com"
//   SetEnv SMTP_USER "usuario_smtp"
//   SetEnv SMTP_PASS "********"
//   SetEnv SMTP_FROM "taller@tudominio.com"
//   SetEnv FIRMA_CONTACTO "taller@tudominio.com"
// ============================================================================

session_start();
date_default_timezone_set('America/Guayaquil');

// Configuracion de la base de datos (desde el entorno, sin literales)
define('DB_HOST', getenv('DB_HOST') ?: '');
define('DB_USER', getenv('DB_USER') ?: '');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: '');

// Conexion a la base de datos usando PDO
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error de conexion a la base de datos: " . $e->getMessage());
}

// Configuracion general
define('APP_NAME', 'Sistema de Ingreso Tecnico - Lucmatek');

$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$domain = $_SERVER['HTTP_HOST'];
$folder = dirname($_SERVER['PHP_SELF']);
$base_url = $protocol . "://" . $domain . $folder . "/";

define('APP_URL', $base_url);
