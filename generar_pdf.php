<?php
// Forzar 200 OK para que Chrome muestre nuestro HTML en caso de error fatal
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        http_response_code(200);
        echo str_repeat("<!-- PAD -->\n", 60);
        echo "<div style='font-family:sans-serif; background:#fee2e2; border:1px solid #ef4444; padding:20px; color:#991b1b; margin:20px; border-radius:8px;'>";
        echo "<h2>Error Fatal (Shutdown) en el Servidor</h2>";
        echo "<strong>Mensaje:</strong> " . htmlspecialchars($error['message']) . "<br><br>";
        echo "<strong>Archivo:</strong> " . htmlspecialchars($error['file']) . " (Línea " . $error['line'] . ")";
        echo "</div>";
    }
});

// Forzar a los navegadores y a Adobe a NUNCA cachear este PDF resultante
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.

try {
    require_once 'auth.php';

    // Verificar si existe la librería TCPDF en lugar de FPDF
    if (!file_exists(__DIR__ . '/tcpdf/tcpdf.php')) {
        die("<div style='font-family:sans-serif; background:#fee2e2; border:1px solid #ef4444; padding:20px; color:#991b1b; margin:20px; border-radius:8px;'><h2>Error: Librería TCPDF No Encontrada</h2>Falta la carpeta <strong>tcpdf</strong> en el servidor para generar firmas electrónicas reales.</div>");
    }
    require_once __DIR__ . '/tcpdf/tcpdf.php';

    require_login();

    $id = $_GET['id'] ?? 0;

    if (!$id) {
        throw new Exception("ID de ingreso no especificado.");
    }

    // Obtener datos del ingreso
    $stmt = $pdo->prepare("SELECT i.*, u.nombre_completo AS tecnico FROM ingresos i JOIN usuarios u ON i.usuario_id = u.id WHERE i.id = :id");
    $stmt->execute([':id' => $id]);
    $ingreso = $stmt->fetch();

    if (!$ingreso) {
        throw new Exception("Ingreso no encontrado.");
    }

    // Obtener configuración global de firma (Del Admin)
    $stmt_admin = $pdo->query("SELECT firma_path as firma_admin, p12_path, p12_password FROM usuarios WHERE rol = 'admin' LIMIT 1");
    $admin_data = $stmt_admin->fetch();

    class PDF extends TCPDF
    {
        public function Header()
        {
            $logo_path = __DIR__ . '/logo.png';
            if (file_exists($logo_path)) {
                $this->Image($logo_path, 10, 8, 33);
            }
            $this->SetFont('helvetica', 'B', 15);
            $this->Cell(80); // Movernos a la derecha
            $this->Cell(30, 20, 'DOCUMENTO DE INGRESO TÉCNICO', 0, 0, 'C');
            $this->Ln(20);
        }

        public function Footer()
        {
            $this->SetY(-15);
            $this->SetFont('helvetica', 'I', 8);
            $this->Cell(0, 10, 'Página ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, 0, 'C');
        }
    }

    // Instanciar TCPDF
    $pdf = new PDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

    // Configuración del documento
    $pdf->SetCreator('Lucmatek System');
    $pdf->SetAuthor('Lucmatek');
    $pdf->SetTitle('Ingreso Técnico - ' . $ingreso['numero_ingreso']);
    $pdf->SetMargins(10, 30, 10);
    $pdf->SetHeaderMargin(10);
    $pdf->SetFooterMargin(10);
    $pdf->SetAutoPageBreak(TRUE, 15);

    // [INTEGRACIÓN DE FIRMA ELECTRÓNICA P12]
    $archivos_temporales = []; // Para limpiar después de generar el PDF

    if ($admin_data && !empty($admin_data['p12_path']) && file_exists(__DIR__ . '/' . $admin_data['p12_path'])) {
        $p12_content = file_get_contents(__DIR__ . '/' . $admin_data['p12_path']);
        $certs = array();

        // Extraer certificados PEM del archivo p12 binario usando la contraseña
        if (openssl_pkcs12_read($p12_content, $certs, $admin_data['p12_password'])) {
            $info_firma = array(
                'Name' => 'Lucmatek',
                'Location' => 'Ecuador',
                'Reason' => 'Documento de Ingreso Técnico Oficial',
                'ContactInfo' => getenv('FIRMA_CONTACTO') ?: '',
            );

            // TCPDF / openssl_pkcs7_sign requieren archivos físicos (o flujos file://).
            // Crear archivos temporales seguros
            $tmp_dir = __DIR__ . '/uploads/firmas/';
            if (!is_dir($tmp_dir)) {
                mkdir($tmp_dir, 0755, true);
            }

            $tmp_cert = $tmp_dir . 'tcpdf_cert_' . uniqid() . '.crt';
            $tmp_key = $tmp_dir . 'tcpdf_key_' . uniqid() . '.key';

            file_put_contents($tmp_cert, $certs['cert']);
            file_put_contents($tmp_key, $certs['pkey']);
            $archivos_temporales[] = $tmp_cert;
            $archivos_temporales[] = $tmp_key;

            $tmp_extra = '';
            // Si la P12 incluye cadena de CA intermedios, unirlos en string y guardar
            if (!empty($certs['extracerts'])) {
                $extracerts_str = is_array($certs['extracerts']) ? implode("\n", $certs['extracerts']) : $certs['extracerts'];
                $tmp_extra = $tmp_dir . 'tcpdf_ext_' . uniqid() . '.crt';
                file_put_contents($tmp_extra, $extracerts_str);
                $archivos_temporales[] = $tmp_extra;
            }

            // setSignature($signing_cert, $private_key, $private_key_password, $extracerts, $cert_type, $info)
            // Se debe usar prefijo 'file://' absoluto con la ruta real del sistema
            $cert_path = 'file://' . realpath($tmp_cert);
            $key_path = 'file://' . realpath($tmp_key);
            $ext_path = $tmp_extra ? 'file://' . realpath($tmp_extra) : '';

            $pdf->setSignature($cert_path, $key_path, '', $ext_path, 2, $info_firma);
        }
    }

    $pdf->AddPage();

    // DATOS GENERALES
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 8, 'No. Ingreso: ' . $ingreso['numero_ingreso'], 0, 1, 'R');
    $pdf->Cell(0, 8, 'Fecha: ' . $ingreso['creado_en'], 0, 1, 'R');
    $pdf->Ln(5);

    // DATOS DEL CLIENTE
    $pdf->SetFillColor(230, 240, 255);
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 8, '  1. DATOS DEL CLIENTE', 1, 1, 'L', true);
    $pdf->SetFont('helvetica', '', 11);
    $pdf->Cell(40, 7, 'Cédula/RUC:', 1);
    $pdf->Cell(150, 7, $ingreso['cliente_cedula'], 1, 1);
    $pdf->Cell(40, 7, 'Nombres:', 1);
    $pdf->Cell(150, 7, $ingreso['cliente_nombre'], 1, 1);
    $pdf->Cell(40, 7, 'Celular:', 1);
    $pdf->Cell(150, 7, $ingreso['cliente_celular'], 1, 1);
    $pdf->Cell(40, 7, 'Correo:', 1);
    $pdf->Cell(150, 7, $ingreso['cliente_correo'], 1, 1);
    $pdf->Ln(5);

    // DATOS DEL EQUIPO
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 8, '  2. DATOS DEL EQUIPO: ' . strtoupper($ingreso['equipo_tipo']), 1, 1, 'L', true);
    $pdf->SetFont('helvetica', '', 11);
    $pdf->Cell(30, 7, 'Marca:', 1);
    $pdf->Cell(65, 7, $ingreso['equipo_marca'], 1);
    $pdf->Cell(30, 7, 'Modelo:', 1);
    $pdf->Cell(65, 7, $ingreso['equipo_modelo'], 1, 1);
    $pdf->Cell(30, 7, 'Serie:', 1);
    $pdf->Cell(160, 7, $ingreso['equipo_serie'], 1, 1);

    // --- Hardware Avanzado Phase 6 ---
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(30, 6, 'Procesador:', 1);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(65, 6, $ingreso['hw_procesador'] ?: 'N/D', 1);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(30, 6, 'Gráfica:', 1);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(65, 6, $ingreso['hw_grafica'] ?: 'N/D', 1, 1);

    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(30, 6, 'Memoria RAM:', 1);
    $pdf->SetFont('helvetica', '', 10);
    $texto_ram = ($ingreso['hw_ram_capacidad'] ? $ingreso['hw_ram_capacidad'] . 'GB ' : '') . $ingreso['hw_ram_tipo'] . ($ingreso['hw_ram_cantidad'] ? ' (x' . $ingreso['hw_ram_cantidad'] . ')' : '');
    $pdf->Cell(65, 6, trim($texto_ram) ?: 'N/D', 1);

    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(30, 6, 'Almacen.', 1);
    $pdf->SetFont('helvetica', '', 9);

    // Almacenamiento Dinámico (Fase 7)
    $texto_disco = '';
    $discos = !empty($ingreso['hw_almacenamiento_json']) ? json_decode($ingreso['hw_almacenamiento_json'], true) : [];
    if (!empty($discos)) {
        $disco_str_arr = [];
        foreach ($discos as $d) {
            $disco_str_arr[] = trim($d['capacidad'] . ' ' . $d['tecnologia']);
        }
        $texto_disco = implode(' + ', $disco_str_arr);
    } else {
        // Fallback Phase 6
        $texto_disco = $ingreso['hw_disco_capacidad'] . ($ingreso['hw_disco_cantidad'] ? ' (x' . $ingreso['hw_disco_cantidad'] . ')' : '');
    }

    $pdf->Cell(65, 6, mb_substr(trim($texto_disco) ?: 'N/D', 0, 40), 1, 1);

    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(30, 6, 'Pantalla:', 1);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(160, 6, $ingreso['hw_pantalla'] ? $ingreso['hw_pantalla'] . ' Pulgadas' : 'N/D', 1, 1);
    // ------------------------------------

    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(30, 7, 'Físico:', 1);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->MultiCell(160, 7, $ingreso['estado_fisico'], 1);

    // CHECKLIST DINÁMICO
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(0, 7, 'Checklist de Recepción:', 'LR', 1, 'L');
    $pdf->SetFont('helvetica', '', 10);

    function printCheck($pdf, $label, $value)
    {
        $pdf->Cell(5, 5, '', 0, 0); // margen interno
        $pdf->Cell(5, 5, $value ? 'X' : ' ', 1, 0, 'C');
        $pdf->Cell(35, 5, ' ' . $label, 0, 0);
    }

    if ($ingreso['equipo_tipo'] === 'Laptop') {
        $pdf->Cell(10, 5, '', 'L', 0);
        printCheck($pdf, 'Enciende', $ingreso['enciende']);
        printCheck($pdf, 'Trae Cargador', $ingreso['trae_cargador']);
        printCheck($pdf, 'Batería OK', $ingreso['bateria_ok']);
        $pdf->Cell(0, 5, '', 'R', 1);
        $pdf->Cell(10, 5, '', 'L', 0);
        printCheck($pdf, 'Pantalla OK', $ingreso['pantalla_ok']);
        printCheck($pdf, 'Teclado OK', $ingreso['teclado_ok']);
        $pdf->Cell(0, 5, '', 'R', 1);
    } else {
        $pdf->Cell(10, 5, '', 'L', 0);
        printCheck($pdf, 'Enciende', $ingreso['enciende']);
        printCheck($pdf, 'Cable Poder', $ingreso['trae_cable_poder']);
        printCheck($pdf, 'Monitor', $ingreso['trae_monitor']);
        $pdf->Cell(0, 5, '', 'R', 1);
        $pdf->Cell(10, 5, '', 'L', 0);
        printCheck($pdf, 'Teclado', $ingreso['trae_teclado_externo']);
        printCheck($pdf, 'Mouse', $ingreso['trae_mouse']);
        $pdf->Cell(0, 5, '', 'R', 1);

        if (!empty($ingreso['cables_adicionales'])) {
            $pdf->Cell(10, 5, '', 'L', 0);
            $pdf->Cell(35, 5, 'Cables Extra: ', 0, 0);
            $pdf->Cell(145, 5, $ingreso['cables_adicionales'], 0, 0);
            $pdf->Cell(0, 5, '', 'R', 1);
        }
    }

    // Periféricos Fase 6
    $pdf->Cell(10, 5, '', 'L', 0);
    printCheck($pdf, 'Cámara Web Ok', $ingreso['chk_webcam']);
    printCheck($pdf, 'Puertos USB Ok', $ingreso['chk_puertos_usb']);
    $pdf->Cell(0, 5, '', 'R', 1);

    $pdf->Cell(0, 2, '', 'LBR', 1); // Cierre tabla inferior

    $pdf->Ln(5);

    // TRABAJO A REALIZAR Y DETALLES FASE 7
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 8, '  3. DIAGNÓSTICO / TRABAJO A REALIZAR', 1, 1, 'L', true);

    // Contraseña y Detalles
    $pdf->SetFont('helvetica', '', 10);
    $str_password = !empty($ingreso['password_equipo']) ? 'Contraseña SO / PIN: ' . $ingreso['password_equipo'] : 'Contraseña SO / PIN: Ninguno / No Aplica';
    $pdf->MultiCell(0, 6, $str_password, 'LR', 'L');
    $pdf->MultiCell(0, 6, 'Diagnóstico / Detalles: ' . $ingreso['detalles_realizar'], 'LR', 'L');

    // Repuestos Fase 7
    $reps = !empty($ingreso['piezas_reemplazo_json']) ? json_decode($ingreso['piezas_reemplazo_json'], true) : [];
    if (!empty($reps)) {
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 6, '   Repuestos a Instalar:', 'LR', 1, 'L');
        $pdf->SetFont('helvetica', '', 9);
        foreach ($reps as $rep) {
            $ant = $rep['antigua'] ? $rep['antigua'] . ' -> ' : '';
            $pdf->Cell(5, 5, '', 'L', 0); // pad
            $pdf->Cell(185, 5, "- Reemplazo: " . $ant . $rep['nueva'] . " (S/N: " . ($rep['serie'] ?: 'N/A') . ")", 'R', 1, 'L');
        }
    }

    // Consentimiento Legal
    if (!empty($ingreso['cliente_acepta_apertura'])) {
        $pdf->SetFont('helvetica', 'I', 9);
        $pdf->MultiCell(0, 6, '* El cliente ha dado su consentimiento para la apertura técnica de este dispositivo.', 'LRB', 'L');
    } else {
        $pdf->Cell(0, 2, '', 'LRB', 1);
    }

    $pdf->Ln(10);

    // FIRMAS
    $pdf->Cell(95, 10, '_______________________________', 0, 0, 'C');
    $pdf->Cell(95, 10, '_______________________________', 0, 1, 'C');

    // Firma visual (Imagen) Global del Admin
    if ($admin_data && !empty($admin_data['firma_admin']) && file_exists(__DIR__ . '/' . $admin_data['firma_admin'])) {
        $x_firma = $pdf->GetX() + 95 + 22;
        $y_firma = $pdf->GetY() - 17;

        // Simplemente dibujar la imagen sobre la línea como estampa visual.
        // La firma electrónica invisible ya protegerá el documento.
        $pdf->Image(__DIR__ . '/' . $admin_data['firma_admin'], $x_firma, $y_firma, 40);

        // Vincular el rectángulo geométrico de la firma gráfica con la envoltura digital
        $pdf->setSignatureAppearance($x_firma, $y_firma, 40, 15);
    }

    $pdf->Cell(95, 5, 'Firma Cliente: ' . $ingreso['cliente_nombre'], 0, 0, 'C');
    $pdf->Cell(95, 5, 'Técnico Autorizado: ' . $ingreso['tecnico'], 0, 1, 'C');

    // GUARDAR PDF
    $dir_pdf = './uploads/ingresos/' . $ingreso['numero_ingreso'];
    if (!is_dir($dir_pdf)) {
        mkdir($dir_pdf, 0755, true);
    }
    $ruta_pdf = $dir_pdf . '/' . $ingreso['numero_ingreso'] . '.pdf';

    // Al usar firma criptográfica, F se encarga de guardar el PDF sellado
    $pdf->Output(__DIR__ . '/' . ltrim($ruta_pdf, './'), 'F');

    // Actualizar BD
    $stmt_pdf = $pdo->prepare("UPDATE ingresos SET ruta_pdf = :ruta WHERE id = :id");
    $stmt_pdf->execute([':ruta' => $ruta_pdf, ':id' => $id]);

    // Limpiar archivos temporales de firma
    foreach ($archivos_temporales as $tmp_file) {
        if (file_exists($tmp_file)) {
            unlink($tmp_file);
        }
    }

} catch (Throwable $e) {
    http_response_code(200); // Forzar 200 para Google Chrome
    echo str_repeat("<!-- PAD -->\n", 60);
    echo "<div style='font-family:sans-serif; background:#fee2e2; border:1px solid #ef4444; padding:20px; color:#991b1b; margin:20px; border-radius:8px;'>";
    echo "<h2>Error Capturado por Try-Catch</h2>";
    echo "<strong>Mensaje:</strong> " . htmlspecialchars($e->getMessage()) . "<br><br>";
    echo "<strong>Archivo que originó el error:</strong> " . htmlspecialchars($e->getFile()) . " (Línea " . $e->getLine() . ")<br><br>";
    echo "<strong>Código Traza:</strong><br><pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Ingreso Generado - <?= $ingreso['numero_ingreso'] ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-lg p-8 max-w-lg w-full text-center">
        <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-check text-4xl text-green-600"></i>
        </div>
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Ingreso Generado y Firmado</h1>
        <p class="text-gray-600 mb-6">El documento <span
                class="font-bold text-gray-800"><?= htmlspecialchars($ingreso['numero_ingreso']) ?></span> ha sido
            creado con sellado digital.</p>

        <div class="space-y-4">
            <a href="<?= htmlspecialchars($ruta_pdf) ?>" target="_blank"
                class="w-full flex justify-center items-center py-3 px-4 border border-blue-600 rounded-md shadow-sm text-sm font-medium text-blue-600 bg-white hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                <i class="fas fa-file-pdf mr-2 text-lg"></i> Ver Documento PDF
            </a>

            <a href="enviar_correo.php?id=<?= $id ?>"
                class="w-full flex justify-center items-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                <i class="fas fa-envelope mr-2 text-lg"></i> Enviar por Correo al Cliente
            </a>

            <a href="index.php" class="inline-block mt-4 text-sm text-gray-500 hover:text-gray-700">
                <i class="fas fa-arrow-left mr-1"></i> Volver a Nuevo Ingreso
            </a>
        </div>
    </div>
</body>

</html>