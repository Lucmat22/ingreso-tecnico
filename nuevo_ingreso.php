<?php
require_once 'auth.php';
require_login();

$session_token = bin2hex(random_bytes(16));
$stmt = $pdo->prepare("INSERT INTO sesiones_qr (session_token) VALUES (:token)");
$stmt->execute([':token' => $session_token]);

$qr_upload_link = APP_URL . "qr_upload.php?session=" . $session_token;
$qr_image_url = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($qr_upload_link);

// Obtener lista de usuarios para que el admin/recepcionista elija al responsable
$stmt_usr = $pdo->query("SELECT id, nombre_completo, rol FROM usuarios ORDER BY nombre_completo ASC");
$lista_usuarios = $stmt_usr->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Ingreso - Lucmatek</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background-color: #f8fafc;
        }

        .section-title {
            color: #1e40af;
            border-bottom: 2px solid #bfdbfe;
            padding-bottom: 0.5rem;
            margin-bottom: 1.5rem;
            font-weight: 600;
        }
    </style>
</head>

<body class="text-gray-800 pb-12">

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
                            class="border-blue-500 text-gray-900 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Nuevo
                            Ingreso</a>
                        <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                            <a href="usuarios.php"
                                class="border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Administración</a>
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

    <main class="max-w-5xl mx-auto mt-8 px-4 sm:px-6 lg:px-8">

        <div class="mb-6 flex justify-between items-end">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Nuevo Ingreso Técnico</h1>
                <p class="mt-2 text-sm text-gray-600">Complete el checklist correspondiente al tipo de equipo.</p>
            </div>
            <a href="index.php" class="text-blue-600 hover:underline text-sm"><i class="fas fa-arrow-left"></i> Volver
                al listado</a>
        </div>

        <form id="ingresoForm" action="procesar_ingreso.php" method="POST"
            class="space-y-8 bg-white p-6 shadow sm:rounded-lg mb-8">
            <input type="hidden" name="session_token" value="<?= $session_token ?>">

            <!-- SECCIÓN 1: DATOS DEL CLIENTE -->
            <div>
                <h3 class="text-xl section-title"><i class="fas fa-user mr-2"></i> 1. Datos del Cliente</h3>
                <div class="grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6 border p-4 rounded-lg bg-gray-50">
                    <div class="sm:col-span-2">
                        <label for="cedula" class="block text-sm font-medium text-gray-700">Cédula / RUC</label>
                        <div class="mt-1 flex rounded-md justify-between items-center shadow-sm">
                            <input type="text" name="cliente_cedula" id="cedula"
                                class="flex-1 focus:ring-blue-500 focus:border-blue-500 block w-full min-w-0 rounded-none rounded-l-md sm:text-sm border-gray-300 py-2 px-3 border"
                                required>
                            <button type="button" id="btn_buscar_cedula"
                                class="inline-flex items-center px-3 py-2 border border-l-0 border-gray-300 rounded-r-md bg-white text-blue-600 text-sm hover:bg-gray-100 transition-colors">
                                <i class="fas fa-search mr-1"></i> Buscar
                            </button>
                        </div>
                        <p class="text-xs text-gray-400 mt-1">Busca usando API pública Ecuatoriana.</p>
                    </div>

                    <div class="sm:col-span-4">
                        <label for="nombres" class="block text-sm font-medium text-gray-700">Nombres y Apellidos
                            Completos</label>
                        <input type="text" name="cliente_nombre" id="nombres"
                            class="mt-1 shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border bg-white"
                            required>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="celular" class="block text-sm font-medium text-gray-700">Número de Contacto
                            (Celular)</label>
                        <input type="tel" name="cliente_celular" id="celular"
                            class="mt-1 shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border"
                            required>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="correo" class="block text-sm font-medium text-gray-700">Correo Electrónico (Para
                            envío de PDF)</label>
                        <input type="email" name="cliente_correo" id="correo"
                            class="mt-1 shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border"
                            required>
                    </div>
                </div>
            </div>

            <!-- SECCIÓN 2: DATOS DEL EQUIPO Y CHECKLIST DINÁMICO -->
            <div>
                <h3 class="text-xl section-title"><i class="fas fa-laptop-medical mr-2"></i> 2. Datos del Equipo y
                    Checklist</h3>

                <div class="mb-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Tipo de Equipo:</label>
                    <div class="flex space-x-4">
                        <label
                            class="inline-flex items-center cursor-pointer border border-gray-200 p-3 rounded-lg hover:bg-blue-50 transition w-32">
                            <input type="radio" name="equipo_tipo" value="Laptop"
                                class="text-blue-600 focus:ring-blue-500" checked onchange="toggleChecklists()">
                            <span class="ml-2 font-medium">Laptop</span>
                        </label>
                        <label
                            class="inline-flex items-center cursor-pointer border border-gray-200 p-3 rounded-lg hover:bg-blue-50 transition w-32">
                            <input type="radio" name="equipo_tipo" value="PC" class="text-blue-600 focus:ring-blue-500"
                                onchange="toggleChecklists()">
                            <span class="ml-2 font-medium">PC Escritorio</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-y-4 gap-x-4 sm:grid-cols-6 mb-6 pb-6 border-b border-gray-200">
                    <div class="sm:col-span-2">
                        <label for="marca" class="block text-sm font-medium text-gray-700">Marca</label>
                        <input type="text" name="equipo_marca"
                            class="mt-1 shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border"
                            required>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="modelo" class="block text-sm font-medium text-gray-700">Modelo</label>
                        <input type="text" name="equipo_modelo"
                            class="mt-1 shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border"
                            required>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="serie" class="block text-sm font-medium text-gray-700">Número de Serie (S/N)</label>
                        <input type="text" name="equipo_serie"
                            class="mt-1 shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border">
                    </div>
                </div>

                <!-- Detalles de Hardware Avanzados (Fase 6/7) -->
                <div class="mt-4 pb-6 border-b border-gray-200">
                    <h4 class="text-md font-bold text-gray-800 mb-3"><i
                            class="fas fa-microchip mr-2 text-blue-600"></i>Especificaciones Internas de Hardware</h4>
                    <div
                        class="grid grid-cols-1 gap-y-4 gap-x-4 sm:grid-cols-12 bg-gray-50 border border-gray-200 p-4 rounded-lg shadow-sm">

                        <!-- RAM -->
                        <div class="sm:col-span-12 md:col-span-5">
                            <label class="block text-xs font-bold text-gray-600 uppercase">Memoria RAM</label>
                            <div class="flex mt-1 space-x-2">
                                <input type="number" name="hw_ram_capacidad" placeholder="Ej. 16"
                                    class="w-16 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border">
                                <span class="py-1.5 text-xs text-gray-500">GB</span>
                                <select name="hw_ram_tipo"
                                    class="w-24 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border">
                                    <option value="">Tipo...</option>
                                    <option value="DDR3">DDR3</option>
                                    <option value="DDR4">DDR4</option>
                                    <option value="DDR5">DDR5</option>
                                    <option value="LPDDR">LPDDR</option>
                                </select>
                                <input type="number" name="hw_ram_cantidad" placeholder="Cant." title="Módulos"
                                    class="w-16 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border">
                            </div>
                        </div>

                        <!-- PANTALLA -->
                        <div class="sm:col-span-12 md:col-span-3">
                            <label class="block text-xs font-bold text-gray-600 uppercase">Pantalla</label>
                            <div class="flex mt-1 space-x-2">
                                <input type="text" name="hw_pantalla" placeholder="Ej. 15.6"
                                    class="w-20 shadow-sm sm:text-xs border-gray-300 rounded-md py-1.5 px-2 border">
                                <span class="py-1.5 text-xs text-gray-500">Pulgadas</span>
                            </div>
                        </div>

                        <!-- CPU y GPU -->
                        <div class="sm:col-span-6 mt-2">
                            <label class="block text-xs font-bold text-gray-600 uppercase">Procesador (CPU)</label>
                            <input type="text" name="hw_procesador" placeholder="Ej. Intel Core i5-1135G7"
                                class="mt-1 shadow-sm block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border">
                        </div>
                        <div class="sm:col-span-6 mt-2">
                            <label class="block text-xs font-bold text-gray-600 uppercase">Tarjeta Gráfica (GPU)</label>
                            <input type="text" name="hw_grafica" placeholder="Ej. NVIDIA RTX 3060 6GB / Integrada"
                                class="mt-1 shadow-sm block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border">
                        </div>

                        <!-- ALMACENAMIENTO DINÁMICO (Fase 7) -->
                        <div class="sm:col-span-12 mt-4 border-t border-gray-200 pt-4">
                            <div class="flex justify-between items-center mb-2">
                                <label class="block text-xs font-bold text-gray-600 uppercase">Unidades de
                                    Almacenamiento</label>
                                <button type="button" onclick="agregarDisco()"
                                    class="text-xs bg-blue-100 text-blue-700 hover:bg-blue-200 px-2 py-1 rounded shadow-sm border border-blue-200"><i
                                        class="fas fa-plus mr-1"></i>Añadir Disco</button>
                            </div>
                            <div id="contenedor-discos" class="space-y-2">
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
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CHECKLIST LAPTOP (Por defecto visible) -->
                <div id="checklist_laptop"
                    class="bg-blue-50 p-4 rounded-lg border border-blue-100 flex flex-wrap gap-x-8 gap-y-3">
                    <label class="inline-flex items-center font-medium w-full mb-1 text-blue-800"><i
                            class="fas fa-laptop text-sm mr-2"></i> Opciones de Laptop:</label>
                    <label class="inline-flex items-center"><input type="checkbox" name="trae_cargador" value="1"
                            class="rounded text-blue-600 shadow-sm"><span class="ml-2 text-sm text-gray-700">Deja
                            Cargador</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="bateria_ok" value="1"
                            class="rounded text-blue-600 shadow-sm"><span class="ml-2 text-sm text-gray-700">Batería
                            Funciona</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="pantalla_ok" value="1"
                            class="rounded text-blue-600 shadow-sm"><span class="ml-2 text-sm text-gray-700">Pantalla OK
                            (Sin trizados)</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="teclado_ok" value="1"
                            class="rounded text-blue-600 shadow-sm"><span class="ml-2 text-sm text-gray-700">Teclado
                            Funciona</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="enciende" value="1"
                            class="rounded text-blue-600 shadow-sm"><span class="ml-2 text-sm text-gray-700">El equipo
                            enciende</span></label>
                </div>

                <!-- CHECKLIST PC (Por defecto oculto) -->
                <div id="checklist_pc"
                    class="bg-blue-50 p-4 rounded-lg border border-blue-100 flex flex-wrap gap-x-8 gap-y-3 hidden">
                    <label class="inline-flex items-center font-medium w-full mb-1 text-blue-800"><i
                            class="fas fa-desktop text-sm mr-2"></i> Opciones de PC / CPU:</label>
                    <label class="inline-flex items-center"><input type="checkbox" name="trae_cable_poder" value="1"
                            class="rounded text-blue-600 shadow-sm"><span class="ml-2 text-sm text-gray-700">Cable de
                            Poder</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="trae_monitor" value="1"
                            class="rounded text-blue-600 shadow-sm"><span class="ml-2 text-sm text-gray-700">Trae
                            Monitor</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="trae_teclado_externo" value="1"
                            class="rounded text-blue-600 shadow-sm"><span class="ml-2 text-sm text-gray-700">Trae
                            Teclado</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="trae_mouse" value="1"
                            class="rounded text-blue-600 shadow-sm"><span class="ml-2 text-sm text-gray-700">Trae
                            Mouse</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="enciende" value="1"
                            class="rounded text-blue-600 shadow-sm"><span class="ml-2 text-sm text-gray-700">El equipo
                            enciende</span></label>

                    <div class="w-full mt-2">
                        <label class="block text-sm font-medium text-gray-700">Cables adicionales dejados (Video, red,
                            etc)</label>
                        <input type="text" name="cables_adicionales"
                            class="mt-1 shadow-sm block w-full sm:text-sm border-gray-300 rounded-md py-2 px-3 border">
                    </div>
                </div>

                <!-- CHECKLIST UNIVERSAL DE PERIFÉRICOS (Fase 6) -->
                <div class="mt-4 bg-gray-50 border border-gray-200 p-4 rounded-lg flex flex-wrap gap-x-8 gap-y-3">
                    <label class="inline-flex items-center font-bold w-full mb-1 text-gray-800"><i
                            class="fas fa-usb mr-2 text-gray-600"></i>Periféricos Generales (Ambos Equipos):</label>
                    <label class="inline-flex items-center"><input type="checkbox" name="chk_webcam" value="1"
                            class="rounded text-blue-600 shadow-sm"><span class="ml-2 text-sm text-gray-700">Cámara Web
                            Ok</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="chk_puertos_usb" value="1"
                            class="rounded text-blue-600 shadow-sm"><span class="ml-2 text-sm text-gray-700">Puertos USB
                            Ok</span></label>
                </div>

                <!-- ACCESO AL SISTEMA OPERATIVO Y ESTADO FÍSICO -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    <div>
                        <label for="password_equipo" class="block text-sm font-medium text-gray-700">Contraseña / PIN
                            del Equipo (Si aplica)</label>
                        <div class="relative mt-1">
                            <input type="password" id="password_equipo" name="password_equipo"
                                placeholder="Dejar en blanco si no tiene o no aplica"
                                class="shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border border-gray-300 rounded-md py-2 px-3 pr-10">
                            <button type="button" onclick="togglePasswordVisibility('password_equipo', this)"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-blue-600 focus:outline-none">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label for="estado_fisico" class="block text-sm font-medium text-gray-700">Estado Físico general
                            (Rayones evidentes, golpes, roturas, etc)</label>
                        <textarea id="estado_fisico" name="estado_fisico" rows="2"
                            class="mt-1 shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border border-gray-300 rounded-md py-2 px-3"
                            placeholder="Ningún detalle físico visible..."></textarea>
                    </div>
                </div>
            </div>

            <!-- SECCIÓN 3: DIAGNÓSTICO / TRABAJO A REALIZAR -->
            <div>
                <h3 class="text-xl section-title"><i class="fas fa-clipboard-list mr-2"></i> 3. Diagnóstico / Trabajo a
                    Realizar</h3>
                <textarea id="detalles_realizar" name="detalles_realizar" rows="4"
                    class="shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border border-gray-300 rounded-md py-2 px-3"
                    required
                    placeholder="Describa el problema reportado por el cliente, fallas observadas y posibles soluciones planteadas."></textarea>

                <!-- PIEZAS / REPUESTO DINÁMICO (Fase 7) -->
                <div class="mt-4 border-t border-gray-200 pt-4">
                    <div class="flex justify-between items-center mb-2">
                        <label class="block text-sm font-bold text-gray-700">Refacciones / Piezas de Reemplazo (Si se
                            conocen)</label>
                        <button type="button" onclick="agregarRepuesto()"
                            class="text-xs bg-green-100 text-green-700 hover:bg-green-200 px-2 py-1 rounded shadow-sm border border-green-200">
                            <i class="fas fa-plus mr-1"></i>Añadir Pieza
                        </button>
                    </div>
                    <div id="contenedor-repuestos" class="space-y-2">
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
                    </div>
                </div>

                <!-- CONSENTIMIENTO -->
                <div class="mt-4 pt-4 border-t border-gray-200">
                    <label
                        class="inline-flex items-center cursor-pointer p-3 bg-yellow-50 rounded-md border border-yellow-200 w-full hover:bg-yellow-100 transition-colors">
                        <input type="checkbox" name="cliente_acepta_apertura" value="1"
                            class="rounded text-blue-600 shadow-sm w-5 h-5" required>
                        <span class="ml-3 text-sm font-medium text-yellow-800">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            Declaro que he informado al cliente y éste <strong>ACEPTA</strong> el desarme/apertura
                            técnica del equipo para su revisión y reparación.
                        </span>
                    </label>
                </div>
            </div>

            <!-- SECCIÓN 4: FOTOGRAFÍAS VÍA QR -->
            <div>
                <h3 class="text-xl section-title flex justify-between items-center">
                    <span><i class="fas fa-camera mr-2"></i> 4. Evidencia Fotográfica (Opcional)</span>
                    <button type="button" id="btn_refresh_photos"
                        class="text-sm bg-gray-100 hover:bg-gray-200 text-gray-700 py-1 px-3 rounded-md transition-colors shadow-sm border border-gray-200">
                        <i class="fas fa-sync-alt mr-1"></i> Refrescar
                    </button>
                </h3>

                <div
                    class="bg-gray-50 border border-gray-200 rounded-lg p-6 flex flex-col md:flex-row items-center gap-6">
                    <div class="text-center md:text-left flex-shrink-0">
                        <div class="p-2 bg-white rounded-lg shadow-sm border border-gray-200 inline-block">
                            <img src="<?= $qr_image_url ?>" alt="QR" class="w-32 h-32">
                        </div>
                        <p class="mt-3 text-sm font-medium text-gray-700">Sube fotos desde el celular</p>
                    </div>

                    <div class="flex-1 w-full border-t md:border-t-0 md:border-l border-gray-200 pt-4 md:pt-0 md:pl-6">
                        <div id="photo_gallery" class="grid grid-cols-2 sm:grid-cols-4 gap-3 min-h-[100px]">
                            <div class="col-span-full flex items-center justify-center text-gray-400 text-sm italic">
                                Escanea el QR para agregar fotos a este ingreso...
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-gray-200">
                <div
                    class="mb-4 bg-yellow-50 p-4 border border-yellow-200 rounded-lg flex items-center justify-between flex-wrap gap-4">
                    <div>
                        <h4 class="text-yellow-800 font-bold"><i class="fas fa-user-tag mr-2"></i> Técnico Responsable
                        </h4>
                        <p class="text-sm text-yellow-700">Seleccione quién está físicamente recibiendo este equipo.</p>
                    </div>
                    <select name="tecnico_id"
                        class="w-full md:w-64 border-gray-300 rounded-md shadow-sm py-2 px-3 bg-white text-gray-800 font-medium focus:ring-blue-500 focus:border-blue-500"
                        required>
                        <?php foreach ($lista_usuarios as $usr): ?>
                            <option value="<?= $usr['id'] ?>" <?= $_SESSION['user_id'] == $usr['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($usr['nombre_completo']) ?> (<?= strtoupper($usr['rol']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="flex justify-end gap-3">
                    <button type="reset"
                        class="bg-white py-2 px-4 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Limpiar Todo
                    </button>
                    <button type="submit"
                        class="bg-blue-600 py-2 px-8 border border-transparent rounded-md shadow-sm text-lg font-bold text-white hover:bg-blue-700">
                        Generar Ingreso
                    </button>
                </div>
            </div>

        </form>
    </main>

    <script>
        // Lógica de UI - Toggle de Listas
        function toggleChecklists() {
            const isLaptop = document.querySelector('input[name="equipo_tipo"][value="Laptop"]').checked;
            if (isLaptop) {
                document.getElementById('checklist_laptop').classList.remove('hidden');
                document.getElementById('checklist_pc').classList.add('hidden');
            } else {
                document.getElementById('checklist_laptop').classList.add('hidden');
                document.getElementById('checklist_pc').classList.remove('hidden');
            }
        }

        $(document).ready(function () {
            // API PÚBLICA DE CÉDULAS - Ecuador (Usando un endpoint público genérico, esto puede cambiar si la API se cae)
            // Se usa "https://api.dinardap.gob.ec/" o servicios gratuitos como deferidos (Ejemplo de servicio público json)
            $('#btn_buscar_cedula').click(function () {
                var cedula = $('#cedula').val().trim();
                if (cedula.length !== 10 && cedula.length !== 13) {
                    Swal.fire('Atención', 'Ingresa una cédula de 10 dígitos o RUC de 13 dígitos.', 'warning');
                    return;
                }

                const Toast = Swal.mixin({ toast: true, position: "top-end", showConfirmButton: false, timer: 3000 });

                $('#btn_buscar_cedula').html('<i class="fas fa-spinner fa-spin"></i>');

                // Consumir el proxy interno para evadir CORS
                $.ajax({
                    url: 'proxy_cedula.php?cedula=' + cedula,
                    type: 'GET',
                    dataType: 'json',
                    success: function (response) {
                        $('#btn_buscar_cedula').html('<i class="fas fa-search mr-1"></i> Buscar');

                        if (response.success && response.data) {
                            var data = response.data;

                            // Si vino de la BD Local (CRM)
                            if (response.source === 'local') {
                                $('#nombres').val(data.nombres);
                                $('#celular').val(data.celular);
                                $('#correo').val(data.correo);
                                Toast.fire({ icon: "success", title: "Cliente cargado desde el historial local." });
                                return;
                            }

                            // Si vino de la API externa
                            if (data.nombres && data.apellidos) {
                                $('#nombres').val(data.nombres + ' ' + data.apellidos);
                                Toast.fire({ icon: "success", title: "Cédula encontrada en Registro Público." });
                            } else if (data.razonSocial) {
                                $('#nombres').val(data.razonSocial); // caso RUC de empresa
                                Toast.fire({ icon: "success", title: "RUC Empresarial encontrado." });
                            } else if (data.apellidopaterno && data.nombres) {
                                $('#nombres').val(data.nombres + ' ' + data.apellidopaterno + ' ' + (data.apellidomaterno || ''));
                                Toast.fire({ icon: "success", title: "Cédula encontrada en Registro Público." });
                            } else {
                                Toast.fire({ icon: "info", title: "Nombres no devueltos por la API." });
                            }
                        } else {
                            Toast.fire({ icon: "warning", title: "API Ecuatoriana inactiva temporalmente." });
                        }
                    },
                    error: function () {
                        $('#btn_buscar_cedula').html('<i class="fas fa-search mr-1"></i> Buscar');
                        Toast.fire({ icon: "error", title: "Error de conexión con el Proxy." });
                    },
                    timeout: 8000
                });
            });

            function startSyncLoop() {
                // Revisa fotos cada 2s
                setInterval(() => {
                    fetchFotos();
                    if ($('#fotos-completadas input[type="hidden"]').length >= Math.max(1, $('#max_fotos').val())) {
                        Toast.fire({ icon: "info", title: "Carga de fotos completa. Revise y envíe el formulario." });
                        // Opcional: Podrías detener el intervalo si quieres.
                    }
                }, 2000);
            }

            // --- SCRIPTS DINAMICOS FASE 7 (Almacenamiento y Repuestos) ---
            function agregarDisco() {
                const container = document.getElementById('contenedor-discos');
                const clone = container.firstElementChild.cloneNode(true);
                // resetiar valores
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
                    // Opcional: limpiar los valores si se desmarca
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
                // Solo elimina si hay mas de 1
                if (container.children.length > 1) {
                    row.remove();
                }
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

            // Polling de fotos vía AJAX
            const sessionToken = "<?= $session_token ?>";

            function fetchFotos() {
                $.ajax({
                    url: 'api_fotos.php?action=list&session=' + sessionToken,
                    type: 'GET',
                    dataType: 'json',
                    success: function (response) {
                        if (response.success && response.data.length > 0) {
                            $('#photo_gallery').empty();
                            response.data.forEach(function (foto) {
                                const html = `
                                <div class="relative group rounded-md overflow-hidden bg-white border border-gray-200">
                                    <img src="${foto.url}" class="h-24 w-full object-cover">
                                </div>`;
                                $('#photo_gallery').append(html);
                            });
                        }
                    }
                });
            }

            setInterval(fetchFotos, 4000);
            $('#btn_refresh_photos').click(fetchFotos);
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

        });
    </script>
</body>

</html>