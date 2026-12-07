<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Limpia el HTML escrito con el editor (noticias, página Nosotros) antes de mostrarlo.
 *
 * Deja pasar solo formato seguro: párrafos, títulos, negrita, listas, enlaces,
 * imágenes, tablas, colores/alineación y videos de YouTube/Vimeo/Facebook. Quita
 * <script>, eventos (onclick, onerror...), enlaces "javascript:" y cualquier
 * <iframe> de otros sitios. Así, aunque alguien con permiso de publicar (o una
 * cuenta robada) pegue código malicioso, no se ejecuta en el navegador de los visitantes.
 */
class HtmlSeguro
{
    private static ?HTMLPurifier $purificador = null;

    public static function limpiar(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        return self::purificador()->purify($html);
    }

    private static function purificador(): HTMLPurifier
    {
        if (self::$purificador) {
            return self::$purificador;
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');

        $config->set('HTML.Allowed', implode(',', [
            'p[style]', 'br', 'hr', 'span[style]', 'div[style]',
            'h1[style]', 'h2[style]', 'h3[style]', 'h4[style]', 'h5[style]', 'h6[style]',
            'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'blockquote', 'pre', 'code',
            'ul[style]', 'ol[style]', 'li[style]',
            'a[href|title|target]',
            'img[src|alt|title|width|height|style]',
            'table[style|border|width]', 'thead', 'tbody', 'tr', 'th[style|colspan|rowspan]', 'td[style|colspan|rowspan]', 'caption',
            'iframe[src|width|height|frameborder|title]',
        ]));
        $config->set('CSS.AllowedProperties', [
            'color', 'background-color', 'text-align', 'text-decoration', 'font-weight', 'font-style',
            'width', 'height', 'max-width', 'padding-left', 'margin-left', 'list-style-type',
        ]);

        // Solo enlaces http(s), correo y teléfono (nada de javascript:)
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('HTML.TargetNoopener', true);

        // Videos insertados con el editor: solo de YouTube, Vimeo y Facebook
        $config->set('HTML.SafeIframe', true);
        $config->set('URI.SafeIframeRegexp',
            '%^https://(www\.youtube(-nocookie)?\.com/embed/|player\.vimeo\.com/video/|www\.facebook\.com/plugins/video\.php)%');

        $cache = storage_path('framework/cache/htmlpurifier');
        if (!is_dir($cache)) {
            @mkdir($cache, 0755, true);
        }
        if (is_dir($cache) && is_writable($cache)) {
            $config->set('Cache.SerializerPath', $cache);
        } else {
            $config->set('Cache.DefinitionImpl', null);
        }

        return self::$purificador = new HTMLPurifier($config);
    }
}
