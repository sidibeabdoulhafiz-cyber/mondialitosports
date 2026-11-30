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

    public const DESCRIPTION = 'Mondialito Sports, le média qui fait vivre le sport : actualité sportive en Côte d’Ivoire, en Afrique et dans le monde, couverture des compétitions, portraits et valorisation des sportifs.';

    protected static ?string $description = null;

    protected static ?string $image = null;

    /** Largeur et hauteur de l'image de partage quand elles sont connues (visuels générés). */
    protected static ?array $tailleImage = null;

    protected static string $type = 'website';

    protected static bool $indexable = true;

    /** @var array<int, array<string, mixed>> */
    protected static array $jsonLd = [];

    public static function page(?string $description = null, ?string $image = null, string $type = 'website', bool $indexable = true): void
    {
        static::$description = $description;
        static::$image = $image;
        static::$tailleImage = null;
        static::$type = $type;
        static::$indexable = $indexable;
    }

    /** Image de partage générée (1200 × 630) : les réseaux l'affichent en grand sans attendre. */
    public static function visuel(string $url, int $largeur = 1200, int $hauteur = 630): void
    {
        static::$image = $url;
        static::$tailleImage = [$largeur, $hauteur];
    }

    public static function tailleImage(): ?array
    {
        return static::$tailleImage;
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
            '@type' => 'NewsMediaOrganization',
            'name' => static::SITE,
            'url' => url('/'),
            'logo' => asset('images/logo-noir.png'),
            'description' => 'Média sportif ivoirien omnisports : actualité, couverture des compétitions, valorisation des sportifs et organisation de compétitions (Mondialito, KO Mondialito, Veteran Ligue).',
            'slogan' => 'Le média qui fait vivre le sport.',
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Toumodi', 'addressCountry' => 'CI'],
            'sameAs' => array_values(array_filter(config('mondialito.reseaux', []))),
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
