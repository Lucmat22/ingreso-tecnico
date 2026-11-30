<?php
require_once 'auth.php';
require_login(); // Solo usuarios del sistema pueden consultar

header('Content-Type: application/json');

if (!isset($_GET['cedula']) || empty($_GET['cedula'])) {
    echo json_encode(['error' => 'Cédula no proporcionada']);
    exit;
}

$cedula = filter_var($_GET['cedula'], FILTER_SANITIZE_STRING);

// 1. Intentamos buscar PRIMERO en nuestra base de datos local (CRM de Clientes)
try {
    $stmt = $pdo->prepare("SELECT nombres, celular, correo FROM clientes WHERE cedula_ruc = ?");
    $stmt->execute([$cedula]);
    $cliente_local = $stmt->fetch();

    if ($cliente_local) {
        // Encontramos al cliente localmente, lo devolvemos formateado para el JS
        echo json_encode([
            'success' => true,
            'source' => 'local',
            'data' => [
                'nombres' => $cliente_local['nombres'],
                'apellidos' => '', // Ya está compuesto en BD
                'celular' => $cliente_local['celular'],
                'correo' => $cliente_local['correo']
            ]
        ]);
        exit;
    }
} catch (PDOException $e) {
    // Si la tabla aún no existe o hay error, ignoramos y pasamos a la API externa
}

// 2. Si no existe localmente, consultamos la API pública externa (SECAP o SRI)
$url = "https://si.secap.gob.ec/capacitacion/buscar/buscarIdentificacionWebService?identificacion=" . urlencode($cedula);

// Usar cURL que es mucho más seguro y menos propenso a ser bloqueado por firewalls de Hostinger
function peticion_curl($url)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Ignorar SSL strict
    curl_setopt($ch, CURLOPT_TIMEOUT, 6); // 6 Segundos max
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36');
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    return ['res' => $response, 'code' => $http_code, 'err' => $curl_error];
}

$resultado = peticion_curl($url);

// Si el Gobierno Ecuatoriano bajó la API de SECAP (HTTP 404 o timeout), intentamos SRI.
if ($resultado['res'] === false || $resultado['code'] !== 200) {

    // Fallback: Intentar con la API del SRI para personas naturales
    $url_sri = "https://srienlinea.sri.gob.ec/sri-catastro-sujeto-servicio-internet/rest/Persona/obtenerPorTipoIdentificacion?numeroIdentificacion=" . urlencode($cedula);
    $resultado_sri = peticion_curl($url_sri);

    if ($resultado_sri['res'] !== false && $resultado_sri['code'] === 200) {
        $resultado = $resultado_sri;
    } else {
        // Falló todo
        echo json_encode([
            'error' => 'La API pública del gobierno está inactiva (Error ' . $resultado['code'] . '). Por favor ingrese los nombres manualmente por ahora.'
        ]);
        exit;
    }
}

// Analizar la respuesta. A veces devuelve un string JSON limpio, a veces devuelve null si no existe.
$data = json_decode($resultado['res'], true);
if (json_last_error() !== JSON_ERROR_NONE) {
    // A veces la API devuelve el JSON envuelto en otro string
    $data = json_decode(json_decode($resultado['res'], true), true);
}

if ($data) {
    echo json_encode(['success' => true, 'data' => $data]);
} else {
    echo json_encode(['success' => false, 'error' => 'No se encontraron datos para la cédula ingresada.']);
}
