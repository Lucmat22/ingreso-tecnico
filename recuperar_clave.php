<?php
require_once 'config.php';

// Cargar librerías de PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identificador = trim($_POST['identificador']);

    if (empty($identificador)) {
        $mensaje = "Debe ingresar su usuario o correo electrónico.";
        $tipo_mensaje = "error";
    } else {
        try {
            // Buscar al usuario por username o email
            $stmt = $pdo->prepare("SELECT id, username, email, nombre_completo FROM usuarios WHERE username = ? OR email = ? LIMIT 1");
            $stmt->execute([$identificador, $identificador]);
            $usuario = $stmt->fetch();

            if ($usuario && !empty($usuario['email'])) {
                // Generar nueva contraseña aleatoria
                $nueva_clave = substr(md5(uniqid(rand(), true)), 0, 8); // 8 caracteres al azar
                $hash = password_hash($nueva_clave, PASSWORD_DEFAULT);

                // Actualizar DB
                $stmt_update = $pdo->prepare("UPDATE usuarios SET password_hash = ? WHERE id = ?");
                $stmt_update->execute([$hash, $usuario['id']]);

                // Enviar correo
                $mail = new PHPMailer(true);

                try {
                    $mail->isSMTP();
                    $mail->Host = getenv('SMTP_HOST') ?: '';
                    $mail->SMTPAuth = true;
                    $mail->Username = getenv('SMTP_USER') ?: ''; // Usamos la cuenta general que ya probamos que funciona
                    $mail->Password = getenv('SMTP_PASS') ?: ''; // Contraseña confirmada
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = 587;
                    $mail->CharSet = 'UTF-8';

                    // Opcional: ignorar problemas de certificado si el hosting tiene problemas locales
                    $mail->SMTPOptions = array(
                        'ssl' => array(
                            'verify_peer' => false,
                            'verify_peer_name' => false,
                            'allow_self_signed' => true
                        )
                    );

                    // Remitente y Destinatario
                    $mail->setFrom(getenv('SMTP_FROM') ?: '', 'Sistema Lucmatek');
                    $mail->addAddress($usuario['email'], $usuario['nombre_completo']);

                    $mail->isHTML(true);
                    $mail->Subject = 'Recuperación de Contraseña - Lucmatek';
                    $mail->Body = "
                    <div style='font-family: sans-serif; max-width: 600px; margin: 0 auto;'>
                        <h2 style='color: #2563eb;'>Recuperación de Acceso</h2>
                        <p>Hola <strong>{$usuario['nombre_completo']}</strong>,</p>
                        <p>Se ha solicitado el restablecimiento de tu contraseña para el sistema de Ingres de Equipos.</p>
                        <p>Tu nueva contraseña temporal es: <strong style='font-size: 18px; color: #d97706; background: #fef3c7; padding: 5px 10px; border-radius: 5px;'>{$nueva_clave}</strong></p>
                        <p>Tu usuario de acceso es: <strong>{$usuario['username']}</strong></p>
                        <hr style='border: 1px solid #eee; margin: 20px 0;'>
                        <p style='font-size: 12px; color: #666;'>Te recomendamos entrar al sistema y cambiar esta contraseña desde la pestaña Administración (si eres administrador) o solicitar a un administrador que la cambie por ti.</p>
                        <p style='font-size: 12px; color: #666;'>Atte. Equipo IT Lucmatek</p>
                    </div>
                ";

                    $mail->send();

                    $mensaje = "Se ha enviado una nueva contraseña temporal a tu correo electrónico registrado.";
                    $tipo_mensaje = "success";
                } catch (Exception $e) {
                    $mensaje = "Error al conectar con el servidor de correos: " . $mail->ErrorInfo;
                    $tipo_mensaje = "error";
                }
            } elseif ($usuario && empty($usuario['email'])) {
                $mensaje = "Tu usuario no tiene un correo electrónico registrado. Contacta un Administrador.";
                $tipo_mensaje = "error";
            } else {
                // Mensaje genérico por seguridad
                $mensaje = "Si el usuario o correo existe en nuestro sistema, se le enviará un enlace de recuperación.";
                $tipo_mensaje = "success";
            }
        } catch (Exception $e) {
            $mensaje = "Error del sistema o al enviar el correo. Contacte a soporte.";
            $tipo_mensaje = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - Lucmatek</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-gray-50 flex h-screen items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-md space-y-8 bg-white p-10 rounded-xl shadow-lg border border-gray-100">
        <div>
            <div class="flex justify-center">
                <div class="h-16 w-16 bg-blue-100 rounded-full flex items-center justify-center shadow-inner">
                    <i class="fas fa-unlock-alt text-3xl text-blue-600"></i>
                </div>
            </div>
            <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                Recuperación
            </h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                O ingresa tu usuario si ya tienes cuenta
            </p>
        </div>

        <?php if ($mensaje): ?>
            <div
                class="p-4 rounded-md <?= $tipo_mensaje === 'success' ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-red-800 border border-red-200' ?>">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i
                            class="fas <?= $tipo_mensaje === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mt-0.5"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium">
                            <?= htmlspecialchars($mensaje) ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <form class="mt-8 space-y-6" action="recuperar_clave.php" method="POST">
            <div>
                <label for="identificador" class="block text-sm font-medium text-gray-700">Usuario o Correo
                    Electrónico</label>
                <div class="mt-1 relative rounded-md shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-user-circle text-gray-400"></i>
                    </div>
                    <input type="text" name="identificador" id="identificador" required
                        class="focus:ring-blue-500 focus:border-blue-500 block w-full pl-10 sm:text-sm border-gray-300 rounded-md py-3 text-gray-900 border"
                        placeholder="ej. admin o correo@empresa.com">
                </div>
            </div>

            <div>
                <button type="submit"
                    class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 shadow-sm transition-colors">
                    <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                        <i class="fas fa-paper-plane text-blue-500 group-hover:text-blue-400"></i>
                    </span>
                    Enviar Clave Temporal
                </button>
            </div>
        </form>

        <div class="text-center mt-6">
            <a href="login.php" class="text-sm font-medium text-blue-600 hover:text-blue-500">
                <i class="fas fa-arrow-left mr-1"></i> Volver al Login
            </a>
        </div>
    </div>
</body>

</html>