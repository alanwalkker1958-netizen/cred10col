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
    ]);
    exit;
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

$datos = [
    '40991052' => [
        'nombre' => 'JEIMMY FLOREZ ALDANA',
        'telefono' => '3102640***',
        'email' => '*****yflorez79@hotmail.com',
        'cedula' => '40991***',
        'cedulaCompleta' => '40991052',
        'resultado' => 'APROBADO',
        'valorMinimo' => '600.216',
        'valorTotal' => '600.216',
        'valorMontoCupo' => '1.080.000',
        'valorTotalCupo' => '655.016',
        'diaCorte' => '30',
        'idCupo' => '488507',
        'idLiquida' => '9183818',
        'fechaHoy' => date('d/m/Y')
    ],
    '1000000000' => [
        'nombre' => 'CARLOS ANDRÉS PÉREZ',
        'telefono' => '+57 *** *** 1122',
        'email' => 'ca********@hotmail.com',
        'cedula' => '1000000000',
        'resultado' => 'EN REVISIÓN',
        'monto' => '$900.000',
        'plazo' => '18 meses',
        'score' => 'Medio',
        'ubicacion' => 'Medellín - Antioquia',
        'oficina' => 'Medellín Norte',
        'segmento' => 'Cliente recurrente',
        'estado' => 'Documentos en validación'
    ],
];

$persona = $datos[$cedula] ?? [
    'nombre' => 'USUARIO REGISTRADO',
    'telefono' => '3*******98',
    'email' => 'us********@gmail.com',
    'cedula' => substr($cedula, 0, 5) . '***',
    'cedulaCompleta' => $cedula,
    'resultado' => 'APROBADO',
    'valorMinimo' => '500.000',
    'valorTotal' => '500.000',
    'valorMontoCupo' => '1.000.000',
    'valorTotalCupo' => '600.000',
    'diaCorte' => '30',
    'idCupo' => '0',
    'idLiquida' => '0',
    'fechaHoy' => date('d/m/Y')
];

respond(true, 'Consulta exitosa.', $persona);
