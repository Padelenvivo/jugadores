# Padel en Vivo · Jugadores

Web para promocionar jugadores de pádel ante marcas: buscador, perfil de cada jugador con formulario de propuestas, precios y panel de administración.

- PHP 8.1 o superior, sin base de datos. Se instala en `public_html/jugadores/`.
- `data/` (jugadores, propuestas, ajustes y copias) y `media/` (fotos) **no** están en este repositorio y nunca se tocan al actualizar.
- Panel: `/jugadores/admin/`.

## Cómo se publica un cambio
1. Se sube el cambio a la rama `main` de este repositorio.
2. En el panel, **Actualizar web** → **Actualizar web**. Se guarda una copia del código anterior y se puede restaurar desde la misma pantalla.

## Estructura
- `index.php` portada y buscador · `jugador.php` perfil · `precios.php` precios y alta · `enviar.php` formularios
- `admin/` panel · `lib/` funciones comunes · `assets/` estilos y scripts
- `tools/router.php` solo para pruebas en local: `php -S localhost:8770 -t .. jugadores/tools/router.php`

## Portada de padelenvivo.com
`portada.php` es la portada del dominio. Se activa con este bloque al principio de `public_html/.htaccess` (antes de `# BEGIN WordPress`); para volver a la portada de WordPress basta con quitarlo:

```apache
# BEGIN Portada Padel en Vivo
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteCond %{QUERY_STRING} !(^|&)(p|page_id|s|preview|elementor-preview|cat|m)=
RewriteRule ^$ jugadores/portada.php [L]
</IfModule>
# END Portada Padel en Vivo
```
