<?php

namespace App\Http\Controllers;

use App\Models\Actualite;
use App\Models\Tournoi;
use Illuminate\Http\Response;

/**
 * sitemap.xml et robots.txt générés à partir des données réelles,
 * pour que Google découvre les pages publiques (et ignore l'administration).
 */
class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $urls = collect([
            ['loc' => route('accueil'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('tournoi.accueil'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('tournoi.matchs'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('tournoi.classements'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => route('tournoi.equipes'), 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => route('actualites'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => route('apropos'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => route('contact'), 'priority' => '0.5', 'changefreq' => 'monthly'],
        ]);

        Actualite::publiees()->latest('published_at')->limit(1000)
            ->get(['slug', 'updated_at', 'image'])
            ->each(fn ($a) => $urls->push([
                'loc' => route('actualites.show', $a->slug),
                'lastmod' => $a->updated_at?->toAtomString(),
                'image' => $a->image ? asset('storage/'.$a->image) : null,
                'priority' => '0.7', 'changefreq' => 'monthly',
            ]));

        // Pages « sujet » : une par mot-clé utilisé dans les articles publiés
        Actualite::publiees()->whereNotNull('mots_cles')->get(['mots_cles'])
            ->flatMap(fn ($a) => $a->liste_mots_cles)
            ->map(fn ($m) => \Illuminate\Support\Str::slug($m))->filter()->unique()
            ->each(fn ($s) => $urls->push(['loc' => route('actualites.sujet', $s), 'priority' => '0.5', 'changefreq' => 'weekly']));

        Tournoi::whereIn('statut', ['ouvert', 'en_cours', 'termine'])
            ->get(['id', 'updated_at'])
            ->each(fn ($t) => $urls->push([
                'loc' => route('tournois.phase-finale', $t->id),
                'lastmod' => $t->updated_at?->toAtomString(),
                'priority' => '0.7', 'changefreq' => 'daily',
            ]));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.e($u['loc']).'</loc>'
                .(! empty($u['lastmod']) ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '')
                .(! empty($u['image']) ? '<image:image><image:loc>'.e($u['image']).'</image:loc></image:image>' : '')
                .'<changefreq>'.$u['changefreq'].'</changefreq><priority>'.$u['priority'].'</priority></url>'."\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** Flux RSS des actualités (lecteurs RSS, agrégateurs, découverte par les moteurs). */
    public function flux(): Response
    {
        $items = Actualite::publiees()->latest('published_at')->take(30)->get();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>'
            .'<title>Mondialito Sports — Actualités</title>'
            .'<link>'.e(route('actualites')).'</link>'
            .'<atom:link href="'.e(route('actualites.flux')).'" rel="self" type="application/rss+xml"/>'
            .'<description>Résultats, annonces et temps forts du football à Toumodi.</description>'
            .'<language>fr</language>';
        foreach ($items as $a) {
            $xml .= '<item><title>'.e($a->titre).'</title>'
                .'<link>'.e(route('actualites.show', $a->slug)).'</link>'
                .'<guid isPermaLink="true">'.e(route('actualites.show', $a->slug)).'</guid>'
                .'<pubDate>'.$a->published_at?->toRssString().'</pubDate>'
                .'<description>'.e($a->extrait).'</description>'
                .collect($a->liste_mots_cles)->map(fn ($m) => '<category>'.e($m).'</category>')->implode('')
                .'</item>';
        }
        $xml .= '</channel></rss>';

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        // Hors production (local, test), on demande aux robots de ne rien indexer.
        $contenu = app()->isProduction()
            ? "User-agent: *\nDisallow: /admin\nDisallow: /dashboard\nDisallow: /settings\nDisallow: /login\nDisallow: /register\n\nSitemap: ".route('sitemap')."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($contenu, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
