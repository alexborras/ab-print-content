=== AB Print Content ===
Contributors: alexborras
Tags: print, pdf, markdown, export, download
Requires at least: 5.5
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Añade botones "Imprimir / PDF" y "Markdown" al final de entradas y páginas. Vista limpia sin cabecera, sidebar ni footer del tema.

== Description ==

AB Print Content añade dos botones al final de cada entrada o página: **🖨️ Imprimir / PDF** y **📄 Markdown**. Genera vistas limpias del contenido — sin cabecera, sidebar ni footer del tema — listas para imprimir, guardar como PDF desde el navegador o descargar como archivo `.md` con *front-matter* YAML.

Pensado para autores y editores que quieren dar al lector una forma rápida de archivar o reutilizar el contenido sin depender de servicios externos ni librerías pesadas. Sin dependencias: un solo archivo PHP.

= Características =

* Dos botones automáticos al final de cada entrada o página, configurables individualmente.
* Vista imprimible con CSS específico para impresión: tipografía serif, márgenes ajustados, URLs expandidas, control de saltos de página.
* Descarga directa como `.md` con *front-matter* YAML (título, fecha, autor, URL fuente, sitio).
* Conversor HTML → Markdown propio, sin librerías externas.
* Endpoints virtuales vía `add_rewrite_endpoint`. URLs limpias.
* Cabeceras `nocache` en ambos endpoints. Compatible con WP Super Cache y WP Rocket.
* Panel de administración bajo menú compartido "AB Plugins".
* Soporte para Custom Post Types públicos.

= Elementos convertidos a Markdown =

Encabezados (h1-h6), párrafos, negritas, cursivas, enlaces, imágenes, listas ordenadas y no ordenadas (con anidación), citas, código inline y bloques `<pre>`, tablas (formato GitHub), separadores y figuras con caption. Iframes, scripts y estilos se descartan.

Los shortcodes y bloques Gutenberg se procesan a través del filtro `the_content` **antes** de la conversión, por lo que se exporta el HTML final renderizado.

= Endpoints disponibles =

Cada entrada de los tipos seleccionados expone dos URLs:

* `tu-sitio.com/mi-articulo/ab_print/` → vista imprimible
* `tu-sitio.com/mi-articulo/ab_md/` → descarga directa `.md`

= Código fuente y soporte =

Repositorio público en [GitHub](https://github.com/alexborras/ab-print-content). Reporte de bugs y propuestas en [Issues](https://github.com/alexborras/ab-print-content/issues).

== Installation ==

1. Sube la carpeta `ab-print-content` a `/wp-content/plugins/` o instala el ZIP desde **Plugins → Añadir nuevo → Subir plugin**.
2. Activa el plugin desde el menú **Plugins** del admin.
3. Ve a **AB Plugins → AB Print Content** para configurarlo.
4. Si los endpoints dan 404, ve a **Ajustes → Enlaces permanentes** y pulsa **Guardar cambios**.

== Frequently Asked Questions ==

= ¿Necesito alguna librería externa o servicio en la nube? =

No. El plugin es un único archivo PHP, sin Composer, sin npm, sin llamadas a APIs externas. Toda la conversión a Markdown se hace en el propio servidor.

= ¿Genera el PDF directamente o usa el navegador? =

El plugin no incluye un generador de PDF propio (eso requeriría librerías pesadas). La vista imprimible aprovecha el diálogo de impresión del navegador, donde el usuario puede elegir impresora real o "Guardar como PDF". Esta opción está disponible en todos los navegadores modernos.

= ¿Funciona con Custom Post Types? =

Sí. Cualquier CPT público aparece en los ajustes y puede activarse o desactivarse individualmente.

= ¿Funciona con plugins de caché? =

Sí. Los endpoints envían cabeceras `nocache`, por lo que WP Super Cache, WP Rocket y similares no los almacenan en caché.

= ¿Por qué los botones no aparecen en mi tema? =

El plugin usa el filtro estándar `the_content`. Si tu tema o constructor visual (Elementor, Avada, etc.) no usa ese filtro de la forma habitual, los botones pueden no aparecer. En ese caso desactiva la inserción automática y enlaza manualmente a los endpoints desde tu tema.

= Los endpoints devuelven 404 =

Ve a **Ajustes → Enlaces permanentes** y pulsa **Guardar cambios**. Esto regenera las reglas de reescritura.

== Changelog ==

= 1.2.1 =
* Versión inicial publicada en GitHub.
* Endpoints virtuales `ab_print` y `ab_md` con `EP_PERMALINK | EP_PAGES`.
* Conversor HTML → Markdown propio con soporte para tablas GFM, listas anidadas y `<figure>` con `<figcaption>`.
* Panel de administración bajo menú compartido "AB Plugins".
* Hardening de `libxml` para PHP 7.4 y compatibilidad con PHP 8+.

== Upgrade Notice ==

= 1.2.1 =
Versión inicial pública. Tras activar, visita **Ajustes → Enlaces permanentes** y guarda cambios para registrar los endpoints.
