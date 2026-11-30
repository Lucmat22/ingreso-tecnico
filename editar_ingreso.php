<?php
require_once 'auth.php';
require_login();

// Solo admins pueden acceder
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    die("<div style='text-align:center; padding: 50px; font-family:sans-serif;'><h1>Acceso Denegado</h1><p>Solo los administradores pueden editar ingresos.</p><a href='index.php'>Volver</a></div>");
}

$id = $_GET['id'] ?? ($_POST['id'] ?? 0);

if (!$id) {
    die("ID de ingreso no especificado.");
}

$mensaje = '';

// Procesar el formulario de actualización
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $cliente_cedula = trim($_POST['cliente_cedula']);
        $cliente_nombre = trim($_POST['cliente_nombre']);
        $cliente_celular = trim($_POST['cliente_celular']);
        $cliente_correo = trim($_POST['cliente_correo']);

        $equipo_tipo = $_POST['equipo_tipo'];
        $equipo_marca = trim($_POST['equipo_marca']);
        $equipo_modelo = trim($_POST['equipo_modelo']);
        $equipo_serie = trim($_POST['equipo_serie']);
        $estado_fisico = trim($_POST['estado_fisico']);

        // Checklist (Checkbox a booleanos 1 o 0)
        $trae_cargador = isset($_POST['trae_cargador']) ? 1 : 0;
        $bateria_ok = isset($_POST['bateria_ok']) ? 1 : 0;
        $pantalla_ok = isset($_POST['pantalla_ok']) ? 1 : 0;
        $teclado_ok = isset($_POST['teclado_ok']) ? 1 : 0;

        $trae_cable_poder = isset($_POST['trae_cable_poder']) ? 1 : 0;
        $trae_monitor = isset($_POST['trae_monitor']) ? 1 : 0;
        $trae_teclado_externo = isset($_POST['trae_teclado_externo']) ? 1 : 0;
        $trae_mouse = isset($_POST['trae_mouse']) ? 1 : 0;

        $enciende = isset($_POST['enciende']) ? 1 : 0;
        $cables_adicionales = trim($_POST['cables_adicionales']);
        $detalles_realizar = trim($_POST['detalles_realizar']);

        // Opciones Avanzadas (Fase 7)
        $cliente_acepta_apertura = isset($_POST['cliente_acepta_apertura']) ? 1 : 0;
        $password_equipo = trim($_POST['password_equipo'] ?? '');

        // Procesar Array Dinámico de Discos (Fase 7)
        $hw_almacenamiento_json = null;
        if (isset($_POST['disco_capacidad']) && is_array($_POST['disco_capacidad'])) {
            $discos = [];
            $total = count($_POST['disco_capacidad']);
            for ($i = 0; $i < $total; $i++) {
                if (!empty($_POST['disco_capacidad'][$i])) {
                    $discos[] = [
                        'capacidad' => $_POST['disco_capacidad'][$i] . ' ' . ($_POST['disco_unidad'][$i] ?? 'GB'),
                        'tecnologia' => $_POST['disco_tecnologia'][$i] ?? '',
                        'serie' => trim($_POST['disco_serie'][$i] ?? '')
                    ];
                }
            }
            if (!empty($discos)) {
                $hw_almacenamiento_json = json_encode($discos, JSON_UNESCAPED_UNICODE);
            }
        }

        // Procesar Array Dinámico de Repuestos (Fase 7)
        $piezas_reemplazo_json = null;
        if (isset($_POST['rep_nueva']) && is_array($_POST['rep_nueva'])) {
            $repuestos = [];
            $total = count($_POST['rep_nueva']);
            for ($i = 0; $i < $total; $i++) {
                if (!empty(trim($_POST['rep_nueva'][$i]))) {
                    $repuestos[] = [
                        'antigua' => trim($_POST['rep_antigua'][$i] ?? ''),
                        'nueva' => trim($_POST['rep_nueva'][$i]),
                        'serie' => trim($_POST['rep_serie'][$i] ?? '')
                    ];
                }
            }
            if (!empty($repuestos)) {
                $piezas_reemplazo_json = json_encode($repuestos, JSON_UNESCAPED_UNICODE);
            }
        }

        $chk_webcam = isset($_POST['chk_webcam']) ? 1 : 0;
        $chk_puertos_usb = isset($_POST['chk_puertos_usb']) ? 1 : 0;

        $sql = "UPDATE ingresos SET 
            cliente_cedula = ?, cliente_nombre = ?, cliente_celular = ?, cliente_correo = ?,
            equipo_tipo = ?, equipo_marca = ?, equipo_modelo = ?, equipo_serie = ?, estado_fisico = ?,
            trae_cargador = ?, bateria_ok = ?, pantalla_ok = ?, teclado_ok = ?,
            trae_cable_poder = ?, trae_monitor = ?, trae_teclado_externo = ?, trae_mouse = ?,
            enciende = ?, cables_adicionales = ?, detalles_realizar = ?,
            hw_ram_tipo = ?, hw_ram_capacidad = ?, hw_ram_cantidad = ?,
            hw_procesador = ?, hw_grafica = ?, hw_pantalla = ?,
            chk_webcam = ?, chk_puertos_usb = ?,
            cliente_acepta_apertura = ?, password_equipo = ?,
            hw_almacenamiento_json = ?, piezas_reemplazo_json = ?
            WHERE id = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $cliente_cedula,
            $cliente_nombre,
            $cliente_celular,
            $cliente_correo,
            $equipo_tipo,
            $equipo_marca,
            $equipo_modelo,
            $equipo_serie,
            $estado_fisico,
            $trae_cargador,
            $bateria_ok,
            $pantalla_ok,
            $teclado_ok,
            $trae_cable_poder,
            $trae_monitor,
            $trae_teclado_externo,
            $trae_mouse,
            $enciende,
            $cables_adicionales,
            $detalles_realizar,
            $hw_ram_tipo,
            $hw_ram_capacidad,
            $hw_ram_cantidad,
            $hw_procesador,
            $hw_grafica,
            $hw_pantalla,
            $chk_webcam,
            $chk_puertos_usb,
            $cliente_acepta_apertura,
            $password_equipo,
            $hw_almacenamiento_json,
            $piezas_reemplazo_json,
            $id
        ]);

        // Redirigir a generar_pdf.php para que re-emita el documento usando los nuevos datos
        header("Location: generar_pdf.php?id=" . $id);
        exit;

    } catch (Exception $e) {
        $mensaje = "Error al actualizar: " . $e->getMessage();
    }
}

// Cargar datos actuales
$stmt = $pdo->prepare("SELECT * FROM ingresos WHERE id = ?");
$stmt->execute([$id]);
$ingreso = $stmt->fetch();

if (!$ingreso) {
    die("Registro no encontrado.");
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Ingreso - Lucmatek</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-gray-100 pb-12">
    <!-- Navbar simplificado -->
    <nav class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between h-16 items-center">
            <div class="text-xl font-bold text-gray-800"><i class="fas fa-edit text-blue-600 mr-2"></i> Editando:
                <?= htmlspecialchars($ingreso['numero_ingreso']) ?>
            </div>
            <a href="index.php" class="text-gray-500 hover:text-gray-700">Cancelar y Volver</a>
        </div>
    </nav>

    <main class="max-w-4xl mx-auto py-8 px-4">
        <?php if ($mensaje): ?>
            <div class="mb-4 bg-red-50 text-red-800 p-4 rounded-md border border-red-200">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <form action="editar_ingreso.php" method="POST" class="space-y-8">
            <input type="hidden" name="id" value="<?= $id ?>">

            <!-- 1. Datos del Cliente -->
            <div class="bg-white shadow sm:rounded-lg border border-gray-200">
                <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 flex items-center">
                    <span
                        class="bg-blue-600 text-white rounded-full w-6 h-6 flex items-center justify-center text-sm mr-2">1</span>
                    <h3 class="text-lg font-medium text-gray-900">Datos del Cliente</h3>
                </div>
                <div class="p-6 grid grid-cols-1 gap-y-6 sm:grid-cols-2 sm:gap-x-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Cédula / RUC</label>
                        <input type="text" name="cliente_cedula"
                            value="<?= htmlspecialchars($ingreso['cliente_cedula']) ?>"
                            class="mt-1 block w-full rounded-md border-gray-300 py-2 px-3 border shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                            required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nombres Completos</label>
                        <input type="text" name="cliente_nombre"
                            value="<?= htmlspecialchars($ingreso['cliente_nombre']) ?>"
                            class="mt-1 block w-full rounded-md border-gray-300 py-2 px-3 border shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                            required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Celular</label>
                        <input type="text" name="cliente_celular"
                            value="<?= htmlspecialchars($ingreso['cliente_celular']) ?>"
                            class="mt-1 block w-full rounded-md border-gray-300 py-2 px-3 border shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                            required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Correo Electrónico</label>
                        <input type="email" name="cliente_correo"
                            value="<?= htmlspecialchars($ingreso['cliente_correo']) ?>"
                            class="mt-1 block w-full rounded-md border-gray-300 py-2 px-3 border shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                    </div>
                </div>
            </div>

            <!-- 2. Datos del Equipo -->
            <div class="bg-white shadow sm:rounded-lg border border-gray-200">
                <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 flex items-center">
                    <span
                        class="bg-blue-600 text-white rounded-full w-6 h-6 flex items-center justify-center text-sm mr-2">2</span>
                    <h3 class="text-lg font-medium text-gray-900">Datos del Equipo y Checklist</h3>
                </div>
                <div class="p-6 space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Tipo de Equipo</label>
                        <select id="equipo_tipo" name="equipo_tipo"
                            class="mt-1 block w-full rounded-md border-gray-300 py-2 pl-3 pr-10 text-base shadow-sm focus:border-blue-500 focus:ring-blue-500 border"
                            onchange="toggleChecklist()">
                            <option value="Laptop" <?= $ingreso['equipo_tipo'] == 'Laptop' ? 'selected' : '' ?>>Computadora
                                Portátil (Laptop)</option>
                            <option value="PC Escritorio" <?= $ingreso['equipo_tipo'] == 'PC Escritorio' ? 'selected' : '' ?>>PC de Escritorio (CPU)</option>
                            <option value="Impresora" <?= $ingreso['equipo_tipo'] == 'Impresora' ? 'selected' : '' ?>>
                                Impresora</option>
                            <option value="Otro" <?= $ingreso['equipo_tipo'] == 'Otro' ? 'selected' : '' ?>>Otro Equipo
                            </option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Marca</label>
                            <input type="text" name="equipo_marca"
                                value="<?= htmlspecialchars($ingreso['equipo_marca']) ?>"
                                class="mt-1 block w-full rounded-md border-gray-300 py-2 px-3 border shadow-sm sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Modelo</label>
                            <input type="text" name="equipo_modelo"
                                value="<?= htmlspecialchars($ingreso['equipo_modelo']) ?>"
                                class="mt-1 block w-full rounded-md border-gray-300 py-2 px-3 border shadow-sm sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">No. de Serie / SNID</label>
                            <input type="text" name="equipo_serie"
                                value="<?= htmlspecialchars($ingreso['equipo_serie']) ?>"
                                class="mt-1 block w-full rounded-md border-gray-300 py-2 px-3 border shadow-sm sm:text-sm">
                        </div>
                    </div>

                    <!-- Detalles de Hardware Avanzados (Fase 6) -->
                    <div class="mt-4 pb-6 border-b border-gray-200">
                        <h4 class="text-md font-bold text-gray-800 mb-3"><i
                                class="fas fa-microchip mr-2 text-blue-600"></i>Especificaciones Internas de Hardware
                        </h4>
                        <div
                            class="grid grid-cols-1 gap-y-4 gap-x-4 sm:grid-cols-12 bg-gray-50 border border-gray-200 p-4 rounded-lg shadow-sm">
                            <!-- RAM -->
                            <div class="sm:col-span-4">
                                <label class="block text-xs font-bold text-gray-600 uppercase">Memoria RAM</label>
                                <div class="flex mt-1 space-x-2">
                                    <input type="number" name="hw_ram_capacidad"
                                        value="<?= htmlspecialchars($ingreso['hw_ram_capacidad']) ?>"
                                        class="w-16 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border">
                                    <span class="py-1.5 text-xs text-gray-500">GB</span>
                                    <select name="hw_ram_tipo"
                                        class="w-24 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border">
                                        <option value="">Tipo...</option>
                                        <option value="DDR3" <?= $ingreso['hw_ram_tipo'] == 'DDR3' ? 'selected' : '' ?>>
                                            DDR3</option>
                                        <option value="DDR4" <?= $ingreso['hw_ram_tipo'] == 'DDR4' ? 'selected' : '' ?>>
                                            DDR4</option>
                                        <option value="DDR5" <?= $ingreso['hw_ram_tipo'] == 'DDR5' ? 'selected' : '' ?>>
                                            DDR5</option>
                                        <option value="LPDDR" <?= $ingreso['hw_ram_tipo'] == 'LPDDR' ? 'selected' : '' ?>>
                                            LPDDR</option>
                                    </select>
                                    <input type="number" name="hw_ram_cantidad"
                                        value="<?= htmlspecialchars($ingreso['hw_ram_cantidad']) ?>" title="Módulos"
                                        class="w-16 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border">
                                </div>
                            </div>

                            <!-- ALMACENAMIENTO DINÁMICO (Fase 7) -->
                            <?php
                            $discosData = [];
                            if (!empty($ingreso['hw_almacenamiento_json'])) {
                                $discosData = json_decode($ingreso['hw_almacenamiento_json'], true) ?: [];
                            }
                            // Si no hay json, intenta parsear lo antiguo (Fase 6) por retrocompatibilidad
                            if (empty($discosData) && !empty($ingreso['hw_disco_capacidad'])) {
                                $disco_full = $ingreso['hw_disco_capacidad'];
                                $parts = explode(' ', $disco_full);
                                $discosData[] = [
                                    'capacidad' => $parts[0] . ' ' . (isset($parts[1]) ? $parts[1] : 'GB'),
                                    'tecnologia' => implode(' ', array_slice($parts, 2)),
                                    'serie' => ''
                                ];
                            }
                            ?>
                            <div class="sm:col-span-12 mt-4 border-t border-gray-200 pt-4">
                                <div class="flex justify-between items-center mb-2">
                                    <label class="block text-xs font-bold text-gray-600 uppercase">Unidades de
                                        Almacenamiento</label>
                                    <button type="button" onclick="agregarDisco()"
                                        class="text-xs bg-blue-100 text-blue-700 hover:bg-blue-200 px-2 py-1 rounded shadow-sm border border-blue-200"><i
                                            class="fas fa-plus mr-1"></i>Añadir Disco</button>
                                </div>
                                <div id="contenedor-discos" class="space-y-2">
                                    <?php if (empty($discosData)): ?>
                                        <!-- Plantilla Disco 1 -->
                                        <div
                                            class="disco-row flex items-center space-x-2 bg-white p-2 rounded border border-gray-200 shadow-sm relative pr-8">
                                            <input type="number" name="disco_capacidad[]" placeholder="Capac."
                                                class="w-20 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border"
                                                required>
                                            <select name="disco_unidad[]"
                                                class="w-16 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border">
                                                <option value="GB">GB</option>
                                                <option value="TB">TB</option>
                                            </select>
                                            <select name="disco_tecnologia[]"
                                                class="w-28 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border">
                                                <option value="SSD M.2 NVMe">M.2 NVMe</option>
                                                <option value="SSD M.2 SATA">M.2 SATA</option>
                                                <option value="SSD 2.5">SSD 2.5"</option>
                                                <option value="HDD">HDD Mecánico</option>
                                            </select>
                                            <input type="text" name="disco_serie[]" placeholder="S/N (Opcional)"
                                                class="flex-1 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border">
                                            <button type="button" onclick="eliminarFila(this)"
                                                class="absolute right-2 text-red-500 hover:text-red-700 hidden btn-eliminar-disco"><i
                                                    class="fas fa-times"></i></button>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($discosData as $d):
                                            // Parse capacity and unit string back to separation
                                            $parts = explode(' ', $d['capacidad']);
                                            $cap = $parts[0] ?? '';
                                            $unidad = $parts[1] ?? 'GB';
                                            ?>
                                            <div
                                                class="disco-row flex items-center space-x-2 bg-white p-2 rounded border border-gray-200 shadow-sm relative pr-8">
                                                <input type="number" name="disco_capacidad[]"
                                                    value="<?= htmlspecialchars($cap) ?>" placeholder="Capac."
                                                    class="w-20 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border"
                                                    required>
                                                <select name="disco_unidad[]"
                                                    class="w-16 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border">
                                                    <option value="GB" <?= $unidad == 'GB' ? 'selected' : '' ?>>GB</option>
                                                    <option value="TB" <?= $unidad == 'TB' ? 'selected' : '' ?>>TB</option>
                                                </select>
                                                <select name="disco_tecnologia[]"
                                                    class="w-28 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border">
                                                    <option value="SSD M.2 NVMe" <?= strpos($d['tecnologia'], 'NVMe') !== false ? 'selected' : '' ?>>M.2 NVMe</option>
                                                    <option value="SSD M.2 SATA" <?= strpos($d['tecnologia'], 'SATA') !== false ? 'selected' : '' ?>>M.2 SATA</option>
                                                    <option value="SSD 2.5" <?= strpos($d['tecnologia'], '2.5') !== false ? 'selected' : '' ?>>SSD 2.5"</option>
                                                    <option value="HDD" <?= strpos($d['tecnologia'], 'HDD') !== false ? 'selected' : '' ?>>HDD Mecánico</option>
                                                </select>
                                                <input type="text" name="disco_serie[]"
                                                    value="<?= htmlspecialchars($d['serie'] ?? '') ?>"
                                                    placeholder="S/N (Opcional)"
                                                    class="flex-1 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border">
                                                <button type="button" onclick="eliminarFila(this)"
                                                    class="absolute right-2 text-red-500 hover:text-red-700 btn-eliminar-disco <?= count($discosData) > 1 ? '' : 'hidden' ?>"><i
                                                        class="fas fa-times"></i></button>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- PANTALLA -->
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-bold text-gray-600 uppercase">Pantalla</label>
                                <div class="flex mt-1 space-x-2">
                                    <input type="text" name="hw_pantalla"
                                        value="<?= htmlspecialchars($ingreso['hw_pantalla']) ?>"
                                        class="w-20 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border">
                                    <span class="py-1.5 text-xs text-gray-500">Pulgadas</span>
                                </div>
                            </div>

                            <!-- CPU y GPU -->
                            <div class="sm:col-span-6 mt-2">
                                <label class="block text-xs font-bold text-gray-600 uppercase">Procesador (CPU)</label>
                                <input type="text" name="hw_procesador"
                                    value="<?= htmlspecialchars($ingreso['hw_procesador']) ?>"
                                    class="mt-1 shadow-sm block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border">
                            </div>
                            <div class="sm:col-span-6 mt-2">
                                <label class="block text-xs font-bold text-gray-600 uppercase">Tarjeta Gráfica
                                    (GPU)</label>
                                <input type="text" name="hw_grafica"
                                    value="<?= htmlspecialchars($ingreso['hw_grafica']) ?>"
                                    class="mt-1 shadow-sm block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border">
                            </div>
                        </div>
                    </div>

                    <!-- ACCESO AL SISTEMA OPERATIVO Y ESTADO FÍSICO -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                        <div>
                            <label for="password_equipo" class="block text-sm font-medium text-gray-700">Contraseña /
                                PIN del Equipo</label>
                            <div class="relative mt-1">
                                <input type="password" id="password_equipo" name="password_equipo"
                                    value="<?= htmlspecialchars($ingreso['password_equipo'] ?? '') ?>"
                                    class="shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border border-gray-300 rounded-md py-2 px-3 pr-10">
                                <button type="button" onclick="togglePasswordVisibility('password_equipo', this)"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-blue-600 focus:outline-none">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label for="estado_fisico" class="block text-sm font-medium text-gray-700">Estado Físico
                                general</label>
                            <textarea id="estado_fisico" name="estado_fisico" rows="2"
                                class="mt-1 block w-full rounded-md border-gray-300 py-2 px-3 border shadow-sm sm:text-sm"><?= htmlspecialchars($ingreso['estado_fisico']) ?></textarea>
                        </div>
                    </div>

                    <!-- CHECKLISTS -->
                    <div class="bg-blue-50 p-4 rounded-md border border-blue-100">
                        <h4 class="font-medium text-blue-900 mb-3 text-sm uppercase tracking-wider">Checklist de
                            Recepción (Seleccionar lo que incluye)</h4>

                        <div class="mb-4">
                            <label
                                class="inline-flex items-center text-gray-800 font-bold bg-white px-3 py-1 rounded shadow-sm border border-gray-200">
                                <input type="checkbox" name="enciende"
                                    class="form-checkbox h-5 w-5 text-blue-600 rounded border-gray-300 focus:ring-blue-500"
                                    <?= $ingreso['enciende'] ? 'checked' : '' ?>>
                                <span class="ml-2">¿El equipo enciende al recibirlo?</span>
                            </label>
                        </div>

                        <!-- Opciones LAPTOP -->
                        <div id="checklist_laptop"
                            class="grid grid-cols-2 sm:grid-cols-4 gap-4 <?= $ingreso['equipo_tipo'] !== 'Laptop' ? 'hidden' : '' ?>">
                            <label class="inline-flex items-center text-sm text-gray-700">
                                <input type="checkbox" name="trae_cargador"
                                    class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500 rounded"
                                    <?= $ingreso['trae_cargador'] ? 'checked' : '' ?>>
                                <span class="ml-2">Trae Cargador</span>
                            </label>
                            <label class="inline-flex items-center text-sm text-gray-700">
                                <input type="checkbox" name="bateria_ok"
                                    class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500 rounded"
                                    <?= $ingreso['bateria_ok'] ? 'checked' : '' ?>>
                                <span class="ml-2">Trae Batería / Retiene</span>
                            </label>
                            <label class="inline-flex items-center text-sm text-gray-700">
                                <input type="checkbox" name="pantalla_ok"
                                    class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500 rounded"
                                    <?= $ingreso['pantalla_ok'] ? 'checked' : '' ?>>
                                <span class="ml-2">Pantalla Integra</span>
                            </label>
                            <label class="inline-flex items-center text-sm text-gray-700">
                                <input type="checkbox" name="teclado_ok"
                                    class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500 rounded"
                                    <?= $ingreso['teclado_ok'] ? 'checked' : '' ?>>
                                <span class="ml-2">Teclado Integra</span>
                            </label>
                        </div>

                        <!-- Opciones PC ESCRITORIO / OTROS -->
                        <div id="checklist_pc"
                            class="grid grid-cols-2 sm:grid-cols-4 gap-4 <?= $ingreso['equipo_tipo'] === 'Laptop' ? 'hidden' : '' ?>">
                            <label class="inline-flex items-center text-sm text-gray-700">
                                <input type="checkbox" name="trae_cable_poder"
                                    class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500 rounded"
                                    <?= $ingreso['trae_cable_poder'] ? 'checked' : '' ?>>
                                <span class="ml-2">Cable Poder</span>
                            </label>
                            <label class="inline-flex items-center text-sm text-gray-700">
                                <input type="checkbox" name="trae_monitor"
                                    class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500 rounded"
                                    <?= $ingreso['trae_monitor'] ? 'checked' : '' ?>>
                                <span class="ml-2">Monitor</span>
                            </label>
                            <label class="inline-flex items-center text-sm text-gray-700">
                                <input type="checkbox" name="trae_teclado_externo"
                                    class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500 rounded"
                                    <?= $ingreso['trae_teclado_externo'] ? 'checked' : '' ?>>
                                <span class="ml-2">Teclado Externo</span>
                            </label>
                            <label class="inline-flex items-center text-sm text-gray-700">
                                <input type="checkbox" name="trae_mouse"
                                    class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500 rounded"
                                    <?= $ingreso['trae_mouse'] ? 'checked' : '' ?>>
                                <span class="ml-2">Mouse</span>
                            </label>
                        </div>

                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700">Cables/Accesorios Extra (VGA, USB
                                Extras, etc):</label>
                            <input type="text" name="cables_adicionales"
                                value="<?= htmlspecialchars($ingreso['cables_adicionales']) ?>"
                                class="mt-1 block w-full rounded-md border-gray-300 py-2 px-3 border shadow-sm sm:text-sm">
                        </div>

                        <!-- CHECKLIST UNIVERSAL DE PERIFÉRICOS (Fase 6) -->
                        <div
                            class="mt-5 bg-white border border-gray-200 p-4 rounded-lg flex flex-wrap gap-x-8 gap-y-3 shadow-sm">
                            <label class="inline-flex items-center font-bold w-full mb-1 text-gray-800"><i
                                    class="fas fa-usb mr-2 text-gray-600"></i>Periféricos Generales (Ambos
                                Equipos):</label>
                            <label class="inline-flex items-center text-sm text-gray-700"><input type="checkbox"
                                    name="chk_webcam"
                                    class="h-4 w-4 rounded text-blue-600 shadow-sm border-gray-300 focus:ring-blue-500"
                                    <?= $ingreso['chk_webcam'] ? 'checked' : '' ?>><span class="ml-2">Cámara Web
                                    Ok</span></label>
                            <label class="inline-flex items-center text-sm text-gray-700"><input type="checkbox"
                                    name="chk_puertos_usb"
                                    class="h-4 w-4 rounded text-blue-600 shadow-sm border-gray-300 focus:ring-blue-500"
                                    <?= $ingreso['chk_puertos_usb'] ? 'checked' : '' ?>><span class="ml-2">Puertos USB
                                    Ok</span></label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FASE 7: DIAGNÓSTICO, REPUESTOS, CONSENTIMIENTO -->
            <div class="bg-white shadow sm:rounded-lg border border-gray-200">
                <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 flex items-center">
                    <span
                        class="bg-blue-600 text-white rounded-full w-6 h-6 flex items-center justify-center text-sm mr-2">3</span>
                    <h3 class="text-lg font-medium text-gray-900">Diagnóstico, Repuestos y Consentimiento</h3>
                </div>
                <div class="p-6">
                    <label class="block text-sm font-medium text-gray-700 font-bold mb-2">Diagnóstico del Técnico y
                        Trabajo a Realizar</label>
                    <textarea name="detalles_realizar" rows="4"
                        class="block w-full rounded-md border-gray-300 py-2 px-3 border shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                        required><?= htmlspecialchars($ingreso['detalles_realizar']) ?></textarea>

                    <!-- Repuestos Dinámicos -->
                    <?php
                    $repsData = [];
                    if (!empty($ingreso['piezas_reemplazo_json'])) {
                        $repsData = json_decode($ingreso['piezas_reemplazo_json'], true) ?: [];
                    }
                    ?>
                    <div class="mt-6 border border-gray-200 rounded-lg p-4 bg-gray-50">
                        <label class="inline-flex items-center font-bold text-gray-800 cursor-pointer">
                            <input type="checkbox" id="check_repuestos"
                                class="h-4 w-4 rounded text-blue-600 shadow-sm border-gray-300 focus:ring-blue-500"
                                onchange="toggleRepuestos()" <?= !empty($repsData) ? 'checked' : '' ?>>
                            <span class="ml-2">¿Se instalarán o reemplazarán piezas en este equipo?</span>
                        </label>

                        <div id="panel_repuestos" class="<?= empty($repsData) ? 'hidden' : '' ?> mt-4 space-y-3">
                            <div
                                class="flex justify-between items-center bg-white p-2 rounded border border-gray-200 shadow-sm mb-2 text-xs font-bold text-gray-500 uppercase">
                                <div class="w-1/3 px-2">Pieza Averiada / Extraída</div>
                                <div class="w-1/3 px-2">Pieza Nueva a Instalar</div>
                                <div class="w-1/3 pr-8 pl-2">S/N de la Pieza Nueva</div>
                            </div>
                            <div id="contenedor-repuestos" class="space-y-2">
                                <?php if (empty($repsData)): ?>
                                    <!-- Plantilla Repuesto 1 -->
                                    <div class="repuesto-row flex space-x-2 relative pr-8">
                                        <input type="text" name="rep_antigua[]" placeholder="Ej. Batería inflada"
                                            class="w-1/3 shadow-sm sm:text-sm border-gray-300 rounded-md py-1.5 px-2 border">
                                        <input type="text" name="rep_nueva[]" placeholder="Ej. Batería Original Dell"
                                            class="w-1/3 shadow-sm sm:text-sm border-gray-300 rounded-md py-1.5 px-2 border">
                                        <input type="text" name="rep_serie[]" placeholder="S/N..."
                                            class="w-1/3 shadow-sm sm:text-sm border-gray-300 rounded-md py-1.5 px-2 border">
                                        <button type="button" onclick="eliminarFila(this)"
                                            class="absolute right-0 top-1 text-red-500 hover:text-red-700 hidden btn-eliminar-repuesto"><i
                                                class="fas fa-times"></i></button>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($repsData as $rep): ?>
                                        <div class="repuesto-row flex space-x-2 relative pr-8">
                                            <input type="text" name="rep_antigua[]"
                                                value="<?= htmlspecialchars($rep['antigua']) ?>"
                                                placeholder="Ej. Batería inflada"
                                                class="w-1/3 shadow-sm sm:text-sm border-gray-300 rounded-md py-1.5 px-2 border">
                                            <input type="text" name="rep_nueva[]" value="<?= htmlspecialchars($rep['nueva']) ?>"
                                                placeholder="Ej. Batería Original Dell"
                                                class="w-1/3 shadow-sm sm:text-sm border-gray-300 rounded-md py-1.5 px-2 border">
                                            <input type="text" name="rep_serie[]" value="<?= htmlspecialchars($rep['serie']) ?>"
                                                placeholder="S/N..."
                                                class="w-1/3 shadow-sm sm:text-sm border-gray-300 rounded-md py-1.5 px-2 border">
                                            <button type="button" onclick="eliminarFila(this)"
                                                class="absolute right-0 top-1 text-red-500 hover:text-red-700 btn-eliminar-repuesto <?= count($repsData) > 1 ? '' : 'hidden' ?>"><i
                                                    class="fas fa-times"></i></button>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <button type="button" onclick="agregarRepuesto()"
                                class="mt-2 text-sm bg-white text-blue-700 hover:bg-blue-50 px-3 py-1.5 rounded shadow-sm border border-blue-200 font-medium"><i
                                    class="fas fa-plus mr-1"></i>Agregar otro repuesto</button>
                        </div>
                    </div>

                    <!-- Consentimiento Fase 7 -->
                    <div class="mt-6 bg-red-50 border border-red-200 rounded-lg p-4">
                        <label class="inline-flex items-center text-red-800 font-bold cursor-pointer">
                            <input type="checkbox" name="cliente_acepta_apertura" value="1"
                                class="h-5 w-5 rounded text-red-600 shadow-sm border-red-300 focus:ring-red-500"
                                <?= !empty($ingreso['cliente_acepta_apertura']) ? 'checked' : '' ?> required>
                            <span class="ml-2">El cliente consiente legalmente la apertura física del equipo para su
                                diagnóstico y/o reparación.</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="pt-2 flex justify-end gap-3">
                <a href="index.php"
                    class="bg-white border border-gray-300 rounded-md shadow-sm py-3 px-6 inline-flex justify-center text-sm font-medium text-gray-700 hover:bg-gray-50">Cancelar</a>
                <button type="submit"
                    class="bg-green-600 border border-transparent rounded-md shadow-sm py-3 px-6 inline-flex justify-center text-sm font-medium text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                    <i class="fas fa-save mr-2"></i> Actualizar Ingreso y Regenerar PDF
                </button>
            </div>
        </form>
    </main>

    <script>
        function toggleChecklist() {
            const tipo = document.getElementById('equipo_tipo').value;
            const lap = document.getElementById('checklist_laptop');
            const pc = document.getElementById('checklist_pc');

            if (tipo === 'Laptop') {
                lap.classList.remove('hidden');
                pc.classList.add('hidden');
            } else {
                lap.classList.add('hidden');
                pc.classList.remove('hidden');
            }
        }

        // --- SCRIPTS DINAMICOS FASE 7 (Almacenamiento y Repuestos) ---
        function agregarDisco() {
            const container = document.getElementById('contenedor-discos');
            const clone = container.firstElementChild.cloneNode(true);
            clone.querySelector('input[name="disco_capacidad[]"]').value = '';
            clone.querySelector('input[name="disco_serie[]"]').value = '';
            clone.querySelector('.btn-eliminar-disco').classList.remove('hidden');
            container.appendChild(clone);
            actualizarBotonesEliminar('disco');
        }

        function toggleRepuestos() {
            const panel = document.getElementById('panel_repuestos');
            const isChecked = document.getElementById('check_repuestos').checked;
            if (isChecked) {
                panel.classList.remove('hidden');
            } else {
                panel.classList.add('hidden');
            }
        }

        function agregarRepuesto() {
            const container = document.getElementById('contenedor-repuestos');
            const clone = container.firstElementChild.cloneNode(true);
            const inputs = clone.querySelectorAll('input');
            inputs.forEach(input => input.value = '');
            clone.querySelector('.btn-eliminar-repuesto').classList.remove('hidden');
            container.appendChild(clone);
            actualizarBotonesEliminar('repuesto');
        }

        function eliminarFila(btn) {
            const row = btn.parentElement;
            const container = row.parentElement;
            if (container.children.length > 1) {
                row.remove();
            }
            actualizarBotonesEliminar(container.id === 'contenedor-discos' ? 'disco' : 'repuesto');
        }

        function actualizarBotonesEliminar(tipo) {
            const query = tipo === 'disco' ? '#contenedor-discos .disco-row' : '#contenedor-repuestos .repuesto-row';
            const btnQuery = tipo === 'disco' ? '.btn-eliminar-disco' : '.btn-eliminar-repuesto';
            const rows = document.querySelectorAll(query);

            rows.forEach((row, index) => {
                const btn = row.querySelector(btnQuery);
                if (rows.length > 1) {
                    btn.classList.remove('hidden');
                } else {
                    btn.classList.add('hidden');
                }
            });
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