<?php
require_once 'config.php';

// Validar si el usuario está logueado
function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

// Redirigir al index si ya está logueado (útil para login.php)
function redirect_if_logged_in()
{
    if (is_logged_in()) {
        header("Location: index.php");
        exit;
    }
}

// Redirigir al login si no está logueado (útil para páginas privadas)
function require_login()
{
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

// Procesar login
function attempt_login($pdo, $username, $password)
{
    try {
        $stmt = $pdo->prepare("SELECT id, password_hash, nombre_completo, rol FROM usuarios WHERE username = :username LIMIT 1");
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Login exitoso
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $username;
            $_SESSION['nombre_completo'] = $user['nombre_completo'];
            $_SESSION['rol'] = $user['rol'];
            return true;
        }
    } catch (PDOException $e) {
        // En producción registrar el error en log
        return false;
    }

    return false;
}

// Cerrar sesión
function logout()
{
    session_unset();
    session_destroy();
}
?>