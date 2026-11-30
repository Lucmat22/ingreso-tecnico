<?php
require_once 'config.php';

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

function redirect_if_logged_in()
{
    if (is_logged_in()) {
        header("Location: index.php");
        exit;
    }
}

function require_login()
{
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

function attempt_login($pdo, $username, $password)
{
    try {
        $stmt = $pdo->prepare("SELECT id, password_hash, nombre_completo, rol FROM usuarios WHERE username = :username LIMIT 1");
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $username;
            $_SESSION['nombre_completo'] = $user['nombre_completo'];
            $_SESSION['rol'] = $user['rol'];
            return true;
        }
    } catch (PDOException $e) {
        return false;
    }

    return false;
}

function logout()
{
    session_unset();
    session_destroy();
}
?>