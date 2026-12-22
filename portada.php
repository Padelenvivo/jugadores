<?php
/**
 * Portada de padelenvivo.com. Se sirve en la raíz del dominio con una regla en
 * public_html/.htaccess (ver INSTALAR.md). Los jugadores salen del mismo panel.
 */
declare(strict_types=1);
require __DIR__ . '/lib/app.php';
require __DIR__ . '/lib/layout.php';

$b = base_url();
$v = h(version_info()['codigo']);
$jugadores = jugadores_all(true);
$destacados = array_slice($jugadores, 0, 3);
$hero = $destacados ? foto($destacados[0], 'portada') : '';
if ($hero === '') $hero = $b . 'assets/portada/saque.jpg';
$total = count($jugadores);
stats_hit('portada');
$host = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'www.padelenvivo.com');
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Padel en Vivo · Jugadores, patrocinios y streaming de pádel en Mallorca</title>
<meta name="description" content="Conectamos marcas con jugadores de pádel con proyección y retransmitimos torneos en directo. Fichas de jugadores, patrocinios, streaming, vídeo y fotografía deportiva en Mallorca.">
<meta property="og:title" content="Padel en Vivo · Talento del pádel, en directo">
<meta property="og:description" content="Jugadores que buscan patrocinador, streaming de torneos, vídeo y fotografía de pádel.">
<meta property="og:image" content="<?= h(str_starts_with($hero, 'http') ? $hero : $host . $hero) ?>">
<link rel="icon" href="<?= h($b) ?>assets/favicon.png">
<link rel="stylesheet" href="<?= h($b) ?>assets/style.css?v=<?= $v ?>">
<link rel="stylesheet" href="<?= h($b) ?>assets/portada.css?v=<?= $v ?>">
</head>
<body class="home">

<header class="top"><div class="wrap">
  <a class="brand" href="/"><img src="<?= h($b) ?>assets/padelenvivo.jpg" alt="Padel en Vivo"></a>
  <nav class="nav">
    <a href="<?= h($b) ?>">Jugadores</a>
    <a href="#marcas">Marcas</a>
    <a href="#servicios">Servicios</a>
    <a href="#contacto">Contacto</a>
    <a class="btn" href="<?= h($b) ?>">Ver jugadores</a>
  </nav>
</div></header>

<section class="hh">
  <div class="hh-img" style="background-image:url('<?= h($hero) ?>')" role="img" aria-label="Jugador de pádel en competición"></div>
  <div class="wrap">
    <div class="hh-txt">
      <span class="status">En directo desde Mallorca</span>
      <h1>Apuesta<br>por los que<br><em>vienen.</em></h1>
      <p>Jugadores de pádel con proyección que buscan patrocinador. Te los presentamos, gestionamos el acuerdo y lo contamos en directo.</p>
      <div class="ctas">
        <a class="btn" href="<?= h($b) ?>">Ver jugadores</a>
        <a class="btn ghost" href="#marcas">Quiero patrocinar</a>
      </div>
    </div>
  </div>
</section>

<div class="ticker" aria-hidden="true"><div class="ticker-in">
  <?php for ($i = 0; $i < 2; $i++): ?><span>Jugadores</span><span>Patrocinios</span><span>Streaming</span><span>Vídeo</span><span>Fotografía</span><span>Mallorca</span><?php endfor; ?>
</div></div>

<section id="jugadores"><div class="wrap">
  <div class="sec-head">
    <div><span class="kicker">Jugadores</span><h2>Buscan patrocinador</h2>
    <p class="lead">Fichas con resultados, ranking y audiencia real en redes. Elige con datos y envía tu propuesta en un minuto.</p></div>
    <a class="more" href="<?= h($b) ?>">Ver <?= $total > 3 ? 'los ' . $total . ' jugadores' : 'el buscador' ?> →</a>
  </div>
  <div class="grid feat">
    <?php foreach ($destacados as $j):
        $pills = array_slice($j['cifras'], 0, 2);
        $pos = POSICIONES[$j['posicion']] ?? '';
        $pos = preg_replace('/\s*\(.*\)$/', '', $pos);
        $meta = array_filter([$j['edad'] !== '' ? $j['edad'] . ' años' : '', $pos, $j['club']]); ?>
    <a class="pcard" href="<?= h($b . $j['slug']) ?>/">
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
    <a class="pcard empty" href="<?= h($b) ?>precios/#alta">
      <div><b>Tu perfil aquí</b>¿Juegas y buscas sponsor? Crea tu ficha y aparece delante de las marcas.</div>
    </a>
    <?php if (count($destacados) < 2): ?>
    <a class="pcard empty" href="#contacto" data-interes="Soy jugador y busco patrocinador">
      <div><b>¿Conoces a una promesa?</b>Jugadores, padres, entrenadores o clubs: cuéntanos quién viene pisando fuerte.</div>
    </a>
    <?php endif; ?>
  </div>
</div></section>

<section id="marcas" class="two"><div class="wrap">
  <div class="path dark">
    <span class="kicker">Para marcas</span>
    <h2>Patrocina a quien está subiendo</h2>
    <ul>
      <li>Jugadores con resultados, ranking y audiencia comprobables.</li>
      <li>Paquetes claros: equipación, redes, eventos y contenidos.</li>
      <li>Nosotros gestionamos el contacto y el acuerdo.</li>
      <li>Tu marca también en nuestros directos y vídeos.</li>
    </ul>
    <div class="ctas"><a class="btn" href="<?= h($b) ?>">Elegir jugador</a><a class="btn ghost" href="#contacto" data-interes="Quiero patrocinar a un jugador">Hablar con nosotros</a></div>
  </div>
  <div class="path red">
    <span class="kicker">Para jugadores</span>
    <h2>Consigue tu patrocinador</h2>
    <ul>
      <li>Ficha profesional con tus resultados y tu evolución.</li>
      <li>Dossier listo para enviar a cualquier marca.</li>
      <li>Te presentamos a marcas que encajan contigo.</li>
      <li>Tus datos de contacto nunca se publican.</li>
    </ul>
    <div class="ctas"><a class="btn light" href="<?= h($b) ?>precios/#alta">Crear mi perfil</a><a class="btn ghost" href="<?= h($b) ?>precios/">Ver precios</a></div>
  </div>
</div></section>

<section class="how"><div class="wrap">
  <span class="kicker">Cómo funciona</span>
  <h2>Del perfil al acuerdo, en tres pasos</h2>
  <div class="cols3">
    <div class="card"><div class="step">1</div><h3>Elige</h3><p>Compara jugadores por resultados, ranking, audiencia y zona.</p></div>
    <div class="card"><div class="step">2</div><h3>Propón</h3><p>Envía tu propuesta desde la ficha. La recibimos y la trasladamos al jugador.</p></div>
    <div class="card"><div class="step">3</div><h3>Juega en equipo</h3><p>Cerramos el acuerdo y lo contamos: torneos, redes y contenidos de Padel en Vivo.</p></div>
  </div>
</div></section>

<section id="servicios" class="svc"><div class="wrap">
  <div class="sec-head">
    <div><span class="kicker">Producción</span><h2>Lo contamos en directo</h2>
    <p class="lead">Retransmitimos torneos, grabamos vídeos para clubs y marcas y hacemos fotografía deportiva de pádel.</p></div>
  </div>
  <div class="tiles">
    <a class="tile big" href="#contacto" data-interes="Streaming de un torneo" style="background-image:url('<?= h($b) ?>assets/portada/streaming.jpg')">
      <div><span class="pill live">Live</span><h3>Streaming de torneos</h3><p>Directo con marcador y comentarios, con la tecnología de Rackety TV.</p><b>Pedir presupuesto →</b></div>
    </a>
    <a class="tile" href="#contacto" data-interes="Vídeo para club o marca" style="background-image:url('<?= h($b) ?>assets/portada/video.jpg')">
      <div><h3>Vídeo y spots</h3><p>Vídeos corporativos y spots para clubs y marcas.</p><b>Pedir presupuesto →</b></div>
    </a>
    <a class="tile" href="#contacto" data-interes="Fotografía deportiva" style="background-image:url('<?= h($b) ?>assets/portada/foto.jpg')">
      <div><h3>Fotografía deportiva</h3><p>Torneos, jugadores e instalaciones, listas para redes.</p><b>Pedir presupuesto →</b></div>
    </a>
  </div>
</div></section>

<section class="band"><div class="wrap">
  <h2>¿Organizas un torneo?<br>Lo ponemos en directo.</h2>
  <a class="btn light" href="#contacto" data-interes="Streaming de un torneo">Pedir presupuesto</a>
</div></section>

<section id="contacto" class="contact"><div class="wrap cgrid">
  <div>
    <span class="kicker" style="color:var(--lime)">Contacto</span>
    <h2>Hablemos</h2>
    <p class="lead" style="color:#C3C8D1">Cuéntanos qué necesitas y te respondemos lo antes posible.</p>
    <ul class="cinfo">
      <li>Palma de Mallorca · Illes Balears</li>
      <li>Patrocinios, streaming, vídeo y fotografía</li>
      <li><a href="https://www.facebook.com/mallorcapadelenvivo/" target="_blank" rel="noopener">Facebook</a></li>
    </ul>
  </div>
  <div>
    <form class="alta dark" id="contactForm" data-endpoint="<?= h($b) ?>enviar.php" data-notice="contactOk">
      <input type="hidden" name="form" value="contacto"><?= antispam_fields() ?>
      <label>Nombre<input name="nombre" required autocomplete="name"></label>
      <label>Email<input type="email" name="email" required autocomplete="email"></label>
      <label>Teléfono<input type="tel" name="tel" autocomplete="tel"></label>
      <label>¿Qué necesitas?<select name="interes" id="interes">
        <option>Quiero patrocinar a un jugador</option>
        <option>Soy jugador y busco patrocinador</option>
        <option>Streaming de un torneo</option>
        <option>Vídeo para club o marca</option>
        <option>Fotografía deportiva</option>
        <option>Otra cosa</option>
      </select></label>
      <label class="full">Mensaje<textarea name="msg" rows="4" placeholder="Fechas, lugar, qué tienes en mente…"></textarea></label>
      <label class="full check"><input type="checkbox" required> He leído y acepto la <a href="<?= h($b) ?>privacidad/" target="_blank">política de privacidad</a>.</label>
      <p class="full rgpd">Responsable: Padel en Vivo. Finalidad: responder a tu consulta. Derechos: acceso, rectificación, supresión y otros, como se explica en la política de privacidad.</p>
      <div class="full"><button class="btn" type="submit">Enviar</button></div>
    </form>
    <div class="notice" id="contactOk" role="status"></div>
  </div>
</div></section>

<footer><div class="wrap">
  <div>© <?= date('Y') ?> Padel en Vivo · Palma de Mallorca</div>
  <div><a href="<?= h($b) ?>">Jugadores</a><a href="<?= h($b) ?>precios/">Precios</a><a href="<?= h($b) ?>aviso-legal/">Aviso legal</a><a href="<?= h($b) ?>privacidad/">Privacidad</a><a href="<?= h($b) ?>cookies/">Cookies</a></div>
</div></footer>

<script src="<?= h($b) ?>assets/forms.js?v=<?= $v ?>"></script>
<script>
(function(){
  var sel=document.getElementById('interes');
  [].forEach.call(document.querySelectorAll('[data-interes]'),function(a){
    a.addEventListener('click',function(){sel.value=a.dataset.interes;});
  });
})();
</script>
</body>
</html>
