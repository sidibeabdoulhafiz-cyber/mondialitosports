<?php

namespace App\Support;

use App\Models\Tournoi;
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

    public const DESCRIPTION = 'Mondialito Sports, média ivoirien qui fait vivre le sport : actualités, résultats, portraits. Organisateur du Mondialito de Toumodi, tournoi phare du Bélier.';

    /** Qui nous sommes, en une phrase (données structurées, page À propos). */
    public const IDENTITE = 'Mondialito Sports est une structure ivoirienne qui fait la promotion du sport : média sportif (actualités, résultats, portraits), couverture des compétitions et organisation de tournois, dont le Mondialito de Toumodi, tournoi principal de la région du Bélier.';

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

    /** Zones privées (compte, billets, paiements, gestion, connexion) : jamais indexées, même si la page l'oublie. */
    public const CHEMINS_PRIVES = [
        'admin', 'admin/*', 'mon-espace', 'mon-espace/*', 'mes-billets/*', 'bien-demarrer', 'gestion-matchs', 'gestion-matchs/*',
        'controle', 'controle/*', 'paiement/*', 'justificatifs/*', 'licence/*', 'se-connecter', 'confirmer-mon-adresse',
        'login', 'register', 'forgot-password', 'reset-password/*', 'verify-email*', 'confirm-password', 'dashboard', 'settings*',
    ];

    public static function indexable(): bool
    {
        return static::$indexable && app()->isProduction() && ! request()->is(...self::CHEMINS_PRIVES);
    }

    /** Bloc schema.org Service : un métier de Mondialito Sports, rattaché à l'organisation. */
    public static function service(string $nom, string $description, string $url): array
    {
        return [
            '@type' => 'Service',
            'name' => $nom,
            'serviceType' => $nom,
            'description' => $description,
            'url' => $url,
            'inLanguage' => 'fr',
            'provider' => ['@id' => rtrim(url('/'), '/').'/#organisation'],
            'areaServed' => [
                ['@type' => 'City', 'name' => 'Toumodi'],
                ['@type' => 'Country', 'name' => 'Côte d’Ivoire'],
            ],
            'availableChannel' => ['@type' => 'ServiceChannel', 'serviceUrl' => route('contact')],
        ];
    }

    /**
     * Bloc FAQPage. Les mêmes questions doivent être affichées sur la page (Google l'exige).
     *
     * @param  array<int, array{0: string, 1: string}>  $questions
     */
    public static function faq(array $questions): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($q) => [
                '@type' => 'Question', 'name' => $q[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]],
            ], $questions),
        ];
    }

    /** @param  array<string, string>  $etapes  libellé => url */
    public static function filAriane(array $etapes): array
    {
        $i = 0;

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(function ($libelle, $url) use (&$i) {
                return ['@type' => 'ListItem', 'position' => ++$i, 'name' => $libelle, 'item' => $url];
            }, array_keys($etapes), $etapes),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    /**
     * Qui est Mondialito Sports, dit aux moteurs de recherche et aux assistants (Google, Gemini…) : un média qui
     * promeut le sport ivoirien, basé à Toumodi, organisateur du Mondialito de Toumodi, tournoi phare de la région.
     * Les identifiants @id relient ces blocs entre eux et aux tournois (SeoTournoi).
     */
    public static function blocsJsonLd(): array
    {
        $racine = rtrim(url('/'), '/');

        return [[
            '@context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => ['NewsMediaOrganization', 'SportsOrganization'],
                    '@id' => $racine.'/#organisation',
                    'name' => static::SITE,
                    'alternateName' => ['Mondialito', 'Mondialito Sports Côte d’Ivoire'],
                    'url' => $racine,
                    'logo' => ['@type' => 'ImageObject', 'url' => url(\App\Support\IconeSite::url('application-512.png')), 'width' => 512, 'height' => 512],
                    'image' => asset('images/partage-defaut.jpg'),
                    'description' => static::IDENTITE,
                    'slogan' => 'Le média qui fait vivre le sport.',
                    'sport' => ['Football', 'Maracana', 'Football petits poteaux'],
                    'knowsAbout' => ['Sport en Côte d’Ivoire', 'Football amateur', 'Tournois de football', 'Maracana', 'Mondialito de Toumodi'],
                    'foundingLocation' => ['@type' => 'Place', 'name' => 'Toumodi, Côte d’Ivoire'],
                    'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Toumodi', 'addressRegion' => 'Bélier', 'addressCountry' => 'CI'],
                    'areaServed' => ['@type' => 'Country', 'name' => 'Côte d’Ivoire'],
                    'email' => static::reglage('email'),
                    'telephone' => static::reglage('telephone'),
                    'event' => ['@id' => $racine.'/#mondialito-de-toumodi'],
                    'sameAs' => static::reseaux(),
                ], fn ($v) => $v !== null && $v !== []),
                [
                    '@type' => 'EventSeries',
                    '@id' => $racine.'/#mondialito-de-toumodi',
                    'name' => 'Mondialito de Toumodi',
                    'alternateName' => ['Tournoi Mondialito', 'Mondialito'],
                    'description' => 'Tournoi de football organisé chaque année par Mondialito Sports à Toumodi : le tournoi principal de la région du Bélier, en Côte d’Ivoire.',
                    'sport' => 'Football',
                    'location' => ['@type' => 'Place', 'name' => 'Toumodi', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Toumodi', 'addressRegion' => 'Bélier', 'addressCountry' => 'CI']],
                    'organizer' => ['@id' => $racine.'/#organisation'],
                    'url' => $racine.'/tournois',
                    // Demandés par Google (Search Console, données structurées Événements)
                    ...static::seriePerformerEtOffres($racine),
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => $racine.'/#site',
                    'name' => static::SITE,
                    'alternateName' => 'Mondialito',
                    'url' => $racine,
                    'inLanguage' => 'fr',
                    'publisher' => ['@id' => $racine.'/#organisation'],
                ],
            ],
        ], ...static::$jsonLd];
    }

    /** Liens des réseaux sociaux réglés dans l'administration (sinon ceux de la configuration). */
    public static function reseaux(): array
    {
        $liens = [];
        foreach (['facebook', 'instagram', 'tiktok', 'youtube', 'x'] as $reseau) {
            $liens[] = static::reglage('reseau_'.$reseau);
        }
        $liens = array_values(array_unique(array_filter($liens)));

        return $liens ?: array_values(array_filter(config('mondialito.reseaux', [])));
    }

    /**
     * « performer » et « offers » de la série « Mondialito de Toumodi » (présente sur toutes les pages) : l'organisateur
     * et l'entrée libre. Les équipes et les billets d'une édition restent sur les pages de ce tournoi (SeoTournoi),
     * pour ne jamais apparaître dans la page d'un autre tournoi.
     */
    private static function seriePerformerEtOffres(string $racine): array
    {
        return [
            'performer' => [['@type' => 'SportsOrganization', '@id' => $racine.'/#organisation', 'name' => static::SITE]],
            'offers' => [['@type' => 'Offer', 'name' => 'Entrée libre', 'price' => 0, 'priceCurrency' => 'XOF',
                'url' => $racine.'/tournois', 'availability' => 'https://schema.org/InStock']],
        ];
    }

    private static function reglage(string $cle): ?string
    {
        try {
            return Parametres::valeur($cle) ?: null;
        } catch (\Throwable) {
            return null;
        }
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
