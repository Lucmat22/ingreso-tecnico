<?php
require_once 'auth.php';

// Importar clases de PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

require_login();

$id = $_GET['id'] ?? 0;
if (!$id) {
    die("ID no especificado.");
}

$stmt = $pdo->prepare("SELECT numero_ingreso, cliente_nombre, cliente_correo, ruta_pdf FROM ingresos WHERE id = :id");
$stmt->execute([':id' => $id]);
$ingreso = $stmt->fetch();

if (!$ingreso || empty($ingreso['cliente_correo'])) {
    die("No se encontró el ingreso o el cliente no tiene correo registrado.");
}

$para = $ingreso['cliente_correo'];
$ruta_pdf = $ingreso['ruta_pdf'];

// Instancia de PHPMailer
$mail = new PHPMailer(true);
$enviado = false;
$error_msj = '';

try {
    // Configuración del servidor SMTP (Cambiado por los datos proporcionados por el usuario)
    $mail->isSMTP();                                            // Usar SMTP
    $mail->Host = getenv('SMTP_HOST') ?: '';                    // Servidor SMTP
    $mail->SMTPAuth = true;                                   // Habilitar autenticación SMTP
    $mail->Username = getenv('SMTP_USER') ?: '';               // Usuario SMTP
    $mail->Password = getenv('SMTP_PASS') ?: '';                       // Contraseña SMTP
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;         // STARTTLS (Puerto 587)
    $mail->Port = 587;                                    // Puerto TCP

    // Opcional: ignorar problemas de certificado si tu hosting tiene problemas locales
    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        )
    );

    // Destinatarios
    $mail->setFrom(getenv('SMTP_FROM') ?: '', 'Lucmatek - Servicio Técnico');
    $mail->addAddress($para, $ingreso['cliente_nombre']);       // Añadir el cliente
    $mail->addReplyTo(getenv('SMTP_FROM') ?: '', 'Soporte Lucmatek');

    // Adjuntos
    if (file_exists($ruta_pdf)) {
        $mail->addAttachment($ruta_pdf, basename($ruta_pdf));   // Nombre final del PDF
    } else {
        throw new Exception("El archivo PDF no se encontró en el servidor.");
    }

    // Contenido del correo (HTML)
    $mail->isHTML(true);                                        // Formato HTML
    $mail->Subject = 'Documento de Ingreso a Servicio Tecnico - ' . $ingreso['numero_ingreso'];

    // Cuerpo del correo mejorado
    $mail->Body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden;'>
        <div style='background-color: #2563eb; color: white; padding: 20px; text-align: center;'>
            <h2 style='margin: 0;'>Lucmatek</h2>
            <p style='margin: 5px 0 0 0; font-size: 14px; opacity: 0.9;'>Recepción de Servicio Técnico</p>
        </div>
        <div style='padding: 30px; color: #374151; line-height: 1.6;'>
            <p>Estimado/a <strong>{$ingreso['cliente_nombre']}</strong>,</p>
            <p>Adjunto a este correo encontrará el documento formal de ingreso de su equipo a nuestro servicio técnico con número de registro <strong>{$ingreso['numero_ingreso']}</strong>.</p>
            <p>Por favor conserve este documento, ya que detalla el estado en el que fue recibido su equipo y el trabajo a realizar.</p>
            <br>
            <p style='font-size: 13px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 15px;'>
                Si tiene alguna consulta, no dude en responder a este correo.<br>
                Gracias por confiar en Lucmatek.
            </p>
        </div>
    </div>";

    $mail->AltBody = "Hola {$ingreso['cliente_nombre']},\n\nAdjuntamos el documento de ingreso de su equipo (Ref: {$ingreso['numero_ingreso']}). Gracias por confiar en Lucmatek.";

    $mail->send();
    $enviado = true;
} catch (Exception $e) {
    $enviado = false;
    $error_msj = $mail->ErrorInfo;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Estado de Envío</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-lg p-8 max-w-sm w-full text-center">
        <?php if ($enviado): ?>
            <i class="fas fa-envelope-circle-check text-5xl text-blue-500 mb-4"></i>
            <h1 class="text-2xl font-bold text-gray-800 mb-2">¡Correo Enviado!</h1>
            <p class="text-gray-600 mb-6">El documento fue enviado a <br><span
                    class="font-medium text-blue-600"><?= htmlspecialchars($para) ?></span>.</p>
        <?php else: ?>
            <i class="fas fa-exclamation-triangle text-5xl text-red-500 mb-4"></i>
            <h1 class="text-2xl font-bold text-gray-800 mb-2">Error de Envío</h1>
            <p class="text-gray-600 mb-4 text-sm">Hubo un problema de conexión con el servidor de correo.</p>
            <div class="bg-red-50 text-red-700 p-3 rounded text-xs mb-6 text-left overflow-auto h-24">
                <?= htmlspecialchars($error_msj) ?>
            </div>
        <?php endif; ?>
        <a href="index.php"
            class="bg-gray-800 hover:bg-gray-900 text-white font-semibold py-2 px-6 rounded-md transition-colors w-full inline-block">Volver
            al Inicio</a>
    </div>
</body>

</html>