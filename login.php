<?php
require_once 'auth.php';

// Si ya está logueado, redirigir al index
redirect_if_logged_in();

$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $captcha_input = trim($_POST['captcha'] ?? '');

    // Validar el Captcha
    if (!isset($_SESSION['captcha_answer']) || $captcha_input != $_SESSION['captcha_answer']) {
        $error_msg = 'Error de seguridad: Resultado matemático incorrecto.';
    } elseif (empty($username) || empty($password)) {
        $error_msg = 'Por favor, ingresa tu usuario y contraseña.';
    } else {
        if (attempt_login($pdo, $username, $password)) {
            // Limpiar captcha en éxito
            unset($_SESSION['captcha_answer']);
            header("Location: index.php");
            exit;
        } else {
            $error_msg = 'Credenciales incorrectas. Inténtalo de nuevo.';
        }
    }
}

// Generar nuevo desafío Captcha
$num1 = rand(1, 9);
$num2 = rand(1, 9);
$_SESSION['captcha_answer'] = $num1 + $num2;
$captcha_question = "¿Cuánto es $num1 + $num2?";
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Ingreso Técnico Lucmatek</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f3f4f6;
            background-image: radial-gradient(#e5e7eb 1px, transparent 1px);
            background-size: 20px 20px;
        }
    </style>
</head>

<body class="min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100">
        <div class="bg-blue-600 p-6 text-center">
            <!-- Espacio para el Logo de Lucmatek -->
            <div class="w-16 h-16 mx-auto bg-white rounded-full flex items-center justify-center shadow-inner mb-3">
                <i class="fas fa-tools text-3xl text-blue-600"></i>
            </div>
            <h2 class="text-2xl font-bold text-white">Lucmatek</h2>
            <p class="text-blue-100 mt-1">Portal de Servicio Técnico</p>
        </div>

        <div class="p-8">
            <h3 class="text-xl font-semibold text-gray-800 mb-6 text-center">Iniciar Sesión</h3>

            <?php if (!empty($error_msg)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-circle text-red-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-red-700">
                                <?= htmlspecialchars($error_msg) ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="space-y-5">
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700">Usuario</label>
                    <div class="mt-1 relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-user text-gray-400"></i>
                        </div>
                        <input type="text" name="username" id="username"
                            class="focus:ring-blue-500 focus:border-blue-500 block w-full pl-10 sm:text-sm border-gray-300 rounded-md py-3 bg-gray-50 text-gray-900 border"
                            placeholder="tec.juan" required>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label for="password" class="block text-sm font-medium leading-6 text-gray-900">
                            Contraseña
                        </label>
                        <div class="text-sm">
                            <a href="recuperar_clave.php"
                                class="font-semibold text-blue-600 hover:text-blue-500">¿Olvidaste tu contraseña?</a>
                        </div>
                    </div>
                    <div class="mt-2 relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-lock text-gray-400"></i>
                        </div>
                        <input id="password" name="password" type="password" required
                            class="block w-full rounded-md border-0 py-2.5 pl-10 pr-10 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                        <button type="button" onclick="togglePasswordVisibility('password', this)"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-blue-600 focus:outline-none transition-colors">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="captcha" class="block text-sm font-medium text-gray-700">Comprobación de
                        Seguridad</label>
                    <div class="mt-1 flex rounded-md shadow-sm">
                        <span
                            class="inline-flex items-center px-4 rounded-l-md border border-r-0 border-gray-300 bg-gray-100 text-gray-600 font-bold text-sm">
                            <?= $captcha_question ?>
                        </span>
                        <input type="number" name="captcha" id="captcha"
                            class="focus:ring-blue-500 focus:border-blue-500 flex-1 min-w-0 block w-full rounded-none rounded-r-md sm:text-sm border-gray-300 py-3 px-3 bg-gray-50 border"
                            placeholder="Escribe el resultado..." required>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit"
                        class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-200">
                        <i class="fas fa-sign-in-alt mr-2 mt-1"></i> Ingresar al Sistema
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-gray-50 border-t border-gray-100 p-4 text-center text-sm text-gray-500">
            &copy;
            <?= date('Y') ?> Lucmatek. Todos los derechos reservados.
        </div>
    </div>
    <script>
        function togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>

</html>