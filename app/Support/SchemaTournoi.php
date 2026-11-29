<?php

namespace App\Support;

use App\Enums\ChoixDerniereEquipe;
use App\Models\Tournoi;

/**
 * Données du schéma « Comment se joue le tournoi » : des poules jusqu'au champion, selon les règles du tournoi.
 * Le tableau final est un exemple numéroté (1er A contre 2e B…) : les affiches exactes sont fixées par l'organisation
 * après les poules (tirage au sort ou classement), mais le nombre de places et de tours ne change pas.
 */
class SchemaTournoi
{
    public static function pour(Tournoi $t): array
    {
        $parQualifies = max(1, (int) ($t->nbr_equipe_qualifie_poule ?: 2));
        $poules = self::poules($t);
        $directs = array_sum(array_map(fn ($p) => min($parQualifies, $p['equipes']), $poules));
        $places = FormatTournoi::placesPour(max(2, $directs));
        $directs = min($directs, $places);
        $libres = $places - $directs;
        $systeme = $t->choix_derniere_equipe ?? ChoixDerniereEquipe::Best4e;

        $graines = self::graines($poules, $parQualifies, $libres, $places);
        $tours = self::tours($places, $graines);

        return [
            'poules' => $poules,
            'parQualifies' => $parQualifies,
            'directs' => $directs,
            'places' => $places,
            'libres' => $libres,
            'systeme' => $systeme,
            'tours' => $tours,
            'nbMatchsFinale' => $places - 1,
            'nbToursFinale' => count($tours),
            'premierTour' => FormatTournoi::premierTour($places),
            'equipesMax' => array_sum(array_column($poules, 'equipes')),
        ];
    }

    /** « L'essentiel du règlement » pour l'espace président : 4 ou 5 points, pas plus (le règlement complet existe). */
    public static function essentiel(Tournoi $t): array
    {
        $s = self::pour($t);
        $prix = (int) $t->prix_licence;
        $offertes = $t->licences_gratuites;

        return array_values(array_filter([
            count($s['poules']).' poule'.(count($s['poules']) > 1 ? 's' : '').' : les '.$s['parQualifies'].' premier'.($s['parQualifies'] > 1 ? 's' : '').' de chaque poule passent, tableau final de '.$s['places'].' équipes ('.mb_strtolower($s['premierTour']).').',
            $s['libres'] ? $s['libres'].' place'.($s['libres'] > 1 ? 's' : '').' de repêchage, attribuée'.($s['libres'] > 1 ? 's' : '').' par '.$s['systeme']->court().'.' : null,
            'Victoire 3 points, nul 1 point. Dans le tableau final, un match nul se termine aux tirs au but.',
            ($offertes !== null ? $offertes.' licence'.($offertes > 1 ? 's' : '').' offerte'.($offertes > 1 ? 's' : '') : 'Licences offertes')
                .($prix > 0 ? ', puis '.number_format($prix, 0, ',', ' ').' F CFA la licence'.($t->licences_supplementaires_max !== null ? ' ('.$t->licences_supplementaires_max.' au plus)' : '') : '')
                .($t->max_joueurs_equipe ? ' ; '.$t->max_joueurs_equipe.' joueurs au plus par équipe' : '').'.',
            'Un joueur ne quitte l’effectif qu’avec l’accord de Mondialito Sports.',
        ]));
    }

    /** Poules réelles si elles existent, sinon celles prévues par le format (max_equipe / max_equipe_poule). */
    private static function poules(Tournoi $t): array
    {
        $reelles = $t->poules()->withCount('equipes')->orderBy('nom')->get();
        if ($reelles->isNotEmpty()) {
            return $reelles->map(fn ($p) => [
                'nom' => $p->nom,
                'lettre' => self::lettre($p->nom),
                'equipes' => max((int) $p->equipes_count, (int) $t->max_equipe_poule ?: 0) ?: 4,
            ])->all();
        }
        $parPoule = max(2, (int) ($t->max_equipe_poule ?: 4));
        $total = max($parPoule, (int) ($t->max_equipe ?: $parPoule));
        $n = (int) ceil($total / $parPoule);
        $liste = [];
        for ($i = 0; $i < $n; $i++) {
            $lettre = chr(65 + $i);
            $liste[] = ['nom' => 'Poule '.$lettre, 'lettre' => $lettre, 'equipes' => min($parPoule, $total - $i * $parPoule)];
        }

        return $liste;
    }

    private static function lettre(string $nom): string
    {
        $l = trim(preg_replace('/^poule\s*/iu', '', $nom));

        return $l !== '' ? $l : $nom;
    }

    public static function ordinal(int $rang): string
    {
        return $rang === 1 ? '1er' : $rang.'e';
    }

    /** Places du tableau : 1ers, puis 2es…, puis les places libres (« Repêché »). */
    private static function graines(array $poules, int $parQualifies, int $libres, int $places): array
    {
        $g = [];
        for ($r = 1; $r <= $parQualifies; $r++) {
            foreach ($poules as $p) {
                if ($r <= $p['equipes']) {
                    $g[] = ['libelle' => self::ordinal($r).' '.$p['lettre'], 'poule' => $p['lettre'], 'repeche' => false];
                }
            }
        }
        $g = array_slice($g, 0, $places - $libres);
        for ($i = 1; $i <= $libres; $i++) {
            $g[] = ['libelle' => 'Repêché '.$i, 'poule' => null, 'repeche' => true];
        }

        return $g;
    }

    /**
     * Tours du tableau final. Premier tour : la meilleure place contre la moins bonne (1 contre n, 2 contre n-1…),
     * jamais deux équipes de la même poule ; ensuite « Vainqueur M1 » contre « Vainqueur M2 »…
     */
    private static function tours(int $places, array $graines): array
    {
        $n = count($graines);
        $duels = [];
        for ($i = 0; $i < intdiv($n, 2); $i++) {
            $duels[] = [$graines[$i], $graines[$n - 1 - $i]];
        }
        // Jamais deux équipes de la même poule au premier tour : on échange l'adversaire avec un autre duel
        foreach ($duels as $i => [$a, $b]) {
            if ($a['poule'] !== null && $a['poule'] === $b['poule']) {
                foreach ($duels as $k => [$c, $d]) {
                    if ($k !== $i && $a['poule'] !== $d['poule'] && $c['poule'] !== $b['poule']) {
                        [$duels[$i][1], $duels[$k][1]] = [$d, $b];
                        break;
                    }
                }
            }
        }

        $noms = [16 => 'Seizièmes de finale', 8 => 'Huitièmes de finale', 4 => 'Quarts de finale', 2 => 'Demi-finales', 1 => 'Finale'];
        $tours = [];
        $numero = 0;
        $precedents = [];
        $nbMatchs = intdiv($places, 2);
        while ($nbMatchs >= 1) {
            $matchs = [];
            for ($i = 0; $i < $nbMatchs; $i++) {
                $numero++;
                if (! $precedents) {
                    [$a, $b] = $duels[$i] ?? [['libelle' => 'À déterminer', 'repeche' => false], ['libelle' => 'À déterminer', 'repeche' => false]];
                    $matchs[] = ['numero' => $numero, 'a' => $a['libelle'], 'b' => $b['libelle'], 'repecheA' => $a['repeche'], 'repecheB' => $b['repeche']];
                } else {
                    $matchs[] = ['numero' => $numero, 'a' => 'Vainqueur M'.$precedents[2 * $i], 'b' => 'Vainqueur M'.$precedents[2 * $i + 1], 'repecheA' => false, 'repecheB' => false];
                }
            }
            $tours[] = ['nom' => $noms[$nbMatchs] ?? 'Tour', 'matchs' => $matchs];
            $precedents = array_column($matchs, 'numero');
            $nbMatchs = intdiv($nbMatchs, 2);
        }

        return $tours;
    }
}
