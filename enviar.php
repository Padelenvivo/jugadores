<?php
/**
 * Recibe los formularios públicos (propuestas de marcas y solicitudes de alta),
 * los guarda para verlos en el panel y los envía por email.
 */
declare(strict_types=1);
require __DIR__ . '/lib/app.php';

header('Content-Type: application/json; charset=utf-8');

function salir(bool $ok, string $msg, int $code = 200): void {
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') salir(false, 'Método no permitido.', 405);

// Antispam: campo trampa oculto que una persona deja vacío y tiempo mínimo rellenando el formulario.
if (!empty($_POST['web'])) salir(true, 'Gracias.');
$t = (int)($_POST['t'] ?? 0);
if ($t > 0 && (time() - intdiv($t, 1000)) < 3) salir(false, 'Envío demasiado rápido. Inténtalo de nuevo.', 400);

function campo(string $k, int $max = 200): string {
    $v = trim((string)($_POST[$k] ?? ''));
    $v = str_replace(["\r", "\0"], '', $v);
    return mb_substr($v, 0, $max);
}
function linea(string $v): string { return str_replace("\n", ' ', $v); }

$form   = in_array(campo('form', 20), ['alta', 'contacto'], true) ? campo('form', 20) : 'propuesta';
$nombre = linea(campo('nombre', 120));
$email  = linea(campo('email', 160));
$tel    = linea(campo('tel', 40));
$msg    = campo('msg', 4000);

if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) salir(false, 'Revisa el nombre y el email.', 400);

if ($form === 'propuesta') {
    $j = jugador_load(campo('jugador', 60));
    if (!$j) salir(false, 'Jugador no encontrado.', 400);
    $empresa = linea(campo('empresa', 160));
    if ($empresa === '') salir(false, 'Indica la empresa o marca.', 400);
    $jug = trim($j['nombre'] . ' ' . $j['apellido']);
    $asunto = "Propuesta de patrocinio para $jug · $empresa";
    $datos = ['Jugador' => $jug, 'Le interesa' => linea(campo('pack', 80)), 'Nombre' => $nombre, 'Empresa' => $empresa, 'Email' => $email, 'Teléfono' => $tel];
} elseif ($form === 'contacto') {
    $interes = linea(campo('interes', 80));
    $asunto = "Contacto web · $interes · $nombre";
    $datos = ['Interés' => $interes, 'Nombre' => $nombre, 'Email' => $email, 'Teléfono' => $tel];
} else {
    $tipo = linea(campo('tipo', 80));
    $asunto = "Nueva solicitud de alta · $tipo · $nombre";
    $datos = ['Tipo' => $tipo, 'Plan' => linea(campo('plan', 80)), 'Nombre' => $nombre, 'Email' => $email, 'Teléfono' => $tel];
}

require_once __DIR__ . '/lib/stats.php';
stats_envio($form);
solicitud_add(['id' => bin2hex(random_bytes(6)), 'fecha' => date('c'), 'form' => $form, 'datos' => $datos, 'mensaje' => $msg, 'leida' => false]);

$cuerpo = '';
foreach ($datos as $k => $v) $cuerpo .= $k . ':' . str_repeat(' ', max(1, 13 - mb_strlen($k))) . ($v !== '' ? $v : '—') . "\n";
$cuerpo .= "\nMensaje:\n" . ($msg !== '' ? $msg : '—') . "\n";
$cuerpo .= "\n--\nTambién la tienes en el panel: " . ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'padelenvivo.com') . base_url() . "admin/?p=solicitudes\n";

require __DIR__ . '/lib/mailer.php';
email_enviar(config()['email'], $asunto, $cuerpo, $email);

// Aunque falle el email, la solicitud queda guardada en el panel.
salir(true, match ($form) {
    'propuesta' => 'Gracias. Hemos recibido tu propuesta y te responderemos lo antes posible.',
    'contacto'  => 'Gracias. Hemos recibido tu mensaje y te responderemos lo antes posible.',
    default     => 'Gracias. Hemos recibido tu solicitud y te contactaremos pronto.',
});
