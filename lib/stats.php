<?php
/**
 * Estadísticas de visitas propias, sin cookies y sin servicios externos.
 * No se guarda la IP: cada visitante se cuenta una vez al día con una huella
 * cifrada (sal diaria aleatoria) que se descarta al día siguiente.
 * Datos agregados en data/stats/AAAA-MM.json.
 */
declare(strict_types=1);

const STATS_DIR = DATA . '/stats';

function stats_es_bot(string $ua): bool {
    return $ua === '' || (bool)preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|curl|wget|python|httpclient|headless|lighthouse|monitor|uptime|scan/i', $ua);
}

/** Registra una página vista. $pagina: 'portada', 'buscador', 'precios', 'jugador:slug', 'legal:...' */
function stats_hit(string $pagina): void {
    try {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        if (stats_es_bot($ua)) return;
        if (isset($_COOKIE['pev_jugadores']) && is_admin()) return; // las visitas del administrador no cuentan
        if (!is_dir(STATS_DIR)) mkdir(STATS_DIR, 0755, true);

        $hoy = date('Y-m-d');
        // Visitante único del día: huella con sal diaria que se borra al cambiar de día.
        $salf = STATS_DIR . '/sal-' . $hoy . '.txt';
        if (!is_file($salf)) {
            foreach (glob(STATS_DIR . '/sal-*.txt') ?: [] as $old) @unlink($old);
            foreach (glob(STATS_DIR . '/vistos-*.txt') ?: [] as $old) @unlink($old);
            @file_put_contents($salf, bin2hex(random_bytes(16)), LOCK_EX);
        }
        $sal = (string)@file_get_contents($salf);
        $huella = substr(hash('sha256', $sal . ($_SERVER['REMOTE_ADDR'] ?? '') . $ua), 0, 16);
        $vistos = STATS_DIR . '/vistos-' . $hoy . '.txt';
        $nuevo = !is_file($vistos) || strpos((string)file_get_contents($vistos), $huella) === false;
        if ($nuevo) @file_put_contents($vistos, $huella . "\n", FILE_APPEND | LOCK_EX);

        // Origen: utm_source de campañas o dominio de la web de procedencia (solo externas).
        $origen = '';
        if (!empty($_GET['utm_source'])) $origen = mb_substr(strtolower(preg_replace('/[^\w.-]/u', '', (string)$_GET['utm_source'])), 0, 40);
        elseif (!empty($_SERVER['HTTP_REFERER'])) {
            $rh = strtolower((string)parse_url((string)$_SERVER['HTTP_REFERER'], PHP_URL_HOST));
            $rh = preg_replace('/^(www\.|m\.|l\.|lm\.)/', '', $rh);
            if ($rh !== '' && $rh !== preg_replace('/^www\./', '', strtolower((string)($_SERVER['HTTP_HOST'] ?? '')))) $origen = $rh;
        }
        $movil = (bool)preg_match('/Mobi|Android|iPhone|iPad/i', $ua);

        stats_update(substr($hoy, 0, 7), function (array &$m) use ($hoy, $pagina, $origen, $movil, $nuevo) {
            $d = &$m['dias'][$hoy];
            $d['vistas'] = ($d['vistas'] ?? 0) + 1;
            if ($nuevo) $d['visitantes'] = ($d['visitantes'] ?? 0) + 1;
            $d['paginas'][$pagina] = ($d['paginas'][$pagina] ?? 0) + 1;
            if ($origen !== '' && $nuevo) $d['origenes'][$origen] = ($d['origenes'][$origen] ?? 0) + 1;
            if ($nuevo) $d['dispositivos'][$movil ? 'movil' : 'ordenador'] = ($d['dispositivos'][$movil ? 'movil' : 'ordenador'] ?? 0) + 1;
        });
    } catch (Throwable $e) {
        // Las estadísticas nunca deben romper una página.
    }
}

/** Cuenta un formulario enviado ('propuesta', 'alta', 'contacto'). */
function stats_envio(string $form): void {
    try {
        if (!is_dir(STATS_DIR)) mkdir(STATS_DIR, 0755, true);
        $hoy = date('Y-m-d');
        stats_update(substr($hoy, 0, 7), function (array &$m) use ($hoy, $form) {
            $m['dias'][$hoy]['envios'][$form] = ($m['dias'][$hoy]['envios'][$form] ?? 0) + 1;
        });
    } catch (Throwable $e) {
    }
}

function stats_update(string $mes, callable $fn): void {
    $fh = fopen(STATS_DIR . '/' . $mes . '.json', 'c+');
    if (!$fh) return;
    flock($fh, LOCK_EX);
    $m = json_decode((string)stream_get_contents($fh), true);
    if (!is_array($m)) $m = ['dias' => []];
    $fn($m);
    ftruncate($fh, 0); rewind($fh);
    fwrite($fh, json_encode($m, JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN); fclose($fh);
}

/** Datos día a día de los últimos $n días (incluido hoy), del más antiguo al más reciente. */
function stats_dias(int $n): array {
    $meses = [];
    $out = [];
    for ($i = $n - 1; $i >= 0; $i--) {
        $dia = date('Y-m-d', strtotime("-$i days"));
        $mes = substr($dia, 0, 7);
        if (!isset($meses[$mes])) {
            $f = STATS_DIR . '/' . $mes . '.json';
            $meses[$mes] = is_file($f) ? (array)(json_decode((string)file_get_contents($f), true)['dias'] ?? []) : [];
        }
        $out[$dia] = $meses[$mes][$dia] ?? [];
    }
    return $out;
}

/** Suma un campo de tipo mapa (paginas, origenes, dispositivos, envios) sobre varios días. */
function stats_suma(array $dias, string $campo): array {
    $t = [];
    foreach ($dias as $d) foreach (($d[$campo] ?? []) as $k => $v) $t[$k] = ($t[$k] ?? 0) + $v;
    arsort($t);
    return $t;
}
