<?php

namespace App\Services;

use App\Models\Tournoi;

/**
 * Tableau final défini par l'organisation, écrit comme on l'annonce aux présidents :
 *
 *   Premier tour : « 1A-2B, 1B-2A, 1C-2D, 1D-2C »   (QF1 = 1er A contre 2e B, QF2 = 1er B contre 2e A…)
 *   Tour suivant : « 1-3, 2-4 »                       (DF1 = vainqueur QF1 contre vainqueur QF3…)
 *   Tour suivant : « 1-2 »                            (finale)
 *
 * Codes de places : rang + lettre de poule (« 1A », « 2B », « 3C »), ou « R1 », « R2 »… pour les repêchés (dans l'ordre
 * de leur classement). Enregistré dans tournois.tableau_final = ['premier' => '…', 'suivants' => ['…', '…']].
 */
final class TableauPersonnalise
{
    /** Modèle : 4 poules, 2 qualifiés par poule (quarts croisés, demi-finales QF1-QF3 et QF2-QF4). */
    public const MODELE_4_POULES = ['premier' => '1A-2B, 1B-2A, 1C-2D, 1D-2C', 'suivants' => ['1-3, 2-4', '1-2']];

    public const MODELE_2_POULES = ['premier' => '1A-2B, 1B-2A', 'suivants' => ['1-2']];

    public const MODELE_8_POULES = ['premier' => '1A-2B, 1B-2A, 1C-2D, 1D-2C, 1E-2F, 1F-2E, 1G-2H, 1H-2G', 'suivants' => ['1-3, 2-4, 5-7, 6-8', '1-3, 2-4', '1-2']];

    /** « 1A-2B, 1B-2A » → [['1A', '2B'], ['1B', '2A']] (codes en majuscules) */
    public static function duels(string $texte): array
    {
        preg_match_all('/([0-9]+[A-Za-z]|[Rr][0-9]+)\s*[-–]\s*([0-9]+[A-Za-z]|[Rr][0-9]+)/u', $texte, $m, PREG_SET_ORDER);

        return array_map(fn ($x) => [strtoupper($x[1]), strtoupper($x[2])], $m);
    }

    /** « 1-3, 2-4 » ou « QF1-QF3, QF2-QF4 » → [[1, 3], [2, 4]] */
    public static function paires(string $texte): array
    {
        preg_match_all('/[A-Za-z]*\s*(\d+)\s*[-–]\s*[A-Za-z]*\s*(\d+)/u', $texte, $m, PREG_SET_ORDER);

        return array_map(fn ($x) => [(int) $x[1], (int) $x[2]], $m);
    }

    public static function config(Tournoi $t): array
    {
        $c = (array) ($t->tableau_final ?? []);

        return ['premier' => trim((string) ($c['premier'] ?? '')), 'suivants' => array_values(array_filter(array_map(
            fn ($s) => trim(is_array($s) ? (string) ($s['paires'] ?? '') : (string) $s), (array) ($c['suivants'] ?? [])), fn ($s) => $s !== ''))];
    }

    /** Préfixe des matchs selon le nombre de matchs du tour : HF, QF, DF, Finale. */
    public static function prefixe(int $nbMatchs): string
    {
        return match (true) {
            $nbMatchs <= 1 => 'Finale',
            $nbMatchs <= 2 => 'DF',
            $nbMatchs <= 4 => 'QF',
            $nbMatchs <= 8 => 'HF',
            $nbMatchs <= 16 => 'SF',
            default => 'M',
        };
    }

    public static function libelleMatch(int $nbMatchs, int $numero): string
    {
        return $nbMatchs <= 1 ? 'Finale' : self::prefixe($nbMatchs).$numero;
    }

    /** « 1A » → « 1er A », « R2 » → « Repêché 2 » */
    public static function libellePlace(string $code): string
    {
        if (preg_match('/^R(\d+)$/', $code, $m)) {
            return 'Repêché '.$m[1];
        }
        preg_match('/^(\d+)([A-Z])$/', $code, $m);

        return ((int) $m[1] === 1 ? '1er' : $m[1].'e').' '.$m[2];
    }

    /**
     * Vérifie la configuration (sans rien créer). $codesPossibles : places existantes (« 1A », « 2B », « R1 »…) ou null
     * pour ne vérifier que la forme.
     *
     * @return string[] erreurs
     */
    public static function erreurs(array $config, ?array $codesPossibles = null): array
    {
        $e = [];
        $duels = self::duels((string) ($config['premier'] ?? ''));
        if (! $duels) {
            return ['Écrivez les duels du premier tour, par exemple « 1A-2B, 1B-2A, 1C-2D, 1D-2C ».'];
        }
        $codes = array_merge(...$duels);
        if (count($codes) !== count(array_unique($codes))) {
            $e[] = 'Une même place est utilisée deux fois au premier tour.';
        }
        if ($codesPossibles !== null && ($inconnus = array_diff($codes, $codesPossibles))) {
            $e[] = 'Places inconnues pour ce tournoi : '.implode(', ', $inconnus).'.';
        }
        $n = count($duels);
        if ($n & ($n - 1)) {
            $e[] = $n.' duels au premier tour : il en faut 1, 2, 4, 8 ou 16 pour arriver à une finale.';
        }
        foreach (array_values((array) ($config['suivants'] ?? [])) as $i => $texte) {
            $texte = is_array($texte) ? (string) ($texte['paires'] ?? '') : (string) $texte;
            if (trim($texte) === '') {
                continue;
            }
            $p = self::paires($texte);
            $utilises = $p ? array_merge(...$p) : [];
            sort($utilises);
            if ($utilises !== range(1, max(1, $n)) || count($p) * 2 !== $n) {
                $e[] = 'Tour '.($i + 2).' : chaque match du tour précédent (1 à '.$n.') doit être utilisé une fois, par exemple « '
                    .implode(', ', array_map(fn ($k) => $k.'-'.($k + intdiv($n, 2)), range(1, max(1, intdiv($n, 2))))).' ».';
                break;
            }
            $n = count($p);
        }

        return $e;
    }

    /** Places disponibles d'un tournoi (« 1A », « 2A »… selon les poules et le nombre de qualifiés, puis « R1 »…). */
    public static function codesPossibles(Tournoi $t, int $repeches = 4): array
    {
        $parQualifies = max(1, (int) ($t->nbr_equipe_qualifie_poule ?: 2));
        $lettres = $t->poules()->orderBy('nom')->pluck('nom')->map(fn ($n) => strtoupper(substr(trim(preg_replace('/^poule\s*/iu', '', $n)) ?: $n, 0, 1)))->all();
        if (! $lettres) {
            $n = (int) ceil(max(2, (int) $t->max_equipe) / max(2, (int) ($t->max_equipe_poule ?: 4)));
            $lettres = array_map(fn ($i) => chr(65 + $i), range(0, max(0, $n - 1)));
        }
        $codes = [];
        foreach ($lettres as $l) {
            for ($r = 1; $r <= $parQualifies + 1; $r++) {
                $codes[] = $r.$l;
            }
        }
        for ($i = 1; $i <= $repeches; $i++) {
            $codes[] = 'R'.$i;
        }

        return $codes;
    }

    /**
     * Duels réels du premier tour : [equipe_id, equipe_id] dans l'ordre de la configuration (QF1, QF2…).
     * $places : SystemesCroisement::places() (poule, ordrePoule, rang, cle). Les repêchés sont les qualifiés non désignés
     * par un code « rang+lettre », rangés du mieux au moins bien classé.
     */
    public static function duelsReels(Tournoi $t, array $places): array
    {
        $duels = self::duels(self::config($t)['premier']);
        $pris = [];
        $trouver = function (string $code) use ($places, &$pris) {
            if (! preg_match('/^(\d+)([A-Z])$/', $code, $m)) {
                return null;
            }
            foreach ($places as $p) {
                if ((int) $p['rang'] === (int) $m[1] && $p['ordrePoule'] === ord($m[2]) - 65 && ! in_array($p['id'], $pris, true)) {
                    return $pris[] = $p['id'];
                }
            }

            return null;
        };
        $resultat = [];
        foreach ($duels as [$a, $b]) {
            $resultat[] = [$trouver($a), $trouver($b)];
        }
        // Repêchés : les qualifiés restants, du mieux classé au moins bien classé
        $restants = array_values(array_filter($places, fn ($p) => ! in_array($p['id'], $pris, true)));
        usort($restants, fn ($x, $y) => [$y['cle'], $x['rang']] <=> [$x['cle'], $y['rang']]);
        foreach ($duels as $i => [$a, $b]) {
            foreach ([0 => $a, 1 => $b] as $cote => $code) {
                if (preg_match('/^R(\d+)$/', $code, $m)) {
                    $resultat[$i][$cote] = $restants[(int) $m[1] - 1]['id'] ?? null;
                }
            }
        }

        return $resultat;
    }

    /** Appariement du tour n°$index (0 = 2e tour) : [[1, 3], [2, 4]] ou null s'il n'est pas défini. */
    public static function pairesTour(Tournoi $t, int $index): ?array
    {
        $s = self::config($t)['suivants'][$index] ?? null;

        return $s ? self::paires($s) : null;
    }
}
