<?php
/**
 * Plugin Name:       AB Print Content
 * Plugin URI:        https://github.com/alexborras/ab-print-content
 * Description:       Botones "Imprimir / PDF" y "Markdown" que ofrecen el contenido limpio (sin cabeceras, sidebars ni footer) para imprimir, guardar como PDF o descargar como archivo .md.
 * Version:           1.2.2
 * Author:            Alex Borras
 * Author URI:        https://alexborras.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ab-print-content
 * Requires at least: 5.5
 * Requires PHP:      7.4
 *
 * AB Print Content is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class AB_Print_Content {

    const QUERY_VAR_PRINT = 'ab_print';
    const QUERY_VAR_MD    = 'ab_md';
    const OPTION_KEY      = 'ab_print_content_settings';
    const MENU_SLUG       = 'ab-print-content';
    const PARENT_SLUG     = 'ab-plugins';
    const NONCE           = 'ab_print_content_save';
    const VERSION         = '1.2.2';

    public function __construct() {
        // Frontend
        add_action( 'init',              [ $this, 'add_rewrite' ] );
        add_filter( 'query_vars',        [ $this, 'register_query_vars' ] );
        add_action( 'template_redirect', [ $this, 'maybe_render' ] );
        add_filter( 'the_content',       [ $this, 'append_buttons' ] );

        // Admin: prioridad 9 para garantizar que el padre exista antes que otros AB
        add_action( 'admin_menu', [ $this, 'admin_menu' ], 9 );
        add_action( 'admin_init', [ $this, 'handle_save' ] );
    }

    /** Activación: registrar reglas y flush */
    public static function activate() {
        ( new self() )->add_rewrite();
        flush_rewrite_rules();

        if ( false === get_option( self::OPTION_KEY ) ) {
            add_option( self::OPTION_KEY, [
                'enabled'     => 1,
                'show_print'  => 1,
                'show_md'     => 1,
                'post_types'  => [ 'post', 'page' ],
            ] );
        }
    }

    public static function deactivate() {
        flush_rewrite_rules();
    }

    /**
     * Desinstalación: limpiar la opción guardada en BBDD.
     * Se dispara cuando el usuario elimina el plugin desde el admin.
     */
    public static function uninstall() {
        delete_option( self::OPTION_KEY );
    }

    /* ---------------------------------------------------------------------
     * FRONTEND — endpoints
     * ------------------------------------------------------------------ */

    public function add_rewrite() {
        add_rewrite_endpoint( self::QUERY_VAR_PRINT, EP_PERMALINK | EP_PAGES );
        add_rewrite_endpoint( self::QUERY_VAR_MD,    EP_PERMALINK | EP_PAGES );
    }

    public function register_query_vars( $vars ) {
        $vars[] = self::QUERY_VAR_PRINT;
        $vars[] = self::QUERY_VAR_MD;
        return $vars;
    }

    public function append_buttons( $content ) {
        $opts = $this->get_settings();

        if ( empty( $opts['enabled'] ) )            return $content;
        if ( ! is_singular( $opts['post_types'] ) ) return $content;
        if ( ! in_the_loop() || ! is_main_query() ) return $content;
        if ( is_feed() )                            return $content;

        $base  = trailingslashit( get_permalink() );
        $print = esc_url( $base . self::QUERY_VAR_PRINT . '/' );
        $md    = esc_url( $base . self::QUERY_VAR_MD    . '/' );

        $btn_style = 'display:inline-block;padding:8px 16px;background:#222;color:#fff;'
                   . 'text-decoration:none;border-radius:4px;font-size:14px;margin-left:8px;';

        $buttons = '';
        if ( ! empty( $opts['show_print'] ) ) {
            $buttons .= sprintf(
                '<a href="%s" target="_blank" rel="noopener" class="ab-print-btn" style="%s">🖨️ Imprimir / PDF</a>',
                $print, $btn_style
            );
        }
        if ( ! empty( $opts['show_md'] ) ) {
            $buttons .= sprintf(
                '<a href="%s" class="ab-md-btn" style="%s">📄 Markdown</a>',
                $md, $btn_style
            );
        }

        if ( $buttons === '' ) return $content;

        return $content . '<p class="ab-print-wrap" style="margin:2em 0;text-align:right;">' . $buttons . '</p>';
    }

    public function maybe_render() {
        if ( ! is_singular() ) return;

        global $wp_query;

        if ( array_key_exists( self::QUERY_VAR_PRINT, $wp_query->query_vars )
             && $wp_query->query_vars[ self::QUERY_VAR_PRINT ] !== null ) {
            $this->render_print();
            exit;
        }

        if ( array_key_exists( self::QUERY_VAR_MD, $wp_query->query_vars )
             && $wp_query->query_vars[ self::QUERY_VAR_MD ] !== null ) {
            $this->render_markdown();
            exit;
        }
    }

    /* ---------------------------------------------------------------------
     * RENDER — vista imprimible
     * ------------------------------------------------------------------ */

    private function render_print() {
        $post = get_queried_object();
        if ( ! $post instanceof WP_Post ) return;

        $title   = get_the_title( $post );
        $date    = get_the_date( '', $post );
        $author  = get_the_author_meta( 'display_name', $post->post_author );
        $site    = get_bloginfo( 'name' );
        $url     = get_permalink( $post );
        $content = apply_filters( 'the_content', $post->post_content );

        nocache_headers();
        header( 'Content-Type: text/html; charset=utf-8' );
        ?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
<meta charset="utf-8">
<title><?php echo esc_html( $title ); ?></title>
<meta name="robots" content="noindex,nofollow">
<style>
    body { font-family: Georgia, "Times New Roman", serif; max-width: 760px;
           margin: 2em auto; padding: 0 1em; color: #222; line-height: 1.6; font-size: 12pt; }
    header.ab-meta { border-bottom: 1px solid #ccc; padding-bottom: 1em; margin-bottom: 1.5em; }
    header.ab-meta h1 { margin: 0 0 .3em; font-size: 22pt; line-height: 1.2; }
    header.ab-meta .meta { color: #666; font-size: 10pt; }
    header.ab-meta .site { font-size: 9pt; color: #888; margin-top: .5em; }
    img, video, iframe { max-width: 100%; height: auto; }
    figure { margin: 1em 0; }
    figcaption { font-size: 10pt; color: #666; text-align: center; }
    pre, code { background: #f4f4f4; padding: .2em .4em; border-radius: 3px;
                font-family: Consolas, monospace; font-size: 10.5pt; }
    pre { padding: 1em; overflow-x: auto; }
    blockquote { border-left: 3px solid #ccc; padding-left: 1em; color: #555; font-style: italic; }
    h2 { font-size: 16pt; margin-top: 1.5em; }
    h3 { font-size: 13pt; }
    a { color: #0a58ca; text-decoration: underline; }
    .no-print { text-align: center; margin: 1em 0; }
    .no-print button { padding: 8px 16px; background: #222; color: #fff;
                       border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
    @media print {
        .no-print { display: none; }
        body { margin: 0; max-width: none; }
        a { color: #000; text-decoration: none; }
        a[href]:after { content: " (" attr(href) ")"; font-size: 9pt; color: #555; }
        h1, h2, h3 { page-break-after: avoid; }
        img, table, pre, blockquote { page-break-inside: avoid; }
    }
</style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()">🖨️ Imprimir / Guardar como PDF</button>
    </div>

    <header class="ab-meta">
        <h1><?php echo esc_html( $title ); ?></h1>
        <div class="meta">
            <?php echo esc_html( $date ); ?>
            <?php if ( $author ) echo ' · ' . esc_html( $author ); ?>
        </div>
        <div class="site">
            <?php echo esc_html( $site ); ?> ·
            <a href="<?php echo esc_url( $url ); ?>"><?php echo esc_url( $url ); ?></a>
        </div>
    </header>

    <article>
        <?php echo $content; // Ya filtrado por the_content ?>
    </article>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 400);
        });
    </script>
</body>
</html>
        <?php
    }

    /* ---------------------------------------------------------------------
     * RENDER — descarga Markdown
     * ------------------------------------------------------------------ */

    private function render_markdown() {
        $post = get_queried_object();
        if ( ! $post instanceof WP_Post ) return;

        $title  = get_the_title( $post );
        $date   = get_the_date( 'Y-m-d', $post );
        $author = get_the_author_meta( 'display_name', $post->post_author );
        $site   = get_bloginfo( 'name' );
        $url    = get_permalink( $post );
        $html   = apply_filters( 'the_content', $post->post_content );

        $md_body = $this->html_to_markdown( $html );

        // Front-matter sencillo + cuerpo
        $md  = "---\n";
        $md .= 'title: '  . $this->yaml_escape( $title ) . "\n";
        $md .= 'date: '   . $date . "\n";
        if ( $author ) $md .= 'author: ' . $this->yaml_escape( $author ) . "\n";
        $md .= 'source: ' . $url . "\n";
        $md .= 'site: '   . $this->yaml_escape( $site ) . "\n";
        $md .= "---\n\n";
        $md .= '# ' . $title . "\n\n";
        $md .= $md_body;
        $md .= "\n";

        $filename = sanitize_file_name( $post->post_name ?: 'post-' . $post->ID ) . '.md';

        nocache_headers();
        header( 'Content-Type: text/markdown; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        header( 'Content-Length: ' . strlen( $md ) );
        echo $md;
    }

    /* ---------------------------------------------------------------------
     * Conversor HTML → Markdown
     * Cubre los elementos habituales de WordPress sin librerías externas.
     * ------------------------------------------------------------------ */

    private function html_to_markdown( $html ) {
        if ( $html === '' ) return '';

        // Normalizar saltos de línea
        $html = preg_replace( '/\r\n?/', "\n", $html );

        // Hardening libxml: deshabilitar carga de entidades externas en PHP <8.0
        // (en PHP 8+ ya es el default y la función está deprecada)
        $disable_entity_loader = false;
        if ( PHP_VERSION_ID < 80000 && function_exists( 'libxml_disable_entity_loader' ) ) {
            $disable_entity_loader = libxml_disable_entity_loader( true );
        }

        $dom = new DOMDocument( '1.0', 'UTF-8' );
        libxml_use_internal_errors( true );

        // Wrapper UTF-8 + flags para no inyectar <html>/<body> ni DOCTYPE
        $wrapped = '<?xml encoding="utf-8" ?><div>' . $html . '</div>';
        $dom->loadHTML(
            $wrapped,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();

        // Restaurar estado previo del entity loader
        if ( PHP_VERSION_ID < 80000 && function_exists( 'libxml_disable_entity_loader' ) ) {
            libxml_disable_entity_loader( $disable_entity_loader );
        }

        $root = $dom->getElementsByTagName( 'div' )->item( 0 );
        if ( ! $root ) return wp_strip_all_tags( $html );

        $md = $this->node_to_md( $root, 0 );

        // Limpieza final: colapsar 3+ saltos a 2
        $md = preg_replace( "/\n{3,}/", "\n\n", $md );
        return trim( $md );
    }

    /**
     * Recorre recursivamente el DOM y emite Markdown.
     */
    private function node_to_md( DOMNode $node, $list_depth = 0 ) {
        if ( $node->nodeType === XML_TEXT_NODE ) {
            return $this->escape_md_text( $node->nodeValue );
        }

        if ( $node->nodeType !== XML_ELEMENT_NODE ) return '';

        $tag = strtolower( $node->nodeName );

        $children_md = '';
        foreach ( $node->childNodes as $child ) {
            $children_md .= $this->node_to_md( $child, $list_depth );
        }

        switch ( $tag ) {
            case 'h1': return "\n\n# "      . trim( $children_md ) . "\n\n";
            case 'h2': return "\n\n## "     . trim( $children_md ) . "\n\n";
            case 'h3': return "\n\n### "    . trim( $children_md ) . "\n\n";
            case 'h4': return "\n\n#### "   . trim( $children_md ) . "\n\n";
            case 'h5': return "\n\n##### "  . trim( $children_md ) . "\n\n";
            case 'h6': return "\n\n###### " . trim( $children_md ) . "\n\n";

            case 'p':
                $text = trim( $children_md );
                return $text === '' ? '' : "\n\n" . $text . "\n\n";

            case 'br':
                return "  \n";

            case 'hr':
                return "\n\n---\n\n";

            case 'strong':
            case 'b':
                return '**' . $children_md . '**';

            case 'em':
            case 'i':
                return '*' . $children_md . '*';

            case 'code':
                if ( $node->parentNode && strtolower( $node->parentNode->nodeName ) === 'pre' ) {
                    return $children_md;
                }
                return '`' . $node->textContent . '`';

            case 'pre':
                $code = $node->textContent;
                return "\n\n```\n" . rtrim( $code ) . "\n```\n\n";

            case 'blockquote':
                $text  = trim( $children_md );
                $lines = explode( "\n", $text );
                $out   = [];
                foreach ( $lines as $l ) $out[] = '> ' . $l;
                return "\n\n" . implode( "\n", $out ) . "\n\n";

            case 'a':
                $href = $node->getAttribute( 'href' );
                $text = trim( $children_md );
                if ( $text === '' ) $text = $href;
                if ( $href === '' ) return $text;
                return '[' . $text . '](' . $href . ')';

            case 'img':
                $src = $node->getAttribute( 'src' );
                $alt = $node->getAttribute( 'alt' );
                if ( $src === '' ) return '';
                return '![' . $alt . '](' . $src . ')';

            case 'figure':
                $img_md = $cap_md = '';
                foreach ( $node->childNodes as $child ) {
                    if ( $child->nodeType === XML_ELEMENT_NODE ) {
                        $cn = strtolower( $child->nodeName );
                        if ( $cn === 'img' || $cn === 'a' ) {
                            $img_md = $this->node_to_md( $child, $list_depth );
                        } elseif ( $cn === 'figcaption' ) {
                            $cap_md = trim( $this->node_to_md( $child, $list_depth ) );
                        }
                    }
                }
                $out = "\n\n" . trim( $img_md );
                if ( $cap_md !== '' ) $out .= "\n*" . $cap_md . '*';
                return $out . "\n\n";

            case 'figcaption':
                return $children_md;

            case 'ul':
            case 'ol':
                $items   = [];
                $i       = 1;
                $ordered = ( $tag === 'ol' );
                foreach ( $node->childNodes as $child ) {
                    if ( $child->nodeType === XML_ELEMENT_NODE && strtolower( $child->nodeName ) === 'li' ) {
                        $li_md  = trim( $this->node_to_md( $child, $list_depth + 1 ) );
                        $bullet = $ordered ? ( $i . '. ' ) : '- ';
                        $indent = str_repeat( '  ', $list_depth );

                        $li_lines = explode( "\n", $li_md );
                        $first    = array_shift( $li_lines );
                        $rest     = $li_lines
                            ? "\n" . implode( "\n", array_map(
                                fn( $l ) => $l === '' ? '' : $indent . '  ' . $l,
                                $li_lines
                            ) )
                            : '';
                        $items[] = $indent . $bullet . $first . $rest;
                        $i++;
                    }
                }
                return ( $list_depth === 0 ? "\n\n" : "\n" )
                     . implode( "\n", $items )
                     . ( $list_depth === 0 ? "\n\n" : '' );

            case 'li':
                return $children_md;

            case 'table':
                return $this->table_to_md( $node );

            case 'div':
            case 'span':
            case 'section':
            case 'article':
            case 'main':
            case 'header':
            case 'footer':
            case 'aside':
            case 'nav':
            case 'small':
            case 'sup':
            case 'sub':
                return $children_md;

            case 'script':
            case 'style':
            case 'iframe':
            case 'noscript':
                return '';

            default:
                return $children_md;
        }
    }

    private function table_to_md( DOMNode $table ) {
        $rows = [];
        foreach ( $table->getElementsByTagName( 'tr' ) as $tr ) {
            $cells = [];
            foreach ( $tr->childNodes as $cell ) {
                if ( $cell->nodeType === XML_ELEMENT_NODE
                     && in_array( strtolower( $cell->nodeName ), [ 'td', 'th' ], true ) ) {
                    $txt = trim( $this->node_to_md( $cell, 0 ) );
                    $txt = str_replace( [ "\n", '|' ], [ ' ', '\\|' ], $txt );
                    $cells[] = $txt;
                }
            }
            if ( $cells ) $rows[] = $cells;
        }
        if ( empty( $rows ) ) return '';

        $cols      = max( array_map( 'count', $rows ) );
        $header    = array_pad( $rows[0], $cols, '' );
        $separator = array_fill( 0, $cols, '---' );
        $body      = array_slice( $rows, 1 );

        $out  = "\n\n| " . implode( ' | ', $header )    . " |\n";
        $out .= '| '    . implode( ' | ', $separator ) . " |\n";
        foreach ( $body as $r ) {
            $r = array_pad( $r, $cols, '' );
            $out .= '| ' . implode( ' | ', $r ) . " |\n";
        }
        return $out . "\n";
    }

    private function escape_md_text( $text ) {
        $text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $text = str_replace(
            [ '\\', '*', '_', '`', '[', ']' ],
            [ '\\\\', '\\*', '\\_', '\\`', '\\[', '\\]' ],
            $text
        );
        return $text;
    }

    private function yaml_escape( $value ) {
        $value = str_replace( '"', '\"', $value );
        return '"' . $value . '"';
    }

    /* ---------------------------------------------------------------------
     * ADMIN — Convención de menú AB Plugins
     * ------------------------------------------------------------------ */

    public function admin_menu() {
        global $admin_page_hooks;

        if ( ! isset( $admin_page_hooks[ self::PARENT_SLUG ] ) ) {
            add_menu_page(
                'AB Plugins', 'AB Plugins', 'manage_options',
                self::PARENT_SLUG, null, 'dashicons-screenoptions', 80.99
            );
        }

        add_submenu_page(
            self::PARENT_SLUG,
            'AB Print Content',
            'AB Print Content',
            'manage_options',
            self::MENU_SLUG,
            [ $this, 'render_admin_page' ]
        );
    }

    public function handle_save() {
        if ( ! isset( $_POST['ab_print_content_submit'] ) ) return;
        if ( ! current_user_can( 'manage_options' ) )       return;
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], self::NONCE ) ) {
            wp_die( 'Nonce inválido' );
        }

        $enabled    = isset( $_POST['enabled'] )    ? 1 : 0;
        $show_print = isset( $_POST['show_print'] ) ? 1 : 0;
        $show_md    = isset( $_POST['show_md'] )    ? 1 : 0;

        $post_types = [];
        if ( isset( $_POST['post_types'] ) && is_array( $_POST['post_types'] ) ) {
            foreach ( wp_unslash( $_POST['post_types'] ) as $pt ) {
                $pt = sanitize_key( $pt );
                if ( post_type_exists( $pt ) ) $post_types[] = $pt;
            }
        }
        if ( empty( $post_types ) ) $post_types = [ 'post', 'page' ];

        update_option( self::OPTION_KEY, [
            'enabled'    => $enabled,
            'show_print' => $show_print,
            'show_md'    => $show_md,
            'post_types' => $post_types,
        ] );

        add_action( 'admin_notices', function () {
            echo '<div class="notice notice-success is-dismissible"><p>Ajustes guardados.</p></div>';
        } );
    }

    private function get_settings() {
        $defaults = [
            'enabled'    => 1,
            'show_print' => 1,
            'show_md'    => 1,
            'post_types' => [ 'post', 'page' ],
        ];
        $opts = get_option( self::OPTION_KEY, $defaults );
        return wp_parse_args( $opts, $defaults );
    }

    public function render_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) return;

        $opts       = $this->get_settings();
        $public_pts = get_post_types( [ 'public' => true ], 'objects' );
        ?>
        <div class="wrap">
            <h1>AB Print Content</h1>
            <p>Añade botones para <strong>imprimir / guardar como PDF</strong> y <strong>descargar como Markdown</strong> al final del contenido en posts y páginas. Genera vistas limpias sin cabecera, sidebar ni footer.</p>

            <form method="post" action="">
                <?php wp_nonce_field( self::NONCE ); ?>

                <h2>Ajustes</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Mostrar botones</th>
                        <td>
                            <label>
                                <input type="checkbox" name="enabled" value="1" <?php checked( $opts['enabled'], 1 ); ?>>
                                Insertar botones automáticamente al final del contenido
                            </label>
                            <p class="description">Si lo desactivas, los endpoints siguen funcionando pero no se inserta nada en el contenido.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Botones visibles</th>
                        <td>
                            <label style="display:inline-block;margin-right:1.5em;">
                                <input type="checkbox" name="show_print" value="1" <?php checked( $opts['show_print'], 1 ); ?>>
                                🖨️ Imprimir / PDF
                            </label>
                            <label style="display:inline-block;">
                                <input type="checkbox" name="show_md" value="1" <?php checked( $opts['show_md'], 1 ); ?>>
                                📄 Markdown
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Tipos de contenido</th>
                        <td>
                            <?php foreach ( $public_pts as $pt ) :
                                $checked = in_array( $pt->name, $opts['post_types'], true ); ?>
                                <label style="display:inline-block;margin-right:1.5em;">
                                    <input type="checkbox" name="post_types[]" value="<?php echo esc_attr( $pt->name ); ?>" <?php checked( $checked ); ?>>
                                    <?php echo esc_html( $pt->labels->singular_name ); ?>
                                    <code style="font-size:11px;color:#666;"><?php echo esc_html( $pt->name ); ?></code>
                                </label>
                            <?php endforeach; ?>
                            <p class="description">Selecciona en qué tipos de contenido aparecen los botones.</p>
                        </td>
                    </tr>
                </table>

                <p><input type="submit" name="ab_print_content_submit" class="button button-primary" value="Guardar ajustes"></p>
            </form>

            <hr>

            <h2>Endpoints disponibles</h2>
            <p>Cada entrada de los tipos seleccionados expone dos URLs:</p>
            <ul style="list-style:disc;padding-left:1.5em;">
                <li><code><?php echo esc_html( home_url( '/mi-articulo/ab_print/' ) ); ?></code> → vista imprimible (PDF vía navegador)</li>
                <li><code><?php echo esc_html( home_url( '/mi-articulo/ab_md/' ) ); ?></code> → descarga directa <code>.md</code></li>
            </ul>

            <h3>Sobre la conversión a Markdown</h3>
            <ul style="list-style:disc;padding-left:1.5em;">
                <li>El archivo <code>.md</code> incluye un <em>front-matter</em> YAML con título, fecha, autor, URL fuente y nombre del sitio.</li>
                <li>Se convierten automáticamente: encabezados (h1-h6), párrafos, negritas, cursivas, enlaces, imágenes, listas (ordenadas y no ordenadas, anidadas), citas, código inline y bloques <code>&lt;pre&gt;</code>, tablas (formato GitHub), separadores y figuras con caption.</li>
                <li>Shortcodes y bloques Gutenberg se procesan a través de <code>the_content</code> antes de convertir.</li>
                <li>Iframes, scripts y elementos visuales sin equivalente en Markdown se descartan.</li>
            </ul>

            <h3>Solución de problemas</h3>
            <ul style="list-style:disc;padding-left:1.5em;">
                <li>Si los endpoints dan 404, ve a <a href="<?php echo esc_url( admin_url( 'options-permalink.php' ) ); ?>">Ajustes → Enlaces permanentes</a> y pulsa <em>Guardar cambios</em>.</li>
                <li>Si tienes WP Super Cache o WP Rocket, las URLs envían cabeceras <code>nocache</code>, no deberían cachearse.</li>
                <li>Si usas Elementor o Avada como builder principal y los botones no aparecen, desactiva la inserción automática y enlaza manualmente a los endpoints.</li>
            </ul>

            <p style="margin-top:2em;color:#888;font-size:12px;">AB Print Content v<?php echo esc_html( self::VERSION ); ?> · <a href="https://github.com/alexborras/ab-print-content" target="_blank" rel="noopener">GitHub</a></p>
        </div>
        <?php
    }
}

new AB_Print_Content();

register_activation_hook(   __FILE__, [ 'AB_Print_Content', 'activate'   ] );
register_deactivation_hook( __FILE__, [ 'AB_Print_Content', 'deactivate' ] );
register_uninstall_hook(    __FILE__, [ 'AB_Print_Content', 'uninstall'  ] );
