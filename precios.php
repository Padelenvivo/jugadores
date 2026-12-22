<?php
declare(strict_types=1);
require __DIR__ . '/lib/app.php';
require __DIR__ . '/lib/layout.php';
$b = base_url();
stats_hit('precios');
page_header('Precios · Jugadores · Padel en Vivo', 'Planes para jugadores de pádel que buscan sponsor, para marcas y para clubes.', 'precios');
?>
<section style="padding-bottom:30px"><div class="wrap">
  <span class="kicker">Precios</span>
  <h2>Planes para jugadores, marcas y clubes</h2>
  <p class="lead">Empieza gratis y mejora cuando lo necesites. Sin permanencia.</p>
  <div class="tabs" role="tablist">
    <button role="tab" aria-selected="true" data-tab="t-jug">Jugadores</button>
    <button role="tab" aria-selected="false" data-tab="t-mar">Marcas</button>
    <button role="tab" aria-selected="false" data-tab="t-club">Clubes</button>
  </div>
</div></section>

<section style="padding-top:0"><div class="wrap">
  <div class="tabpanel" id="t-jug">
    <div class="packs">
      <div class="pack"><span class="tier">Básico</span><h3>Perfil</h3>
        <ul><li>Página pública con tu ficha, resultados y redes</li><li>Aparición en el buscador de marcas</li><li>Formulario para que las marcas te envíen propuestas</li></ul>
        <div class="price">9 €/mes<small>o 90 €/año</small></div><a class="btn ghost" href="#alta">Empezar</a></div>
      <div class="pack main"><span class="tier">Recomendado</span><h3>Perfil Pro</h3>
        <ul><li>Todo lo del plan Perfil</li><li>Dossier de patrocinio en PDF siempre actualizado</li><li>Perfil destacado en el buscador</li><li>Un reel o entrevista al año en Padel en Vivo</li><li>Actualización de resultados y métricas cada mes</li></ul>
        <div class="price">15 €/mes<small>o 150 €/año</small></div><a class="btn" href="#alta">Empezar</a></div>
      <div class="pack"><span class="tier">Pago único</span><h3>Dossier a medida</h3>
        <ul><li>Dossier de patrocinio profesional, como el de Toni Villena</li><li>Revisión de paquetes y precios contigo</li><li>PDF listo para enviar a marcas</li></ul>
        <div class="price">149 €<small>Pago único</small></div><a class="btn ghost" href="#alta">Pedir dossier</a></div>
    </div>
  </div>
  <div class="tabpanel" id="t-mar" hidden>
    <div class="packs">
      <div class="pack"><span class="tier">Gratis</span><h3>Buscador</h3>
        <ul><li>Acceso a todos los perfiles</li><li>Envío de propuestas a cualquier jugador</li><li>Dossier completo bajo petición</li></ul>
        <div class="price">0 €</div><a class="btn ghost" href="<?= h($b) ?>#buscador">Ver jugadores</a></div>
      <div class="pack main"><span class="tier">Llave en mano</span><h3>Gestión de patrocinio</h3>
        <ul><li>Te proponemos jugadores según tu público y presupuesto</li><li>Negociamos y preparamos el acuerdo</li><li>Seguimiento durante la temporada</li><li>Informe de visibilidad al final de la temporada</li></ul>
        <div class="price">15 %<small>Sobre el importe del acuerdo</small></div><a class="btn" href="#alta">Hablemos</a></div>
      <div class="pack"><span class="tier">Visibilidad</span><h3>Pack Padel en Vivo</h3>
        <ul><li>Tu marca en los contenidos del jugador en Padel en Vivo</li><li>Reels y entrevistas patrocinados</li><li>Presencia en las retransmisiones</li></ul>
        <div class="price">A consultar</div><a class="btn ghost" href="#alta">Pedir información</a></div>
    </div>
  </div>
  <div class="tabpanel" id="t-club" hidden>
    <div class="packs">
      <div class="pack main"><span class="tier">Cantera</span><h3>Pack club</h3>
        <ul><li>Perfil Pro para los jugadores de tu escuela de competición</li><li>Página del club con todos sus jugadores</li><li>Ayuda a buscar sponsors para el equipo</li></ul>
        <div class="price">A consultar<small>Según número de jugadores</small></div><a class="btn" href="#alta">Pedir información</a></div>
    </div>
  </div>
</div></section>

<section id="alta" style="background:#fff;border-top:1px solid var(--line)"><div class="wrap" style="max-width:820px">
  <span class="kicker">Alta</span>
  <h2>Crea tu perfil o pide información</h2>
  <p class="lead">Déjanos tus datos y te contactamos para preparar tu perfil.</p>
  <form class="alta" id="altaForm" data-endpoint="<?= h($b) ?>enviar.php" data-notice="ok">
    <input type="hidden" name="form" value="alta"><?= antispam_fields() ?>
    <label>Soy<select name="tipo" required><option>Jugador/a</option><option>Padre, madre o tutor de un jugador menor</option><option>Marca</option><option>Club</option></select></label>
    <label>Nombre y apellidos<input name="nombre" required autocomplete="name"></label>
    <label>Email<input type="email" name="email" required autocomplete="email"></label>
    <label>Teléfono<input type="tel" name="tel" autocomplete="tel"></label>
    <label class="full">Plan que te interesa<select name="plan"><option>Perfil</option><option>Perfil Pro</option><option>Dossier a medida</option><option>Gestión de patrocinio (marcas)</option><option>Pack club</option><option>Aún no lo sé</option></select></label>
    <label class="full">Cuéntanos algo más<textarea name="msg" rows="4" placeholder="Categoría, club, resultados, qué buscas…"></textarea></label>
    <label class="full check"><input type="checkbox" required> <span>He leído y acepto la <a href="<?= h($b) ?>privacidad/" target="_blank">política de privacidad</a>. Si el jugador es menor de edad, el alta la hace su padre, madre o tutor legal.</span></label>
    <p class="full rgpd">Responsable: Padel en Vivo. Finalidad: responder a tu solicitud y preparar tu perfil. Derechos: acceso, rectificación, supresión y otros, como se explica en la política de privacidad.</p>
    <div class="full"><button class="btn" type="submit">Enviar solicitud</button></div>
  </form>
  <div class="notice" id="ok" role="status"></div>
</div></section>

<section class="faq"><div class="wrap" style="max-width:820px">
  <span class="kicker">Preguntas frecuentes</span>
  <h2>Dudas habituales</h2>
  <details><summary>¿Los jugadores menores de edad pueden tener perfil?</summary><p>Sí, siempre con la autorización firmada de su padre, madre o tutor legal.</p></details>
  <details><summary>¿Se publican el teléfono o el email de los jugadores?</summary><p>No. Ningún perfil muestra datos de contacto personales. Las marcas envían su propuesta con el formulario del perfil y Padel en Vivo la hace llegar al jugador o a su familia.</p></details>
  <details><summary>¿Cobráis comisión al jugador?</summary><p>Solo si nos pide que gestionemos el acuerdo con la marca, y siempre con un contrato firmado antes de empezar. Si el jugador prefiere cerrar el acuerdo por su cuenta, solo le hacemos llegar la propuesta.</p></details>
  <details><summary>¿Puedo darme de baja cuando quiera?</summary><p>Sí. Los planes no tienen permanencia y tu perfil se retira al darte de baja.</p></details>
</div></section>

<script>
(function(){
  var tabs=[].slice.call(document.querySelectorAll('[role=tab]'));
  tabs.forEach(function(t){t.addEventListener('click',function(){
    tabs.forEach(function(o){o.setAttribute('aria-selected',o===t);document.getElementById(o.dataset.tab).hidden=o!==t;});
  });});
})();
</script>
<?php page_footer();
