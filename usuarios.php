<?php
require_once 'auth.php';
require_login();

// Proteger vista: solo administradores
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    die("<div style='text-align:center; padding: 50px; font-family:sans-serif;'><h1>Acceso Denegado</h1><p>No tienes permisos para ver esta página, solo los administradores pueden gestionar usuarios.</p><a href='index.php'>Volver al inicio</a></div>");
}

$mensaje = '';
$tipo_mensaje = '';

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        try {
            if ($_POST['action'] === 'crear_usuario') {
                $username = trim($_POST['username']);
                $nombre_completo = trim($_POST['nombre_completo']);
                $email = trim($_POST['email'] ?? '');
                $rol = $_POST['rol'] === 'admin' ? 'admin' : 'tecnico';
                $password = $_POST['password'];

                if (empty($username) || empty($password) || empty($nombre_completo)) {
                    throw new Exception("Todos los campos obligatorios deben estar llenos.");
                }

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("INSERT INTO usuarios (username, email, password_hash, nombre_completo, rol) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$username, $email, $hash, $nombre_completo, $rol]);

                $mensaje = "Usuario creado exitosamente.";
                $tipo_mensaje = "success";

            } elseif ($_POST['action'] === 'cambiar_clave') {
                $id_usuario = (int) $_POST['user_id'];
                $nueva_clave = $_POST['nueva_clave'];

                if (empty($nueva_clave)) {
                    throw new Exception("La contraseña no puede estar vacía.");
                }

                $hash = password_hash($nueva_clave, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("UPDATE usuarios SET password_hash = ? WHERE id = ?");
                $stmt->execute([$hash, $id_usuario]);

                $mensaje = "Contraseña actualizada exitosamente.";
                $tipo_mensaje = "success";
            } elseif ($_POST['action'] === 'editar_usuario') {
                $id_usuario = (int) $_POST['user_id'];
                $username = trim($_POST['username']);
                $nombre_completo = trim($_POST['nombre_completo']);
                $email = trim($_POST['email'] ?? '');
                $rol = $_POST['rol'] === 'admin' ? 'admin' : 'tecnico';

                if (empty($username) || empty($nombre_completo)) {
                    throw new Exception("Los campos Usuario y Nombre son obligatorios.");
                }

                // Prevenir que el admin pierda su rol por accidente si se edita a sí mismo
                if ($id_usuario === $_SESSION['user_id'] && $rol !== 'admin') {
                    throw new Exception("No puedes quitarte el rol de administrador a ti mismo.");
                }

                $stmt = $pdo->prepare("UPDATE usuarios SET username = ?, nombre_completo = ?, email = ?, rol = ? WHERE id = ?");
                $stmt->execute([$username, $nombre_completo, $email, $rol, $id_usuario]);

                $mensaje = "Usuario actualizado correctamente.";
                $tipo_mensaje = "success";

            } elseif ($_POST['action'] === 'eliminar_usuario') {
                $id_usuario = (int) $_POST['user_id'];

                if ($id_usuario === $_SESSION['user_id']) {
                    throw new Exception("Error de seguridad: No puedes eliminar tu propio usuario activo.");
                }

                $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
                $stmt->execute([$id_usuario]);

                $mensaje = "Usuario eliminado para siempre.";
                $tipo_mensaje = "success";
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicado // constraints (like username / email unique or foreign keys)
                $mensaje = "Error: El nombre de usuario o correo ya existe, o el usuario tiene ingresos registrados a su nombre.";
            } else {
                $mensaje = "Error de Base de Datos: " . $e->getMessage();
            }
            $tipo_mensaje = "error";
        } catch (Exception $e) {
            $mensaje = $e->getMessage();
            $tipo_mensaje = "error";
        }
    } elseif (isset($_POST['action_firma'])) {
        try {
            if ($_POST['action_firma'] === 'subir_firma') {
                $id_usuario = $_SESSION['user_id']; // Forzamos que se guarde en el Admin que está subiendo esto

                if (!isset($_FILES['firma_archivo']) || $_FILES['firma_archivo']['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception("Por favor, seleccione una imagen válida para la firma visual.");
                }

                $archivo = $_FILES['firma_archivo'];
                $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
                $permitidos = ['png', 'jpg', 'jpeg'];

                if (!in_array($ext, $permitidos)) {
                    throw new Exception("Formato no válido. Solo se permiten imágenes PNG o JPG.");
                }

                $dir_firmas = __DIR__ . '/uploads/firmas/';
                if (!is_dir($dir_firmas)) {
                    mkdir($dir_firmas, 0755, true);
                }

                $nuevo_nombre = "firma_visual_admin_" . time() . "." . $ext;
                $ruta_destino_relativa = 'uploads/firmas/' . $nuevo_nombre;
                $ruta_destino_absoluta = $dir_firmas . $nuevo_nombre;

                if (move_uploaded_file($archivo['tmp_name'], $ruta_destino_absoluta)) {
                    $stmt = $pdo->prepare("UPDATE usuarios SET firma_path = ? WHERE id = ?");
                    $stmt->execute([$ruta_destino_relativa, $id_usuario]);

                    $mensaje = "Firma visual (Imagen) cargada y asignada globalmente a los PDFs.";
                    $tipo_mensaje = "success";
                } else {
                    throw new Exception("Error al mover el archivo de firma visual.");
                }
            } elseif ($_POST['action_firma'] === 'subir_p12') {
                $id_usuario = $_SESSION['user_id'];
                $password_p12 = trim($_POST['p12_password']);

                if (empty($password_p12)) {
                    throw new Exception("Debes proporcionar la contraseña del archivo P12 para poder usarlo.");
                }

                if (!isset($_FILES['p12_archivo']) || $_FILES['p12_archivo']['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception("Por favor, seleccione un archivo .p12 válido.");
                }

                $archivo = $_FILES['p12_archivo'];
                $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));

                if ($ext !== 'p12' && $ext !== 'pfx') {
                    throw new Exception("El archivo debe ser de extensión .p12 o .pfx.");
                }

                $dir_firmas = __DIR__ . '/uploads/firmas/';
                if (!is_dir($dir_firmas)) {
                    mkdir($dir_firmas, 0755, true);
                }

                $nuevo_nombre = "certificado_admin_" . time() . ".p12";
                $ruta_destino_relativa = 'uploads/firmas/' . $nuevo_nombre;
                $ruta_destino_absoluta = $dir_firmas . $nuevo_nombre;

                if (move_uploaded_file($archivo['tmp_name'], $ruta_destino_absoluta)) {
                    $stmt = $pdo->prepare("UPDATE usuarios SET p12_path = ?, p12_password = ? WHERE id = ?");
                    $stmt->execute([$ruta_destino_relativa, $password_p12, $id_usuario]);

                    $mensaje = "Certificado P12 subido y configurado. Ahora todos los nuevos PDFs tendrán firma criptográfica.";
                    $tipo_mensaje = "success";
                } else {
                    throw new Exception("Error al mover el archivo P12.");
                }
            }
        } catch (Exception $e) {
            $mensaje = $e->getMessage();
            $tipo_mensaje = "error";
        }
    }
}

// Obtener todos los usuarios (Con auto-parche si falta columnas de firmas)
try {
    $stmt = $pdo->query("SELECT id, username, email, nombre_completo, rol, creado_en, firma_path, p12_path, p12_password FROM usuarios ORDER BY id ASC");
    $usuarios = $stmt->fetchAll();
} catch (PDOException $e) {
    if ($e->getCode() == '42S22' || strpos($e->getMessage(), 'firma_path') !== false || strpos($e->getMessage(), 'p12_path') !== false) {

        // Auto-patch seguro por columna
        $columnas_requeridas = [
            'firma_path' => 'VARCHAR(255) DEFAULT NULL',
            'p12_path' => 'VARCHAR(255) DEFAULT NULL',
            'p12_password' => 'VARCHAR(255) DEFAULT NULL',
        ];

        foreach ($columnas_requeridas as $col => $def) {
            $check = $pdo->prepare("SHOW COLUMNS FROM usuarios LIKE ?");
            $check->execute([$col]);
            if ($check->rowCount() == 0) {
                $pdo->exec("ALTER TABLE usuarios ADD COLUMN $col $def");
            }
        }

        // Reintentamos la consulta
        $stmt = $pdo->query("SELECT id, username, email, nombre_completo, rol, creado_en, firma_path, p12_path, p12_password FROM usuarios ORDER BY id ASC");
        $usuarios = $stmt->fetchAll();

    } else {
        die("Error de Base de Datos: " . $e->getMessage());
    }
}

// Búsqueda de la firma del Admin actual logueado
$stmt_admin = $pdo->prepare("SELECT firma_path, p12_path FROM usuarios WHERE id = ?");
$stmt_admin->execute([$_SESSION['user_id']]);
$datos_mi_firma = $stmt_admin->fetch();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Usuarios - Lucmatek</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8fafc;
        }
    </style>
</head>

<body class="text-gray-800 pb-12">

    <!-- Navbar -->
    <nav class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex">
                    <div class="flex-shrink-0 flex items-center">
                        <i class="fas fa-tools text-2xl text-blue-600 mr-2"></i>
                        <span class="font-bold text-xl text-gray-900 hidden sm:inline">Lucmatek Intake</span>
                    </div>
                    <div class="hidden sm:-my-px sm:ml-6 sm:flex sm:space-x-8">
                        <a href="index.php"
                            class="border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Dashboard</a>
                        <a href="nuevo_ingreso.php"
                            class="border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Nuevo
                            Ingreso</a>
                        <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                            <a href="usuarios.php"
                                class="border-blue-500 text-gray-900 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Administración</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flex items-center">
                    <span class="text-sm text-gray-500 mr-4 hidden sm:inline">Hola, <span
                            class="font-semibold text-gray-700">
                            <?= htmlspecialchars($_SESSION['nombre_completo']) ?>
                        </span></span>
                    <a href="index.php?logout=1"
                        class="text-sm font-medium text-red-600 hover:text-red-500 transition-colors">
                        <i class="fas fa-sign-out-alt mr-1"></i> Salir
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">

        <?php if ($mensaje): ?>
            <div
                class="mb-6 p-4 rounded-md <?= $tipo_mensaje === 'success' ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-red-800 border border-red-200' ?>">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900"><i class="fas fa-users-cog mr-2"></i> Gestión de Usuarios</h1>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            <!-- Columna Izquierda: Listado -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white shadow overflow-hidden sm:rounded-lg border border-gray-200">
                    <div
                        class="px-4 py-5 sm:px-6 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">Usuarios Registrados</h3>
                    </div>
                    <ul role="list" class="divide-y divide-gray-200">
                        <?php foreach ($usuarios as $u): ?>
                            <li class="px-4 py-4 sm:px-6 flex items-center justify-between hover:bg-gray-50">
                                <div>
                                    <p class="text-sm font-bold text-gray-900">
                                        <i class="fas fa-user-circle text-gray-400 mr-1"></i>
                                        <?= htmlspecialchars($u['nombre_completo']) ?>
                                        <span
                                            class="ml-2 px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $u['rol'] === 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' ?>">
                                            <?= htmlspecialchars(strtoupper($u['rol'])) ?>
                                        </span>
                                    </p>
                                    <p class="text-sm text-gray-500 mt-1">Username (Login): <span
                                            class="font-mono bg-gray-100 px-1 rounded">
                                            <?= htmlspecialchars($u['username']) ?>
                                        </span></p>
                                </div>
                                <!-- Botones de Acción -->
                                <div class="flex space-x-2">
                                    <button
                                        onclick="abrirEditarUsuario(<?= $u['id'] ?>, '<?= htmlspecialchars($u['username'], ENT_QUOTES) ?>', '<?= htmlspecialchars($u['nombre_completo'], ENT_QUOTES) ?>', '<?= htmlspecialchars($u['email'] ?? '', ENT_QUOTES) ?>', '<?= $u['rol'] ?>')"
                                        class="inline-flex items-center px-2 py-1.5 border border-gray-300 shadow-sm text-xs font-medium rounded text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                                        title="Editar Usuario">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button
                                        onclick="abrirCambioClave(<?= $u['id'] ?>, '<?= htmlspecialchars($u['username'], ENT_QUOTES) ?>')"
                                        class="inline-flex items-center px-2 py-1.5 border border-gray-300 shadow-sm text-xs font-medium rounded text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500"
                                        title="Cambiar Clave">
                                        <i class="fas fa-key"></i>
                                    </button>
                                    <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                        <form action="usuarios.php" method="POST" class="inline"
                                            onsubmit="return confirm('¿Estás seguro de que deseas eliminar este usuario para siempre?');">
                                            <input type="hidden" name="action" value="eliminar_usuario">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <button type="submit"
                                                class="inline-flex items-center px-2 py-1.5 border border-transparent shadow-sm text-xs font-medium rounded text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500"
                                                title="Eliminar Usuario">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Formulario Oculto Cambiar Clave -->
                <div id="form_cambio_clave"
                    class="hidden bg-yellow-50 shadow sm:rounded-lg border border-yellow-200 p-6">
                    <h3 class="text-lg font-medium text-yellow-800 mb-4"><i class="fas fa-lock mr-2"></i> Cambiar
                        contraseña a <span id="span_user_target" class="font-bold"></span></h3>
                    <form action="usuarios.php" method="POST" class="flex items-end gap-4">
                        <input type="hidden" name="action" value="cambiar_clave">
                        <input type="hidden" name="user_id" id="input_user_id_clave" value="">

                        <div class="flex-1">
                            <label for="nueva_clave" class="block text-sm font-medium text-yellow-800">Nueva
                                Contraseña</label>
                            <div class="relative mt-1">
                                <input type="password" name="nueva_clave" id="nueva_clave"
                                    class="shadow-sm block w-full sm:text-sm border-yellow-300 rounded-md py-2 px-3 pr-10 focus:ring-yellow-500 focus:border-yellow-500"
                                    required placeholder="Escriba la nueva clave...">
                                <button type="button" onclick="togglePasswordVisibility('nueva_clave', this)"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-yellow-600 focus:outline-none transition-colors">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <button type="submit"
                            class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-yellow-600 hover:bg-yellow-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500">
                            Actualizar
                        </button>
                        <button type="button" onclick="cerrarFormularios()"
                            class="py-2 px-4 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">Cancelar</button>
                    </form>
                </div>

                <!-- Formulario Oculto Editar Usuario -->
                <div id="form_editar_usuario" class="hidden bg-blue-50 shadow sm:rounded-lg border border-blue-200 p-6">
                    <h3 class="text-lg font-medium text-blue-800 mb-4"><i class="fas fa-user-edit mr-2"></i> Editar
                        Usuario</h3>
                    <form action="usuarios.php" method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="editar_usuario">
                        <input type="hidden" name="user_id" id="edit_user_id" value="">

                        <div>
                            <label class="block text-sm font-medium text-blue-800">Nombre Completo</label>
                            <input type="text" name="nombre_completo" id="edit_nombre_completo"
                                class="mt-1 block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border bg-white"
                                required>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-blue-800">Usuario (Login)</label>
                                <input type="text" name="username" id="edit_username"
                                    class="mt-1 block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border bg-white"
                                    required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-blue-800">Correo Electrónico (Para
                                    Recuperación)</label>
                                <input type="email" name="email" id="edit_email"
                                    class="mt-1 block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border bg-white"
                                    placeholder="usuario@correo.com">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-blue-800">Nivel de Acceso</label>
                            <select name="rol" id="edit_rol"
                                class="mt-1 block w-full py-2 px-3 border-gray-300 sm:text-sm border rounded-md">
                                <option value="tecnico">Técnico (Solo crea ingresos)</option>
                                <option value="admin">Administrador (Acceso total)</option>
                            </select>
                        </div>

                        <div class="flex justify-end gap-3 mt-4">
                            <button type="button" onclick="cerrarFormularios()"
                                class="py-2 px-4 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">Cancelar</button>
                            <button type="submit"
                                class="py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">Guardar
                                Cambios</button>
                        </div>
                    </form>
                </div>

            </div>

        </div>

        <!-- Columna Derecha: Formularios e Info -->
        <div class="space-y-6">
            <!-- Crear Usuario -->
            <div class="bg-white shadow sm:rounded-lg border border-gray-200">
                <div class="px-4 py-5 sm:px-6 border-b border-gray-200 bg-gray-50">
                    <h3 class="text-lg leading-6 font-medium text-gray-900"><i
                            class="fas fa-user-plus mr-2 text-blue-600"></i> Nuevo Usuario</h3>
                </div>
                <div class="p-6">
                    <form action="usuarios.php" method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="crear_usuario">

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nombre Completo (Ej. Juan
                                Perez)</label>
                            <input type="text" name="nombre_completo"
                                class="mt-1 shadow-sm block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border"
                                required>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Usuario de Ingreso (Ej.
                                juanp)</label>
                            <input type="text" name="username"
                                class="mt-1 shadow-sm block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border"
                                required>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Correo Electrónico (Para
                                recuperar clave)</label>
                            <input type="email" name="email"
                                class="mt-1 shadow-sm block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border"
                                placeholder="opcional@correo.com">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Contraseña Inicial</label>
                            <div class="relative mt-1">
                                <input id="pwd_new" type="password" name="password"
                                    class="shadow-sm block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 pr-10 border"
                                    required>
                                <button type="button" onclick="togglePasswordVisibility('pwd_new', this)"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-blue-600 focus:outline-none transition-colors">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nivel de Acceso</label>
                            <select name="rol"
                                class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm border rounded-md">
                                <option value="tecnico">Técnico (Solo crea ingresos)</option>
                                <option value="admin">Administrador (Acceso total)</option>
                            </select>
                        </div>

                        <button type="submit"
                            class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Registrar Usuario
                        </button>
                    </form>
                </div>
            </div>

            <!-- Configuración de Correo -->
            <div class="bg-blue-50 sm:rounded-lg border border-blue-200 p-6 shadow">
                <h3 class="text-lg font-medium text-blue-900 mb-2"><i class="fas fa-envelope-open-text mr-2"></i>
                    Configuración de Correo</h3>
                <p class="text-sm text-blue-800 mb-2">Los correos con los PDF a los clientes se encuentran
                    parametrizados hacia tu servidor SMTP para garantizar la máxima entregabilidad.</p>
                <div class="bg-white p-3 rounded border border-blue-100 text-sm font-mono text-gray-600">
                    HOST: mail.lucmatek.com:587<br>
                    FROM: tu-correo@tudominio.com<br>
                    SECURE: STARTTLS
                </div>
                <p class="text-xs text-gray-500 mt-2 italic">Para editar estas credenciales, manipular
                    "enviar_correo.php".</p>
            </div>

            <!-- Configuración de Firma Global (Imagen + P12) -->
            <div class="bg-green-50 sm:rounded-lg border border-green-200 p-6 shadow">
                <h3 class="text-lg font-medium text-green-900 mb-2"><i class="fas fa-certificate mr-2"></i> Sello y
                    Firma Digital (Global)</h3>
                <p class="text-sm text-green-800 mb-4">Esta firma electrónica e imagen se estampará en TODOS los
                    ingresos generados por los técnicos, validando legalmente a nombre de la empresa.</p>

                <!-- Imagen de Firma -->
                <div class="mb-6 p-4 bg-white rounded border border-green-100">
                    <h4 class="font-bold text-sm text-gray-700 mb-2"><i class="fas fa-pen-nib text-green-600"></i> Firma
                        Visual (Imagen)</h4>
                    <?php if (!empty($datos_mi_firma['firma_path'])): ?>
                        <img src="<?= htmlspecialchars($datos_mi_firma['firma_path']) ?>"
                            class="h-16 object-contain border p-1 rounded mb-3" alt="Firma Visual">
                    <?php endif; ?>

                    <form action="usuarios.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action_firma" value="subir_firma">
                        <input type="file" name="firma_archivo" accept="image/png, image/jpeg"
                            class="block w-full text-xs text-gray-500 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-xs file:bg-green-100 file:text-green-700 mb-2"
                            required>
                        <button type="submit"
                            class="w-full py-1.5 px-3 border border-transparent shadow-sm text-xs font-medium rounded-md text-white bg-green-600 hover:bg-green-700">Subir
                            Firma Imagen</button>
                    </form>
                </div>

                <!-- Archivo P12 -->
                <div class="p-4 bg-white rounded border border-green-100">
                    <h4 class="font-bold text-sm text-gray-700 mb-2"><i class="fas fa-lock text-green-600"></i>
                        Certificado PKCS #12 Criptográfico</h4>
                    <?php if (!empty($datos_mi_firma['p12_path'])): ?>
                        <div class="mb-3 text-xs bg-green-100 text-green-800 p-2 rounded flex items-center">
                            <i class="fas fa-check-circle mr-1"></i> Certificado .p12 Activo y Cargado. Subir de nuevo para
                            reemplazar.
                        </div>
                    <?php endif; ?>

                    <form action="usuarios.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action_firma" value="subir_p12">

                        <label class="block text-xs font-medium text-gray-700 mb-1">Cargar certificado (.p12 o
                            .pfx)</label>
                        <input type="file" name="p12_archivo" accept=".p12,.pfx"
                            class="block w-full text-xs text-gray-500 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-xs file:bg-green-100 file:text-green-700 mb-2"
                            required>

                        <label class="block text-xs font-medium text-gray-700 mb-1">Contraseña del Certificado
                            P12</label>
                        <div class="relative mb-3">
                            <input id="pwd_p12" type="password" name="p12_password"
                                class="block w-full sm:text-sm border-gray-300 rounded shadow-sm py-1.5 px-2 pr-10 border focus:ring-green-500"
                                required placeholder="Contraseña...">
                            <button type="button" onclick="togglePasswordVisibility('pwd_p12', this)"
                                class="absolute inset-y-0 right-0 pr-2 flex items-center text-gray-400 hover:text-green-600 focus:outline-none transition-colors">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>

                        <button type="submit"
                            class="w-full py-1.5 px-3 border border-transparent shadow-sm text-xs font-medium rounded-md text-white bg-green-800 hover:bg-green-900">Aplicar
                            Certificado Digital</button>
                    </form>
                </div>
            </div>
        </div>
        </div>
    </main>

    <script>
        function cerrarFormularios() {
            document.getElementById('form_cambio_clave').classList.add('hidden');
            document.getElementById('form_editar_usuario').classList.add('hidden');
            document.getElementById('form_subir_firma').classList.add('hidden');
        }

        function abrirCambioClave(id, username) {
            cerrarFormularios();
            document.getElementById('input_user_id_clave').value = id;
            document.getElementById('span_user_target').innerText = username;
            document.getElementById('form_cambio_clave').classList.remove('hidden');
            document.getElementById('nueva_clave').focus();
        }

        function abrirEditarUsuario(id, username, nombre_completo, email, rol) {
            cerrarFormularios();
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_nombre_completo').value = nombre_completo;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_rol').value = rol;
            document.getElementById('form_editar_usuario').classList.remove('hidden');
            document.getElementById('edit_nombre_completo').focus();
        }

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