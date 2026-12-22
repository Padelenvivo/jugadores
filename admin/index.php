<?php
/**
 * Panel de administración de Padel en Vivo · Jugadores.
 * Páginas: ?p=inicio | nuevo | editar | solicitudes | ajustes | actualizar | salir
 */
declare(strict_types=1);

// Si algo falla, el administrador ve el error en lugar de una página en blanco.
register_shutdown_function(function () {
    $e = error_get_last();
    if (!$e || !in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true) || empty($_SESSION['admin'])) return;
    echo '<div style="margin:20px;padding:16px;border:2px solid #D20032;border-radius:10px;background:#FDE8EC;color:#8A0F28;font:15px/1.5 system-ui,sans-serif">'
        . '<b>El panel ha dado un error.</b> Copia este texto y pásaselo a quien mantiene la web:<br><code>'
        . htmlspecialchars($e['message'] . ' · ' . basename($e['file']) . ':' . $e['line'], ENT_QUOTES, 'UTF-8') . '</code></div>';
});

require dirname(__DIR__) . '/lib/app.php';
require dirname(__DIR__) . '/lib/uploads.php';
require dirname(__DIR__) . '/lib/updater.php';
require dirname(__DIR__) . '/lib/mailer.php';
require dirname(__DIR__) . '/lib/stats.php';

ensure_dirs();
session_begin();
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');

$p = (string)($_GET['p'] ?? 'inicio');
$c = config();
$B = base_url();
$A = $B . 'admin/';

function go(string $to, string $flash = '', string $tipo = 'ok'): void {
    if ($flash !== '') $_SESSION['flash'] = [$tipo, $flash];
    header('Location: ' . $to);
    exit;
}

function post(string $k, int $max = 500): string {
    return mb_substr(trim(str_replace("\r", '', (string)($_POST[$k] ?? ''))), 0, $max);
}

/** Convierte un textarea "a | b | c" (una fila por línea) en una lista de filas. */
function filas(string $txt, array $claves): array {
    $out = [];
    foreach (explode("\n", $txt) as $l) {
        if (trim($l) === '') continue;
        $partes = array_map('trim', explode('|', $l));
        $fila = [];
        foreach ($claves as $i => $k) $fila[$k] = $partes[$i] ?? '';
        $out[] = $fila;
    }
    return $out;
}
function filas_txt(array $rows, array $claves): string {
    return implode("\n", array_map(fn($r) => implode(' | ', array_map(fn($k) => $r[$k] ?? '', $claves)), $rows));
}

/* ---------- «Recordarme en este dispositivo» ---------- */
const RECORDAR_DIAS = 60;
function recordar_lista(): array {
    $f = DATA . '/recordar.json';
    $l = is_file($f) ? (array)json_decode((string)file_get_contents($f), true) : [];
    return array_values(array_filter($l, fn($t) => ($t['expira'] ?? 0) > time()));
}
function recordar_guardar(array $l): void { write_atomic(DATA . '/recordar.json', json_encode(array_values($l))); }
function recordar_cookie(string $valor, int $expira): void {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    setcookie('pev_recordar', $valor, ['expires' => $expira, 'path' => base_url() . 'admin/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
}
function recordar_crear(): void {
    $token = bin2hex(random_bytes(32));
    $l = recordar_lista();
    $l[] = ['hash' => hash('sha256', $token), 'expira' => time() + RECORDAR_DIAS * 86400, 'creado' => date('c'),
            'dispositivo' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 120)];
    recordar_guardar($l);
    recordar_cookie($token, time() + RECORDAR_DIAS * 86400);
}
function recordar_borrar(bool $todos = false): void {
    $hash = hash('sha256', (string)($_COOKIE['pev_recordar'] ?? ''));
    recordar_guardar($todos ? [] : array_filter(recordar_lista(), fn($t) => !hash_equals($t['hash'], $hash)));
    recordar_cookie('', time() - 3600);
}
if (!is_admin() && !empty($_COOKIE['pev_recordar']) && $c['admin_hash'] !== '') {
    $hash = hash('sha256', (string)$_COOKIE['pev_recordar']);
    foreach (recordar_lista() as $t) {
        if (hash_equals($t['hash'], $hash)) { session_regenerate_id(true); $_SESSION['admin'] = true; break; }
    }
}

/* ---------- primer arranque: crear contraseña ---------- */
if ($c['admin_hash'] === '') {
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $p1 = (string)($_POST['pass'] ?? ''); $p2 = (string)($_POST['pass2'] ?? '');
        $mail = post('email', 160);
        if (!csrf_ok()) $error = 'La sesión ha caducado. Vuelve a intentarlo.';
        elseif (mb_strlen($p1) < 10) $error = 'La contraseña debe tener al menos 10 caracteres.';
        elseif ($p1 !== $p2) $error = 'Las dos contraseñas no coinciden.';
        elseif (!filter_var($mail, FILTER_VALIDATE_EMAIL)) $error = 'El email no es válido.';
        else {
            config_save(['admin_hash' => password_hash($p1, PASSWORD_DEFAULT), 'email' => $mail]);
            recordar_guardar([]);
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            go($A, 'Panel listo. Ya puedes gestionar los jugadores.');
        }
    }
    admin_head('Primer arranque');
    ?>
    <div class="login"><h1>Bienvenido al panel</h1><p>Es la primera vez que entras. Elige la contraseña del panel y el email donde quieres recibir las propuestas.</p>
    <?php if ($error): ?><div class="flash err"><?= h($error) ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
      <label>Email para recibir propuestas<input type="email" name="email" value="<?= h($c['email']) ?>" required></label>
      <label>Contraseña del panel (mínimo 10 caracteres)<input type="password" name="pass" required minlength="10" autocomplete="new-password"></label>
      <label>Repite la contraseña<input type="password" name="pass2" required minlength="10" autocomplete="new-password"></label>
      <button class="btn">Guardar y entrar</button>
    </form></div>
    <?php admin_foot(); exit;
}

/* ---------- login ---------- */
if ($p === 'salir') { recordar_borrar(); $_SESSION = []; session_destroy(); go($A); }

if (!is_admin()) {
    $error = '';
    $lockf = DATA . '/login.json';
    $lock = is_file($lockf) ? (array)json_decode((string)file_get_contents($lockf), true) : [];
    $bloqueado = ($lock['hasta'] ?? 0) > time();
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$bloqueado) {
        if (csrf_ok() && password_verify((string)($_POST['pass'] ?? ''), $c['admin_hash'])) {
            @unlink($lockf);
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            if (!empty($_POST['recordar'])) recordar_crear();
            go($A . (isset($_GET['volver']) ? '?' . (string)$_GET['volver'] : ''));
        }
        sleep(1);
        $lock['fallos'] = ($lock['fallos'] ?? 0) + 1;
        if ($lock['fallos'] >= 5) { $lock = ['fallos' => 0, 'hasta' => time() + 600]; $bloqueado = true; }
        write_atomic($lockf, json_encode($lock));
        $error = $bloqueado ? '' : 'Contraseña incorrecta.';
    }
    admin_head('Entrar');
    ?>
    <div class="login"><img src="<?= h($B) ?>assets/padelenvivo.jpg" alt="Padel en Vivo" style="height:56px;margin-bottom:16px"><h1>Panel de Jugadores</h1>
    <?php if ($bloqueado): ?><div class="flash err">Demasiados intentos fallidos. Espera 10 minutos.</div><?php endif; ?>
    <?php if ($error): ?><div class="flash err"><?= h($error) ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
      <label>Contraseña<input type="password" name="pass" required autofocus autocomplete="current-password"></label>
      <label class="check"><input type="checkbox" name="recordar" value="1" checked> Recordarme en este dispositivo (<?= RECORDAR_DIAS ?> días)</label>
      <button class="btn">Entrar</button>
    </form></div>
    <?php admin_foot(); exit;
}

/* A partir de aquí, sesión de administrador. Toda acción POST exige token CSRF. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_ok()) go($A, 'La sesión ha caducado. Vuelve a intentarlo.', 'err');

switch ($p) {

/* ---------- crear jugador ---------- */
case 'nuevo':
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nombre = post('nombre', 60); $apellido = post('apellido', 80);
        if ($nombre === '') go($A, 'Escribe al menos el nombre.', 'err');
        $slug = slugify($nombre . ' ' . $apellido); $base = $slug; $i = 2;
        while (is_file(jugador_file($slug)) || in_array($slug, RUTAS_RESERVADAS, true)) $slug = $base . '-' . $i++;
        $j = array_replace(jugador_default(), ['slug' => $slug, 'nombre' => $nombre, 'apellido' => $apellido, 'nombre_completo' => trim("$nombre $apellido")]);
        jugador_save($j);
        go($A . '?p=editar&slug=' . $slug, 'Jugador creado. Rellena su ficha y, cuando esté lista, márcalo como publicado.');
    }
    go($A);

/* ---------- borrar jugador (va a la papelera) ---------- */
case 'borrar':
    $slug = (string)($_POST['slug'] ?? '');
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && valid_slug($slug) && is_file(jugador_file($slug))) {
        if (!is_dir(DATA . '/papelera')) mkdir(DATA . '/papelera', 0755);
        rename(jugador_file($slug), DATA . '/papelera/' . $slug . '-' . date('Ymd-His') . '.json');
        go($A, 'Jugador eliminado de la web. Su ficha queda guardada en la papelera del servidor y sus fotos no se borran.');
    }
    go($A);

/* ---------- editar jugador ---------- */
case 'editar':
    $j = jugador_load((string)($_GET['slug'] ?? ''));
    if (!$j) go($A, 'Jugador no encontrado.', 'err');
    $slug = $j['slug'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $avisos = [];
        foreach (['nombre' => 60, 'apellido' => 80, 'nombre_completo' => 140, 'edad' => 3, 'club' => 120, 'categoria_texto' => 120, 'zona' => 120,
                  'temporada' => 20, 'titulo_perfil' => 140, 'resultados_titulo' => 140, 'instagram' => 60, 'seguidores' => 20,
                  'alcance' => 20, 'visualizaciones' => 20, 'paises' => 200] as $k => $max) $j[$k] = post($k, $max);
        foreach (['entrenadores' => 400, 'subtitulo' => 300, 'bio' => 2000, 'redes_texto' => 600] as $k => $max) $j[$k] = post($k, $max);
        $j['instagram'] = ltrim(preg_replace('#^https?://(www\.)?instagram\.com/#i', '', rtrim($j['instagram'], '/')), '@');
        $j['publicado'] = isset($_POST['publicado']);
        $j['busca_sponsor'] = isset($_POST['busca_sponsor']);
        $j['orden'] = (int)($_POST['orden'] ?? 10);
        $j['genero'] = array_key_exists($_POST['genero'] ?? '', GENEROS) ? $_POST['genero'] : 'm';
        $j['posicion'] = array_key_exists($_POST['posicion'] ?? '', POSICIONES) ? $_POST['posicion'] : 'drive';
        $j['categorias'] = array_values(array_intersect(array_keys(CATEGORIAS), (array)($_POST['categorias'] ?? [])));
        $j['circuitos'] = array_values(array_intersect(array_keys(CIRCUITOS), (array)($_POST['circuitos'] ?? [])));
        $j['cifras'] = array_slice(filas(post('cifras', 2000), ['valor', 'texto']), 0, 4);
        $j['resultados'] = filas(post('resultados', 6000), ['nivel', 'resultado', 'lugar']);
        $j['ranking'] = ['nombre' => post('r_nombre', 40), 'desde' => post('r_desde', 10), 'desde_fecha' => post('r_desde_fecha', 40),
                         'hasta' => post('r_hasta', 10), 'hasta_fecha' => post('r_hasta_fecha', 40), 'titulo' => post('r_titulo', 140)];

        $paq = [];
        foreach ((array)($_POST['paq'] ?? []) as $pq) {
            $items = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', (string)($pq['items'] ?? ''))))));
            $paq[] = ['nombre' => mb_substr(trim((string)($pq['nombre'] ?? '')), 0, 80), 'items' => $items,
                      'precio' => mb_substr(trim((string)($pq['precio'] ?? '')), 0, 60), 'nota' => mb_substr(trim((string)($pq['nota'] ?? '')), 0, 80)];
        }
        $j['paquetes'] = $paq;

        // Fotos existentes: crédito, galería y borrado
        $fotos = [];
        foreach ((array)($_POST['fotos'] ?? []) as $f) {
            $arch = basename((string)($f['archivo'] ?? ''));
            if ($arch === '' || !in_array($arch, array_column($j['fotos'], 'archivo'), true)) continue;
            if (!empty($f['borrar'])) { @unlink(media_path($slug, $arch)); continue; }
            $fotos[] = ['archivo' => $arch, 'credito' => mb_substr(trim((string)($f['credito'] ?? '')), 0, 120), 'galeria' => !empty($f['galeria'])];
        }
        // Fotos nuevas
        foreach (files_list('nuevas_fotos') as $up) {
            try { if ($n = guardar_imagen($up, $slug, 'foto')) $fotos[] = ['archivo' => $n, 'credito' => '', 'galeria' => true]; }
            catch (RuntimeException $e) { $avisos[] = $e->getMessage(); }
        }
        $j['fotos'] = $fotos;
        $nombres = array_column($fotos, 'archivo');
        foreach (['portada', 'perfil', 'redes'] as $rol) {
            $v = basename((string)($_POST['foto_' . $rol] ?? ''));
            $j['foto_' . $rol] = in_array($v, $nombres, true) ? $v : '';
        }
        // Si se ha subido la primera foto y no hay roles, usarla
        foreach (['portada', 'perfil'] as $rol) if ($j['foto_' . $rol] === '' && $nombres) $j['foto_' . $rol] = $nombres[0];

        // Sponsors
        $sp = [];
        $logos = files_list('sp_logo');
        foreach ((array)($_POST['sp'] ?? []) as $i => $s) {
            $nom = mb_substr(trim((string)($s['nombre'] ?? '')), 0, 80);
            $logo = basename((string)($s['logo'] ?? ''));
            if (!empty($s['borrar'])) { if ($logo && strpos($logo, 'logo-') === 0) @unlink(media_path($slug, $logo)); continue; }
            if (isset($logos[$i])) {
                try { if ($n = guardar_imagen($logos[$i], $slug, 'logo')) { if ($logo) @unlink(media_path($slug, $logo)); $logo = $n; } }
                catch (RuntimeException $e) { $avisos[] = $e->getMessage(); }
            }
            if ($nom === '' && $logo === '') continue;
            $sp[] = ['nombre' => $nom !== '' ? $nom : 'Patrocinador', 'logo' => $logo, 'oscuro' => !empty($s['oscuro'])];
        }
        $j['sponsors'] = $sp;

        if ($j['nombre'] === '') { $avisos[] = 'El nombre no puede quedar vacío.'; $j['nombre'] = 'Jugador'; }
        jugador_save($j);
        $msg = 'Cambios guardados.' . ($j['publicado'] ? ' Ya se ven en la web.' : ' El perfil sigue sin publicar.');
        go($A . '?p=editar&slug=' . $slug, $avisos ? $msg . ' Aviso: ' . implode(' ', $avisos) : $msg, $avisos ? 'err' : 'ok');
    }

    admin_head('Editar · ' . $j['nombre'] . ' ' . $j['apellido'], 'inicio');
    $url = $B . $slug . '/';
    ?>
    <div class="headrow">
      <div><a href="<?= h($A) ?>" class="back">← Jugadores</a><h1><?= h(trim($j['nombre'] . ' ' . $j['apellido'])) ?></h1>
      <p class="muted">Dirección: <a href="<?= h($url) ?>" target="_blank"><?= h(($_SERVER['HTTP_HOST'] ?? '') . $url) ?></a> · <a href="<?= h($A) ?>?p=estadisticas">Visitas a su ficha en 30 días: <b><?= h(num((string)(stats_suma(stats_dias(30), 'paginas')['jugador:' . $slug] ?? 0))) ?></b></a></p></div>
      <a class="btn ghost" href="<?= h($url) ?>" target="_blank"><?= $j['publicado'] ? 'Ver en la web' : 'Vista previa' ?></a>
    </div>

    <form method="post" enctype="multipart/form-data" class="edit"><?= csrf_field() ?>

    <fieldset><legend>Estado</legend>
      <label class="check"><input type="checkbox" name="publicado" <?= $j['publicado'] ? 'checked' : '' ?>> <b>Publicado</b>: se ve en la web y en el buscador</label>
      <label class="check"><input type="checkbox" name="busca_sponsor" <?= $j['busca_sponsor'] ? 'checked' : '' ?>> Busca patrocinador (muestra la etiqueta «Busca sponsor»)</label>
      <div class="g3">
        <label>Temporada que busca<input name="temporada" value="<?= h($j['temporada']) ?>" placeholder="2027"></label>
        <label>Orden en el buscador<input type="number" name="orden" value="<?= h((string)$j['orden']) ?>"><small>Los números más bajos salen primero.</small></label>
      </div>
    </fieldset>

    <fieldset><legend>Datos del jugador</legend>
      <div class="g3">
        <label>Nombre<input name="nombre" value="<?= h($j['nombre']) ?>" required></label>
        <label>Apellido (en rojo en la portada)<input name="apellido" value="<?= h($j['apellido']) ?>"></label>
        <label>Nombre completo<input name="nombre_completo" value="<?= h($j['nombre_completo']) ?>"></label>
        <label>Edad<input name="edad" value="<?= h($j['edad']) ?>" inputmode="numeric"></label>
        <label>Género<select name="genero"><?php foreach (GENEROS as $k => $v): ?><option value="<?= h($k) ?>" <?= $j['genero'] === $k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></label>
        <label>Posición<select name="posicion"><?php foreach (POSICIONES as $k => $v): ?><option value="<?= h($k) ?>" <?= $j['posicion'] === $k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></label>
        <label>Club<input name="club" value="<?= h($j['club']) ?>"></label>
        <label>Categoría (texto)<input name="categoria_texto" value="<?= h($j['categoria_texto']) ?>" placeholder="Primera absoluta"></label>
        <label>Zona<input name="zona" value="<?= h($j['zona']) ?>" placeholder="Mallorca, Illes Balears"></label>
      </div>
      <label>Entrenadores (uno por línea)<textarea name="entrenadores" rows="2"><?= h($j['entrenadores']) ?></textarea></label>
      <div class="g2">
        <div><span class="lbl">Categorías (para el buscador)</span><?php foreach (CATEGORIAS as $k => $v): ?><label class="check"><input type="checkbox" name="categorias[]" value="<?= h($k) ?>" <?= in_array($k, $j['categorias'], true) ? 'checked' : '' ?>> <?= h($v) ?></label><?php endforeach; ?></div>
        <div><span class="lbl">Circuitos (para el buscador)</span><?php foreach (CIRCUITOS as $k => $v): ?><label class="check"><input type="checkbox" name="circuitos[]" value="<?= h($k) ?>" <?= in_array($k, $j['circuitos'], true) ? 'checked' : '' ?>> <?= h($v) ?></label><?php endforeach; ?></div>
      </div>
    </fieldset>

    <fieldset><legend>Textos del perfil</legend>
      <label>Línea bajo el nombre (puedes usar dos líneas)<textarea name="subtitulo" rows="2"><?= h($j['subtitulo']) ?></textarea></label>
      <label>Título de la presentación<input name="titulo_perfil" value="<?= h($j['titulo_perfil']) ?>" placeholder="Un junior que ya compite con los mayores"></label>
      <label>Presentación<textarea name="bio" rows="4"><?= h($j['bio']) ?></textarea></label>
      <label>Cifras destacadas <small>Máximo 4, una por línea, con este formato: valor | texto</small>
        <textarea name="cifras" rows="4" placeholder="Nº 1 | Ranking FPIB de menores"><?= h(filas_txt($j['cifras'], ['valor', 'texto'])) ?></textarea></label>
    </fieldset>

    <fieldset><legend>Evolución en el ranking <small>(déjalo vacío para no mostrar el gráfico)</small></legend>
      <div class="g3">
        <label>Ranking<input name="r_nombre" value="<?= h($j['ranking']['nombre']) ?>" placeholder="FIP"></label>
        <label>Puesto inicial<input name="r_desde" value="<?= h($j['ranking']['desde']) ?>" placeholder="2188"></label>
        <label>Fecha inicial<input name="r_desde_fecha" value="<?= h($j['ranking']['desde_fecha']) ?>" placeholder="Enero 2026"></label>
        <label>Título<input name="r_titulo" value="<?= h($j['ranking']['titulo']) ?>" placeholder="2026, el año del gran salto"></label>
        <label>Puesto actual<input name="r_hasta" value="<?= h($j['ranking']['hasta']) ?>" placeholder="744"></label>
        <label>Fecha actual<input name="r_hasta_fecha" value="<?= h($j['ranking']['hasta_fecha']) ?>" placeholder="Diciembre 2026"></label>
      </div>
    </fieldset>

    <fieldset><legend>Resultados</legend>
      <label>Título de la sección<input name="resultados_titulo" value="<?= h($j['resultados_titulo']) ?>"></label>
      <label>Lista de resultados <small>Uno por línea, con este formato: torneo o nivel | resultado | lugar</small>
        <textarea name="resultados" rows="8" placeholder="FIP Bronze | Cuartos de final | Hamburgo · Alemania"><?= h(filas_txt($j['resultados'], ['nivel', 'resultado', 'lugar'])) ?></textarea></label>
    </fieldset>

    <fieldset><legend>Redes y audiencia</legend>
      <div class="g3">
        <label>Instagram (usuario o enlace)<input name="instagram" value="<?= h($j['instagram']) ?>" placeholder="_tonivll_"></label>
        <label>Seguidores<input name="seguidores" value="<?= h($j['seguidores']) ?>" inputmode="numeric"></label>
        <label>Alcance medio<input name="alcance" value="<?= h($j['alcance']) ?>" inputmode="numeric"></label>
        <label>Visualizaciones en 30 días<input name="visualizaciones" value="<?= h($j['visualizaciones']) ?>" inputmode="numeric"></label>
        <label style="grid-column:span 2">Países de la audiencia<input name="paises" value="<?= h($j['paises']) ?>" placeholder="España, Francia y Suecia"></label>
      </div>
      <label>Texto<textarea name="redes_texto" rows="2"><?= h($j['redes_texto']) ?></textarea></label>
    </fieldset>

    <fieldset><legend>Fotos</legend>
      <p class="muted">Elige qué foto va en cada sitio. Las marcadas como «Galería» salen debajo de los resultados. Si una foto es de otro fotógrafo, pon su nombre en «Crédito».</p>
      <div class="fotos">
      <?php foreach ($j['fotos'] as $i => $f): $u = media_url($slug, $f['archivo']); ?>
        <div class="foto">
          <a href="<?= h($u) ?>" target="_blank"><img src="<?= h($u) ?>" alt="" loading="lazy"></a>
          <input type="hidden" name="fotos[<?= $i ?>][archivo]" value="<?= h($f['archivo']) ?>">
          <label class="check"><input type="radio" name="foto_portada" value="<?= h($f['archivo']) ?>" <?= $j['foto_portada'] === $f['archivo'] ? 'checked' : '' ?>> Portada</label>
          <label class="check"><input type="radio" name="foto_perfil" value="<?= h($f['archivo']) ?>" <?= $j['foto_perfil'] === $f['archivo'] ? 'checked' : '' ?>> Ficha y buscador</label>
          <label class="check"><input type="radio" name="foto_redes" value="<?= h($f['archivo']) ?>" <?= $j['foto_redes'] === $f['archivo'] ? 'checked' : '' ?>> Redes</label>
          <label class="check"><input type="checkbox" name="fotos[<?= $i ?>][galeria]" <?= !empty($f['galeria']) ? 'checked' : '' ?>> Galería</label>
          <input name="fotos[<?= $i ?>][credito]" value="<?= h($f['credito'] ?? '') ?>" placeholder="Crédito (opcional)">
          <label class="check del"><input type="checkbox" name="fotos[<?= $i ?>][borrar]"> Borrar foto</label>
        </div>
      <?php endforeach; ?>
      </div>
      <label class="upload">Añadir fotos (JPG, PNG o WEBP, máximo <?= upload_limit_mb() ?> MB cada una)<input type="file" name="nuevas_fotos[]" accept="image/jpeg,image/png,image/webp" multiple></label>
    </fieldset>

    <fieldset><legend>Patrocinadores actuales</legend>
      <p class="muted">Marca «Fondo negro» si el logo es blanco o tiene fondo negro.</p>
      <div class="sps">
      <?php $sps = array_merge($j['sponsors'], [['nombre' => '', 'logo' => '', 'oscuro' => false], ['nombre' => '', 'logo' => '', 'oscuro' => false]]);
      foreach ($sps as $i => $s): ?>
        <div class="sp<?= !empty($s['oscuro']) ? ' dark' : '' ?>">
          <div class="sp-logo"><?php if ($s['logo']): ?><img src="<?= h(media_url($slug, $s['logo'])) ?>" alt=""><?php else: ?><span>Nuevo</span><?php endif; ?></div>
          <input type="hidden" name="sp[<?= $i ?>][logo]" value="<?= h($s['logo']) ?>">
          <input name="sp[<?= $i ?>][nombre]" value="<?= h($s['nombre']) ?>" placeholder="Nombre de la marca">
          <input type="file" name="sp_logo[<?= $i ?>]" accept="image/jpeg,image/png,image/webp" aria-label="Logo">
          <label class="check"><input type="checkbox" name="sp[<?= $i ?>][oscuro]" <?= !empty($s['oscuro']) ? 'checked' : '' ?>> Fondo negro</label>
          <?php if ($s['nombre'] !== '' || $s['logo'] !== ''): ?><label class="check del"><input type="checkbox" name="sp[<?= $i ?>][borrar]"> Quitar</label><?php endif; ?>
        </div>
      <?php endforeach; ?>
      </div>
    </fieldset>

    <fieldset><legend>Paquetes de patrocinio</legend>
      <p class="muted">Deja el nombre vacío para no mostrar un paquete.</p>
      <div class="g3">
      <?php $pqs = $j['paquetes']; while (count($pqs) < 3) $pqs[] = ['nombre' => '', 'items' => [], 'precio' => '', 'nota' => ''];
      foreach ($pqs as $i => $pq): ?>
        <div class="pq"><b>Nivel <?= $i + 1 ?></b>
          <label>Nombre<input name="paq[<?= $i ?>][nombre]" value="<?= h($pq['nombre']) ?>"></label>
          <label>Qué incluye (uno por línea)<textarea name="paq[<?= $i ?>][items]" rows="6"><?= h(implode("\n", $pq['items'])) ?></textarea></label>
          <label>Precio<input name="paq[<?= $i ?>][precio]" value="<?= h($pq['precio']) ?>" placeholder="A definir"></label>
          <label>Nota bajo el precio<input name="paq[<?= $i ?>][nota]" value="<?= h($pq['nota'] ?? '') ?>"></label>
        </div>
      <?php endforeach; ?>
      </div>
    </fieldset>

    <div class="savebar"><button class="btn">Guardar cambios</button><span class="muted">Última vez: <?= $j['actualizado'] ? h(date('d/m/Y H:i', strtotime($j['actualizado']))) : '—' ?></span></div>
    </form>

    <form method="post" action="<?= h($A) ?>?p=borrar" class="danger" onsubmit="return confirm('¿Seguro que quieres quitar a <?= h(addslashes($j['nombre'])) ?> de la web?');"><?= csrf_field() ?>
      <input type="hidden" name="slug" value="<?= h($slug) ?>"><button class="btn ghost">Eliminar jugador</button>
    </form>
    <?php admin_foot(); exit;

/* ---------- propuestas y altas recibidas ---------- */
case 'solicitudes':
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['leidas'])) {
        $todas = solicitudes_all();
        foreach ($todas as &$s) $s['leida'] = true;
        unset($s);
        write_atomic(DATA . '/solicitudes.json', json_encode($todas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        go($A . '?p=solicitudes', 'Todas marcadas como leídas.');
    }
    if (isset($_GET['csv'])) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="solicitudes-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Fecha', 'Tipo', 'Datos', 'Mensaje'], ';');
        foreach (solicitudes_all() as $s) {
            fputcsv($out, [date('d/m/Y H:i', strtotime($s['fecha'])), $s['form'], implode(' · ', array_map(fn($k, $v) => "$k: $v", array_keys($s['datos']), $s['datos'])), $s['mensaje']], ';');
        }
        exit;
    }
    $sol = solicitudes_all();
    admin_head('Propuestas recibidas', 'solicitudes');
    ?>
    <div class="headrow"><h1>Propuestas, altas y contactos</h1>
      <div class="row"><?php if ($sol): ?><a class="btn ghost" href="<?= h($A) ?>?p=solicitudes&amp;csv=1">Descargar Excel (CSV)</a>
      <form method="post"><?= csrf_field() ?><button class="btn ghost" name="leidas" value="1">Marcar todas como leídas</button></form><?php endif; ?></div>
    </div>
    <?php if (!$sol): ?><p class="empty">Todavía no ha llegado ninguna. Cuando una marca envíe una propuesta o alguien pida el alta, aparecerá aquí y te llegará un email a <?= h($c['email']) ?>.</p><?php endif; ?>
    <?php foreach ($sol as $s): $d = $s['datos']; ?>
      <article class="sol<?= empty($s['leida']) ? ' nueva' : '' ?>">
        <header><span class="tag <?= $s['form'] === 'propuesta' ? 'red' : ($s['form'] === 'contacto' ? 'green' : '') ?>"><?= ['propuesta' => 'Propuesta', 'contacto' => 'Contacto', 'alta' => 'Alta'][$s['form']] ?? 'Alta' ?></span>
          <b><?= h(match ($s['form']) { 'propuesta' => ($d['Empresa'] ?? '') . ' → ' . ($d['Jugador'] ?? ''), 'contacto' => ($d['Nombre'] ?? '') . ' · ' . ($d['Interés'] ?? ''), default => ($d['Nombre'] ?? '') . ' · ' . ($d['Tipo'] ?? '') }) ?></b>
          <time><?= h(date('d/m/Y H:i', strtotime($s['fecha']))) ?></time></header>
        <dl><?php foreach ($d as $k => $v): if ($v === '') continue; ?><div><dt><?= h($k) ?></dt><dd><?php if ($k === 'Email'): ?><a href="mailto:<?= h($v) ?>"><?= h($v) ?></a><?php elseif ($k === 'Teléfono'): ?><a href="tel:<?= h(preg_replace('/[^\d+]/', '', $v)) ?>"><?= h($v) ?></a><?php else: ?><?= h($v) ?><?php endif; ?></dd></div><?php endforeach; ?></dl>
        <?php if ($s['mensaje'] !== ''): ?><p><?= nl($s['mensaje']) ?></p><?php endif; ?>
      </article>
    <?php endforeach; ?>
    <?php admin_foot(); exit;

/* ---------- ajustes ---------- */
case 'ajustes':
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cerrar_todos'])) {
        recordar_borrar(true);
        go($A . '?p=ajustes', 'Se ha cerrado la sesión en todos los dispositivos recordados. En este seguirás dentro hasta que cierres el navegador.');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nuevo = [];
        $mail = post('email', 160);
        if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) go($A . '?p=ajustes', 'El email no es válido.', 'err');
        $nuevo['email'] = $mail;
        $rem = post('remitente', 160);
        if ($rem !== '' && filter_var($rem, FILTER_VALIDATE_EMAIL)) $nuevo['remitente'] = $rem;
        $repo = trim(preg_replace('#^https?://github\.com/#i', '', post('github_repo', 140)), '/');
        $repo = preg_replace('/\.git$/', '', $repo);
        if ($repo !== '' && !preg_match('#^[\w.-]+/[\w.-]+$#', $repo)) go($A . '?p=ajustes', 'El repositorio debe tener la forma usuario/nombre.', 'err');
        $nuevo['github_repo'] = $repo;
        $nuevo['github_branch'] = post('github_branch', 60) ?: 'main';
        if (isset($_POST['quitar_token'])) $nuevo['github_token'] = '';
        elseif (post('github_token', 200) !== '') $nuevo['github_token'] = post('github_token', 200);
        foreach (['legal_titular' => 160, 'legal_nif' => 20, 'legal_domicilio' => 240, 'legal_registro' => 240] as $k => $max) $nuevo[$k] = post($k, $max);
        $le = post('legal_email', 160);
        if ($le !== '' && !filter_var($le, FILTER_VALIDATE_EMAIL)) go($A . '?p=ajustes', 'El email de contacto legal no es válido.', 'err');
        $nuevo['legal_email'] = $le;
        $nuevo['smtp_host'] = preg_replace('/[^a-z0-9.-]/i', '', post('smtp_host', 120));
        $nuevo['smtp_port'] = max(0, min(65535, (int)($_POST['smtp_port'] ?? 465)));
        $nuevo['smtp_seguridad'] = ($_POST['smtp_seguridad'] ?? 'ssl') === 'tls' ? 'tls' : 'ssl';
        $su = post('smtp_user', 160);
        if ($su !== '' && !filter_var($su, FILTER_VALIDATE_EMAIL)) go($A . '?p=ajustes', 'El usuario SMTP debe ser la dirección completa del buzón.', 'err');
        $nuevo['smtp_user'] = $su;
        if (isset($_POST['quitar_smtp_pass'])) $nuevo['smtp_pass'] = '';
        elseif ((string)($_POST['smtp_pass'] ?? '') !== '') $nuevo['smtp_pass'] = mb_substr((string)$_POST['smtp_pass'], 0, 200);
        $p1 = (string)($_POST['pass'] ?? '');
        if ($p1 !== '') {
            if (!password_verify((string)($_POST['pass_actual'] ?? ''), $c['admin_hash'])) go($A . '?p=ajustes', 'La contraseña actual no es correcta.', 'err');
            if (mb_strlen($p1) < 10) go($A . '?p=ajustes', 'La nueva contraseña debe tener al menos 10 caracteres.', 'err');
            if ($p1 !== (string)($_POST['pass2'] ?? '')) go($A . '?p=ajustes', 'Las dos contraseñas nuevas no coinciden.', 'err');
            $nuevo['admin_hash'] = password_hash($p1, PASSWORD_DEFAULT);
            recordar_guardar([]); // cambiar la contraseña cierra la sesión en los demás dispositivos
        }
        config_save($nuevo);
        if (isset($_POST['probar_email'])) {
            $c = config();
            [$ok, $err] = email_enviar($c['email'], 'Prueba de envío · Panel de Jugadores', "Si lees esto, los avisos de propuestas y altas funcionan.\n\n" . date('d/m/Y H:i'));
            go($A . '?p=ajustes', $ok ? 'Ajustes guardados y email de prueba enviado a ' . $c['email'] . '. Mira la bandeja de entrada (y Spam la primera vez).' : 'Ajustes guardados, pero el email de prueba no ha salido: ' . $err, $ok ? 'ok' : 'err');
        }
        go($A . '?p=ajustes', 'Ajustes guardados.');
    }
    admin_head('Ajustes', 'ajustes');
    ?>
    <h1>Ajustes</h1>
    <form method="post" class="edit"><?= csrf_field() ?>
      <fieldset><legend>Emails</legend>
        <label>Email donde llegan las propuestas<input type="email" name="email" value="<?= h($c['email']) ?>" required></label>
        <label>Remitente de los avisos<input type="email" name="remitente" value="<?= h($c['remitente']) ?>"><small>Debe ser del dominio de la web (no hace falta que exista el buzón).</small></label>
      </fieldset>
      <fieldset id="legal"><legend>Datos legales</legend>
        <p class="muted">Salen en el <a href="<?= h($B) ?>aviso-legal/" target="_blank">aviso legal</a> y en la <a href="<?= h($B) ?>privacidad/" target="_blank">política de privacidad</a>. Son obligatorios por ley: el nombre o la empresa que factura, su NIF y su domicilio.</p>
        <div class="g2">
          <label>Titular (nombre y apellidos, o razón social)<input name="legal_titular" value="<?= h($c['legal_titular']) ?>"></label>
          <label>NIF / CIF<input name="legal_nif" value="<?= h($c['legal_nif']) ?>"></label>
          <label>Domicilio<input name="legal_domicilio" value="<?= h($c['legal_domicilio']) ?>" placeholder="Calle, número, código postal, Palma (Illes Balears)"></label>
          <label>Email para temas legales y de privacidad<input type="email" name="legal_email" value="<?= h($c['legal_email']) ?>" placeholder="<?= h($c['email']) ?>"><small>Vacío = el email de las propuestas. En la web se muestra protegido contra robots de spam.</small></label>
          <label style="grid-column:1/-1">Datos del Registro Mercantil (solo si es una sociedad)<input name="legal_registro" value="<?= h($c['legal_registro']) ?>"></label>
        </div>
      </fieldset>
      <fieldset><legend>Envío de emails (SMTP)</legend>
        <p class="muted">Tu hosting no permite enviar emails directamente. Crea en cPanel un buzón, por ejemplo <b>no-responder@padelenvivo.com</b>, y pon aquí sus datos. Las propuestas se guardan siempre en el panel aunque el email falle.</p>
        <div class="g3">
          <label>Servidor<input name="smtp_host" value="<?= h($c['smtp_host']) ?>" placeholder="mail.padelenvivo.com"></label>
          <label>Puerto<input name="smtp_port" type="number" value="<?= h($c['smtp_port']) ?>"></label>
          <label>Seguridad<select name="smtp_seguridad"><option value="ssl" <?= $c['smtp_seguridad'] === 'ssl' ? 'selected' : '' ?>>SSL (puerto 465)</option><option value="tls" <?= $c['smtp_seguridad'] === 'tls' ? 'selected' : '' ?>>STARTTLS (puerto 587)</option></select></label>
          <label>Usuario (email completo del buzón)<input name="smtp_user" value="<?= h($c['smtp_user']) ?>" placeholder="no-responder@padelenvivo.com" autocomplete="off"></label>
          <label>Contraseña del buzón<input type="password" name="smtp_pass" value="" placeholder="<?= $c['smtp_pass'] !== '' ? 'Guardada · escribe otra para cambiarla' : '' ?>" autocomplete="new-password"></label>
        </div>
        <?php if ($c['smtp_pass'] !== ''): ?><label class="check"><input type="checkbox" name="quitar_smtp_pass"> Borrar la contraseña guardada</label><?php endif; ?>
        <?php $log = array_slice(email_log_all(), 0, 5); if ($log): ?>
          <span class="lbl">Últimos envíos</span>
          <ul class="emlog"><?php foreach ($log as $l): ?><li class="<?= $l['ok'] ? 'ok' : 'err' ?>"><?= h(date('d/m H:i', strtotime($l['fecha']))) ?> · <?= $l['ok'] ? 'Enviado' : 'Error: ' . h($l['error']) ?> · <?= h($l['asunto']) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
      </fieldset>
      <fieldset><legend>GitHub (para «Actualizar web»)</legend>
        <div class="g3">
          <label>Repositorio<input name="github_repo" value="<?= h($c['github_repo']) ?>" placeholder="Padelenvivo/jugadores"></label>
          <label>Rama<input name="github_branch" value="<?= h($c['github_branch']) ?>"></label>
          <label>Token (solo si el repositorio es privado)<input type="password" name="github_token" value="" placeholder="<?= $c['github_token'] !== '' ? 'Guardado · escribe uno nuevo para cambiarlo' : 'github_pat_…' ?>" autocomplete="off"></label>
        </div>
        <?php if ($c['github_token'] !== ''): ?><label class="check"><input type="checkbox" name="quitar_token"> Borrar el token guardado</label><?php endif; ?>
      </fieldset>
      <fieldset><legend>Cambiar contraseña del panel</legend>
        <div class="g3">
          <label>Contraseña actual<input type="password" name="pass_actual" autocomplete="current-password"></label>
          <label>Nueva contraseña<input type="password" name="pass" minlength="10" autocomplete="new-password"></label>
          <label>Repite la nueva<input type="password" name="pass2" minlength="10" autocomplete="new-password"></label>
        </div>
      </fieldset>
      <fieldset><legend>Dispositivos recordados</legend>
        <?php $disp = recordar_lista(); ?>
        <p class="muted"><?= count($disp) ?> dispositivo<?= count($disp) === 1 ? '' : 's' ?> entra<?= count($disp) === 1 ? '' : 'n' ?> sin contraseña. Si pierdes el móvil, ciérralos todos o cambia la contraseña.</p>
        <?php if ($disp): ?><ul class="emlog"><?php foreach ($disp as $t): ?><li class="ok"><?= h(preg_match('/iPhone|iPad|Android|Macintosh|Windows/', $t['dispositivo'], $mm) ? $mm[0] : 'Navegador') ?> · desde <?= h(date('d/m/Y', strtotime($t['creado']))) ?> · caduca <?= h(date('d/m/Y', $t['expira'])) ?></li><?php endforeach; ?></ul>
        <button class="btn ghost small" name="cerrar_todos" value="1" formnovalidate style="margin-top:10px" onclick="return confirm('¿Cerrar la sesión en todos los dispositivos?')">Cerrar sesión en todos</button><?php endif; ?>
      </fieldset>
      <div class="savebar"><button class="btn">Guardar ajustes</button><button class="btn ghost" name="probar_email" value="1">Guardar y enviar email de prueba</button></div>
    </form>
    <?php admin_foot(); exit;

/* ---------- actualizar desde GitHub ---------- */
case 'actualizar':
    $res = ''; $tipo = 'ok';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        @set_time_limit(180);
        try {
            if (isset($_POST['restaurar'])) $res = restaurar_copia((string)$_POST['restaurar']);
            else $res = actualizar_desde_github();
        } catch (Throwable $e) { $res = $e->getMessage(); $tipo = 'err'; }
        go($A . '?p=actualizar', $res, $tipo);
    }
    $v = version_info();
    $ult = null; $err = '';
    if ($c['github_repo'] !== '') { try { $ult = gh_ultimo($c); } catch (Throwable $e) { $err = $e->getMessage(); } }
    $copias = glob(DATA . '/backups/codigo-*.zip') ?: []; rsort($copias);
    admin_head('Actualizar web', 'actualizar');
    ?>
    <h1>Actualizar web</h1>
    <div class="card">
      <p>Versión instalada: <b><?= h($v['codigo']) ?></b><?= $v['sha'] ? ' · ' . h(substr($v['sha'], 0, 7)) . ' · ' . h(date('d/m/Y H:i', strtotime($v['fecha']))) : ($v['fecha'] ? ' · copia restaurada el ' . h(date('d/m/Y H:i', strtotime($v['fecha']))) : ' · instalación inicial') ?></p>
      <?php if ($c['github_repo'] === ''): ?>
        <p class="flash err">Falta indicar el repositorio de GitHub en <a href="<?= h($A) ?>?p=ajustes">Ajustes</a>.</p>
      <?php elseif ($err): ?>
        <p class="flash err"><?= h($err) ?></p>
      <?php elseif ($ult): $al_dia = $ult['sha'] === $v['sha']; ?>
        <p>Última versión en GitHub: <b><?= h(substr($ult['sha'], 0, 7)) ?></b> · <?= h(strtok($ult['mensaje'], "\n")) ?></p>
        <?php if ($al_dia): ?><p class="flash ok">La web está al día.</p><?php endif; ?>
        <form method="post" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Actualizando…'"><?= csrf_field() ?>
          <button class="btn"><?= $al_dia ? 'Volver a instalar esta versión' : 'Actualizar web' ?></button></form>
        <p class="muted">Se guarda una copia del código actual antes de actualizar. Los jugadores, fotos, propuestas y ajustes no se tocan.</p>
      <?php endif; ?>
    </div>
    <?php if ($copias): ?>
    <h2>Copias de seguridad del código</h2>
    <p class="muted">Si algo no va bien tras una actualización, vuelve a una copia anterior.</p>
    <table class="list"><?php foreach ($copias as $f): $n = basename($f); ?>
      <tr><td><?= h($n) ?></td><td><?= h(round(filesize($f) / 1024)) ?> KB</td>
      <td><form method="post" onsubmit="return confirm('¿Restaurar esta copia del código?');"><?= csrf_field() ?><button class="btn ghost small" name="restaurar" value="<?= h($n) ?>">Restaurar</button></form></td></tr>
    <?php endforeach; ?></table>
    <?php endif; ?>
    <?php admin_foot(); exit;

/* ---------- estadísticas de visitas ---------- */
case 'estadisticas':
    $n = (int)($_GET['dias'] ?? 30);
    if (!in_array($n, [7, 30, 90], true)) $n = 30;
    $dias = stats_dias($n);
    $vis = array_sum(array_map(fn($d) => $d['visitantes'] ?? 0, $dias));
    $vistas = array_sum(array_map(fn($d) => $d['vistas'] ?? 0, $dias));
    $paginas = stats_suma($dias, 'paginas');
    $origenes = stats_suma($dias, 'origenes');
    $disp = stats_suma($dias, 'dispositivos');
    $envios = stats_suma($dias, 'envios');
    $fichas = array_filter($paginas, fn($k) => str_starts_with((string)$k, 'jugador:'), ARRAY_FILTER_USE_KEY);
    $nombres = [];
    foreach (jugadores_all(false) as $jj) $nombres[$jj['slug']] = trim($jj['nombre'] . ' ' . $jj['apellido']);
    $etiqueta = function (string $k) use ($nombres): string {
        if (str_starts_with($k, 'jugador:')) return 'Ficha · ' . ($nombres[substr($k, 8)] ?? substr($k, 8));
        if (str_starts_with($k, 'legal:')) return 'Legal · ' . substr($k, 6);
        return ['portada' => 'Portada (padelenvivo.com)', 'buscador' => 'Buscador de jugadores', 'precios' => 'Precios y alta'][$k] ?? $k;
    };
    $origen_txt = function (string $k): string {
        foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'google' => 'Google', 't.co' => 'X (Twitter)', 'twitter' => 'X (Twitter)', 'x.com' => 'X (Twitter)', 'linkedin' => 'LinkedIn', 'bing' => 'Bing', 'whatsapp' => 'WhatsApp', 'tiktok' => 'TikTok', 'youtube' => 'YouTube'] as $pat => $nom) if (str_contains($k, $pat)) return $nom;
        return $k;
    };
    $orig = [];
    foreach ($origenes as $k => $v) { $t = $origen_txt((string)$k); $orig[$t] = ($orig[$t] ?? 0) + $v; }
    arsort($orig);
    $directo = max(0, $vis - array_sum($orig));
    $lista = function (array $rows, int $total) {
        $rows = array_filter($rows, fn($v) => $v > 0);
        if (!$rows) { echo '<p class="muted">Sin datos todavía.</p>'; return; }
        echo '<table class="list stats"><tbody>';
        $max = max($rows);
        foreach (array_slice($rows, 0, 10, true) as $k => $v) {
            $pct = $total ? round($v * 100 / $total) : 0;
            echo '<tr><td>' . h((string)$k) . '<span class="sbar" style="width:' . round($v * 100 / $max) . '%"></span></td><td class="right"><b>' . h(num((string)$v)) . '</b> <span class="muted">' . $pct . '%</span></td></tr>';
        }
        echo '</tbody></table>';
    };
    admin_head('Estadísticas', 'estadisticas');
    $max = max(1, ...array_map(fn($d) => (int)($d['visitantes'] ?? 0), array_values($dias)), ...[0]);
    $paso = $max <= 4 ? 1 : (int)ceil($max / 4);
    $tope = $paso * (int)ceil($max / $paso);
    $W = 900; $H = 220; $L = 34; $BM = 24; $T = 8;
    $bw = ($W - $L) / $n;
    ?>
    <div class="headrow"><h1>Estadísticas</h1>
      <nav class="seg"><?php foreach ([7, 30, 90] as $o): ?><a href="<?= h($A) ?>?p=estadisticas&amp;dias=<?= $o ?>"<?= $o === $n ? ' aria-current="page"' : '' ?>><?= $o ?> días</a><?php endforeach; ?></nav>
    </div>
    <div class="tiles4">
      <div class="tile"><b><?= h(num((string)$vis)) ?></b><span>Visitantes</span></div>
      <div class="tile"><b><?= h(num((string)$vistas)) ?></b><span>Páginas vistas</span></div>
      <div class="tile"><b><?= h(num((string)array_sum($fichas))) ?></b><span>Visitas a fichas de jugadores</span></div>
      <div class="tile"><b><?= h(num((string)array_sum($envios))) ?></b><span>Formularios enviados</span></div>
    </div>

    <div class="card chartcard">
      <h2>Visitantes por día</h2>
      <div class="chartwrap">
      <svg viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Visitantes por día en los últimos <?= $n ?> días">
        <?php for ($y = 0; $y <= $tope; $y += $paso): $yy = $H - $BM - ($H - $BM - $T) * $y / $tope; ?>
          <line x1="<?= $L ?>" x2="<?= $W ?>" y1="<?= $yy ?>" y2="<?= $yy ?>" class="grid<?= $y === 0 ? ' base' : '' ?>"/>
          <text x="<?= $L - 8 ?>" y="<?= $yy + 4 ?>" class="ax" text-anchor="end"><?= $y ?></text>
        <?php endfor; ?>
        <?php $i = 0; foreach ($dias as $dia => $d):
            $v = $d['visitantes'] ?? 0; $x = $L + $i * $bw; $w = max(2, $bw - 2);
            $h = ($H - $BM - $T) * $v / $tope; $y0 = $H - $BM;
            $r = min(4, $w / 2, $h);
            $fecha = date('d/m', strtotime($dia));
            $tip = $fecha . ' · ' . $v . ' visitante' . ($v === 1 ? '' : 's') . ' · ' . ($d['vistas'] ?? 0) . ' páginas';
            ?>
          <g class="col" data-tip="<?= h($tip) ?>">
            <rect x="<?= $x ?>" y="<?= $T ?>" width="<?= $bw ?>" height="<?= $H - $BM - $T ?>" class="hit"/>
            <?php if ($v > 0): ?><path class="bar" d="M<?= $x ?>,<?= $y0 ?> V<?= $y0 - $h + $r ?> Q<?= $x ?>,<?= $y0 - $h ?> <?= $x + $r ?>,<?= $y0 - $h ?> H<?= $x + $w - $r ?> Q<?= $x + $w ?>,<?= $y0 - $h ?> <?= $x + $w ?>,<?= $y0 - $h + $r ?> V<?= $y0 ?> Z"/><?php endif; ?>
          </g>
          <?php if ($i === 0 || $i === $n - 1 || ($n > 7 && $i === intdiv($n, 2)) || $n === 7): ?>
            <text x="<?= $x + $bw / 2 ?>" y="<?= $H - 6 ?>" class="ax" text-anchor="middle"><?= h($fecha) ?></text>
          <?php endif; ?>
        <?php $i++; endforeach; ?>
      </svg>
      <div class="tip" id="tip" hidden></div>
      </div>
      <details><summary>Ver los datos en tabla</summary>
        <table class="list"><thead><tr><th>Día</th><th class="right">Visitantes</th><th class="right">Páginas vistas</th><th class="right">Formularios</th></tr></thead><tbody>
        <?php foreach (array_reverse($dias, true) as $dia => $d): ?><tr><td><?= h(date('d/m/Y', strtotime($dia))) ?></td><td class="right"><?= (int)($d['visitantes'] ?? 0) ?></td><td class="right"><?= (int)($d['vistas'] ?? 0) ?></td><td class="right"><?= array_sum($d['envios'] ?? []) ?></td></tr><?php endforeach; ?>
        </tbody></table>
      </details>
    </div>

    <div class="g2 statsg">
      <div class="card"><h2>Fichas de jugadores más vistas</h2>
        <?php $f2 = []; foreach ($fichas as $k => $v) $f2[$etiqueta((string)$k)] = $v; $lista($f2, $vistas); ?>
        <p class="muted">Páginas vistas de cada ficha. Útil para enseñar a jugadores y marcas.</p></div>
      <div class="card"><h2>De dónde llegan</h2>
        <?php $o2 = $orig; if ($directo) $o2['Directo o desconocido'] = $directo; arsort($o2); $lista($o2, $vis); ?>
        <p class="muted">Visitantes por origen. Las apps (Instagram, WhatsApp) a veces no dicen de dónde vienen: usa enlaces con <code>?utm_source=instagram</code>.</p></div>
      <div class="card"><h2>Páginas más vistas</h2>
        <?php $p2 = []; foreach ($paginas as $k => $v) $p2[$etiqueta((string)$k)] = $v; $lista($p2, $vistas); ?></div>
      <div class="card"><h2>Dispositivos</h2>
        <?php $lista(['Móvil' => $disp['movil'] ?? 0, 'Ordenador' => $disp['ordenador'] ?? 0], max(1, array_sum($disp))); ?>
        <h2 style="margin-top:20px">Formularios enviados</h2>
        <?php $e2 = []; foreach ($envios as $k => $v) $e2[['propuesta' => 'Propuestas de marcas', 'alta' => 'Solicitudes de alta', 'contacto' => 'Contactos'][$k] ?? $k] = $v; $lista($e2, max(1, array_sum($envios))); ?></div>
    </div>

    <div class="card">
      <h2>Cómo medir una campaña</h2>
      <p>Añade <code>?utm_source=</code> y un nombre al enlace que compartas, y aquí verás cuánta gente entra por él. Por ejemplo, en la bio de Instagram:</p>
      <p><code><?= h('https://' . ($_SERVER['HTTP_HOST'] ?? 'www.padelenvivo.com') . '/?utm_source=instagram') ?></code></p>
      <p class="muted">Sin cookies ni servicios externos: no se guardan IP ni datos personales, solo recuentos. Tus propias visitas con la sesión del panel abierta no cuentan.</p>
    </div>
    <script>
    (function(){var tip=document.getElementById('tip'),wrap=tip.parentNode;
      [].forEach.call(document.querySelectorAll('.col'),function(g){
        g.addEventListener('mouseenter',function(){tip.textContent=g.dataset.tip;tip.hidden=false;g.classList.add('on');});
        g.addEventListener('mousemove',function(e){var r=wrap.getBoundingClientRect();tip.style.left=Math.min(r.width-170,Math.max(0,e.clientX-r.left-80))+'px';tip.style.top=(e.clientY-r.top-44)+'px';});
        g.addEventListener('mouseleave',function(){tip.hidden=true;g.classList.remove('on');});
      });})();
    </script>
    <?php admin_foot(); exit;

/* ---------- inicio: lista de jugadores ---------- */
default:
    $js = jugadores_all(false);
    $nuevas = count(array_filter(solicitudes_all(), fn($s) => empty($s['leida'])));
    admin_head('Jugadores', 'inicio');
    ?>
    <div class="headrow"><h1>Jugadores</h1><a class="btn ghost" href="<?= h($B) ?>" target="_blank">Ver la web</a></div>
    <?php if ($c['legal_titular'] === '' || $c['legal_nif'] === '' || $c['legal_domicilio'] === ''): ?><a class="flash err" style="display:block" href="<?= h($A) ?>?p=ajustes#legal">Faltan los datos legales (titular, NIF y domicilio) para el aviso legal y la privacidad. Rellénalos en Ajustes →</a><?php endif; ?>
    <?php if ($nuevas): ?><a class="flash ok" style="display:block" href="<?= h($A) ?>?p=solicitudes">Tienes <?= $nuevas ?> mensaje<?= $nuevas > 1 ? 's' : '' ?> sin leer (propuestas, altas o contactos) →</a><?php endif; ?>
    <table class="list">
      <thead><tr><th></th><th>Jugador</th><th>Estado</th><th>Actualizado</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($js as $j): ?>
        <tr>
          <td><?php if ($f = foto($j, 'perfil')): ?><img class="av" src="<?= h($f) ?>" alt=""><?php endif; ?></td>
          <td><b><?= h(trim($j['nombre'] . ' ' . $j['apellido'])) ?></b><br><span class="muted"><?= h($j['club']) ?></span></td>
          <td><span class="tag <?= $j['publicado'] ? 'green' : '' ?>"><?= $j['publicado'] ? 'Publicado' : 'Borrador' ?></span><?php if ($j['busca_sponsor']): ?> <span class="tag red">Busca sponsor</span><?php endif; ?></td>
          <td class="muted"><?= $j['actualizado'] ? h(date('d/m/Y', strtotime($j['actualizado']))) : '—' ?></td>
          <td class="right"><a class="btn small" href="<?= h($A) ?>?p=editar&amp;slug=<?= h($j['slug']) ?>">Editar</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$js): ?><tr><td colspan="5" class="empty">Aún no hay jugadores.</td></tr><?php endif; ?>
      </tbody>
    </table>
    <form method="post" action="<?= h($A) ?>?p=nuevo" class="card newp"><?= csrf_field() ?>
      <h2>Añadir jugador</h2>
      <div class="g3"><label>Nombre<input name="nombre" required></label><label>Apellido<input name="apellido"></label><div class="bottom"><button class="btn">Crear ficha</button></div></div>
    </form>
    <?php admin_foot(); exit;
}

/* ---------- plantilla del panel ---------- */
function admin_head(string $title, string $active = ''): void {
    $B = base_url(); $A = $B . 'admin/';
    $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
    ?><!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#FFFFFF">
<link rel="manifest" href="<?= h($A) ?>manifest.webmanifest">
<link rel="apple-touch-icon" href="<?= h($A) ?>apple-touch-icon.png">
<link rel="icon" href="<?= h($A) ?>icon-192.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Panel PeV">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<title><?= h($title) ?> · Panel Jugadores</title>
<link rel="stylesheet" href="<?= h($A) ?>admin.css?v=<?= h(version_info()['codigo']) ?>"></head>
<body>
<?php if (is_admin()): $nav = fn($p, $t) => '<a href="' . h($A) . '?p=' . $p . '"' . ($active === $p ? ' aria-current="page"' : '') . '>' . $t . '</a>'; ?>
<header class="bar"><div class="in">
  <a class="logo" href="<?= h($A) ?>"><img src="<?= h($B) ?>assets/padelenvivo.jpg" alt="Padel en Vivo"><span>Panel</span></a>
  <nav><?= $nav('inicio', 'Jugadores') ?><?= $nav('estadisticas', 'Estadísticas') ?><?= $nav('solicitudes', 'Propuestas') ?><?= $nav('ajustes', 'Ajustes') ?><?= $nav('actualizar', 'Actualizar web') ?><a href="<?= h($A) ?>?p=salir">Salir</a></nav>
</div></header>
<?php endif; ?>
<main class="in">
<?php if ($flash): ?><div class="flash <?= h($flash[0]) ?>"><?= h($flash[1]) ?></div><?php endif;
}

function admin_foot(): void { echo "</main></body></html>"; }
