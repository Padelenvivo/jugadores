<?php
/**
 * Actualización del código desde GitHub con un clic.
 * Nunca toca data/ (jugadores, propuestas, ajustes) ni media/ (fotos).
 */
declare(strict_types=1);

const PROTEGIDAS = ['data', 'media', '.git', '.github'];

/** API de GitHub (se puede cambiar solo para pruebas en local). */
function gh_api(): string { return rtrim(getenv('PEV_GH_API') ?: 'https://api.github.com', '/'); }

function gh_request(string $url, string $token, ?string $saveTo = null): array {
    $headers = ['User-Agent: padelenvivo-jugadores', 'Accept: application/vnd.github+json', 'X-GitHub-Api-Version: 2022-11-28'];
    if ($token !== '') $headers[] = 'Authorization: Bearer ' . $token;
    if (!function_exists('curl_init')) throw new RuntimeException('El servidor no tiene la extensión cURL de PHP.');
    $ch = curl_init($url);
    $fh = $saveTo ? fopen($saveTo, 'wb') : null;
    curl_setopt_array($ch, [CURLOPT_HTTPHEADER => $headers, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 120, CURLOPT_CONNECTTIMEOUT => 15]);
    if ($fh) curl_setopt($ch, CURLOPT_FILE, $fh); else curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($fh) fclose($fh);
    if ($body === false) throw new RuntimeException('No se ha podido conectar con GitHub: ' . $err);
    return [$code, $fh ? '' : (string)$body];
}

/** Último commit de la rama configurada. */
function gh_ultimo(array $c): array {
    if ($c['github_repo'] === '' || !preg_match('#^[\w.-]+/[\w.-]+$#', $c['github_repo'])) throw new RuntimeException('Falta el repositorio de GitHub en Ajustes.');
    [$code, $body] = gh_request(gh_api() . '/repos/' . $c['github_repo'] . '/commits/' . rawurlencode($c['github_branch']), $c['github_token']);
    if ($code === 404) throw new RuntimeException('GitHub no encuentra el repositorio o la rama. Si el repositorio es privado, revisa el token en Ajustes.');
    if ($code === 401 || $code === 403) throw new RuntimeException('GitHub ha rechazado el acceso (código ' . $code . '). Revisa el token en Ajustes.');
    if ($code !== 200) throw new RuntimeException('GitHub ha respondido con el código ' . $code . '.');
    $d = json_decode($body, true);
    return ['sha' => (string)$d['sha'], 'mensaje' => (string)($d['commit']['message'] ?? ''), 'fecha' => (string)($d['commit']['committer']['date'] ?? '')];
}

function rrmdir(string $d): void {
    if (!is_dir($d)) return;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    @rmdir($d);
}

/** Lista los archivos de código (rutas relativas), sin las carpetas protegidas. */
function archivos_codigo(string $root): array {
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        function ($f, $k, $it) use ($root) {
            $rel = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($root))), '/');
            return !in_array(explode('/', $rel)[0], PROTEGIDAS, true);
        }
    ));
    foreach ($it as $f) if ($f->isFile()) $out[] = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($root))), '/');
    return $out;
}

function copia_codigo(string $motivo): string {
    if (!class_exists('ZipArchive')) throw new RuntimeException('El servidor no tiene la extensión Zip de PHP.');
    ensure_dirs();
    $file = DATA . '/backups/codigo-' . date('Ymd-His') . '-' . $motivo . '.zip';
    $z = new ZipArchive();
    if ($z->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException('No se puede crear la copia de seguridad.');
    foreach (archivos_codigo(APP) as $rel) $z->addFile(APP . '/' . $rel, $rel);
    $z->close();
    // Conservar solo las 8 copias más recientes
    $all = glob(DATA . '/backups/codigo-*.zip') ?: [];
    rsort($all);
    foreach (array_slice($all, 8) as $old) @unlink($old);
    return basename($file);
}

function copiar_arbol(string $from, string $to): int {
    $n = 0;
    foreach (archivos_codigo($from) as $rel) {
        $dest = $to . '/' . $rel;
        if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0755, true);
        if (!copy($from . '/' . $rel, $dest)) throw new RuntimeException('No se puede escribir ' . $rel);
        $n++;
    }
    return $n;
}

/** Descarga e instala la última versión. Devuelve un resumen para mostrar. */
function actualizar_desde_github(): string {
    if (!class_exists('ZipArchive')) throw new RuntimeException('El servidor no tiene la extensión Zip de PHP.');
    $c = config();
    $ult = gh_ultimo($c);
    $tmp = DATA . '/tmp-update';
    rrmdir($tmp); mkdir($tmp, 0755, true);
    try {
        [$code] = gh_request(gh_api() . '/repos/' . $c['github_repo'] . '/zipball/' . $ult['sha'], $c['github_token'], $tmp . '/code.zip');
        if ($code !== 200) throw new RuntimeException('No se ha podido descargar la versión (código ' . $code . ').');
        $z = new ZipArchive();
        if ($z->open($tmp . '/code.zip') !== true) throw new RuntimeException('El archivo descargado no es válido.');
        $z->extractTo($tmp . '/x'); $z->close();
        $dirs = glob($tmp . '/x/*', GLOB_ONLYDIR) ?: [];
        if (count($dirs) !== 1 || !is_file($dirs[0] . '/lib/app.php')) throw new RuntimeException('La descarga no parece la web de Jugadores. No se ha cambiado nada.');
        $copia = copia_codigo('antes-de-actualizar');
        $n = copiar_arbol($dirs[0], APP);
        write_atomic(DATA . '/version.json', json_encode(['sha' => $ult['sha'], 'fecha' => date('c'), 'mensaje' => $ult['mensaje']], JSON_UNESCAPED_UNICODE));
        if (function_exists('opcache_reset')) @opcache_reset();
        return "Actualizada a la versión " . substr($ult['sha'], 0, 7) . " ($n archivos). Copia de la versión anterior: $copia.";
    } finally {
        rrmdir($tmp);
    }
}

function restaurar_copia(string $nombre): string {
    $file = DATA . '/backups/' . basename($nombre);
    if (!preg_match('/^codigo-[\w-]+\.zip$/', basename($nombre)) || !is_file($file)) throw new RuntimeException('Copia no encontrada.');
    $tmp = DATA . '/tmp-restore';
    rrmdir($tmp); mkdir($tmp, 0755, true);
    try {
        $z = new ZipArchive();
        if ($z->open($file) !== true) throw new RuntimeException('La copia está dañada.');
        $z->extractTo($tmp); $z->close();
        if (!is_file($tmp . '/lib/app.php')) throw new RuntimeException('La copia no contiene la web.');
        $antes = copia_codigo('antes-de-restaurar');
        $n = copiar_arbol($tmp, APP);
        write_atomic(DATA . '/version.json', json_encode(['sha' => '', 'fecha' => date('c'), 'mensaje' => 'Restaurada ' . $nombre], JSON_UNESCAPED_UNICODE));
        if (function_exists('opcache_reset')) @opcache_reset();
        return "Restaurada la copia $nombre ($n archivos). Por si acaso, la versión que había queda guardada como $antes.";
    } finally {
        rrmdir($tmp);
    }
}
