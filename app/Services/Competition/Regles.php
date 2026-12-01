<?php

namespace App\Services\Competition;

use App\Models\Phase;
use App\Models\Tournoi;

/**
 * Règles de classement d'un tournoi (mission §3) sur deux niveaux :
 *  1. la règle générale du tournoi (critères ordonnés) ;
 *  2. des règles particulières par phase, qui héritent de la règle générale, la remplacent, ou la complètent
 *     (critères de la phase d'abord, puis ceux de la règle générale).
 *
 * Une phase se désigne par une clé : « groupes », « tour_1 », « tour_2 »… (ordre de jeu), ou par son nom de tour
 * (« huitieme_finale », « quart_finale », « demi_finale », « barrage », « finale »). La clé la plus précise l'emporte.
 */
final class Regles
{
    public const MODES = ['herite' => 'Hérite des règles générales', 'propres' => 'Ses propres critères', 'combinees' => 'Ses critères, puis les règles générales'];

    public const NULS = [
        'tirs_au_but' => 'Tirs au but',
        'prolongations_tab' => 'Prolongations puis tirs au but',
        'criteres' => 'Critères de départage du tournoi (si le règlement le prévoit)',
    ];

    public const IMPAIRS = [
        'exemption_tirage' => 'Une équipe exemptée par tirage au sort',
        'exemption_criteres' => 'L’équipe la mieux classée selon les critères est exemptée',
        'repechage' => 'Le meilleur perdant est repêché selon les critères',
    ];

    public static function generales(Tournoi $t): array
    {
        $c = Criteres::nettoyer((array) ($t->criteres ?? []));

        return $c ?: Criteres::DEFAUT;
    }

    public static function bareme(Tournoi $t): array
    {
        return array_map('intval', array_merge(Criteres::BAREME_DEFAUT, array_filter((array) ($t->bareme_fair_play ?? []), fn ($v) => is_numeric($v))));
    }

    /** Clés possibles d'une phase, de la plus précise à la plus générale. */
    public static function cles(?Phase $p, ?int $numeroTour = null, ?string $type = null): array
    {
        $type ??= $p?->type instanceof \BackedEnum ? $p->type->value : $p?->type;
        $numeroTour ??= $p?->numero_tour;

        return array_values(array_filter([$type === 'groupes' ? 'groupes' : null,
            $type && ! in_array($type, ['groupes', 'tour'], true) ? $type : null,
            $numeroTour ? 'tour_'.$numeroTour : null]));
    }

    /** Règle particulière qui s'applique (ou null : la règle générale). */
    public static function particuliere(Tournoi $t, array $cles): ?array
    {
        $regles = collect((array) ($t->regles_phases ?? []))->filter(fn ($r) => is_array($r) && filled($r['phase'] ?? null));
        foreach ($cles as $cle) {
            if ($r = $regles->first(fn ($r) => $r['phase'] === $cle)) {
                return $r;
            }
        }

        return null;
    }

    /**
     * Critères à appliquer, dans l'ordre, pour une phase.
     *
     * @return array{criteres: string[], source: string}
     */
    public static function pour(Tournoi $t, array $cles): array
    {
        $generales = self::generales($t);
        $r = self::particuliere($t, $cles);
        $propres = Criteres::nettoyer((array) ($r['criteres'] ?? []));
        if (! $r || ($r['mode'] ?? 'herite') === 'herite' || ! $propres) {
            return ['criteres' => $generales, 'source' => 'Règles générales du tournoi'];
        }
        if ($r['mode'] === 'propres') {
            return ['criteres' => $propres, 'source' => 'Règles propres à cette phase'];
        }

        return ['criteres' => Criteres::nettoyer([...$propres, ...$generales]), 'source' => 'Règles de la phase, puis règles générales'];
    }

    public static function texte(array $criteres): string
    {
        return collect($criteres)->map(fn ($c, $i) => ($i + 1).'. '.Criteres::libelle($c))->implode(' · ');
    }
}
