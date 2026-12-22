<?php
declare(strict_types=1);
require __DIR__ . '/lib/app.php';
require __DIR__ . '/lib/layout.php';

$j = jugador_load((string)($_GET['slug'] ?? ''));
$preview = $j && !$j['publicado'] && is_admin();
if (!$j || (!$j['publicado'] && !$preview)) not_found();
if (!$preview) stats_hit('jugador:' . $j['slug']);

$b = base_url();
$nombre = trim($j['nombre'] . ' ' . $j['apellido']);
$pos = POSICIONES[$j['posicion']] ?? '';
$r = $j['ranking'];
$rd = (int)preg_replace('/\D/', '', (string)$r['desde']);
$rh = (int)preg_replace('/\D/', '', (string)$r['hasta']);
$hay_ranking = $rd > 0 && $rh > 0;

$galeria = array_values(array_filter($j['fotos'], fn($f) => !empty($f['galeria'])));
$creditos = array_unique(array_filter(array_map(fn($f) => trim($f['credito'] ?? ''), $galeria)));
$hay_redes = $j['instagram'] !== '' || $j['seguidores'] !== '' || $j['alcance'] !== '';
$paquetes = array_values(array_filter($j['paquetes'], fn($p) => trim($p['nombre'] ?? '') !== ''));

$desc = $nombre . ($j['edad'] !== '' ? ', ' . $j['edad'] . ' años' : '') . '. ' . str_replace("\n", ' · ', $j['subtitulo']) . '. Perfil, resultados y patrocinio ' . $j['temporada'] . '.';
page_header($nombre . ' · Jugador de pádel · Padel en Vivo', $desc, '', foto($j, 'portada'));
?>
<?php if ($preview): ?><div style="background:var(--lime);text-align:center;padding:10px;font-weight:700">Vista previa: este perfil todavía no está publicado. <a href="<?= h($b) ?>admin/?p=editar&amp;slug=<?= h($j['slug']) ?>">Volver al panel</a></div><?php endif; ?>

<section class="phero"><div class="wrap">
  <div class="txt">
    <?php if ($j['busca_sponsor']): ?><span class="status">Busca patrocinador para <?= h($j['temporada']) ?></span><?php endif; ?>
    <h1><?= h($j['nombre']) ?><br><span><?= h($j['apellido']) ?></span></h1>
    <?php if ($j['subtitulo'] !== ''): ?><p class="sub"><?= nl($j['subtitulo']) ?></p><?php endif; ?>
    <div class="ctas">
      <a class="btn" href="#contacto">Patrocinar a <?= h($j['nombre']) ?></a>
      <a class="btn ghost" href="#contacto" data-pack="Dossier completo">Pedir dossier completo</a>
    </div>
  </div>
  <div class="img" style="background-image:url('<?= h(foto($j, 'portada')) ?>')" role="img" aria-label="<?= h($nombre) ?> jugando"></div>
</div></section>

<?php if ($j['cifras']): ?>
<section><div class="wrap">
  <div class="stats">
    <?php foreach (array_slice($j['cifras'], 0, 4) as $c): ?><div class="stat"><b><?= h($c['valor']) ?></b><span><?= h($c['texto']) ?></span></div><?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<section style="padding-top:<?= $j['cifras'] ? '0' : '72px' ?>"><div class="wrap split">
  <div class="photo" style="background-image:url('<?= h(foto($j, 'perfil')) ?>')" role="img" aria-label="Retrato de <?= h($nombre) ?>"></div>
  <div>
    <span class="kicker">Perfil</span>
    <h2><?= h($j['titulo_perfil'] !== '' ? $j['titulo_perfil'] : 'Conoce a ' . $j['nombre']) ?></h2>
    <?php if ($j['bio'] !== ''): ?><p class="lead"><?= nl($j['bio']) ?></p><?php endif; ?>
    <dl class="ficha">
      <?php if ($j['club'] !== ''): ?><div><dt>Club</dt><dd><?= h($j['club']) ?></dd></div><?php endif; ?>
      <?php if ($pos): ?><div><dt>Posición</dt><dd><?= h($pos) ?></dd></div><?php endif; ?>
      <?php if ($j['entrenadores'] !== ''): ?><div><dt>Entrenadores</dt><dd><?= nl($j['entrenadores']) ?></dd></div><?php endif; ?>
      <?php if ($j['categoria_texto'] !== ''): ?><div><dt>Categoría</dt><dd><?= h($j['categoria_texto']) ?></dd></div><?php endif; ?>
      <?php if ($j['edad'] !== ''): ?><div><dt>Edad</dt><dd><?= h($j['edad']) ?> años</dd></div><?php endif; ?>
      <?php if ($j['zona'] !== ''): ?><div><dt>Zona</dt><dd><?= h($j['zona']) ?></dd></div><?php endif; ?>
    </dl>
  </div>
</div></section>

<?php if ($hay_ranking):
    $sube = $rd - $rh;
    // Puntos del gráfico: una curva del ranking inicial al final (más arriba = mejor posición)
?>
<section style="background:#fff;border-top:1px solid var(--line);border-bottom:1px solid var(--line)"><div class="wrap">
  <span class="kicker">Evolución</span>
  <h2><?= h($r['titulo'] !== '' ? $r['titulo'] : 'Evolución en el ranking') ?></h2>
  <?php if ($sube > 0): ?><p class="lead">Ha subido <?= h(number_format($sube, 0, ',', '.')) ?> posiciones en el ranking <?= h($r['nombre']) ?><?= $r['desde_fecha'] && $r['hasta_fecha'] ? ' entre ' . h(mb_strtolower($r['desde_fecha'])) . ' y ' . h(mb_strtolower($r['hasta_fecha'])) : '' ?>.</p><?php endif; ?>
  <div class="chart">
    <svg viewBox="0 0 800 260" role="img" aria-label="Ranking <?= h($r['nombre']) ?>: del puesto <?= h(num((string)$rd)) ?> al <?= h(num((string)$rh)) ?>">
      <line x1="60" y1="220" x2="760" y2="220" stroke="#E7E5E1" stroke-width="2"/>
      <?php if ($sube >= 0): ?>
      <path d="M80 200 C 320 190, 520 110, 720 50" fill="none" stroke="#D20032" stroke-width="5" stroke-linecap="round"/>
      <circle cx="80" cy="200" r="9" fill="#fff" stroke="#B8BCC3" stroke-width="4"/><circle cx="720" cy="50" r="11" fill="#D20032"/>
      <text x="80" y="175" text-anchor="middle" font-size="26" font-weight="800" fill="#9AA0A8"><?= h(num((string)$rd)) ?></text>
      <text x="700" y="40" text-anchor="end" font-size="40" font-weight="900" fill="#15171B"><?= h(num((string)$rh)) ?></text>
      <?php else: ?>
      <path d="M80 60 C 320 70, 520 150, 720 200" fill="none" stroke="#9AA0A8" stroke-width="5" stroke-linecap="round"/>
      <circle cx="80" cy="60" r="9" fill="#fff" stroke="#B8BCC3" stroke-width="4"/><circle cx="720" cy="200" r="11" fill="#15171B"/>
      <text x="80" y="40" text-anchor="middle" font-size="26" font-weight="800" fill="#9AA0A8"><?= h(num((string)$rd)) ?></text>
      <text x="700" y="185" text-anchor="end" font-size="40" font-weight="900" fill="#15171B"><?= h(num((string)$rh)) ?></text>
      <?php endif; ?>
      <text x="80" y="250" text-anchor="middle" font-size="15" fill="#6B7079"><?= h($r['desde_fecha']) ?></text>
      <text x="720" y="250" text-anchor="middle" font-size="15" fill="#6B7079"><?= h($r['hasta_fecha']) ?></text>
    </svg>
  </div>
</div></section>
<?php endif; ?>

<?php if ($j['resultados'] || $galeria): ?>
<section><div class="wrap">
  <span class="kicker">Resultados</span>
  <h2><?= h($j['resultados_titulo']) ?></h2>
  <?php if ($j['resultados']): ?>
  <ul class="res">
    <?php foreach ($j['resultados'] as $x): ?><li><span class="lvl"><?= h($x['nivel']) ?></span><b><?= h($x['resultado']) ?></b><span class="where"><?= h($x['lugar']) ?></span></li><?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <?php if ($galeria): ?>
  <div class="gallery">
    <?php foreach ($galeria as $g):
        $p = media_path($j['slug'], $g['archivo']);
        $sz = is_file($p) ? @getimagesize($p) : false;
        $wide = $sz && $sz[0] > $sz[1];
        $u = media_url($j['slug'], $g['archivo']); ?>
    <a<?= $wide ? ' class="wide"' : '' ?> href="<?= h($u) ?>" style="background-image:url('<?= h($u) ?>')" aria-label="Foto de <?= h($nombre) ?>"></a>
    <?php endforeach; ?>
  </div>
  <?php if ($creditos): ?><p class="credit">Fotos: <?= h(implode(' · ', $creditos)) ?>.</p><?php endif; ?>
  <?php endif; ?>
</div></section>
<?php endif; ?>

<?php if ($hay_redes): ?>
<section style="background:#fff;border-top:1px solid var(--line);border-bottom:1px solid var(--line)"><div class="wrap split">
  <div>
    <span class="kicker">Redes y audiencia</span>
    <h2>Su comunidad en redes</h2>
    <?php if ($j['redes_texto'] !== ''): ?><p class="lead"><?= nl($j['redes_texto']) ?></p><?php endif; ?>
    <div class="stats" style="grid-template-columns:repeat(2,1fr)">
      <?php if ($j['seguidores'] !== ''): ?><div class="stat"><b><?= h(num($j['seguidores'])) ?></b><span>Seguidores en Instagram</span></div><?php endif; ?>
      <?php if ($j['alcance'] !== ''): ?><div class="stat"><b><?= h(num($j['alcance'])) ?></b><span>Alcance medio por publicación</span></div><?php endif; ?>
      <?php if ($j['visualizaciones'] !== ''): ?><div class="stat"><b><?= h(num($j['visualizaciones'])) ?></b><span>Visualizaciones en 30 días</span></div><?php endif; ?>
    </div>
    <?php if ($j['paises'] !== ''): ?><p style="margin-top:20px;font-weight:600">Audiencia de <?= h($j['paises']) ?>.</p><?php endif; ?>
    <?php if ($j['instagram'] !== ''): $ig = ltrim($j['instagram'], '@'); ?>
    <p style="margin-top:16px"><a class="btn ghost" href="https://www.instagram.com/<?= h(rawurlencode($ig)) ?>/" target="_blank" rel="noopener">Ver Instagram @<?= h($ig) ?></a></p>
    <?php endif; ?>
  </div>
  <?php if (foto($j, 'redes')): ?><div class="photo" style="background-image:url('<?= h(foto($j, 'redes')) ?>')" role="img" aria-label="<?= h($nombre) ?> en un torneo"></div><?php endif; ?>
</div></section>
<?php endif; ?>

<?php if ($j['sponsors']): ?>
<section><div class="wrap">
  <span class="kicker">Patrocinadores actuales</span>
  <h2>Marcas que ya confían en <?= h($j['nombre']) ?></h2>
  <div class="logos">
    <?php foreach ($j['sponsors'] as $s): ?>
    <div class="logo<?= !empty($s['oscuro']) ? ' dark' : '' ?>">
      <?php if (!empty($s['logo'])): ?><img src="<?= h(media_url($j['slug'], $s['logo'])) ?>" alt="<?= h($s['nombre']) ?>"><?php else: ?><strong style="font-size:20px;text-transform:uppercase"><?= h($s['nombre']) ?></strong><?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<?php if ($paquetes): ?>
<section style="background:#fff;border-top:1px solid var(--line)"><div class="wrap">
  <span class="kicker">Patrocinio <?= h($j['temporada']) ?></span>
  <h2>Formas de colaborar con <?= h($j['nombre']) ?></h2>
  <div class="packs">
    <?php foreach ($paquetes as $i => $p): ?>
    <div class="pack<?= $i === 0 ? ' main' : '' ?>"><span class="tier">Nivel <?= $i + 1 ?></span><h3><?= h($p['nombre']) ?></h3>
      <ul><?php foreach ($p['items'] as $it): ?><li><?= h($it) ?></li><?php endforeach; ?></ul>
      <div class="price"><?= h($p['precio']) ?><?php if (($p['nota'] ?? '') !== ''): ?><small><?= h($p['nota']) ?></small><?php endif; ?></div>
      <a class="btn<?= $i === 0 ? '' : ' ghost' ?>" href="#contacto" data-pack="<?= h($p['nombre']) ?>">Me interesa</a></div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<section class="contact" id="contacto"><div class="wrap" style="max-width:860px">
  <span class="kicker" style="color:var(--lime)">Contacto</span>
  <h2>¿Crecemos juntos en <?= h($j['temporada']) ?>?</h2>
  <p class="lead" style="color:#C3C8D1">Envía tu propuesta de patrocinio. Padel en Vivo la recibe y se la hace llegar a <?= h($j['nombre']) ?>.</p>
  <form class="alta dark" id="propForm" data-endpoint="<?= h($b) ?>enviar.php" data-notice="propOk">
    <input type="hidden" name="form" value="propuesta"><input type="hidden" name="jugador" value="<?= h($j['slug']) ?>"><?= antispam_fields() ?>
    <label>Nombre y apellidos<input name="nombre" required autocomplete="name"></label>
    <label>Empresa o marca<input name="empresa" required autocomplete="organization"></label>
    <label>Email<input type="email" name="email" required autocomplete="email"></label>
    <label>Teléfono<input type="tel" name="tel" autocomplete="tel"></label>
    <label class="full">Me interesa<select name="pack" id="pack">
      <?php foreach ($paquetes as $p): ?><option><?= h($p['nombre']) ?></option><?php endforeach; ?>
      <option>Dossier completo</option><option>Otra propuesta</option>
    </select></label>
    <label class="full">Tu propuesta<textarea name="msg" rows="4" placeholder="Cuéntanos qué te gustaría hacer con <?= h($j['nombre']) ?>: tipo de colaboración, duración, presupuesto orientativo…"></textarea></label>
    <label class="full check"><input type="checkbox" required> He leído y acepto la <a href="<?= h($b) ?>privacidad/" target="_blank">política de privacidad</a>.</label>
    <p class="full rgpd">Responsable: Padel en Vivo. Finalidad: gestionar tu propuesta y trasladarla al jugador o a sus tutores. Derechos: acceso, rectificación, supresión y otros, como se explica en la política de privacidad.</p>
    <div class="full"><button class="btn" type="submit">Enviar propuesta</button></div>
  </form>
  <div class="notice" id="propOk" role="status"></div>
</div></section>

<script>
(function(){
  var sel=document.getElementById('pack');
  [].forEach.call(document.querySelectorAll('[data-pack]'),function(a){
    a.addEventListener('click',function(){sel.value=a.dataset.pack;});
  });
})();
</script>
<?php page_footer();
