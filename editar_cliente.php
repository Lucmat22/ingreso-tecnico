<?php
require_once 'auth.php';
require_login();

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    die("<div style='text-align:center; padding: 50px; font-family:sans-serif;'><h1>Acceso Denegado</h1><p>Solo los administradores pueden editar clientes.</p><a href='index.php'>Volver</a></div>");
}

$id = $_GET['id'] ?? ($_POST['id'] ?? 0);

if (!$id) {
    die("ID de cliente no especificado.");
}

$mensaje = '';

// Si se recibe un POST para guardar cambios del cliente
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $cedula = trim($_POST['cedula_ruc']);
        $nombres = trim($_POST['nombres']);
        $celular = trim($_POST['celular']);
        $correo = trim($_POST['correo']);

        $stmt = $pdo->prepare("UPDATE clientes SET cedula_ruc = ?, nombres = ?, celular = ?, correo = ? WHERE id = ?");
        $stmt->execute([$cedula, $nombres, $celular, $correo, $id]);

        $mensaje = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4'>Datos del cliente actualizados correctamente.</div>";
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // Código genérico para constraint violation (ej. Duplicate entry)
            $mensaje = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>Error: Ya existe otro cliente con esa cédula/RUC.</div>";
        } else {
            $mensaje = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>Error al actualizar: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}

// Cargar datos del Cliente
$stmt = $pdo->prepare("SELECT * FROM clientes WHERE id = ?");
$stmt->execute([$id]);
$cliente = $stmt->fetch();

if (!$cliente) {
    die("Cliente no encontrado.");
}

// Cargar historial de equipos del cliente
$stmt_historial = $pdo->prepare("
    SELECT i.id, i.numero_ingreso, i.creado_en, i.equipo_tipo, i.equipo_marca, i.equipo_modelo, i.ruta_pdf, u.nombre_completo AS tecnico 
    FROM ingresos i 
    LEFT JOIN usuarios u ON i.usuario_id = u.id 
    WHERE i.cliente_cedula = ? 
    ORDER BY i.creado_en DESC
");
$stmt_historial->execute([$cliente['cedula_ruc']]);
$historial = $stmt_historial->fetchAll();

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil del Cliente - Lucmatek</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-gray-50 pb-12">
    <!-- Navbar -->
    <nav class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between h-16 items-center">
            <div class="text-xl font-bold text-gray-800"><i class="fas fa-user-edit text-blue-600 mr-2"></i> Perfil:
                <?= htmlspecialchars($cliente['nombres']) ?>
            </div>
            <a href="clientes.php" class="text-gray-500 hover:text-gray-700"><i class="fas fa-arrow-left mr-1"></i>
                Volver al Directorio</a>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto py-8 px-4 sm:px-6">
        <?= $mensaje ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Columna Izquierda: Formulario de Edición -->
            <div class="lg:col-span-1">
                <div class="bg-white shadow sm:rounded-lg border border-gray-200 sticky top-24">
                    <div class="px-4 py-4 border-b border-gray-200 bg-gray-50">
                        <h3 class="text-lg font-medium text-gray-900"><i
                                class="fas fa-address-card text-gray-400 mr-2"></i>Datos de Contacto</h3>
                    </div>
                    <div class="p-6">
                        <form action="editar_cliente.php" method="POST" class="space-y-4">
                            <input type="hidden" name="id" value="<?= $id ?>">

                            <div>
                                <label class="block text-sm font-medium text-gray-700">Cédula / RUC</label>
                                <input type="text" name="cedula_ruc"
                                    value="<?= htmlspecialchars($cliente['cedula_ruc']) ?>" required
                                    class="mt-1 block w-full rounded-md border-gray-300 py-2 px-3 border shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700">Nombres Completos</label>
                                <input type="text" name="nombres" value="<?= htmlspecialchars($cliente['nombres']) ?>"
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 py-2 px-3 border shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700">Celular</label>
                                <input type="text" name="celular" value="<?= htmlspecialchars($cliente['celular']) ?>"
                                    class="mt-1 block w-full rounded-md border-gray-300 py-2 px-3 border shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700">Correo Electrónico</label>
                                <input type="email" name="correo" value="<?= htmlspecialchars($cliente['correo']) ?>"
                                    class="mt-1 block w-full rounded-md border-gray-300 py-2 px-3 border shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                            </div>

                            <div class="text-xs text-gray-500 mt-2">
                                <i class="fas fa-calendar-alt"></i> Registrado el:
                                <?= date('d/m/Y H:i', strtotime($cliente['creado_en'])) ?>
                            </div>

                            <button type="submit"
                                class="w-full mt-4 flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                Guardar Cambios
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Columna Derecha: Historial de Equipos -->
            <div class="lg:col-span-2">
                <div class="bg-white shadow sm:rounded-lg border border-gray-200">
                    <div class="px-4 py-4 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
                        <h3 class="text-lg font-medium text-gray-900"><i
                                class="fas fa-history text-gray-400 mr-2"></i>Historial de Servicios</h3>
                        <span
                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                            <?= count($historial) ?> Ingresos Totales
                        </span>
                    </div>

                    <?php if (empty($historial)): ?>
                        <div class="p-10 text-center text-gray-500">
                            <i class="fas fa-laptop-medical text-4xl mb-3 text-gray-300"></i>
                            <p>Este cliente no tiene ingresos registrados en el sistema.</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col"
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Fecha</th>
                                        <th scope="col"
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Ticket</th>
                                        <th scope="col"
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Equipo</th>
                                        <th scope="col"
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Técnico</th>
                                        <th scope="col"
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            PDF</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($historial as $item): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?= date('d/m/Y', strtotime($item['creado_en'])) ?>
                                                <div class="text-xs text-gray-500">
                                                    <?= date('H:i', strtotime($item['creado_en'])) ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">
                                                <a href="editar_ingreso.php?id=<?= $item['id'] ?>" class="hover:underline">
                                                    <?= htmlspecialchars($item['numero_ingreso']) ?>
                                                </a>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                                <div class="font-semibold"><i
                                                        class="fas <?= $item['equipo_tipo'] == 'Laptop' ? 'fa-laptop' : ($item['equipo_tipo'] == 'PC Escritorio' ? 'fa-desktop' : 'fa-print') ?> text-gray-400 mr-1"></i>
                                                    <?= htmlspecialchars($item['equipo_tipo']) ?>
                                                </div>
                                                <div class="text-xs text-gray-500">
                                                    <?= htmlspecialchars($item['equipo_marca'] . ' ' . $item['equipo_modelo']) ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?= htmlspecialchars($item['tecnico'] ?: 'N/D') ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                <?php if ($item['ruta_pdf'] && file_exists(__DIR__ . '/' . $item['ruta_pdf'])): ?>
                                                    <a href="<?= htmlspecialchars($item['ruta_pdf']) ?>" target="_blank"
                                                        class="text-red-600 hover:text-red-900 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded transition-colors inline-block"
                                                        title="Ver Documento">
                                                        <i class="fas fa-file-pdf"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-gray-400 text-xs italic">No Gerenardo</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</body>

</html>