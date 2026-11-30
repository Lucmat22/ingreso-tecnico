<?php
require_once 'auth.php';

// Si el usuario intentó cerrar sesión
if (isset($_GET['logout'])) {
    logout();
    header("Location: login.php");
    exit;
}

// Requerir que esté logueado
require_login();

// Acciones de Administrador: Eliminar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'eliminar_ingreso') {
    if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin') {
        $id_eliminar = (int) $_POST['ingreso_id'];
        try {
            // Eliminar registro principal (la BD se encarga de cascada si aplica, o borrado directo)
            $stmt = $pdo->prepare("DELETE FROM ingresos WHERE id = ?");
            $stmt->execute([$id_eliminar]);
            $mensaje_exito = "Ingreso eliminado correctamente.";
        } catch (Exception $e) {
            $mensaje_error = "Error al eliminar el ingreso: " . $e->getMessage();
        }
    } else {
        $mensaje_error = "Acceso denegado: Solo el administrador puede eliminar registros.";
    }
}

// Obtener lista de ingresos
$stmt = $pdo->query("SELECT id, numero_ingreso, cliente_nombre, equipo_tipo, equipo_marca, creado_en FROM ingresos ORDER BY id DESC");
$ingresos = $stmt->fetchAll();

// Total
$total_ingresos = count($ingresos);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Lucmatek</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8fafc;
        }
    </style>
</head>

<body class="text-gray-800">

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
                            class="border-blue-500 text-gray-900 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Dashboard</a>
                        <a href="nuevo_ingreso.php"
                            class="border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Nuevo
                            Ingreso</a>
                        <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                            <a href="clientes.php"
                                class="border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Directorio
                                de Clientes</a>
                            <a href="usuarios.php"
                                class="border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Administración</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flex items-center">
                    <span class="text-sm text-gray-500 mr-4 hidden sm:inline">Hola, <span
                            class="font-semibold text-gray-700"><?= htmlspecialchars($_SESSION['nombre_completo']) ?></span></span>
                    <a href="?logout=1" class="text-sm font-medium text-red-600 hover:text-red-500 transition-colors">
                        <i class="fas fa-sign-out-alt mr-1"></i> Salir
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <?php if (isset($mensaje_exito)): ?>
            <div class="mb-4 bg-green-50 text-green-800 p-4 rounded-md border border-green-200">
                <?= htmlspecialchars($mensaje_exito) ?>
            </div>
        <?php endif; ?>
        <?php if (isset($mensaje_error)): ?>
            <div class="mb-4 bg-red-50 text-red-800 p-4 rounded-md border border-red-200">
                <?= htmlspecialchars($mensaje_error) ?>
            </div>
        <?php endif; ?>

        <div class="sm:flex sm:items-center sm:justify-between mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Historial de Ingresos</h1>
                <p class="mt-2 text-sm text-gray-600">Total de equipos registrados en el sistema: <strong
                        class="text-blue-600 border px-2 py-0.5 rounded bg-blue-50"><?= $total_ingresos ?></strong></p>
            </div>
            <div class="mt-4 sm:mt-0">
                <a href="nuevo_ingreso.php"
                    class="inline-flex items-center justify-center rounded-md border border-transparent bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 sm:w-auto">
                    <i class="fas fa-plus mr-2"></i> Crear Nuevo Ingreso
                </a>
            </div>
        </div>

        <!-- Tabla -->
        <div class="bg-white shadow overflow-hidden sm:rounded-lg border border-gray-200">
            <ul role="list" class="divide-y divide-gray-200">
                <?php if (empty($ingresos)): ?>
                    <li class="p-6 text-center text-gray-500">No hay ingresos registrados todavía.</li>
                <?php else: ?>
                    <?php foreach ($ingresos as $ingreso): ?>
                        <li class="hover:bg-gray-50 transition-colors border-b border-gray-200 last:border-0 relative group">
                            <a href="generar_pdf.php?id=<?= $ingreso['id'] ?>&t=<?= time() ?>"
                                class="block px-4 py-4 sm:px-6 pr-24" target="_blank" title="Imprimir / Ver PDF">
                                <div class="flex items-center justify-between">
                                    <p class="text-sm font-bold text-blue-600 truncate">
                                        <?= htmlspecialchars($ingreso['numero_ingreso']) ?>
                                    </p>
                                    <div class="ml-2 flex-shrink-0 flex">
                                        <p
                                            class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                            Generado
                                        </p>
                                    </div>
                                </div>
                                <div class="mt-2 sm:flex sm:justify-between">
                                    <div class="sm:flex">
                                        <p class="flex items-center text-sm text-gray-500">
                                            <i class="fas fa-user mr-1.5 text-gray-400"></i>
                                            <?= htmlspecialchars($ingreso['cliente_nombre']) ?>
                                        </p>
                                        <p class="mt-2 flex items-center text-sm text-gray-500 sm:mt-0 sm:ml-6">
                                            <i
                                                class="fas <?= $ingreso['equipo_tipo'] == 'Laptop' ? 'fa-laptop' : 'fa-desktop' ?> mr-1.5 text-gray-400"></i>
                                            <?= htmlspecialchars($ingreso['equipo_tipo']) ?> -
                                            <?= htmlspecialchars($ingreso['equipo_marca']) ?>

                                            <?php if (!empty($ingreso['piezas_reemplazo_json']) && $ingreso['piezas_reemplazo_json'] !== '[]'): ?>
                                                <span
                                                    class="ml-3 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800"
                                                    title="Requiere instalación/reemplazo de piezas">
                                                    <i class="fas fa-wrench mr-1 text-blue-500"></i> Repuestos
                                                </span>
                                            <?php endif; ?>

                                            <?php if (!empty($ingreso['cliente_acepta_apertura'])): ?>
                                                <span
                                                    class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800"
                                                    title="Apertura y manipulación física autorizada">
                                                    <i class="fas fa-exclamation-triangle mr-1 text-red-500"></i> Apertura Ok
                                                </span>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <div class="mt-2 flex items-center text-sm text-gray-500 sm:mt-0">
                                        <i class="fas fa-calendar-alt mr-1.5 text-gray-400"></i>
                                        <p>
                                            Creado el:
                                            <time datetime="<?= $ingreso['creado_en'] ?>">
                                                <?= date('d/m/Y H:i', strtotime($ingreso['creado_en'])) ?>
                                            </time>
                                        </p>
                                    </div>
                                </div>
                            </a>

                            <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                                <!-- Botones admin flotantes a la derecha -->
                                <div
                                    class="absolute right-4 top-1/2 -translate-y-1/2 flex gap-2 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                                    <a href="editar_ingreso.php?id=<?= $ingreso['id'] ?>"
                                        class="bg-white border shadow-sm p-2 text-gray-600 hover:text-blue-600 rounded"
                                        title="Editar Ingreso">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="index.php" method="POST" class="inline m-0 p-0"
                                        onsubmit="return confirm('ATENCIÓN: ¿Seguro que deseas ELIMINAR para siempre este registro de ingreso técnico (<?= $ingreso['numero_ingreso'] ?>)?');">
                                        <input type="hidden" name="action" value="eliminar_ingreso">
                                        <input type="hidden" name="ingreso_id" value="<?= $ingreso['id'] ?>">
                                        <button type="submit"
                                            class="bg-white border shadow-sm p-2 text-gray-600 hover:text-red-600 rounded"
                                            title="Eliminar Ingreso">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
    </main>
</body>

</html>