<?php
/**
 * Padel en Vivo · Jugadores — núcleo común.
 * Los datos viven en data/ (protegido) y las fotos en media/ (público).
 * Ninguna de las dos carpetas se toca al actualizar el código.
 */
declare(strict_types=1);

define('APP', dirname(__DIR__));
define('DATA', APP . '/data');
define('MEDIA', APP . '/media');

date_default_timezone_set('Europe/Madrid');
mb_internal_encoding('UTF-8');

const CATEGORIAS = ['absoluto' => 'Absoluto', 'menores' => 'Menores', 'veteranos' => 'Veteranos'];
const CIRCUITOS  = ['fip' => 'FIP Tour', 'premier' => 'Premier Padel', 'fep' => 'FEP (España)', 'fpib' => 'FPIB (Baleares)'];
const POSICIONES = ['drive' => 'Drive (lado derecho)', 'reves' => 'Revés (lado izquierdo)'];
const GENEROS    = ['m' => 'Masculino', 'f' => 'Femenino'];
const IMG_EXT    = ['jpg', 'jpeg', 'png', 'webp'];

/* ---------- utilidades ---------- */

/** Escapa texto para HTML (acepta también números). */
function h(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function nl(?string $s): string { return nl2br(h($s), false); }

/** Ruta web de la carpeta de la app (p. ej. /jugadores/), esté donde esté instalada. */
function base_url(): string {
    static $b = null;
    if ($b !== null) return $b;
    $script = str_replace('\\', '/', (string)realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $app    = str_replace('\\', '/', (string)realpath(APP));
    $rel    = substr($script, strlen($app));
    $sn     = $_SERVER['SCRIPT_NAME'] ?? '/';
    $b = rtrim(substr($sn, 0, strlen($sn) - strlen($rel)), '/') . '/';
    return $b;
}

function slugify(string $s): string {
    $s = mb_strtolower(trim($s));
    $s = strtr($s, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n','à'=>'a','è'=>'e','ì'=>'i','ò'=>'o','ù'=>'u','ç'=>'c','ï'=>'i']);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim((string)$s, '-') ?: 'jugador';
}

function valid_slug(string $s): bool { return (bool)preg_match('/^[a-z0-9][a-z0-9-]{0,59}$/', $s); }

/** Escribe un archivo de forma atómica (evita archivos a medias). */
function write_atomic(string $file, string $content): void {
    $tmp = $file . '.tmp' . bin2hex(random_bytes(4));
    if (file_put_contents($tmp, $content, LOCK_EX) === false) throw new RuntimeException("No se puede escribir $file");
    rename($tmp, $file);
}

/** Crea las carpetas de datos y fotos con su protección. */
function ensure_dirs(): void {
    foreach ([DATA, DATA . '/jugadores', DATA . '/backups', MEDIA] as $d) {
        if (!is_dir($d)) @mkdir($d, 0755, true);
    }
    $deny = "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\n";
    if (!file_exists(DATA . '/.htaccess')) @file_put_contents(DATA . '/.htaccess', $deny);
    if (!file_exists(MEDIA . '/.htaccess')) {
        @file_put_contents(MEDIA . '/.htaccess', "# Solo imágenes: nunca se ejecuta código aquí\n<FilesMatch \"\\.(php|phtml|phar|php\\d|pl|py|cgi|sh|htaccess)$\">\n" . $deny . "</FilesMatch>\nOptions -Indexes\n");
    }
}

/* ---------- configuración ---------- */

function config(bool $recargar = false): array {
    static $c = null;
    if ($c !== null && !$recargar) return $c;
    $def = [
        'admin_hash'    => '',
        'email'         => 'padelenvivo@gmail.com',
        'remitente'     => 'no-responder@padelenvivo.com',
        'github_repo'   => '',
        'github_branch' => 'main',
        'github_token'  => '',
        'smtp_host'      => '',
        'smtp_port'      => 465,
        'smtp_seguridad' => 'ssl',
        'smtp_user'      => '',
        'smtp_pass'      => '',
        'legal_titular'  => '',
        'legal_nif'      => '',
        'legal_domicilio'=> '',
        'legal_email'    => '',
        'legal_registro' => '',
    ];
    $f = DATA . '/config.php';
    $c = is_file($f) ? array_merge($def, (array)(include $f)) : $def;
    return $c;
}

function config_save(array $new): void {
    ensure_dirs();
    $c = array_merge(config(), $new);
    write_atomic(DATA . '/config.php', "<?php\n// Configuración privada. No se sube a GitHub.\nreturn " . var_export($c, true) . ";\n");
    if (function_exists('opcache_invalidate')) @opcache_invalidate(DATA . '/config.php', true);
    config(true);
}

/* ---------- jugadores ---------- */

function jugador_default(): array {
    return [
        'slug' => '', 'publicado' => false, 'busca_sponsor' => true, 'orden' => 10,
        'nombre' => '', 'apellido' => '', 'nombre_completo' => '', 'genero' => 'm', 'edad' => '',
        'posicion' => 'drive', 'club' => '', 'entrenadores' => '', 'categoria_texto' => '',
        'categorias' => [], 'circuitos' => [], 'zona' => '',
        'subtitulo' => '', 'temporada' => (string)((int)date('Y') + (date('n') >= 9 ? 1 : 0)),
        'titulo_perfil' => '', 'bio' => '',
        'cifras' => [],
        'ranking' => ['nombre' => 'FIP', 'desde' => '', 'desde_fecha' => '', 'hasta' => '', 'hasta_fecha' => '', 'titulo' => ''],
        'resultados_titulo' => 'Resultados destacados', 'resultados' => [],
        'instagram' => '', 'seguidores' => '', 'alcance' => '', 'visualizaciones' => '', 'paises' => '', 'redes_texto' => '',
        'sponsors' => [],
        'paquetes' => [
            ['nombre' => 'Patrocinador principal', 'items' => ['Logo en el pecho de la camiseta en todos los torneos', 'Presencia en fotos oficiales, podios y entrevistas', '2 publicaciones al mes y stories en cada torneo', 'Mención como patrocinador principal en la biografía', '1 clínic o exhibición al año para clientes o empleados'], 'precio' => 'A definir', 'nota' => 'Según duración y acuerdo'],
            ['nombre' => 'Patrocinador oficial', 'items' => ['Logo en la manga o en el pantalón', '1 publicación al mes y stories en torneos', 'Etiqueta en las publicaciones de resultados', 'Contenido para las redes de la marca'], 'precio' => 'A definir', 'nota' => 'Según duración y acuerdo'],
            ['nombre' => 'Colaborador', 'items' => ['Logo en el paletero, la toalla o la muñequera', 'Stories de agradecimiento durante la temporada', 'Mención en el resumen de fin de temporada', 'Opción de pago en producto o servicio'], 'precio' => 'A definir', 'nota' => 'Según duración y acuerdo'],
        ],
        'fotos' => [], 'foto_portada' => '', 'foto_perfil' => '', 'foto_redes' => '',
        'actualizado' => '',
    ];
}

function jugador_file(string $slug): string { return DATA . '/jugadores/' . $slug . '.json'; }

function jugador_load(string $slug): ?array {
    if (!valid_slug($slug) || !is_file(jugador_file($slug))) return null;
    $j = json_decode((string)file_get_contents(jugador_file($slug)), true);
    if (!is_array($j)) return null;
    $j = array_replace(jugador_default(), $j);
    $j['ranking'] = array_replace(jugador_default()['ranking'], (array)$j['ranking']);
    return $j;
}

function jugador_save(array $j): void {
    ensure_dirs();
    if (!valid_slug($j['slug'])) throw new InvalidArgumentException('Dirección (slug) no válida');
    $j['actualizado'] = date('c');
    write_atomic(jugador_file($j['slug']), json_encode($j, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/** @return array<int,array> */
function jugadores_all(bool $solo_publicados = true): array {
    $out = [];
    foreach (glob(DATA . '/jugadores/*.json') ?: [] as $f) {
        $j = jugador_load(basename($f, '.json'));
        if ($j && (!$solo_publicados || $j['publicado'])) $out[] = $j;
    }
    usort($out, fn($a, $b) => [(int)$a['orden'], $a['nombre']] <=> [(int)$b['orden'], $b['nombre']]);
    return $out;
}

function media_url(string $slug, string $file): string {
    return base_url() . 'media/' . rawurlencode($slug) . '/' . rawurlencode($file);
}

function media_path(string $slug, string $file = ''): string {
    return MEDIA . '/' . $slug . ($file !== '' ? '/' . basename($file) : '');
}

/** Primera foto disponible del jugador para el rol pedido. */
function foto(array $j, string $rol): string {
    $f = $j['foto_' . $rol] ?? '';
    if ($f === '' && !empty($j['fotos'])) $f = $j['fotos'][0]['archivo'];
    return $f !== '' ? media_url($j['slug'], $f) : '';
}

/** Número a texto con puntos de millar (1640 -> 1.640). Deja tal cual si no es un número. */
function num(string $v): string {
    $d = preg_replace('/\D/', '', $v);
    return ($d !== '' && $d === trim($v)) ? number_format((int)$d, 0, ',', '.') : $v;
}

/* ---------- sesión y seguridad ---------- */

function session_begin(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('pev_jugadores');
    session_set_cookie_params(['lifetime' => 0, 'path' => base_url(), 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function is_admin(): bool { session_begin(); return !empty($_SESSION['admin']); }

function csrf_token(): string {
    session_begin();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }

function csrf_ok(): bool { return hash_equals(csrf_token(), (string)($_POST['csrf'] ?? '')); }

/* ---------- solicitudes (formularios) ---------- */

function solicitudes_all(): array {
    $f = DATA . '/solicitudes.json';
    $a = is_file($f) ? json_decode((string)file_get_contents($f), true) : [];
    return is_array($a) ? $a : [];
}

function solicitud_add(array $s): void {
    ensure_dirs();
    $f = DATA . '/solicitudes.json';
    $fh = fopen($f, 'c+');
    if (!$fh) return;
    flock($fh, LOCK_EX);
    $a = json_decode((string)stream_get_contents($fh), true);
    $a = is_array($a) ? $a : [];
    array_unshift($a, $s);
    // Política de privacidad: se conservan como máximo dos años.
    $limite = strtotime('-2 years');
    $a = array_values(array_filter($a, fn($x) => strtotime($x['fecha'] ?? 'now') >= $limite));
    ftruncate($fh, 0); rewind($fh);
    fwrite($fh, json_encode($a, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN); fclose($fh);
}

function version_info(): array {
    $f = DATA . '/version.json';
    $v = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
    $code = is_file(APP . '/VERSION') ? trim((string)file_get_contents(APP . '/VERSION')) : '';
    return ['codigo' => $code, 'sha' => $v['sha'] ?? '', 'fecha' => $v['fecha'] ?? ''];
}

/** Email que los robots no leen: el texto real lo pone un script en el navegador. */
function email_oculto(string $e): string {
    [$u, $d] = array_pad(explode('@', $e, 2), 2, '');
    return '<a class="eml" href="#" data-u="' . h($u) . '" data-d="' . h($d) . '">' . h($u) . ' [arroba] ' . h($d) . '</a>';
}

/** Palabras que no pueden usarse como dirección de un jugador. */
const RUTAS_RESERVADAS = ['admin', 'assets', 'media', 'data', 'lib', 'tools', 'precios', 'aviso-legal', 'privacidad', 'cookies', 'portada', 'enviar', 'index', 'jugador', 'legal'];

// Protege data/ y media/ desde la primera visita (también en las páginas públicas).
ensure_dirs();
