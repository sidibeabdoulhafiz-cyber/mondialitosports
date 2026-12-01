<?php

namespace App\Services;

use App\Models\But;
use App\Models\Carton;
use App\Models\Distinction;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Joueur;
use App\Models\Sportif;
use App\Models\Tournoi;
use Illuminate\Support\Collection;

/**
 * Statistiques conservées d'un tournoi à l'autre : sportif (joueur), club, président, entraîneur.
 * Calculées à la demande depuis les matchs, buts et cartons enregistrés : jamais de chiffre recopié à la main.
 * Seuls comptent les tournois publics, les matchs publics terminés, les buts et cartons non annulés.
 */
class StatistiquesCarriere
{
    /** Bilan de chaque inscription (une ligne par équipe/tournoi), du plus récent au plus ancien. */
    public function bilanEquipes(Collection $equipes): Collection
    {
        $equipes = (new \Illuminate\Database\Eloquent\Collection($equipes->all()))->load(['tournoi', 'club'])->filter(fn (Equipe $e) => $e->tournoi && $e->tournoi->estPublic());
        if ($equipes->isEmpty()) {
            return collect();
        }
        $ids = $equipes->pluck('id');
        $matchs = Fixture::publics()->where('statut', 'termine')
            ->where(fn ($q) => $q->whereIn('equipe_domicile_id', $ids)->orWhereIn('equipe_exterieur_id', $ids))->get();
        $distinctions = Distinction::validees()->whereIn('equipe_id', $ids)->whereIn('type', Distinction::D_EQUIPE)->get()->groupBy('equipe_id');

        return $equipes->map(function (Equipe $e) use ($matchs, $distinctions) {
            $l = ['equipe' => $e, 'tournoi' => $e->tournoi, 'joues' => 0, 'gagnes' => 0, 'nuls' => 0, 'perdus' => 0, 'bp' => 0, 'bc' => 0];
            foreach ($matchs as $m) {
                $dom = $m->equipe_domicile_id === $e->id;
                if (! $dom && $m->equipe_exterieur_id !== $e->id) {
                    continue;
                }
                $l['joues']++;
                $l['bp'] += (int) ($dom ? $m->score_domicile : $m->score_exterieur);
                $l['bc'] += (int) ($dom ? $m->score_exterieur : $m->score_domicile);
                $v = $m->vainqueurId();
                if ($v === $e->id) {
                    $l['gagnes']++;
                } elseif ($v !== null) {
                    $l['perdus']++;
                } elseif ($m->estNul()) {
                    $l['nuls']++;   // nul sans vainqueur (poules) ; un nul gagné aux tirs au but compte comme victoire
                }
            }
            $l['resultat'] = $this->resultat($e, $distinctions->get($e->id, collect()));

            return $l;
        })->sortByDesc(fn ($l) => $l['tournoi']->date_debut ?? $l['tournoi']->created_at)->values();
    }

    private function resultat(Equipe $e, Collection $distinctions): ?string
    {
        if ($e->tournoi->champion_id === $e->id || $distinctions->contains('type', 'champion')) {
            return 'Champion';
        }
        foreach (['finaliste' => 'Finaliste', 'troisieme' => '3e place'] as $t => $libelle) {
            if ($distinctions->contains('type', $t)) {
                return $libelle;
            }
        }

        return null;
    }

    /** Totaux d'un bilan (toutes saisons). */
    public function totaux(Collection $bilan): array
    {
        $t = ['tournois' => $bilan->pluck('tournoi.id')->unique()->count(), 'equipes' => $bilan->count()];
        foreach (['joues', 'gagnes', 'nuls', 'perdus', 'bp', 'bc'] as $k) {
            $t[$k] = $bilan->sum($k);
        }
        $t['titres'] = $bilan->where('resultat', 'Champion')->count();
        $t['finales'] = $bilan->whereIn('resultat', ['Champion', 'Finaliste'])->count();
        $t['pct_victoires'] = $t['joues'] ? (int) round(100 * $t['gagnes'] / $t['joues']) : null;

        return $t;
    }

    /** Carrière d'un sportif : une ligne par tournoi (fiche joueur), et les totaux. */
    public function sportif(Sportif $s): array
    {
        $fiches = Joueur::with(['equipe.tournoi', 'equipe.club', 'poste'])->where('sportif_id', $s->id)->get()
            ->filter(fn ($j) => $j->equipe?->tournoi?->estPublic());
        $ids = $fiches->pluck('id');
        $matchsPublics = Fixture::publics()->select('id');
        $buts = But::whereIn('joueur_id', $ids)->whereNull('annule_at')->whereIn('fixture_id', $matchsPublics)->get()
            ->reject(fn ($b) => ($b->type?->value ?? $b->type) === 'csc')->groupBy('joueur_id');
        $cartons = Carton::whereIn('joueur_id', $ids)->whereNull('annule_at')->whereIn('fixture_id', Fixture::publics()->select('id'))->get()->groupBy('joueur_id');
        $distinctions = Distinction::validees()->whereIn('joueur_id', $ids)->with('tournoi')->get();
        $bilans = $this->bilanEquipes($fiches->pluck('equipe')->filter()->unique('id')->values())->keyBy(fn ($l) => $l['equipe']->id);

        $saisons = $fiches->map(function (Joueur $j) use ($buts, $cartons, $bilans, $distinctions) {
            $c = $cartons->get($j->id, collect());
            $b = $bilans->get($j->equipe_id);

            return [
                'fiche' => $j, 'tournoi' => $j->equipe->tournoi, 'equipe' => $j->equipe,
                'buts' => $buts->get($j->id, collect())->count(),
                'jaunes' => $c->filter(fn ($x) => ($x->type?->value ?? $x->type) === 'jaune')->count(),
                'rouges' => $c->filter(fn ($x) => in_array($x->type?->value ?? $x->type, ['rouge', 'jaune_rouge'], true))->count(),
                'matchs_equipe' => $b['joues'] ?? 0,
                'resultat' => $b['resultat'] ?? null,
                'distinctions' => $distinctions->where('joueur_id', $j->id)->map->intitule()->values()->all(),
            ];
        })->sortByDesc(fn ($l) => $l['tournoi']->date_debut ?? $l['tournoi']->created_at)->values();

        return [
            'saisons' => $saisons,
            'totaux' => [
                'tournois' => $saisons->pluck('tournoi.id')->unique()->count(),
                'clubs' => $saisons->map(fn ($l) => $l['equipe']->club_id ?: 'e'.$l['equipe']->id)->unique()->count(),
                'buts' => $saisons->sum('buts'), 'jaunes' => $saisons->sum('jaunes'), 'rouges' => $saisons->sum('rouges'),
                'matchs_equipe' => $saisons->sum('matchs_equipe'),
                'titres' => $saisons->where('resultat', 'Champion')->count(),
                'distinctions' => $saisons->sum(fn ($l) => count($l['distinctions'])),
            ],
        ];
    }

    /** Meilleurs buteurs d'un ensemble d'équipes (club), toutes saisons confondues, par sportif. */
    public function buteurs(Collection $equipeIds, int $limite = 10): Collection
    {
        return But::query()->whereIn('buts.equipe_id', $equipeIds)->whereNull('buts.annule_at')
            ->where(fn ($q) => $q->whereNull('buts.type')->orWhere('buts.type', '!=', 'csc'))
            ->whereIn('buts.fixture_id', Fixture::publics()->select('id'))
            ->join('joueurs', 'joueurs.id', '=', 'buts.joueur_id')->join('sportifs', 'sportifs.id', '=', 'joueurs.sportif_id')
            ->selectRaw('sportifs.id, sportifs.slug, sportifs.prenom, sportifs.nom, count(*) as buts')
            ->groupBy('sportifs.id', 'sportifs.slug', 'sportifs.prenom', 'sportifs.nom')->orderByDesc('buts')->limit($limite)->get();
    }

    /** Liste publique d'équipes d'un président ou d'un entraîneur. */
    public function equipesDe(string $colonne, int $id): Collection
    {
        return Equipe::where($colonne, $id)->whereHas('tournoi', fn ($q) => $q->publics())->get();
    }

    public static function tournoiPublic(?Tournoi $t): bool
    {
        return $t && $t->estPublic();
    }
}
