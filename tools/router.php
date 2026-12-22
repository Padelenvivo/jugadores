<?php
/**
 * Solo para pruebas en local con el servidor de PHP (no se usa en el hosting):
 *   php -S localhost:8770 -t <carpeta-que-contiene-jugadores> jugadores/tools/router.php
 * Imita las reglas de jugadores/.htaccess.
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$app  = dirname(__DIR__);
$pref = '/' . basename($app) . '/';
if ($path === '/') { // imita la regla de public_html/.htaccess que sirve la portada
    $_SERVER['SCRIPT_NAME'] = $pref . 'portada.php'; $_SERVER['SCRIPT_FILENAME'] = $app . '/portada.php';
    chdir($app); require $app . '/portada.php'; return true;
}
if (strpos($path, $pref) !== 0) return false;
$rel = substr($path, strlen($pref));

foreach (['data/', 'lib/', 'tools/', 'seed/'] as $deny) {
    if (strpos($rel, $deny) === 0) { http_response_code(403); echo 'Forbidden'; return true; }
}
if (is_file($app . '/' . $rel)) return false;

$run = function (string $file, array $get = []) use ($app, $pref) {
    $_GET = array_merge($_GET, $get);
    $_SERVER['SCRIPT_NAME'] = $pref . $file;
    $_SERVER['SCRIPT_FILENAME'] = $app . '/' . $file;
    chdir(dirname($app . '/' . $file));
    require $app . '/' . $file;
    return true;
};
if ($rel === '' ) return $run('index.php');
if ($rel === 'admin/' || $rel === 'admin') return $run('admin/index.php');
if (preg_match('#^precios/?$#', $rel)) return $run('precios.php');
if (preg_match('#^(aviso-legal|privacidad|cookies)/?$#', $rel, $m)) return $run('legal.php', ['doc' => $m[1]]);
if (preg_match('#^([a-z0-9][a-z0-9-]*)/?$#', $rel, $m)) return $run('jugador.php', ['slug' => $m[1]]);
return false;
