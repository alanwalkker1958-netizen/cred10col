<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function respond($success, $message, $persona = null) {
    echo json_encode([
        'success' => (bool) $success,
        'message' => $message,
        'persona' => $persona,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function extraer_input($id, $html) {
    if (preg_match('/<input[^>]+value=["\']([^"\']*)["\'][^>]+id=["\']' . preg_quote($id, '/') . '["\']/i', $html, $m)) {
        return trim($m[1]);
    }
    if (preg_match('/<input[^>]+id=["\']' . preg_quote($id, '/') . '["\'][^>]+value=["\']([^"\']*)["\']/i', $html, $m)) {
        return trim($m[1]);
    }
    return '';
}

function formatear_moneda($numStr) {
    $limpio = preg_replace('/[^\d]/', '', explode(',', (string)$numStr)[0]);
    if ($limpio === '') return '0';
    return number_format((float)$limpio, 0, ',', '.');
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = [];
}

$cedula = trim((string) ($data['cedula'] ?? ''));
$captcha = strtoupper(trim((string) ($data['captcha'] ?? '')));
$captchaGenerada = strtoupper(trim((string) ($data['captchaGenerada'] ?? '')));

if (!preg_match('/^\d{7,12}$/', $cedula)) {
    respond(false, 'La cédula debe contener únicamente números y tener entre 7 y 12 dígitos.');
}

if ($captcha === '' || $captcha !== $captchaGenerada) {
    respond(false, 'El captcha ingresado no coincide.');
}

// ============================================================
// CONSULTA EN VIVO A LA API OFICIAL DE CREDI 10
// Cifrado AES-256-CBC con las semillas oficiales
// ============================================================
$keySeed = "hbjm9nl0t1";
$ivSeed  = "8vfbx9z6at";
$key     = substr(hash('sha256', $keySeed), 0, 32);
$iv      = substr(hash('sha256', $ivSeed), 0, 16);

$plaintext = json_encode(['Cedula' => $cedula]);
$encrypted = openssl_encrypt($plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
$datosCifrados = base64_encode($encrypted);

$cookieFile = tempnam(sys_get_temp_dir(), 'c10_api_');

$ch = curl_init('https://credi10.com.co/Persona/BuscarPersona');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode(['datos' => $datosCifrados]),
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_COOKIEJAR      => $cookieFile,
    CURLOPT_COOKIEFILE     => $cookieFile,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS      => 5,
    CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT        => 25
]);

$responseHtml = curl_exec($ch);
$effectiveUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
curl_close($ch);
@unlink($cookieFile);

// Si la URL efectiva indica que no existe el crédito
if (strpos($effectiveUrl, 'NoExiste=True') !== false) {
    respond(false, 'Al momento no cuentas con un crédito con nosotros, te invitamos a solicitarlo en cualquiera de nuestras tiendas Studio F, ELA, TOP ONE y STF MAN.');
}

if ($responseHtml === false || empty($responseHtml)) {
    respond(false, 'No fue posible conectar con el servidor de CREDI 10. Intente de nuevo.');
}

// Extraer campos reales desde la respuesta oficial
$fullName           = extraer_input('FullName', $responseHtml);
$cedulaEnmascarada  = extraer_input('CedulaEnmascarada', $responseHtml);
$telefonoEnmascarada= extraer_input('TelefonoEnmascarada', $responseHtml);
$correoEnmascarada  = extraer_input('CorreoEnmascarada', $responseHtml);
$valorMontoCupo     = extraer_input('ValorMontoCupo', $responseHtml);
$valorTotalCupo     = extraer_input('ValorTotalCupo', $responseHtml);
$valorTotal         = extraer_input('ValorTotal', $responseHtml);
$valorMinimo        = extraer_input('ValorMinimo', $responseHtml);
$diaCorte           = extraer_input('DiaCorte', $responseHtml);
$idCupo             = extraer_input('IdCupo', $responseHtml);
$idLiquida          = extraer_input('IdLiquida', $responseHtml);
$fechaHoy           = extraer_input('FechaHoy', $responseHtml);

// Si no se encuentra el nombre completo, la persona no existe en la base de datos oficial
if (empty($fullName)) {
    respond(false, 'Al momento no cuentas con un crédito con nosotros, te invitamos a solicitarlo en cualquiera de nuestras tiendas Studio F, ELA, TOP ONE y STF MAN.');
}

$persona = [
    'nombre'          => $fullName,
    'telefono'        => $telefonoEnmascarada ?: '3*******98',
    'email'           => $correoEnmascarada ?: 'usuario@correo.com',
    'cedula'          => $cedulaEnmascarada ?: (substr($cedula, 0, 5) . '***'),
    'cedulaCompleta'  => $cedula,
    'resultado'       => 'APROBADO',
    'valorMinimo'     => formatear_moneda($valorMinimo),
    'valorTotal'      => formatear_moneda($valorTotal),
    'valorMontoCupo'  => formatear_moneda($valorMontoCupo),
    'valorTotalCupo'  => formatear_moneda($valorTotalCupo),
    'diaCorte'        => $diaCorte ?: '30',
    'idCupo'          => $idCupo,
    'idLiquida'       => $idLiquida,
    'fechaHoy'        => $fechaHoy ?: date('d/m/Y')
];

respond(true, 'Consulta exitosa.', $persona);
