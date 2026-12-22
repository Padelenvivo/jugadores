<?php
/**
 * Envío de emails. Usa SMTP con un buzón del dominio si está configurado en Ajustes;
 * si no, la función mail() de PHP cuando el hosting la permite.
 * Nunca lanza errores: devuelve [true, ''] o [false, 'motivo'].
 */
declare(strict_types=1);

function email_enviar(string $para, string $asunto, string $cuerpo, string $responder_a = ''): array {
    $c = config();
    $de = $c['smtp_host'] !== '' && $c['smtp_user'] !== '' ? $c['smtp_user'] : $c['remitente'];
    $cab = [
        'Date: ' . date('r'),
        'From: =?UTF-8?B?' . base64_encode('Padel en Vivo · Jugadores') . '?= <' . $de . '>',
        'To: <' . $para . '>',
        'Subject: =?UTF-8?B?' . base64_encode($asunto) . '?=',
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . (substr(strrchr($de, '@'), 1) ?: 'padelenvivo.com') . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    if ($responder_a !== '' && filter_var($responder_a, FILTER_VALIDATE_EMAIL)) $cab[] = 'Reply-To: <' . $responder_a . '>';
    $body = rtrim(chunk_split(base64_encode($cuerpo), 76, "\r\n"));

    try {
        if ($c['smtp_host'] !== '') {
            smtp_enviar($c, $de, $para, implode("\r\n", $cab) . "\r\n\r\n" . $body);
        } elseif (function_exists('mail')) {
            $extra = array_values(array_filter($cab, fn($l) => !preg_match('/^(To|Subject):/', $l)));
            if (!@mail($para, '=?UTF-8?B?' . base64_encode($asunto) . '?=', $body, implode("\r\n", $extra), '-f' . $de)) {
                throw new RuntimeException('La función mail() del servidor ha fallado.');
            }
        } else {
            throw new RuntimeException('El hosting no permite mail(). Configura el envío por SMTP en Ajustes.');
        }
        email_log(true, $para, $asunto, '');
        return [true, ''];
    } catch (Throwable $e) {
        email_log(false, $para, $asunto, $e->getMessage());
        return [false, $e->getMessage()];
    }
}

function smtp_enviar(array $c, string $de, string $para, string $mensaje): void {
    $seg = $c['smtp_seguridad'];
    $port = (int)$c['smtp_port'] ?: ($seg === 'ssl' ? 465 : 587);
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
    $s = @stream_socket_client(($seg === 'ssl' ? 'ssl://' : 'tcp://') . $c['smtp_host'] . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$s) throw new RuntimeException("No se puede conectar con {$c['smtp_host']}:$port ($errstr).");
    stream_set_timeout($s, 20);

    $leer = function () use ($s): array {
        $txt = '';
        while (($l = fgets($s, 1024)) !== false) { $txt .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; }
        return [(int)substr($txt, 0, 3), trim($txt)];
    };
    $cmd = function (?string $linea, array $esperado, string $paso) use ($s, $leer): string {
        if ($linea !== null) fwrite($s, $linea . "\r\n");
        [$code, $txt] = $leer();
        if (!in_array($code, $esperado, true)) throw new RuntimeException("El servidor de correo ha rechazado el paso «{$paso}»: $txt");
        return $txt;
    };

    try {
        $host = preg_replace('/[^a-z0-9.-]/i', '', $_SERVER['HTTP_HOST'] ?? 'padelenvivo.com') ?: 'padelenvivo.com';
        $cmd(null, [220], 'conexión');
        $ehlo = $cmd("EHLO $host", [250], 'saludo');
        if ($seg === 'tls') {
            $cmd('STARTTLS', [220], 'STARTTLS');
            if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('No se ha podido cifrar la conexión (STARTTLS).');
            $ehlo = $cmd("EHLO $host", [250], 'saludo cifrado');
        }
        if (stripos($ehlo, 'AUTH') === false) throw new RuntimeException('El servidor no admite autenticación en este puerto. Prueba 465 con SSL.');
        $cmd('AUTH LOGIN', [334], 'autenticación');
        $cmd(base64_encode($c['smtp_user']), [334], 'usuario');
        $cmd(base64_encode($c['smtp_pass']), [235], 'contraseña (revisa usuario y contraseña del buzón)');
        $cmd("MAIL FROM:<$de>", [250], 'remitente');
        $cmd("RCPT TO:<$para>", [250, 251], 'destinatario');
        $cmd('DATA', [354], 'mensaje');
        $cmd(preg_replace('/^\./m', '..', $mensaje) . "\r\n.", [250], 'envío');
        fwrite($s, "QUIT\r\n");
    } finally {
        fclose($s);
    }
}

/** Guarda los últimos 30 envíos para ver en Ajustes si algo falla. */
function email_log(bool $ok, string $para, string $asunto, string $error): void {
    $f = DATA . '/emails.json';
    $log = is_file($f) ? (array)json_decode((string)file_get_contents($f), true) : [];
    array_unshift($log, ['fecha' => date('c'), 'ok' => $ok, 'para' => $para, 'asunto' => $asunto, 'error' => $error]);
    write_atomic($f, json_encode(array_slice($log, 0, 30), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function email_log_all(): array {
    $f = DATA . '/emails.json';
    return is_file($f) ? (array)json_decode((string)file_get_contents($f), true) : [];
}
