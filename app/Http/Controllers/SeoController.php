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
            ['loc' => route('tournois'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('actualites'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => route('services.organisation-de-tournois'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('services.couverture-mediatique'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('services.partenariat-sponsoring'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('apropos'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => route('carrieres'), 'priority' => '0.6', 'changefreq' => 'weekly'],
            ['loc' => route('guide'), 'priority' => '0.4', 'changefreq' => 'monthly'],
            ['loc' => route('contact'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => route('historique'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => route('palmares'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => route('legal.confidentialite'), 'priority' => '0.2', 'changefreq' => 'yearly'],
            ['loc' => route('legal.conditions'), 'priority' => '0.2', 'changefreq' => 'yearly'],
            ['loc' => route('legal.cookies'), 'priority' => '0.2', 'changefreq' => 'yearly'],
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
            ->get(['id', 'slug', 'updated_at'])
            ->each(function ($t) use ($urls) {
                foreach (['tournois.show' => '0.9', 'tournois.matchs' => '0.8', 'tournois.classements' => '0.7', 'tournois.phase-finale' => '0.7', 'tournois.equipes' => '0.6'] as $r => $prio) {
                    $urls->push(['loc' => route($r, $t), 'lastmod' => $t->updated_at?->toAtomString(), 'priority' => $prio, 'changefreq' => 'daily']);
                }
            });

        // Billetterie et votes (pages faites pour être partagées)
        if (\App\Models\OffreBillet::enVente()->exists()) {
            $urls->push(['loc' => route('billetterie'), 'priority' => '0.7', 'changefreq' => 'daily']);
            \App\Models\OffreBillet::enVente()->get(['id', 'updated_at'])->each(fn ($o) => $urls->push([
                'loc' => route('billetterie.offre', $o), 'lastmod' => $o->updated_at?->toAtomString(), 'priority' => '0.6', 'changefreq' => 'daily',
            ]));
        }
        $votes = \App\Models\Vote::publies()->get(['slug', 'updated_at']);
        if ($votes->isNotEmpty()) {
            $urls->push(['loc' => route('votes'), 'priority' => '0.6', 'changefreq' => 'daily']);
            $votes->each(fn ($v) => $urls->push(['loc' => route('votes.show', $v), 'lastmod' => $v->updated_at?->toAtomString(), 'priority' => '0.6', 'changefreq' => 'daily']));
        }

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
            .'<title>Mondialito Sports | Actualités</title>'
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

    /** Zones privées fermées aux robots (compte, billets, paiements, gestion des matchs, connexion). */
    public const ROBOTS_INTERDITS = [
        '/admin', '/mon-espace', '/mes-billets/', '/bien-demarrer', '/gestion-matchs', '/controle', '/paiement/',
        '/justificatifs/', '/licence/', '/se-connecter', '/confirmer-mon-adresse', '/dashboard', '/settings', '/login', '/register', '/webhooks/',
    ];

    public function robots(): Response
    {
        // Hors production (local, test), on demande aux robots de ne rien indexer.
        $contenu = app()->isProduction()
            ? "User-agent: *\nAllow: /\n".collect(self::ROBOTS_INTERDITS)->map(fn ($c) => 'Disallow: '.$c)->implode("\n")."\n\nSitemap: ".route('sitemap')."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($contenu, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
