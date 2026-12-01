<?php

namespace App\Services\Competition;

use App\Models\Carton;
use App\Models\Fixture;
use Illuminate\Support\Collection;

/**
 * Statistiques des équipes sur un ensemble de matchs terminés (une poule, un tour, ou tout le tournoi jusqu'ici).
 * Les tirs au but ne comptent pas comme des buts. Cartons annulés exclus (portée globale du modèle Carton).
 */
final class Statistiques
{
    /** @var array<int, array> */
    public array $equipes = [];

    /** @param Collection<int, Fixture> $matchs */
    public function __construct(public Collection $matchs, array $ids, array $bareme)
    {
        foreach ($ids as $id) {
            $this->equipes[$id] = ['joues' => 0, 'victoires' => 0, 'nuls' => 0, 'defaites' => 0, 'points' => 0,
                'buts_marques' => 0, 'buts_encaisses' => 0, 'difference_buts' => 0,
                'cartons_jaunes' => 0, 'cartons_rouges' => 0, 'fair_play' => 0];
        }
        foreach ($matchs as $f) {
            $d = (int) $f->equipe_domicile_id;
            $e = (int) $f->equipe_exterieur_id;
            foreach ([[$d, $f->score_domicile, $f->score_exterieur], [$e, $f->score_exterieur, $f->score_domicile]] as [$id, $pour, $contre]) {
                if (! isset($this->equipes[$id]) || $pour === null || $contre === null) {
                    continue;
                }
                $s = &$this->equipes[$id];
                $s['joues']++;
                $s['buts_marques'] += (int) $pour;
                $s['buts_encaisses'] += (int) $contre;
                $gagnant = $f->vainqueurId();
                if (($f->exigeVainqueur() && $gagnant) || (int) $pour !== (int) $contre) {
                    $gagne = $gagnant ? $gagnant === $id : (int) $pour > (int) $contre;
                    $s[$gagne ? 'victoires' : 'defaites']++;
                    $s['points'] += $gagne ? 3 : 0;
                } else {
                    $s['nuls']++;
                    $s['points'] += 1;
                }
                unset($s);
            }
        }
        $cartons = Carton::whereIn('fixture_id', $matchs->pluck('id'))->whereIn('equipe_id', $ids)->get();
        foreach ($cartons as $c) {
            $type = $c->type?->value ?? $c->type;
            $s = &$this->equipes[(int) $c->equipe_id];
            $type === 'jaune' ? $s['cartons_jaunes']++ : $s['cartons_rouges']++;
            $s['fair_play'] += (int) ($bareme[$type] ?? 0);
            unset($s);
        }
        foreach ($this->equipes as $id => $s) {
            $this->equipes[$id]['difference_buts'] = $s['buts_marques'] - $s['buts_encaisses'];
        }
    }

    public function valeur(int $id, string $cle): int
    {
        return (int) ($this->equipes[$id][$cle] ?? 0);
    }

    /** Matchs entre les équipes données uniquement (confrontation directe). */
    public function entre(array $ids): Collection
    {
        return $this->matchs->filter(fn ($f) => in_array((int) $f->equipe_domicile_id, $ids, true) && in_array((int) $f->equipe_exterieur_id, $ids, true));
    }
}
