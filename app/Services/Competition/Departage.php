<?php

namespace App\Services\Competition;

use App\Models\Tournoi;

/**
 * Classe des équipes selon une liste ordonnée de critères (mission §3) et explique chaque place.
 * Si deux équipes restent à égalité après un critère, le suivant est examiné, et ainsi de suite.
 * « Confrontation directe » se calcule sur les seuls matchs entre les équipes encore à égalité.
 * « Tirage au sort » utilise un ordre tiré une seule fois par le serveur et conservé (Tournoi::ordre_tirage) :
 * recalculer un classement ne change jamais le résultat d'un tirage déjà fait.
 */
final class Departage
{
    private array $raisons = [];

    public function __construct(private Tournoi $tournoi, private Statistiques $stats) {}

    /**
     * @param  int[]  $ids
     * @param  string[]  $criteres  critères dans l'ordre de priorité (après les points, si $parPoints)
     * @return array{ordre: int[], raisons: array<int, string>, egalites: array<int, int>}
     */
    public function classer(array $ids, array $criteres, bool $parPoints = false): array
    {
        $this->raisons = [];
        $liste = $parPoints ? ['points', ...$criteres] : $criteres;
        $ordre = $this->trier(array_values(array_map('intval', $ids)), $liste);
        $egalites = [];
        foreach ($ordre as $i => $id) {
            $suivant = $ordre[$i + 1] ?? null;
            if ($suivant !== null && ! isset($this->raisons[$id.'-'.$suivant])) {
                $egalites[$id] = $suivant;   // égalité parfaite après tous les critères (aucun tirage prévu)
            }
        }

        return ['ordre' => $ordre, 'raisons' => $this->raisons, 'egalites' => $egalites];
    }

    /** Raison pour laquelle $a est devant $b (si elles se suivent), en français simple. */
    public static function phrase(array $resultat, int $a, ?string $nomB): ?string
    {
        foreach ($resultat['raisons'] as $cle => $raison) {
            if (str_starts_with($cle, $a.'-')) {
                return 'Devant '.$nomB.' : '.$raison;
            }
        }

        return null;
    }

    private function trier(array $ids, array $criteres): array
    {
        if (count($ids) <= 1 || $criteres === []) {
            return $ids;
        }
        $critere = array_shift($criteres);
        $valeurs = $this->valeurs($ids, $critere);
        $sens = $critere === 'points' ? 'haut' : (Criteres::LISTE[$critere][2] ?? 'haut');
        // Regroupe par valeur, du meilleur au moins bon
        $groupes = [];
        foreach ($ids as $id) {
            $groupes[(string) $valeurs[$id]][] = $id;
        }
        uksort($groupes, fn ($a, $b) => $sens === 'haut' ? ((float) $b <=> (float) $a) : ((float) $a <=> (float) $b));
        $groupes = array_values($groupes);

        $ordre = [];
        foreach ($groupes as $k => $g) {
            $trie = $this->trier($g, $criteres);
            if ($k > 0 && $ordre !== []) {
                $precedent = end($ordre);
                $this->raisons[$precedent.'-'.$trie[0]] = $this->texte($critere, $valeurs[$precedent], $valeurs[$trie[0]]);
            }
            $ordre = [...$ordre, ...$trie];
        }

        return $ordre;
    }

    /** @return array<int, float|int> */
    private function valeurs(array $ids, string $critere): array
    {
        $v = [];
        if ($critere === 'confrontation_directe') {
            // Mini-classement des matchs entre ces équipes : points, puis différence de buts (encodés en une valeur)
            $mini = new Statistiques($this->stats->entre($ids), $ids, []);
            foreach ($ids as $id) {
                $v[$id] = $mini->valeur($id, 'points') * 1000 + $mini->valeur($id, 'difference_buts');
            }

            return $v;
        }
        if ($critere === 'tirage_au_sort') {
            $ordre = $this->ordreTirage($ids);
            foreach ($ids as $id) {
                $v[$id] = -$ordre[$id];   // n° 1 tiré = le mieux placé
            }

            return $v;
        }
        foreach ($ids as $id) {
            $v[$id] = $this->stats->valeur($id, $critere);
        }

        return $v;
    }

    private function texte(string $critere, $va, $vb): string
    {
        return match ($critere) {
            'points' => 'plus de points ('.$va.' contre '.$vb.')',
            'difference_buts' => 'meilleure différence de buts ('.sprintf('%+d', $va).' contre '.sprintf('%+d', $vb).')',
            'buts_marques' => 'meilleure attaque ('.$va.' buts marqués contre '.$vb.')',
            'buts_encaisses' => 'meilleure défense ('.$va.' buts encaissés contre '.$vb.')',
            'fair_play' => 'meilleur fair-play ('.$va.' point'.($va > 1 ? 's' : '').' de pénalité contre '.$vb.')',
            'cartons_jaunes' => 'moins de cartons jaunes ('.$va.' contre '.$vb.')',
            'victoires' => 'plus de victoires ('.$va.' contre '.$vb.')',
            'confrontation_directe' => 'confrontation directe',
            'tirage_au_sort' => 'tirage au sort (n° '.(-$va).' contre n° '.(-$vb).')',
            default => Criteres::libelle($critere),
        };
    }

    /**
     * Ordre tiré au sort une fois par le serveur (random_int) et conservé dans le tournoi : une équipe qui n'a pas
     * encore de numéro en reçoit un, à la suite, dans un ordre aléatoire.
     */
    private function ordreTirage(array $ids): array
    {
        $t = $this->tournoi->fresh() ?? $this->tournoi;
        $ordre = array_map('intval', (array) ($t->ordre_tirage ?? []));
        $manquants = array_values(array_diff($ids, array_map('intval', array_keys($ordre))));
        if ($manquants) {
            for ($i = count($manquants) - 1; $i > 0; $i--) {
                $j = random_int(0, $i);
                [$manquants[$i], $manquants[$j]] = [$manquants[$j], $manquants[$i]];
            }
            $n = $ordre ? max($ordre) : 0;
            foreach ($manquants as $id) {
                $ordre[$id] = ++$n;
            }
            $t->forceFill(['ordre_tirage' => $ordre])->saveQuietly();
            $this->tournoi->setAttribute('ordre_tirage', $ordre);
        }

        return $ordre;
    }
}
