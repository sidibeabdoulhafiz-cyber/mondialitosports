<?php

namespace App\Services\Competition;

/**
 * Formats « par étapes » : une compétition = une suite d'étapes enregistrée dans le tournoi (tournois.etapes).
 *
 * Une étape, c'est :
 *  - nom et type de phase (tour, barrage, huitièmes, quarts, demi-finales, finale) ;
 *  - entrantes : « inscrites » (1re étape), ou une combinaison de « vainqueurs » (de l'étape précédente, hors
 *    équipes protégées), « protegees » (équipes qualifiées directement par une étape antérieure) et « perdants » ;
 *  - appariement : « tirage » (tirage intégral), « tirage_protege » (chaque équipe protégée affronte une équipe
 *    non protégée, deux protégées ne se rencontrent jamais), ou « tableau » (paires fixes à partir des matchs de
 *    l'étape précédente : « 1-4, 2-3 » = vainqueur du match 1 contre vainqueur du match 4…) ;
 *  - qualification directe (facultative) : après l'étape, les N meilleurs vainqueurs selon des critères ordonnés
 *    deviennent « protégés » et sautent l'étape suivante.
 *
 * Le Format Challenge (24 équipes) n'est qu'un modèle de cette mécanique ; le format personnalisé l'édite librement.
 */
final class Etapes
{
    public const ENTRANTES = ['inscrites' => 'Équipes inscrites', 'vainqueurs' => 'Vainqueurs de l’étape précédente',
        'protegees' => 'Équipes qualifiées directement (protégées)', 'perdants' => 'Perdants de l’étape précédente'];

    public const APPARIEMENTS = ['tirage' => 'Tirage au sort intégral', 'tirage_protege' => 'Tirage avec protection (deux protégées ne se rencontrent pas)',
        'tableau' => 'Tableau fixe (paires à partir des matchs précédents)'];

    public const TYPES = ['auto' => 'Automatique (selon le nombre d’équipes)', 'tour' => 'Tour', 'barrage' => 'Barrages', 'huitieme_finale' => 'Huitièmes de finale',
        'quart_finale' => 'Quarts de finale', 'demi_finale' => 'Demi-finales', 'finale' => 'Finale'];

    /** Modèle « Challenge » pour 24 équipes (spécification de référence). */
    public static function challenge24(): array
    {
        return [
            ['nom' => 'Premier tour', 'type' => 'tour', 'entrantes' => ['inscrites'], 'appariement' => 'tirage',
                'qualification_directe' => true, 'nombre_directes' => 4, 'criteres_directes' => ['buts_marques', 'difference_buts', 'buts_encaisses', 'fair_play'],
                'dernier_recours' => 'tirage_au_sort', 'performances' => 'etape'],
            ['nom' => 'Barrages', 'type' => 'barrage', 'entrantes' => ['vainqueurs'], 'appariement' => 'tirage'],
            ['nom' => 'Quarts de finale', 'type' => 'quart_finale', 'entrantes' => ['vainqueurs', 'protegees'], 'appariement' => 'tirage_protege'],
            ['nom' => 'Demi-finales', 'type' => 'demi_finale', 'entrantes' => ['vainqueurs'], 'appariement' => 'tableau', 'paires' => '1-4, 2-3'],
            ['nom' => 'Finale', 'type' => 'finale', 'entrantes' => ['vainqueurs'], 'appariement' => 'tableau', 'paires' => '1-2'],
        ];
    }

    public static function normaliser(array $e): array
    {
        return [
            'nom' => trim((string) ($e['nom'] ?? '')) ?: 'Étape',
            'type' => array_key_exists($e['type'] ?? '', self::TYPES) ? $e['type'] : 'auto',
            'entrantes' => array_values(array_intersect(array_keys(self::ENTRANTES), (array) ($e['entrantes'] ?? []))),
            'appariement' => array_key_exists($e['appariement'] ?? '', self::APPARIEMENTS) ? $e['appariement'] : 'tirage',
            'paires' => trim((string) ($e['paires'] ?? '')),
            'qualification_directe' => (bool) ($e['qualification_directe'] ?? false),
            'nombre_directes' => max(0, (int) ($e['nombre_directes'] ?? 0)),
            'criteres_directes' => Criteres::nettoyer((array) ($e['criteres_directes'] ?? [])),
            'dernier_recours' => in_array($e['dernier_recours'] ?? 'tirage_au_sort', ['tirage_au_sort', 'aucun'], true) ? ($e['dernier_recours'] ?? 'tirage_au_sort') : 'tirage_au_sort',
            'performances' => ($e['performances'] ?? 'etape') === 'cumul' ? 'cumul' : 'etape',
        ];
    }

    /** « 1-4, 2-3 » → [[1, 4], [2, 3]] */
    public static function paires(string $texte): array
    {
        preg_match_all('/(\d+)\s*[-–]\s*(\d+)/', $texte, $m, PREG_SET_ORDER);

        return array_map(fn ($x) => [(int) $x[1], (int) $x[2]], $m);
    }

    /** Critères de la qualification directe, complétés par le critère de dernier recours. */
    public static function criteresDirectes(array $e): array
    {
        $c = $e['criteres_directes'] ?: Criteres::DEFAUT;
        if ($e['dernier_recours'] === 'tirage_au_sort' && ! in_array('tirage_au_sort', $c, true)) {
            $c[] = 'tirage_au_sort';
        }

        return $c;
    }

    /**
     * Vérifie la cohérence mathématique de toute la compétition pour $n équipes, sans rien créer.
     *
     * @return array{ok: bool, erreurs: string[], plan: array<int, array>}
     */
    public static function valider(array $etapes, int $n, bool $petiteFinale = false): array
    {
        $erreurs = [];
        $plan = [];
        $etapes = array_values(array_map([self::class, 'normaliser'], $etapes));
        if (! $etapes) {
            return ['ok' => false, 'erreurs' => ['Ajoutez au moins une étape.'], 'plan' => []];
        }
        if ($n < 2) {
            $erreurs[] = 'Il faut au moins 2 équipes.';
        }
        $vainqueurs = $perdants = $protegees = 0;
        foreach ($etapes as $i => $e) {
            $num = $i + 1;
            $libelle = 'Étape '.$num.' (« '.$e['nom'].' »)';
            if ($i === 0 && $e['entrantes'] !== ['inscrites']) {
                $erreurs[] = $libelle.' : la 1re étape réunit les équipes inscrites.';
            }
            if ($i > 0 && (! $e['entrantes'] || in_array('inscrites', $e['entrantes'], true))) {
                $erreurs[] = $libelle.' : choisissez d’où viennent les équipes (vainqueurs, protégées, perdants).';
            }
            $entrees = $i === 0 ? $n : (in_array('vainqueurs', $e['entrantes'], true) ? $vainqueurs : 0)
                + (in_array('protegees', $e['entrantes'], true) ? $protegees : 0) + (in_array('perdants', $e['entrantes'], true) ? $perdants : 0);
            $protegeesEntrantes = in_array('protegees', $e['entrantes'], true) ? $protegees : 0;
            if ($i > 0 && ! in_array('protegees', $e['entrantes'], true) && $protegees > 0 && $i === count($etapes) - 1) {
                $erreurs[] = $protegees.' équipe(s) qualifiée(s) directement ne rejoignent jamais la compétition : ajoutez « protégées » à une étape.';
            }
            if ($entrees < 2) {
                $erreurs[] = $libelle.' : '.$entrees.' équipe(s) seulement, impossible de jouer un match.';
                break;
            }
            if ($entrees % 2 === 1) {
                $erreurs[] = $libelle.' : nombre impair d’équipes ('.$entrees.'). Ajustez le nombre d’équipes qualifiées directement ou les étapes.';
            }
            $matchs = intdiv($entrees, 2);
            if ($e['appariement'] === 'tirage_protege' && $protegeesEntrantes > $entrees - $protegeesEntrantes) {
                $erreurs[] = $libelle.' : '.$protegeesEntrantes.' équipes protégées pour '.($entrees - $protegeesEntrantes).' non protégées : deux protégées se rencontreraient.';
            }
            if ($e['appariement'] === 'tableau') {
                $paires = self::paires($e['paires']);
                $attendu = range(1, max(1, $i > 0 ? $plan[$i - 1]['matchs'] : 0));
                $utilises = array_merge(...array_map(fn ($p) => $p, $paires ?: [[]]));
                sort($utilises);
                if ($i === 0 || ! $paires || $utilises !== $attendu || in_array('protegees', $e['entrantes'], true) || $e['entrantes'] !== ['vainqueurs']) {
                    $erreurs[] = $libelle.' : le tableau fixe doit utiliser une fois chaque match de l’étape précédente (ex. « '.implode(', ', array_map(fn ($k) => $k.'-'.($i > 0 ? $plan[$i - 1]['matchs'] + 1 - $k : 2), range(1, max(1, intdiv($i > 0 ? $plan[$i - 1]['matchs'] : 2, 2))))).' »), avec les seuls vainqueurs.';
                }
            }
            $directes = $e['qualification_directe'] ? $e['nombre_directes'] : 0;
            if ($directes >= $matchs) {
                $erreurs[] = $libelle.' : '.$directes.' qualifiées directement sur '.$matchs.' vainqueurs, il ne resterait personne pour l’étape suivante.';
            }
            $plan[] = ['numero' => $num, 'nom' => $e['nom'], 'type' => $e['type'], 'equipes' => $entrees, 'matchs' => $matchs,
                'protegees_entrantes' => $protegeesEntrantes, 'directes' => $directes, 'appariement' => $e['appariement'], 'paires' => $e['paires'], 'etape' => $e];
            $protegees = $protegees - $protegeesEntrantes + $directes;
            $vainqueurs = $matchs - $directes;
            $perdants = $matchs;
        }
        $dernier = end($plan);
        if ($dernier && ! $erreurs && ($dernier['matchs'] !== 1 || $protegees > 0)) {
            $erreurs[] = 'La dernière étape doit être une finale : 2 équipes, 1 match, un champion (actuellement '.$dernier['equipes'].' équipes).';
        }
        if ($petiteFinale && count($plan) < 2) {
            $erreurs[] = 'Le match pour la 3e place demande des demi-finales avant la finale.';
        }

        return ['ok' => ! $erreurs, 'erreurs' => array_values(array_unique($erreurs)), 'plan' => $plan];
    }
}
