# AB Print Content

[![License: GPL v2+](https://img.shields.io/badge/License-GPL_v2+-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress](https://img.shields.io/badge/WordPress-5.5+-21759b.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4+-777bb4.svg)](https://www.php.net/)
[![Version](https://img.shields.io/badge/Version-1.2.1-green.svg)](https://github.com/alexborras/ab-print-content/releases)

Plugin de WordPress que añade dos botones al final de cada entrada o página: **🖨️ Imprimir / PDF** y **📄 Markdown**. Genera vistas limpias del contenido — sin cabecera, sidebar ni footer del tema — listas para imprimir, guardar como PDF o descargar como archivo `.md` con *front-matter* YAML.

Pensado para autores y editores que quieren dar al lector una forma rápida de archivar o reutilizar el contenido sin depender de servicios externos ni librerías pesadas. Sin dependencias: un solo archivo PHP.

## Características

- **Dos botones automáticos** al final de cada entrada o página, configurables individualmente.
- **Vista imprimible** con CSS específico para impresión: tipografía serif, márgenes ajustados, URLs expandidas al imprimir enlaces, control de saltos de página en encabezados, imágenes y bloques.
- **Descarga directa como `.md`** con *front-matter* YAML (título, fecha, autor, URL fuente, sitio).
- **Conversor HTML → Markdown propio**, sin librerías externas.
- **Endpoints virtuales** vía `add_rewrite_endpoint`. URLs limpias del tipo `tu-sitio.com/mi-articulo/ab_print/` y `tu-sitio.com/mi-articulo/ab_md/`.
- **Cabeceras `nocache`** en ambos endpoints. Compatible con WP Super Cache y WP Rocket sin configuración adicional.
- **Panel de administración** bajo menú compartido "AB Plugins" (convención para la familia de plugins `ab-*`).
- **Soporte para Custom Post Types**: selecciona en qué tipos públicos se muestran los botones.
- **Sin dependencias externas**: un solo archivo PHP, sin Composer, sin npm.

## Conversor HTML → Markdown

El conversor incluido cubre los elementos habituales generados por WordPress:

| Elemento HTML | Conversión a Markdown |
| --- | --- |
| `<h1>` a `<h6>` | `#` a `######` |
| `<p>` | Párrafo separado por línea en blanco |
| `<br>` | Salto de línea (dos espacios + `\n`) |
| `<strong>`, `<b>` | `**texto**` |
| `<em>`, `<i>` | `*texto*` |
| `<a href="...">` | `[texto](url)` |
| `<img src="..." alt="...">` | `![alt](url)` |
| `<figure>` + `<figcaption>` | Imagen + caption en cursiva |
| `<ul>`, `<ol>` | Listas con indentación correcta (anidadas incluidas) |
| `<blockquote>` | `> texto` |
| `<code>` inline | `` `código` `` |
| `<pre>` | Bloque ` ``` ` |
| `<table>` | Tabla en formato GitHub Flavored Markdown |
| `<hr>` | `---` |

**Se descartan**: `<iframe>`, `<script>`, `<style>`, `<noscript>` y elementos sin equivalente directo. Los shortcodes y bloques Gutenberg se procesan a través del filtro `the_content` **antes** de la conversión, por lo que se exporta el HTML final renderizado.

## Instalación

### Desde el archivo ZIP

1. Descarga el ZIP desde [Releases](https://github.com/alexborras/ab-print-content/releases) o desde el código fuente.
2. En el admin de WordPress, ve a **Plugins → Añadir nuevo → Subir plugin**.
3. Selecciona el ZIP y pulsa **Instalar ahora**.
4. Activa el plugin.
5. Ve a **AB Plugins → AB Print Content** para configurarlo.
6. Si los endpoints dan 404, ve a **Ajustes → Enlaces permanentes** y pulsa **Guardar cambios** (esto regenera las reglas de reescritura).

### Manualmente vía FTP

1. Descomprime el repositorio en `/wp-content/plugins/ab-print-content/`.
2. Activa el plugin desde **Plugins** en el admin.
3. Continúa desde el paso 5 anterior.

## Uso

Una vez activo y configurado, los botones aparecen automáticamente al final del contenido en los tipos de post seleccionados. Cada entrada expone también dos URLs directas:

- `tu-sitio.com/mi-articulo/ab_print/` — vista imprimible (lanza el diálogo de impresión automáticamente, donde el usuario puede elegir impresora real o **Guardar como PDF**).
- `tu-sitio.com/mi-articulo/ab_md/` — descarga directa del archivo `.md`.

Ejemplo del *front-matter* generado:

```yaml
---
title: "Mi artículo de ejemplo"
date: 2026-05-11
author: "Alex Borrás"
source: https://alexborras.com/mi-articulo-de-ejemplo/
site: "Alex Borrás"
---

# Mi artículo de ejemplo

Contenido convertido a Markdown...
```

## Configuración

En **AB Plugins → AB Print Content**:

| Ajuste | Valores | Por defecto |
| --- | --- | --- |
| Mostrar botones | Sí / No | Sí |
| 🖨️ Imprimir / PDF | Sí / No | Sí |
| 📄 Markdown | Sí / No | Sí |
| Tipos de contenido | Cualquier CPT público | `post`, `page` |

Si desactivas la inserción automática, los endpoints siguen funcionando y puedes enlazarlos manualmente desde el tema, un widget o un shortcode propio.

## Compatibilidad

- **WordPress**: 5.5 o superior.
- **PHP**: 7.4 o superior. Probado en PHP 8.0, 8.1, 8.2 y 8.3.
- **Caché**: compatible con WP Super Cache y WP Rocket sin configuración adicional (los endpoints envían cabeceras `nocache`).
- **Multisite**: funciona en instalaciones multisite (activación por sitio).
- **Constructores visuales**: compatible con el editor de bloques (Gutenberg). Con Elementor, Avada o similares como constructor principal puede ser necesario desactivar la inserción automática y enlazar manualmente a los endpoints.

## Solución de problemas

**Los endpoints devuelven 404**
Ve a **Ajustes → Enlaces permanentes** y pulsa **Guardar cambios**. Esto regenera las reglas de reescritura. Sucede después de instalar el plugin si la activación no pudo ejecutar `flush_rewrite_rules`.

**Los botones no aparecen en mis entradas**
Comprueba que el tipo de contenido está marcado en los ajustes y que el tema usa el filtro `the_content` (todos los temas estándar lo hacen).

**El archivo `.md` descarga pero el contenido está vacío o incompleto**
Algunos plugins de tipo *page builder* almacenan el contenido en meta campos y no en `post_content`. En esos casos el conversor solo verá lo que devuelva `the_content`. Compruébalo con un post estándar para descartar el plugin.

**Tablas o listas anidadas mal formateadas**
Reporta el caso en [Issues](https://github.com/alexborras/ab-print-content/issues) con el HTML original y el `.md` resultante. El conversor cubre los casos habituales de WordPress, pero HTML muy artesanal puede tener variaciones.

## Roadmap

Funcionalidades en estudio para futuras versiones:

- Shortcode `[ab_print_buttons]` para insertar los botones en posiciones personalizadas.
- Filtro `ab_print_content_buttons_html` para sobrescribir el HTML de los botones desde el tema.
- Filtro `ab_print_markdown_frontmatter` para añadir campos personalizados al *front-matter*.
- Plantilla de vista imprimible sobrescribible desde el tema (carpeta `ab-print-content/print-template.php`).
- Exportación de archivos adjuntos referenciados en imágenes para `.md` autocontenido.

## Changelog

### 1.2.1
- Versión inicial publicada en GitHub.
- Endpoints virtuales `ab_print` y `ab_md` con `EP_PERMALINK | EP_PAGES`.
- Conversor HTML → Markdown propio con soporte para tablas GFM, listas anidadas y `<figure>` con `<figcaption>`.
- Panel de administración bajo menú compartido "AB Plugins".
- Hardening de `libxml` para PHP 7.4 y compatibilidad con PHP 8+.

## Licencia

Distribuido bajo licencia [GPL v2 o posterior](LICENSE).

```
AB Print Content — WordPress plugin
Copyright (C) 2026 Alex Borrás

Este programa es software libre: puedes redistribuirlo y/o modificarlo
bajo los términos de la GNU General Public License publicada por la
Free Software Foundation, ya sea la versión 2 de la licencia o, a tu
elección, cualquier versión posterior.
```

## Autor

**Alex Borrás** — desarrollador WordPress y consultor SEO con 40 años de experiencia en programación.

- Web profesional: [alexborras.com](https://alexborras.com)
- CV técnico: [alexborras.com/about/cv-tecnico/](https://alexborras.com/about/cv-tecnico/)
- Consultoría: [auditour.eu](https://auditour.eu)
- Email: [alex@alexborras.com](mailto:alex@alexborras.com)
- Wikidata: [Q55547691](https://www.wikidata.org/wiki/Q55547691)

## Sobre el desarrollo

Este plugin se ha desarrollado en 2026 con asistencia de IA (Claude) como herramienta auxiliar de revisión de código, diseño de la arquitectura del conversor HTML → Markdown y redacción de documentación. La autoría, decisiones de diseño y mantenimiento son responsabilidad exclusiva del autor.

Trabajar con IA como compañero técnico ha sido una de las experiencias más estimulantes en cuatro décadas de programación. El código publicado aquí refleja ese flujo de trabajo: humano al volante, IA como copiloto cualificado.

## Soporte

Para reportar bugs o proponer mejoras: [GitHub Issues](https://github.com/alexborras/ab-print-content/issues).

Para consultoría profesional sobre WordPress, SEO o desarrollo de plugins a medida: [auditour.eu](https://auditour.eu) o [alex@alexborras.com](mailto:alex@alexborras.com).
