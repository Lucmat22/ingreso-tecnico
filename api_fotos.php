<?php
require_once 'config.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$session_token = $_REQUEST['session'] ?? '';

if (empty($session_token)) {
    echo json_encode(['success' => false, 'message' => 'Sesión no válida.']);
    exit;
}

// Validar que la sesión exista y esté activa
$stmt = $pdo->prepare("SELECT id FROM sesiones_qr WHERE session_token = :token AND estado = 'activa'");
$stmt->execute([':token' => $session_token]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Sesión caducada o inválida. Escanea de nuevo el QR en la computadora.']);
    exit;
}

// 1. Manejar subida de foto (Desde el celular)
if ($action === 'upload' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Error al subir la imagen.']);
        exit;
    }

    $fileTmpPath = $_FILES['foto']['tmp_name'];
    $fileName = $_FILES['foto']['name'];
    $fileSize = $_FILES['foto']['size'];
    $fileType = $_FILES['foto']['type'];

    // Extensiones permitidas
    $allowedfileExtensions = array('jpg', 'gif', 'png', 'jpeg', 'webp');
    $fileNameCmps = explode(".", $fileName);
    $fileExtension = strtolower(end($fileNameCmps));

    if (!in_array($fileExtension, $allowedfileExtensions)) {
        echo json_encode(['success' => false, 'message' => 'Formato no permitido.']);
        exit;
    }

    // Carpeta de destino
    $uploadFileDir = './uploads/temp/';
    if (!is_dir($uploadFileDir)) {
        mkdir($uploadFileDir, 0755, true);
    }

    // Nombre único
    $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
    $dest_path = $uploadFileDir . $newFileName;

    if (move_uploaded_file($fileTmpPath, $dest_path)) {
        // Guardar registro en BD asociado a la sesión
        $stmt_insert = $pdo->prepare("INSERT INTO fotos_temporales (session_token, ruta_archivo) VALUES (:token, :ruta)");
        $stmt_insert->execute([
            ':token' => $session_token,
            ':ruta' => $dest_path
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Foto subida correctamente.',
            'url' => APP_URL . 'uploads/temp/' . $newFileName
        ]);
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al mover el archivo al servidor.']);
        exit;
    }
}

// 2. Listar fotos de la sesión (Para la computadora)
if ($action === 'list' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt_fotos = $pdo->prepare("SELECT id, ruta_archivo FROM fotos_temporales WHERE session_token = :token ORDER BY creado_en DESC");
    $stmt_fotos->execute([':token' => $session_token]);
    $fotos = $stmt_fotos->fetchAll();

    $result = [];
    foreach ($fotos as $f) {
        // Para previsualizar desde web
        $url_relativa = ltrim(str_replace('./', '', $f['ruta_archivo']), '/');
        $result[] = [
            'id' => $f['id'],
            'url' => APP_URL . $url_relativa
        ];
    }

    echo json_encode([
        'success' => true,
        'data' => $result
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Acción no válida.']);
