<?php
/**
 * Aviso legal, política de privacidad y política de cookies.
 * Los datos del titular se rellenan en el panel: Ajustes > Datos legales.
 */
declare(strict_types=1);
require __DIR__ . '/lib/app.php';
require __DIR__ . '/lib/layout.php';

$doc = (string)($_GET['doc'] ?? '');
$docs = ['aviso-legal' => 'Aviso legal', 'privacidad' => 'Política de privacidad', 'cookies' => 'Política de cookies'];
if (!isset($docs[$doc])) not_found();

$c = config();
$falta = fn(string $v, string $txt) => $v !== '' ? h($v) : '<mark class="pend">[' . h($txt) . ' pendiente]</mark>';
$titular = $falta($c['legal_titular'], 'Titular');
$nif = $falta($c['legal_nif'], 'NIF');
$domicilio = $falta($c['legal_domicilio'], 'Domicilio');
$email = email_oculto($c['legal_email'] ?: $c['email']);
$registro = $c['legal_registro'];
$fecha = '22 de diciembre de 2026';
$b = base_url();
$host = 'padelenvivo.com';

stats_hit('legal:' . $doc);
page_header($docs[$doc] . ' · Padel en Vivo', $docs[$doc] . ' de Padel en Vivo.');
?>
<section class="legal"><div class="wrap">
  <nav class="legal-nav"><?php foreach ($docs as $k => $t): ?><a href="<?= h($b . $k) ?>/"<?= $k === $doc ? ' aria-current="page"' : '' ?>><?= h($t) ?></a><?php endforeach; ?></nav>
  <h1><?= h($docs[$doc]) ?></h1>
  <p class="upd">Última actualización: <?= $fecha ?></p>

<?php if ($doc === 'aviso-legal'): ?>
  <h2>1. Titular del sitio web</h2>
  <p>En cumplimiento del artículo 10 de la Ley 34/2002, de servicios de la sociedad de la información y de comercio electrónico (LSSI-CE), se informa de los datos del titular de <?= $host ?>:</p>
  <ul>
    <li><b>Titular:</b> <?= $titular ?> (en adelante, «Padel en Vivo»)</li>
    <li><b>NIF:</b> <?= $nif ?></li>
    <li><b>Domicilio:</b> <?= $domicilio ?></li>
    <li><b>Email de contacto:</b> <?= $email ?></li>
    <?php if ($registro !== ''): ?><li><b>Datos registrales:</b> <?= h($registro) ?></li><?php endif; ?>
  </ul>

  <h2>2. Objeto</h2>
  <p>Este sitio web presenta los servicios de Padel en Vivo: la promoción de jugadores y jugadoras de pádel ante marcas que buscan patrocinar, la intermediación en esos patrocinios y la producción audiovisual (retransmisión de torneos, vídeo y fotografía deportiva). El acceso y uso del sitio atribuye la condición de usuario e implica la aceptación de este aviso legal.</p>

  <h2>3. Condiciones de uso</h2>
  <p>El usuario se compromete a hacer un uso adecuado del sitio y de sus contenidos, a no emplearlos para actividades ilícitas o contrarias a la buena fe, y a facilitar datos veraces en los formularios. Padel en Vivo podrá modificar en cualquier momento la presentación, los contenidos y estas condiciones.</p>

  <h2>4. Perfiles de jugadores</h2>
  <p>Los perfiles de jugadores se publican con el consentimiento expreso del jugador y, cuando es menor de edad, de su padre, madre o tutor legal. Los datos de contacto de los jugadores no se publican: las propuestas de las marcas se envían a Padel en Vivo, que las traslada al jugador. La información de resultados, rankings y audiencia la aporta el propio jugador o procede de fuentes públicas, y puede no estar actualizada en todo momento.</p>
  <p>Los precios y paquetes de patrocinio publicados son orientativos. Ningún acuerdo es vinculante hasta que se formaliza por escrito entre las partes.</p>

  <h2>5. Propiedad intelectual e industrial</h2>
  <p>Los textos, el diseño y el código de este sitio pertenecen a Padel en Vivo. Las fotografías pertenecen a sus autores, que se indican cuando corresponde, y se usan con su autorización. Los nombres y logotipos de marcas y patrocinadores pertenecen a sus respectivos titulares y se muestran solo para identificar las colaboraciones de cada jugador. No se permite reproducir, distribuir ni transformar estos contenidos sin autorización.</p>

  <h2>6. Responsabilidad</h2>
  <p>Padel en Vivo procura que la información del sitio sea correcta, pero no garantiza la ausencia de errores ni la disponibilidad continua del servicio. No se hace responsable de los daños derivados de un uso indebido del sitio ni de los acuerdos que alcancen libremente marcas y jugadores. Los enlaces a sitios de terceros se ofrecen solo a título informativo, y Padel en Vivo no controla ni responde de su contenido.</p>

  <h2>7. Protección de datos y cookies</h2>
  <p>El tratamiento de datos personales se explica en la <a href="<?= h($b) ?>privacidad/">política de privacidad</a> y el uso de cookies, en la <a href="<?= h($b) ?>cookies/">política de cookies</a>.</p>

  <h2>8. Legislación aplicable</h2>
  <p>Este aviso legal se rige por la legislación española. Para cualquier controversia, las partes se someten a los juzgados y tribunales de Palma, salvo que la normativa aplicable establezca otro fuero, en particular para consumidores.</p>

<?php elseif ($doc === 'privacidad'): ?>
  <p>Esta política explica qué datos personales tratamos en <?= $host ?>, para qué y cuáles son tus derechos, conforme al Reglamento (UE) 2016/679 (RGPD) y la Ley Orgánica 3/2018 (LOPDGDD).</p>

  <h2>1. Responsable del tratamiento</h2>
  <ul>
    <li><b>Responsable:</b> <?= $titular ?> (Padel en Vivo)</li>
    <li><b>NIF:</b> <?= $nif ?></li>
    <li><b>Domicilio:</b> <?= $domicilio ?></li>
    <li><b>Email:</b> <?= $email ?></li>
  </ul>

  <h2>2. Qué datos tratamos y para qué</h2>
  <table class="ltable">
    <thead><tr><th>Actividad</th><th>Datos</th><th>Finalidad</th><th>Base jurídica</th></tr></thead>
    <tbody>
      <tr><td>Propuestas de patrocinio de marcas</td><td>Nombre, empresa, email, teléfono (opcional), paquete de interés y mensaje.</td><td>Recibir la propuesta, trasladarla al jugador y gestionar el posible acuerdo.</td><td>Aplicación de medidas precontractuales a petición del interesado (art. 6.1.b RGPD) y consentimiento.</td></tr>
      <tr><td>Solicitudes de alta y de información</td><td>Tipo de usuario, nombre, email, teléfono (opcional), plan de interés y mensaje.</td><td>Responder a la solicitud y, si se contrata, preparar el perfil o el servicio.</td><td>Medidas precontractuales a petición del interesado (art. 6.1.b RGPD).</td></tr>
      <tr><td>Formulario de contacto</td><td>Nombre, email, teléfono (opcional), servicio de interés y mensaje.</td><td>Atender la consulta y enviar presupuestos.</td><td>Medidas precontractuales y consentimiento (art. 6.1.a y b RGPD).</td></tr>
      <tr><td>Perfiles públicos de jugadores</td><td>Nombre, edad, club, categoría, resultados, ranking, datos de audiencia en redes, fotografías y patrocinadores. <b>Nunca</b> teléfono ni email.</td><td>Dar visibilidad al jugador ante marcas para conseguir patrocinio.</td><td>Consentimiento del jugador o, si es menor, de su padre, madre o tutor (art. 6.1.a RGPD y art. 7 LOPDGDD).</td></tr>
    </tbody>
  </table>
  <p><b>Estadísticas de visitas.</b> Contamos las visitas para saber qué páginas interesan y de dónde llegan (por ejemplo, desde Instagram o Google). Lo hacemos sin cookies y sin servicios externos: no guardamos la dirección IP. Para no contar dos veces a la misma persona en un día usamos una huella cifrada con una clave que cambia cada día y que se borra al día siguiente. Solo conservamos recuentos agregados (páginas vistas, origen, tipo de dispositivo), que no permiten identificar a nadie. Base jurídica: interés legítimo en conocer el uso del sitio (art. 6.1.f RGPD).</p>
  <p>Los campos obligatorios de cada formulario están marcados como tales. Si no se rellenan, no podemos atender la solicitud. No tomamos decisiones automatizadas ni elaboramos perfiles con fines comerciales.</p>

  <h2>3. Menores de edad</h2>
  <p>El perfil de un jugador menor de edad solo se publica con el consentimiento de su padre, madre o tutor legal, que es quien debe hacer la solicitud de alta. De los menores no se publican datos de contacto, y sus padres o tutores pueden pedir en cualquier momento que se retire o modifique el perfil.</p>

  <h2>4. Destinatarios</h2>
  <ul>
    <li><b>El jugador al que va dirigida una propuesta</b> (o sus padres o tutores, si es menor) recibe los datos de la marca que la envía, porque esa es precisamente la finalidad de la propuesta.</li>
    <li><b>Proveedores que nos prestan servicio</b> como encargados del tratamiento: el proveedor de alojamiento web, donde se guardan los formularios, y Google (Gmail), donde recibimos los avisos por email. Google puede tratar datos fuera del Espacio Económico Europeo, amparado en el Marco de Privacidad de Datos UE-EE. UU. y en cláusulas contractuales tipo.</li>
    <li>No cedemos datos a terceros con fines publicitarios. Solo se comunicarán a autoridades cuando exista una obligación legal.</li>
  </ul>

  <h2>5. Cuánto tiempo los conservamos</h2>
  <ul>
    <li><b>Propuestas, solicitudes y contactos:</b> el tiempo necesario para atenderlos y, como máximo, dos años desde que se reciben, salvo que den lugar a una relación contractual. En ese caso se conservan mientras dure y durante los plazos legales de prescripción.</li>
    <li><b>Perfiles de jugadores:</b> mientras el perfil esté publicado. Cuando el jugador o su tutor retira el consentimiento, el perfil se despublica y se elimina.</li>
  </ul>

  <h2>6. Tus derechos</h2>
  <p>Puedes ejercer tus derechos de acceso, rectificación, supresión, oposición, limitación del tratamiento y portabilidad, y retirar tu consentimiento en cualquier momento, escribiendo a <?= $email ?> e indicando qué derecho quieres ejercer. Si no te respondemos o no estás de acuerdo con la respuesta, puedes reclamar ante la Agencia Española de Protección de Datos (<a href="https://www.aepd.es" target="_blank" rel="noopener">www.aepd.es</a>).</p>

  <h2>7. Seguridad</h2>
  <p>Aplicamos medidas técnicas y organizativas razonables para proteger los datos: conexión cifrada (HTTPS), acceso al panel de gestión protegido con contraseña y carpetas de datos no accesibles desde internet.</p>

<?php else: ?>
  <h2>1. Qué son las cookies</h2>
  <p>Las cookies son pequeños archivos que un sitio web guarda en tu navegador para recordar información entre visitas.</p>

  <h2>2. Cookies que usa este sitio</h2>
  <p>Las páginas públicas de Padel en Vivo (portada, buscador y perfiles de jugadores) <b>no instalan cookies de analítica, publicidad ni redes sociales</b>, y no cargan contenidos de terceros que las instalen.</p>
  <p>Solo se usan cookies técnicas, únicamente cuando alguien entra en el panel de gestión:</p>
  <table class="ltable">
    <thead><tr><th>Cookie</th><th>Titular</th><th>Finalidad</th><th>Duración</th></tr></thead>
    <tbody>
      <tr><td><code>pev_jugadores</code></td><td>Padel en Vivo (propia)</td><td>Mantener abierta la sesión de los administradores del panel y proteger sus formularios.</td><td>Hasta cerrar el navegador.</td></tr>
      <tr><td><code>pev_recordar</code></td><td>Padel en Vivo (propia)</td><td>Solo si un administrador marca «Recordarme»: mantener la sesión del panel en ese dispositivo.</td><td>60 días.</td></tr>
    </tbody>
  </table>
  <p>Para medir las visitas usamos un sistema propio que <b>no utiliza cookies</b> ni guarda datos personales. Se explica en la <a href="<?= h($b) ?>privacidad/">política de privacidad</a>.</p>
  <p>Las cookies técnicas son necesarias para el funcionamiento del servicio y están exentas de consentimiento, según el artículo 22.2 de la LSSI-CE. Por eso este sitio no muestra un aviso de cookies.</p>
  <p>Otras secciones del dominio gestionadas con WordPress pueden usar sus propias cookies técnicas, por ejemplo al iniciar sesión en su administración.</p>

  <h2>3. Cómo gestionarlas</h2>
  <p>Puedes ver, bloquear o borrar las cookies desde la configuración de tu navegador (Chrome, Safari, Firefox o Edge, en el apartado de privacidad). Si bloqueas la cookie técnica, el panel de gestión no funcionará, pero el resto del sitio sí.</p>

  <h2>4. Cambios</h2>
  <p>Si en el futuro incorporamos cookies de analítica u otras que necesiten tu consentimiento, actualizaremos esta política y te lo pediremos antes de instalarlas.</p>
<?php endif; ?>
</div></section>
<script>
[].forEach.call(document.querySelectorAll('a.eml'),function(a){var e=a.dataset.u+'@'+a.dataset.d;a.href='mailto:'+e;a.textContent=e;});
</script>
<?php page_footer();
