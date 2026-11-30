<?php
require_once 'auth.php';
require_login();

header('Content-Type: application/json');

if (!isset($_GET['cedula']) || empty($_GET['cedula'])) {
    echo json_encode(['error' => 'Cédula no proporcionada']);
    exit;
}

$cedula = filter_var($_GET['cedula'], FILTER_SANITIZE_STRING);

try {
    $stmt = $pdo->prepare("SELECT nombres, celular, correo FROM clientes WHERE cedula_ruc = ?");
    $stmt->execute([$cedula]);
    $cliente_local = $stmt->fetch();

    if ($cliente_local) {
        echo json_encode([
            'success' => true,
            'source' => 'local',
            'data' => [
                'nombres' => $cliente_local['nombres'],
                'apellidos' => '',
                'celular' => $cliente_local['celular'],
                'correo' => $cliente_local['correo']
            ]
        ]);
        exit;
    }
} catch (PDOException $e) {
}

$url = "https://si.secap.gob.ec/capacitacion/buscar/buscarIdentificacionWebService?identificacion=" . urlencode($cedula);

function peticion_curl($url)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36');
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    return ['res' => $response, 'code' => $http_code, 'err' => $curl_error];
}

$resultado = peticion_curl($url);

if ($resultado['res'] === false || $resultado['code'] !== 200) {

    $url_sri = "https://srienlinea.sri.gob.ec/sri-catastro-sujeto-servicio-internet/rest/Persona/obtenerPorTipoIdentificacion?numeroIdentificacion=" . urlencode($cedula);
    $resultado_sri = peticion_curl($url_sri);

    if ($resultado_sri['res'] !== false && $resultado_sri['code'] === 200) {
        $resultado = $resultado_sri;
    } else {
        echo json_encode([
            'error' => 'La API pública del gobierno está inactiva (Error ' . $resultado['code'] . '). Por favor ingrese los nombres manualmente por ahora.'
        ]);
        exit;
    }
}

$data = json_decode($resultado['res'], true);
if (json_last_error() !== JSON_ERROR_NONE) {
    $data = json_decode(json_decode($resultado['res'], true), true);
}

if ($data) {
    echo json_encode(['success' => true, 'data' => $data]);
} else {
    echo json_encode(['success' => false, 'error' => 'No se encontraron datos para la cédula ingresada.']);
}
