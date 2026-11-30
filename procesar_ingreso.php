<?php
require_once 'auth.php';

// Requerir login
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Método no permitido.");
}

$session_token = $_POST['session_token'] ?? '';
if (empty($session_token)) {
    die("Error: No se proporcionó sesión.");
}

// Generar número de ingreso único (Ej: ING-20231015-001)
$hoy = date('Ymd');
$stmt_last = $pdo->prepare("SELECT numero_ingreso FROM ingresos WHERE numero_ingreso LIKE :prefijo ORDER BY id DESC LIMIT 1");
$stmt_last->execute([':prefijo' => "ING-$hoy-%"]);
$last_ingreso = $stmt_last->fetchColumn();

if ($last_ingreso) {
    // Extraer el último número y sumar 1
    $partes = explode('-', $last_ingreso);
    $consecutivo = intval(end($partes)) + 1;
} else {
    $consecutivo = 1;
}
$numero_ingreso = "ING-$hoy-" . str_pad($consecutivo, 3, '0', STR_PAD_LEFT);

// Recoger datos del formulario
$cliente_cedula = trim($_POST['cliente_cedula'] ?? '');
$cliente_nombre = trim($_POST['cliente_nombre'] ?? '');
$cliente_celular = trim($_POST['cliente_celular'] ?? '');
$cliente_correo = trim($_POST['cliente_correo'] ?? '');

$equipo_tipo = $_POST['equipo_tipo'] ?? 'Laptop';
$equipo_marca = trim($_POST['equipo_marca'] ?? '');
$equipo_modelo = trim($_POST['equipo_modelo'] ?? '');
$equipo_serie = trim($_POST['equipo_serie'] ?? '');

$estado_fisico = trim($_POST['estado_fisico'] ?? '');

// Checklist dinámicos booleanos
$trae_cargador = isset($_POST['trae_cargador']) ? 1 : 0;
$bateria_ok = isset($_POST['bateria_ok']) ? 1 : 0;
$pantalla_ok = isset($_POST['pantalla_ok']) ? 1 : 0;
$teclado_ok = isset($_POST['teclado_ok']) ? 1 : 0;

$trae_cable_poder = isset($_POST['trae_cable_poder']) ? 1 : 0;
$trae_monitor = isset($_POST['trae_monitor']) ? 1 : 0;
$trae_teclado_externo = isset($_POST['trae_teclado_externo']) ? 1 : 0;
$trae_mouse = isset($_POST['trae_mouse']) ? 1 : 0;

$enciende = isset($_POST['enciende']) ? 1 : 0;

$cables_adicionales = trim($_POST['cables_adicionales'] ?? '');
$detalles = trim($_POST['detalles_realizar'] ?? '');
$usuario_id = $_POST['tecnico_id'] ?? $_SESSION['user_id'];

// --- Hardware Extra (Fase 6 y 7) ---
$hw_ram_tipo = $_POST['hw_ram_tipo'] ?? null;
$hw_ram_capacidad = $_POST['hw_ram_capacidad'] ?? null;
$hw_ram_cantidad = !empty($_POST['hw_ram_cantidad']) ? (int) $_POST['hw_ram_cantidad'] : null;

$hw_procesador = trim($_POST['hw_procesador'] ?? null);
$hw_grafica = trim($_POST['hw_grafica'] ?? null);
$hw_pantalla = trim($_POST['hw_pantalla'] ?? null);

$chk_webcam = isset($_POST['chk_webcam']) ? 1 : 0;
$chk_puertos_usb = isset($_POST['chk_puertos_usb']) ? 1 : 0;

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
        // Solo guardar si hay pieza nueva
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

try {
    $pdo->beginTransaction();

    // 0. Registrar/Actualizar CRM de Clientes Local (Fase 6)
    if (!empty($cliente_cedula)) {
        $sql_crm = "INSERT INTO clientes (cedula_ruc, nombres, celular, correo) 
                    VALUES (:cedula, :nombres, :celular, :correo) 
                    ON DUPLICATE KEY UPDATE 
                    nombres = VALUES(nombres), celular = VALUES(celular), correo = VALUES(correo)";
        $stmt_crm = $pdo->prepare($sql_crm);
        $stmt_crm->execute([
            ':cedula' => $cliente_cedula,
            ':nombres' => $cliente_nombre,
            ':celular' => $cliente_celular,
            ':correo' => $cliente_correo
        ]);
    }

    // 1. Insertar el Ingreso Principal Automáticamente
    $sql = "INSERT INTO ingresos (
                numero_ingreso, cliente_cedula, cliente_nombre, cliente_celular, cliente_correo,
                equipo_tipo, equipo_marca, equipo_modelo, equipo_serie, estado_fisico,
                trae_cargador, bateria_ok, pantalla_ok, teclado_ok, 
                trae_cable_poder, trae_monitor, trae_teclado_externo, trae_mouse, 
                enciende, cables_adicionales, detalles_realizar, usuario_id,
                hw_ram_tipo, hw_ram_capacidad, hw_ram_cantidad,
                hw_procesador, hw_grafica, hw_pantalla,
                chk_webcam, chk_puertos_usb,
                cliente_acepta_apertura, password_equipo,
                hw_almacenamiento_json, piezas_reemplazo_json
            ) VALUES (
                :num, :ced, :nom, :cel, :cor,
                :tipo, :mar, :mod, :ser, :est, 
                :car, :bat, :pan, :tec,
                :pod, :mon, :tex, :mou,
                :enc, :cad, :det, :uid,
                :hrt, :hrc, :hrq,
                :hpr, :hgr, :hpa,
                :cwc, :cus,
                :caa, :peq,
                :haj, :prj
            )";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':num' => $numero_ingreso,
        ':ced' => $cliente_cedula,
        ':nom' => $cliente_nombre,
        ':cel' => $cliente_celular,
        ':cor' => $cliente_correo,
        ':tipo' => $equipo_tipo,
        ':mar' => $equipo_marca,
        ':mod' => $equipo_modelo,
        ':ser' => $equipo_serie,
        ':est' => $estado_fisico,
        ':car' => $trae_cargador,
        ':bat' => $bateria_ok,
        ':pan' => $pantalla_ok,
        ':tec' => $teclado_ok,
        ':pod' => $trae_cable_poder,
        ':mon' => $trae_monitor,
        ':tex' => $trae_teclado_externo,
        ':mou' => $trae_mouse,
        ':enc' => $enciende,
        ':cad' => $cables_adicionales,
        ':det' => $detalles,
        ':uid' => $usuario_id,
        ':hrt' => $hw_ram_tipo,
        ':hrc' => $hw_ram_capacidad,
        ':hrq' => $hw_ram_cantidad,
        ':hpr' => $hw_procesador,
        ':hgr' => $hw_grafica,
        ':hpa' => $hw_pantalla,
        ':cwc' => $chk_webcam,
        ':cus' => $chk_puertos_usb,
        ':caa' => $cliente_acepta_apertura,
        ':peq' => $password_equipo,
        ':haj' => $hw_almacenamiento_json,
        ':prj' => $piezas_reemplazo_json
    ]);

    $ingreso_id = $pdo->lastInsertId();

    // 2. Asociar y mover fotos temporales a definitivas
    $stmt_fotos = $pdo->prepare("SELECT id, ruta_archivo FROM fotos_temporales WHERE session_token = :token");
    $stmt_fotos->execute([':token' => $session_token]);
    $fotos_temp = $stmt_fotos->fetchAll();

    $dir_final = './uploads/ingresos/' . $numero_ingreso . '/';
    if (!empty($fotos_temp) && !is_dir($dir_final)) {
        mkdir($dir_final, 0755, true);
    }

    $stmt_insert_foto = $pdo->prepare("INSERT INTO fotos_ingreso (ingreso_id, ruta_archivo) VALUES (:iid, :ruta)");

    foreach ($fotos_temp as $foto) {
        $ruta_temp = $foto['ruta_archivo'];
        if (file_exists($ruta_temp)) {
            $nombre_archivo = basename($ruta_temp);
            $ruta_nueva = $dir_final . $nombre_archivo;

            // Mover archivo
            if (rename($ruta_temp, $ruta_nueva)) {
                // Insertar en fotos_ingreso
                $stmt_insert_foto->execute([
                    ':iid' => $ingreso_id,
                    ':ruta' => $ruta_nueva
                ]);
            }
        }
    }

    // 3. Opcional: Limpiar base de fotos temporales de esta sesión
    $stmt_clean = $pdo->prepare("DELETE FROM fotos_temporales WHERE session_token = :token");
    $stmt_clean->execute([':token' => $session_token]);

    $stmt_close_session = $pdo->prepare("UPDATE sesiones_qr SET estado = 'completada' WHERE session_token = :token");
    $stmt_close_session->execute([':token' => $session_token]);

    $pdo->commit();

    // 4. Redirigir a la generación de PDF
    header("Location: generar_pdf.php?id=" . $ingreso_id);
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    die("Error al guardar el ingreso: " . $e->getMessage());
}
?>