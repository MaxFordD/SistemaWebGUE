<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * sitemap.xml para Google: páginas públicas + cada noticia activa.
 * Se genera solo, así las noticias nuevas aparecen sin tocar nada.
 */
class SitemapController extends Controller
{
    public function index()
    {
        $urls = collect([
            ['loc' => route('home'),             'freq' => 'weekly',  'prio' => '1.0'],
            ['loc' => route('noticias.index'),   'freq' => 'daily',   'prio' => '0.9'],
            ['loc' => route('nosotros'),         'freq' => 'monthly', 'prio' => '0.7'],
            ['loc' => route('comite-directivo'), 'freq' => 'monthly', 'prio' => '0.6'],
            ['loc' => route('historia-legado'),  'freq' => 'yearly',  'prio' => '0.6'],
            ['loc' => route('mesa.create'),      'freq' => 'yearly',  'prio' => '0.7'],
            ['loc' => route('mesa.consulta'),    'freq' => 'yearly',  'prio' => '0.5'],
        ]);

        try {
            DB::table('Noticia')->where('estado', 'A')
                ->orderByDesc('fecha_publicacion')
                ->get(['noticia_id', 'fecha_publicacion'])
                ->each(fn($n) => $urls->push([
                    'loc'     => route('noticias.show', $n->noticia_id),
                    'lastmod' => substr((string) $n->fecha_publicacion, 0, 10),
                    'freq'    => 'monthly',
                    'prio'    => '0.6',
                ]));
        } catch (\Throwable $e) {
            Log::warning('Sitemap: no se pudieron listar noticias: ' . $e->getMessage());
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
             . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n    <loc>" . e($u['loc']) . "</loc>\n";
            if (!empty($u['lastmod'])) {
                $xml .= "    <lastmod>{$u['lastmod']}</lastmod>\n";
            }
            $xml .= "    <changefreq>{$u['freq']}</changefreq>\n    <priority>{$u['prio']}</priority>\n  </url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
