<?php
declare(strict_types=1);
require __DIR__ . '/lib/app.php';
require __DIR__ . '/lib/layout.php';

$jugadores = jugadores_all();
$hero = '';
foreach ($jugadores as $j) { if ($hero === '' && ($f = foto($j, 'portada'))) $hero = $f; }

// Opciones de filtro: solo las que usa algún jugador publicado
$usadas = ['cat' => [], 'circ' => [], 'pos' => [], 'gen' => []];
foreach ($jugadores as $j) {
    foreach ($j['categorias'] as $c) $usadas['cat'][$c] = true;
    foreach ($j['circuitos'] as $c) $usadas['circ'][$c] = true;
    $usadas['pos'][$j['posicion']] = true;
    $usadas['gen'][$j['genero']] = true;
}
$opts = function (array $lista, array $usadas): string {
    $o = '';
    foreach ($lista as $k => $v) if (isset($usadas[$k])) $o .= '<option value="' . h($k) . '">' . h($v) . '</option>';
    return $o;
};

stats_hit('buscador');
page_header('Jugadores · Padel en Vivo', 'Perfiles de jugadores de pádel con proyección que buscan patrocinador: resultados, ranking, audiencia y paquetes de patrocinio.', 'home', $hero);
?>
<section class="hero"><div class="wrap">
  <div>
    <span class="kicker" style="color:var(--lime)">Padel en Vivo · Jugadores</span>
    <h1>El talento del pádel,<br><em>listo para</em> tu marca</h1>
    <p>Perfiles profesionales de jugadores con proyección: resultados, ranking, audiencia en redes y paquetes de patrocinio, todo en un mismo sitio.</p>
    <div class="ctas"><a class="btn" href="#buscador">Ver jugadores</a><a class="btn ghost" href="precios/#alta">Soy jugador</a></div>
  </div>
  <?php if ($hero): ?><div class="hero-img" style="background-image:url('<?= h($hero) ?>')" role="img" aria-label="Jugador de pádel en un partido"></div><?php endif; ?>
</div></section>

<section id="buscador"><div class="wrap">
  <span class="kicker">Buscador</span>
  <h2>Encuentra a tu jugador</h2>
  <p class="lead">Filtra por categoría, posición o circuito y envía tu propuesta al jugador que encaje con tu marca.</p>
  <div class="filters" role="search">
    <input type="search" id="q" placeholder="Buscar por nombre, club o zona" aria-label="Buscar">
    <select id="cat" aria-label="Categoría"><option value="">Todas las categorías</option><?= $opts(CATEGORIAS, $usadas['cat']) ?></select>
    <select id="gen" aria-label="Género"><option value="">Jugadores y jugadoras</option><?= $opts(GENEROS, $usadas['gen']) ?></select>
    <select id="pos" aria-label="Posición"><option value="">Cualquier posición</option><?= $opts(['drive' => 'Drive', 'reves' => 'Revés'], $usadas['pos']) ?></select>
    <select id="circ" aria-label="Circuito"><option value="">Todos los circuitos</option><?= $opts(CIRCUITOS, $usadas['circ']) ?></select>
    <label><input type="checkbox" id="busca"> Busca sponsor</label>
  </div>
  <div class="grid" id="grid">
    <?php foreach ($jugadores as $j):
        $txt = mb_strtolower(implode(' ', [$j['nombre'], $j['apellido'], $j['nombre_completo'], $j['club'], $j['zona']]));
        $pills = array_slice($j['cifras'], 0, 2);
        $pos = ['drive' => 'Drive', 'reves' => 'Revés'][$j['posicion']] ?? '';
        $meta = array_filter([$j['edad'] !== '' ? $j['edad'] . ' años' : '', $pos, $j['club']]);
    ?>
    <a class="pcard" href="<?= h($j['slug']) ?>/" data-text="<?= h($txt) ?>" data-cat="<?= h(implode(' ', $j['categorias'])) ?>" data-gen="<?= h($j['genero']) ?>" data-pos="<?= h($j['posicion']) ?>" data-circ="<?= h(implode(' ', $j['circuitos'])) ?>" data-busca="<?= $j['busca_sponsor'] ? '1' : '0' ?>">
      <div class="ph" style="background-image:url('<?= h(foto($j, 'perfil')) ?>')"><?php if ($j['busca_sponsor']): ?><span class="tag">Busca sponsor</span><?php endif; ?></div>
      <div class="bd">
        <h3><?= h(trim($j['nombre'] . ' ' . $j['apellido'])) ?></h3>
        <div class="meta"><?= h(implode(' · ', $meta)) ?></div>
        <div class="pills">
          <?php foreach ($pills as $i => $c): ?><span class="pill<?= $i === 0 ? ' red' : '' ?>"><?= h($c['valor'] . ' ' . $c['texto']) ?></span><?php endforeach; ?>
          <?php if ($j['seguidores'] !== ''): ?><span class="pill"><?= h(num($j['seguidores'])) ?> seguidores</span><?php endif; ?>
        </div>
      </div>
    </a>
    <?php endforeach; ?>
    <a class="pcard empty" href="precios/#alta" data-always="1">
      <div><b>Tu perfil aquí</b>¿Eres jugador o jugadora y buscas sponsor? Crea tu perfil y aparece en el buscador.</div>
    </a>
  </div>
  <p class="noresults" id="noresults">No hay jugadores con esos filtros todavía.</p>
</div></section>

<section id="marcas" style="background:#fff;border-top:1px solid var(--line);border-bottom:1px solid var(--line)"><div class="wrap">
  <span class="kicker">Para marcas</span>
  <h2>Patrocinar a un jugador, sin complicaciones</h2>
  <p class="lead">Desde una tienda de barrio hasta una marca de palas: encuentra un jugador que encaje con tu público y empieza a colaborar.</p>
  <div class="cols3">
    <div class="card"><div class="step">1</div><h3>Elige</h3><p>Compara jugadores por resultados, ranking, audiencia y zona. Cada perfil incluye paquetes de patrocinio claros.</p></div>
    <div class="card"><div class="step">2</div><h3>Contacta</h3><p>Envía tu propuesta desde el perfil del jugador. Padel en Vivo la recibe, la traslada al jugador y os pone en contacto.</p></div>
    <div class="card"><div class="step">3</div><h3>Mide</h3><p>Recibe informes de visibilidad: torneos, publicaciones y apariciones en los contenidos de Padel en Vivo.</p></div>
  </div>
</div></section>

<section><div class="wrap">
  <span class="kicker">Para jugadores</span>
  <h2>Tu carrera, presentada como un profesional</h2>
  <div class="cols3">
    <div class="card"><h3>Perfil público</h3><p>Una página propia con tus resultados, ranking, fotos, redes y sponsors, lista para compartir por WhatsApp o email.</p></div>
    <div class="card"><h3>Dossier en PDF</h3><p>Tu dossier de patrocinio con diseño profesional, para enviar a cualquier marca.</p></div>
    <div class="card"><h3>Visibilidad en Padel en Vivo</h3><p>Entrevistas, reels y cobertura de tus torneos en un medio especializado en pádel.</p></div>
  </div>
</div></section>

<section class="band" style="padding:48px 0"><div class="wrap">
  <h2>¿Quieres aparecer aquí?</h2>
  <a class="btn light" href="precios/#alta">Crear mi perfil</a>
</div></section>

<script>
(function(){
  var ids=['q','cat','gen','pos','circ','busca'],el={};
  ids.forEach(function(i){el[i]=document.getElementById(i);});
  var cards=[].slice.call(document.querySelectorAll('#grid .pcard')),none=document.getElementById('noresults');
  function norm(s){return (s||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');}
  function has(list,v){return (' '+list+' ').indexOf(' '+v+' ')>-1;}
  function run(){
    var n=0;
    cards.forEach(function(c){
      if(c.dataset.always)return;
      var ok=(!el.q.value||norm(c.dataset.text).indexOf(norm(el.q.value))>-1)
        &&(!el.cat.value||has(c.dataset.cat,el.cat.value))
        &&(!el.gen.value||c.dataset.gen===el.gen.value)
        &&(!el.pos.value||c.dataset.pos===el.pos.value)
        &&(!el.circ.value||has(c.dataset.circ,el.circ.value))
        &&(!el.busca.checked||c.dataset.busca==='1');
      c.style.display=ok?'':'none'; if(ok)n++;
    });
    none.style.display=n?'none':'block';
  }
  ids.forEach(function(i){el[i].addEventListener('input',run);el[i].addEventListener('change',run);});
})();
</script>
<?php page_footer();
