<?php

namespace App\Services\Competition;

/**
 * Catalogue des critères de classement et de départage, calculés uniquement à partir des données réelles de la
 * plateforme (scores validés, cartons enregistrés). Ajouter un critère = l'ajouter ici et dans Departage::valeur().
 */
final class Criteres
{
    /** clé => [libellé, explication courte, sens : 'haut' (plus = mieux) ou 'bas' (moins = mieux)] */
    public const LISTE = [
        'difference_buts' => ['Différence de buts', 'Buts marqués moins buts encaissés.', 'haut'],
        'buts_marques' => ['Meilleure attaque', 'Le plus de buts marqués.', 'haut'],
        'buts_encaisses' => ['Meilleure défense', 'Le moins de buts encaissés.', 'bas'],
        'fair_play' => ['Fair-play', 'Le moins de points de pénalité selon le barème des cartons.', 'bas'],
        'cartons_jaunes' => ['Moins de cartons jaunes', 'Le moins de cartons jaunes.', 'bas'],
        'victoires' => ['Plus de victoires', 'Le plus de matchs gagnés.', 'haut'],
        'confrontation_directe' => ['Confrontation directe', 'Les résultats des matchs entre les équipes à égalité.', 'haut'],
        'tirage_au_sort' => ['Tirage au sort', 'Ordre tiré au sort par le serveur, une seule fois, et conservé.', 'haut'],
    ];

    /** Règle générale par défaut : celle appliquée jusqu'ici aux poules (aucun changement pour les tournois existants). */
    public const DEFAUT = ['difference_buts', 'buts_marques', 'cartons_jaunes'];

    /** Barème du fair-play par défaut (points de pénalité), modifiable par tournoi. */
    public const BAREME_DEFAUT = ['jaune' => 1, 'jaune_rouge' => 3, 'rouge' => 3];

    public static function libelle(string $cle): string
    {
        return self::LISTE[$cle][0] ?? $cle;
    }

    public static function options(): array
    {
        return array_map(fn ($c) => $c[0], self::LISTE);
    }

    /** Garde les critères connus, sans doublon, dans l'ordre donné. */
    public static function nettoyer(array $criteres): array
    {
        return array_values(array_unique(array_filter($criteres, fn ($c) => is_string($c) && isset(self::LISTE[$c]))));
    }
}
