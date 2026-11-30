<?php
require_once 'auth.php';
require_login();

// Solo los admins pueden ver el CRM global (Opcional: puedes dejar que los técnicos también lo vean si quieres)
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    die("<div style='text-align:center; padding: 50px; font-family:sans-serif;'><h1>Acceso Denegado</h1><p>Solo los administradores pueden acceder al CRM de clientes.</p><a href='index.php'>Volver</a></div>");
}

// Obtener lista de clientes
$search = $_GET['search'] ?? '';

if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM clientes WHERE cedula_ruc LIKE :s OR nombres LIKE :s OR correo LIKE :s ORDER BY actualizado_en DESC");
    $stmt->execute([':s' => "%$search%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM clientes ORDER BY actualizado_en DESC LIMIT 100"); // Límite por rendimiento inicial
}
$clientes = $stmt->fetchAll();

// Total de clientes
$total_clientes = $pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Clientes - Lucmatek</title>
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
                        <a href="clientes.php"
                            class="border-blue-500 text-gray-900 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Directorio
                            de Clientes</a>
                        <a href="usuarios.php"
                            class="border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Administración</a>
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
        <div class="sm:flex sm:items-center sm:justify-between mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900"><i class="fas fa-users text-blue-600 mr-2"></i>Directorio
                    de Clientes</h1>
                <p class="mt-2 text-sm text-gray-600">Total de clientes únicos registrados: <strong
                        class="text-blue-600 border px-2 py-0.5 rounded bg-blue-50">
                        <?= $total_clientes ?>
                    </strong></p>
            </div>
            <div class="mt-4 sm:mt-0">
                <form action="clientes.php" method="GET" class="flex relative rounded-md shadow-sm">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                        placeholder="Buscar cédula, nombre..."
                        class="focus:ring-blue-500 focus:border-blue-500 flex-1 block w-full rounded-l-md sm:text-sm border-gray-300 py-2 px-3 border">
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2 border border-l-0 border-gray-300 rounded-r-md bg-white text-gray-700 hover:bg-gray-50 transition-colors">
                        <i class="fas fa-search"></i>
                    </button>
                    <?= !empty($search) ? '<a href="clientes.php" class="ml-2 inline-flex items-center px-4 py-2 text-sm text-red-600 hover:underline">Limpiar</a>' : '' ?>
                </form>
            </div>
        </div>

        <!-- Tabla -->
        <div class="bg-white shadow overflow-hidden sm:rounded-lg border border-gray-200">
            <?php if (empty($clientes)): ?>
                <div class="p-10 text-center text-gray-500">
                    <i class="fas fa-inbox text-4xl mb-3 text-gray-300"></i>
                    <p>No se encontraron clientes
                        <?= empty($search) ? 'en la base de datos.' : 'con esa búsqueda.' ?>
                    </p>
                </div>
            <?php else: ?>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Documento</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Cliente</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Contacto</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Última Actividad</th>
                            <th scope="col" class="relative px-6 py-3"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($clientes as $cli): ?>
                            <tr class="hover:bg-blue-50 transition-colors group cursor-pointer"
                                onclick="window.location='editar_cliente.php?id=<?= $cli['id'] ?>';">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?= htmlspecialchars($cli['cedula_ruc']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 font-semibold">
                                    <i class="fas fa-user-circle text-gray-400 mr-1"></i>
                                    <?= htmlspecialchars($cli['nombres']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <div><i class="fas fa-phone-alt text-gray-400 mr-1 text-xs"></i>
                                        <?= htmlspecialchars($cli['celular']) ?: 'N/D' ?>
                                    </div>
                                    <div class="mt-1"><i class="fas fa-envelope text-gray-400 mr-1 text-xs"></i>
                                        <?= htmlspecialchars($cli['correo']) ?: 'N/D' ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= date('d/m/Y', strtotime($cli['actualizado_en'])) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a href="editar_cliente.php?id=<?= $cli['id'] ?>"
                                        class="text-blue-600 hover:text-blue-900 group-hover:underline">Ver Historial <i
                                            class="fas fa-arrow-right ml-1 text-xs"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>
</body>

</html>