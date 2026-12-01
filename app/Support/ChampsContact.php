<?php

namespace App\Support;

/**
 * Les trois formulaires guidés de la page Contact (mission §10) : champs propres à chaque type, libellés et règles.
 * Les réponses sont gardées dans DemandeContact::details.
 */
final class ChampsContact
{
    public const SERVICES = [
        'organisation' => 'Organisation complète', 'inscriptions' => 'Inscriptions et paiements en ligne',
        'billetterie' => 'Billetterie', 'communication' => 'Communication et visuels',
        'documents' => 'Feuilles de match et documents', 'arbitrage' => 'Arbitrage',
    ];

    public const FORMATS = ['poules' => 'Poules puis phase finale', 'elimination' => 'Élimination directe', 'conseil' => 'Je souhaite un conseil'];

    public const BESOINS = [
        'publicite' => 'Publicité sur le site', 'partenariat' => 'Partenariat ou sponsoring d’un tournoi',
        'couverture' => 'Couverture médiatique d’un événement', 'publication' => 'Publier une information ou un résultat',
    ];

    private const LIBELLES = [
        'ville' => 'Ville', 'discipline' => 'Discipline', 'nb_equipes' => 'Nombre d’équipes', 'periode' => 'Période souhaitée',
        'format' => 'Format', 'services' => 'Services souhaités', 'budget' => 'Budget indicatif', 'besoin' => 'Besoin',
        'evenement' => 'Événement concerné',
    ];

    public static function libelle(string $cle): string
    {
        return self::LIBELLES[$cle] ?? ucfirst(str_replace('_', ' ', $cle));
    }

    /** Règles de validation des champs propres au type (préfixe details.). */
    public static function regles(string $type): array
    {
        return match ($type) {
            'organisation' => [
                'details.ville' => ['required', 'string', 'max:80'],
                'details.discipline' => ['required', 'string', 'max:60'],
                'details.nb_equipes' => ['required', 'integer', 'min:2', 'max:128'],
                'details.periode' => ['required', 'string', 'max:80'],
                'details.format' => ['nullable', 'in:'.implode(',', array_keys(self::FORMATS))],
                'details.services' => ['nullable', 'array'],
                'details.services.*' => ['in:'.implode(',', array_keys(self::SERVICES))],
                'details.budget' => ['nullable', 'string', 'max:60'],
            ],
            'communication' => [
                'details.besoin' => ['required', 'in:'.implode(',', array_keys(self::BESOINS))],
                'details.evenement' => ['nullable', 'string', 'max:160'],
                'details.periode' => ['nullable', 'string', 'max:80'],
                'details.budget' => ['nullable', 'string', 'max:60'],
            ],
            default => [],
        };
    }

    /** Valeurs lisibles à enregistrer (libellés plutôt que codes), sans les champs vides. */
    public static function lisibles(string $type, array $details): array
    {
        $d = array_intersect_key($details, array_flip(array_map(fn ($k) => substr($k, 8), array_filter(array_keys(self::regles($type)), fn ($k) => ! str_contains($k, '*')))));
        if (isset($d['services'])) {
            $d['services'] = array_values(array_map(fn ($s) => self::SERVICES[$s] ?? $s, (array) $d['services']));
        }
        if (isset($d['format'])) {
            $d['format'] = self::FORMATS[$d['format']] ?? $d['format'];
        }
        if (isset($d['besoin'])) {
            $d['besoin'] = self::BESOINS[$d['besoin']] ?? $d['besoin'];
        }

        return array_filter($d, fn ($v) => filled($v));
    }
}
