<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Métadonnées de la page en cours (titre, description, image de partage, données structurées).
 *
 * Un composant Livewire « pleine page » appelle Seo::page(...) dans render() ;
 * le layout (rendu juste après) lit ces valeurs dans partials/seo.blade.php.
 * Sans appel, des valeurs par défaut propres à Mondialito Sports sont utilisées.
 */
class Seo
{
    public const SITE = 'Mondialito Sports';

    public const DESCRIPTION = 'Mondialito Sports : promotion du sport en Côte d’Ivoire. Actualités sportives, mise en valeur des talents, '
        .'accompagnement de projets sportifs et organisation de tournois.';

    protected static ?string $description = null;

    protected static ?string $image = null;

    protected static string $type = 'website';

    protected static bool $indexable = true;

    /** @var array<int, array<string, mixed>> */
    protected static array $jsonLd = [];

    public static function page(?string $description = null, ?string $image = null, string $type = 'website', bool $indexable = true): void
    {
        static::$description = $description;
        static::$image = $image;
        static::$type = $type;
        static::$indexable = $indexable;
    }

    /** Ajoute un bloc de données structurées schema.org (SportsEvent, NewsArticle…). */
    public static function jsonLd(array $data): void
    {
        static::$jsonLd[] = ['@context' => 'https://schema.org'] + $data;
    }

    public static function description(): string
    {
        $d = static::$description ?: static::DESCRIPTION;

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($d))), 158, '…');
    }

    /** URL absolue de l'image de partage (WhatsApp, Facebook…), 1200×630 conseillé. */
    public static function image(): string
    {
        return static::url(static::$image) ?? asset('images/partage-defaut.jpg');
    }

    public static function type(): string
    {
        return static::$type;
    }

    public static function indexable(): bool
    {
        return static::$indexable && app()->isProduction();
    }

    /** @return array<int, array<string, mixed>> */
    public static function blocsJsonLd(): array
    {
        return [[
            '@context' => 'https://schema.org',
            '@type' => 'SportsOrganization',
            'name' => static::SITE,
            'url' => url('/'),
            'logo' => asset('images/logo-noir.png'),
            'description' => 'Structure de promotion du sport en Côte d’Ivoire : actualités, valorisation des talents, accompagnement de projets sportifs et organisation de tournois.',
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Toumodi', 'addressCountry' => 'CI'],
            'sameAs' => array_values(array_filter(config('mondialito.reseaux', []))),
            'founder' => ['@type' => 'Person', 'name' => config('mondialito.fondateur.nom')],
        ], ...static::$jsonLd];
    }

    /** Transforme un chemin du disque « public » (storage) ou une URL en URL absolue. */
    public static function url(?string $chemin): ?string
    {
        if (blank($chemin)) {
            return null;
        }
        if (Str::startsWith($chemin, ['http://', 'https://'])) {
            return $chemin;
        }
        if (Str::startsWith($chemin, ['/', 'images/'])) {
            return asset(ltrim($chemin, '/'));
        }

        return asset('storage/'.ltrim($chemin, '/'));
    }

    /** Remise à zéro (tests, requêtes successives dans un même processus). */
    public static function reinitialiser(): void
    {
        static::$description = null;
        static::$image = null;
        static::$type = 'website';
        static::$indexable = true;
        static::$jsonLd = [];
    }
}
