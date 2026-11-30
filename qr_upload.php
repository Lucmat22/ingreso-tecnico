<?php
require_once 'config.php';

$session_token = $_GET['session'] ?? '';

if (empty($session_token)) {
    die("Error: No se proporcionó código de sesión.");
}

// Validar que la sesión exista
$stmt = $pdo->prepare("SELECT id FROM sesiones_qr WHERE session_token = :token AND estado = 'activa'");
$stmt->execute([':token' => $session_token]);
if (!$stmt->fetch()) {
    $error_msg = "Sesión inválida o ya expiró. Por favor, escanea un nuevo código QR en la computadora.";
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <!-- Optimizado para móviles -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Subir Fotos - Lucmatek</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background-color: #f3f4f6;
        }

        .spinner {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            100% {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body class="h-screen flex flex-col">

    <div class="bg-blue-600 text-white p-4 shadow-md flex items-center justify-between">
        <div class="font-bold text-lg"><i class="fas fa-tools mr-2"></i> Lucmatek</div>
        <div class="text-xs bg-blue-700 px-2 py-1 rounded">Modo QR</div>
    </div>

    <div class="flex-1 overflow-y-auto p-4 flex flex-col items-center justify-center">

        <?php if (isset($error_msg)): ?>
            <div class="text-center p-6 bg-white rounded-xl shadow-sm border border-red-200">
                <i class="fas fa-times-circle text-red-500 text-5xl mb-4"></i>
                <h2 class="text-xl font-bold text-gray-800 mb-2">Error de Sesión</h2>
                <p class="text-gray-600 mb-4">
                    <?= htmlspecialchars($error_msg) ?>
                </p>
            </div>
        <?php else: ?>

            <div class="w-full max-w-sm bg-white rounded-2xl shadow-sm border border-gray-100 p-6 text-center">
                <div class="w-20 h-20 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-camera text-3xl text-blue-600"></i>
                </div>

                <h2 class="text-2xl font-bold text-gray-800 mb-2">Tomar Fotos</h2>
                <p class="text-gray-500 text-sm mb-8">
                    Toma fotografías del equipo con tu celular. Las imágenes aparecerán automáticamente en la pantalla de la
                    computadora.
                </p>

                <!-- Input File oculto, forzamos abrir la cámara si es posible -->
                <input type="file" id="camera_input" accept="image/*" capture="environment" style="display: none;">
                <input type="file" id="gallery_input" accept="image/*" style="display: none;">

                <div class="grid grid-cols-2 gap-4">
                    <button onclick="document.getElementById('camera_input').click()"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-4 rounded-xl shadow-sm flex flex-col items-center justify-center transition-colors">
                        <i class="fas fa-camera text-2xl mb-2"></i>
                        <span>Cámara</span>
                    </button>

                    <button onclick="document.getElementById('gallery_input').click()"
                        class="bg-white hover:bg-gray-50 text-gray-700 font-semibold py-4 border border-gray-300 rounded-xl shadow-sm flex flex-col items-center justify-center transition-colors">
                        <i class="fas fa-images text-2xl mb-2"></i>
                        <span>Galería</span>
                    </button>
                </div>

                <div id="uploading_status" class="hidden mt-6 text-blue-600 font-medium">
                    <i class="fas fa-circle-notch spinner mr-2"></i> Subiendo imagen...
                </div>
            </div>

            <!-- Últimas subidas locales -->
            <div class="w-full max-w-sm mt-6">
                <h3 class="text-sm font-semibold text-gray-500 mb-3 ml-2 uppercase tracking-wider">Últimas subidas</h3>
                <div id="local_gallery" class="grid grid-cols-3 gap-2">
                    <!-- Miniaturas locales -->
                </div>
            </div>

        <?php endif; ?>

    </div>

    <script>
        const sessionToken = "<?= htmlspecialchars($session_token) ?>";

        function handleFileUpload(event) {
            const file = event.target.files[0];
            if (!file) return;

            const formData = new FormData();
            formData.append('foto', file);

            const statusDiv = document.getElementById('uploading_status');
            statusDiv.classList.remove('hidden');

            // Generar miniatura local inmediata para feedback rápido
            const localUrl = URL.createObjectURL(file);

            fetch(`api_fotos.php?action=upload&session=${sessionToken}`, {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    statusDiv.classList.add('hidden');
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: '¡Subida!',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000
                        });

                        // Agregar miniatura a la galería local
                        const gallery = document.getElementById('local_gallery');
                        const imgDiv = document.createElement('div');
                        imgDiv.className = "aspect-square rounded-lg bg-gray-200 overflow-hidden shadow-sm";
                        imgDiv.innerHTML = `<img src="${localUrl}" class="w-full h-full object-cover">`;
                        gallery.prepend(imgDiv);

                    } else {
                        Swal.fire('Error', data.message || 'Error desconocido al subir.', 'error');
                    }
                })
                .catch(error => {
                    statusDiv.classList.add('hidden');
                    Swal.fire('Error', 'Fallo de conexión al subir la imagen.', 'error');
                })
                .finally(() => {
                    // Resetear inputs para poder subir la misma foto otra vez si se deseara
                    event.target.value = '';
                });
        }

        document.getElementById('camera_input')?.addEventListener('change', handleFileUpload);
        document.getElementById('gallery_input')?.addEventListener('change', handleFileUpload);
    </script>
</body>

</html>