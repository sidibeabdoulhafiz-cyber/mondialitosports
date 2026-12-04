<?php

namespace App\Services;

use App\Models\But;
use App\Models\Croisement;
use App\Models\Distinction;
use App\Models\Fixture;
use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Historique et palmarès (mission §14, §15).
 * - Les distinctions sont PROPOSÉES à partir des résultats réels (champion, finaliste, 3e, meilleur(s) buteur(s)),
 *   puis VALIDÉES par l'administration : seules les validées s'affichent sur le site.
 * - Une équipe ou un joueur existe une fois par tournoi : le palmarès regroupe les éditions par nom.
 */
class PalmaresService
{
    /** Propose les distinctions qui découlent des résultats. N'écrase jamais une distinction existante. Retourne le nombre créé. */
    public function proposer(Tournoi $t): int
    {
        $n = 0;
        $ajouter = function (string $type, ?int $equipe, ?int $joueur = null, ?string $valeur = null, int $ordre = 0) use ($t, &$n) {
            if (! $equipe && ! $joueur) {
                return;
            }
            $existe = Distinction::where('tournoi_id', $t->id)->where('type', $type)
                ->when($joueur, fn ($q) => $q->where('joueur_id', $joueur), fn ($q) => $q->where('equipe_id', $equipe))->exists();
            if (! $existe) {
                Distinction::create(['tournoi_id' => $t->id, 'type' => $type, 'equipe_id' => $equipe, 'joueur_id' => $joueur, 'valeur' => $valeur, 'ordre' => $ordre]);
                $n++;
            }
        };

        $finale = Croisement::where('tournoi_id', $t->id)->whereHas('phase', fn ($q) => $q->where('type', 'finale'))->whereNotNull('gagnant_id')->first();
        $champion = $t->champion_id ?: $finale?->gagnant_id;
        $ajouter('champion', $champion, ordre: 1);
        if ($finale && $finale->equipe1_id && $finale->equipe2_id) {
            $ajouter('finaliste', $finale->gagnant_id === $finale->equipe1_id ? $finale->equipe2_id : $finale->equipe1_id, ordre: 2);
        }
        $petite = Croisement::where('tournoi_id', $t->id)->whereHas('phase', fn ($q) => $q->where('type', 'troisieme_place'))->whereNotNull('gagnant_id')->first();
        $ajouter('troisieme', $petite?->gagnant_id, ordre: 3);

        foreach ($this->meilleursButeurs($t) as $b) {
            $ajouter('meilleur_buteur', $b->equipe_id, $b->joueur_id, $b->buts.' but'.($b->buts > 1 ? 's' : ''), 4);
        }

        return $n;
    }

    /** Joueur(s) en tête du classement des buteurs (hors contre son camp ; égalité : tous). */
    public function meilleursButeurs(Tournoi $t): Collection
    {
        $lignes = But::query()->join('fixtures', 'fixtures.id', '=', 'buts.fixture_id')
            ->join('joueurs', 'joueurs.id', '=', 'buts.joueur_id')->where('joueurs.inconnu', false)   // jamais le « joueur inconnu »
            ->where('fixtures.tournoi_id', $t->id)->where('buts.type', '!=', 'csc')
            ->groupBy('buts.joueur_id', 'buts.equipe_id')
            ->selectRaw('buts.joueur_id, buts.equipe_id, count(*) as buts')->orderByDesc('buts')->get();
        $max = (int) ($lignes->first()->buts ?? 0);

        return $max > 0 ? $lignes->where('buts', $max)->values() : collect();
    }

    public function valider(Distinction $d, User $admin): void
    {
        abort_unless($admin->estAdmin(), 403);
        $d->forceFill(['statut' => 'validee', 'valide_par' => $admin->id, 'valide_at' => now()])->save();
    }

    public function devalider(Distinction $d, User $admin): void
    {
        abort_unless($admin->estAdmin(), 403);
        $d->forceFill(['statut' => 'proposee', 'valide_par' => null, 'valide_at' => null])->save();
    }

    /** Chiffres d'une édition (matchs terminés seulement). */
    public function chiffres(Tournoi $t): array
    {
        $matchs = Fixture::where('tournoi_id', $t->id)->where('statut', 'termine');
        $joues = (clone $matchs)->count();
        $buts = (int) (clone $matchs)->sum(DB::raw('coalesce(score_domicile, 0) + coalesce(score_exterieur, 0)'));

        return [
            'equipes' => $t->equipes()->where('statut', 'approuve')->count(),
            'matchs' => $joues,
            'buts' => $buts,
            'moyenne' => $joues ? round($buts / $joues, 1) : null,
        ];
    }

    /** Équipes les plus titrées (titres de champion validés, regroupés par nom d'équipe). */
    public function equipesTitrees(): Collection
    {
        return Distinction::validees()->where('type', 'champion')->whereHas('tournoi', fn ($q) => $q->dansHistorique())
            ->with(['equipe', 'tournoi'])->get()->filter(fn ($d) => $d->equipe)
            ->groupBy(fn ($d) => EffectifService::normaliser($d->equipe->nom))
            ->map(fn ($g) => ['nom' => $g->first()->equipe->nom, 'titres' => $g->count(), 'editions' => $g->map(fn ($d) => $d->tournoi->nom)->values()])
            ->sortByDesc('titres')->values();
    }
}
