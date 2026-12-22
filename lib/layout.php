<?php
declare(strict_types=1);
require_once __DIR__ . '/stats.php';

function page_header(string $title, string $desc, string $active = '', string $og_img = ''): void {
    $b = base_url();
    $nav = function (string $href, string $txt, string $key) use ($b, $active) {
        return '<a href="' . h($b . $href) . '"' . ($key === $active ? ' aria-current="page"' : '') . '>' . h($txt) . '</a>';
    };
    ?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?></title>
<meta name="description" content="<?= h($desc) ?>">
<meta property="og:title" content="<?= h($title) ?>">
<meta property="og:description" content="<?= h($desc) ?>">
<?php if ($og_img): ?><meta property="og:image" content="<?= h($og_img) ?>"><?php endif; ?>
<link rel="stylesheet" href="<?= h($b) ?>assets/style.css?v=<?= h(version_info()['codigo']) ?>">
</head>
<body>
<header class="top"><div class="wrap">
  <a class="brand" href="<?= h($b) ?>"><img src="<?= h($b) ?>assets/padelenvivo.jpg" alt="Padel en Vivo"><span>Jugadores</span></a>
  <nav class="nav">
    <?= $nav('#buscador', 'Jugadores', 'home') ?>
    <?= $nav('#marcas', 'Para marcas', '') ?>
    <?= $nav('precios/', 'Precios', 'precios') ?>
    <a class="btn" href="<?= h($b) ?>precios/#alta">Crear mi perfil</a>
  </nav>
</div></header>
<?php
}

function page_footer(): void {
    $b = base_url(); ?>
<footer><div class="wrap">
  <div>© <?= date('Y') ?> Padel en Vivo · Talento del pádel, conectado con las marcas</div>
  <div><a href="/">Inicio</a><a href="<?= h($b) ?>aviso-legal/">Aviso legal</a><a href="<?= h($b) ?>privacidad/">Privacidad</a><a href="<?= h($b) ?>cookies/">Cookies</a></div>
</div></footer>
<script src="<?= h($b) ?>assets/forms.js?v=<?= h(version_info()['codigo']) ?>"></script>
</body>
</html>
<?php
}

/** Campos ocultos antispam comunes a los formularios públicos. */
function antispam_fields(): string {
    return '<input type="hidden" name="t" value=""><div class="hp" aria-hidden="true"><label>No rellenar<input name="web" tabindex="-1" autocomplete="off"></label></div>';
}

function not_found(): void {
    http_response_code(404);
    page_header('Jugador no encontrado · Padel en Vivo', 'Este perfil no existe o ya no está publicado.');
    echo '<section><div class="wrap"><span class="kicker">Error 404</span><h2>Este perfil no está disponible</h2><p class="lead">Puede que el jugador ya no esté publicado.</p><p style="margin-top:24px"><a class="btn" href="' . h(base_url()) . '">Ver todos los jugadores</a></p></div></section>';
    page_footer();
    exit;
}
