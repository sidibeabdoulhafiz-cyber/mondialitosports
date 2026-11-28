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

        Actualite::where('est_publie', true)->latest('published_at')->limit(1000)
            ->get(['slug', 'updated_at'])
            ->each(fn ($a) => $urls->push([
                'loc' => route('actualites.show', $a->slug),
                'lastmod' => $a->updated_at?->toAtomString(),
                'priority' => '0.7', 'changefreq' => 'monthly',
            ]));

        Tournoi::whereIn('statut', ['ouvert', 'en_cours', 'termine'])
            ->get(['id', 'updated_at'])
            ->each(fn ($t) => $urls->push([
                'loc' => route('tournois.phase-finale', $t->id),
                'lastmod' => $t->updated_at?->toAtomString(),
                'priority' => '0.7', 'changefreq' => 'daily',
            ]));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.e($u['loc']).'</loc>'
                .(! empty($u['lastmod']) ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '')
                .'<changefreq>'.$u['changefreq'].'</changefreq><priority>'.$u['priority'].'</priority></url>'."\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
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
