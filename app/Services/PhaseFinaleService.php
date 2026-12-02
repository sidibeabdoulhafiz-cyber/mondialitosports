<?php

namespace App\Services;

use App\Enums\SystemeCroisement;
use App\Models\Croisement;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Tournoi;
use Illuminate\Support\Facades\DB;

/**
 * Déroulé de la phase finale après la génération des croisements :
 * créer les matchs de chaque duel, désigner les vainqueurs (score, ou choix de l'organisation en cas d'égalité : tirs au but),
 * puis créer le tour suivant en appariant les vainqueurs dans l'ordre du tableau (1-2, 3-4…).
 */
class PhaseFinaleService
{
    public const NOMS = [
        'trente_deuxieme_finale' => 'Trente-deuxièmes de finale', 'seizieme_finale' => 'Seizièmes de finale',
        'huitieme_finale' => 'Huitièmes de finale', 'quart_finale' => 'Quarts de finale',
        'demi_finale' => 'Demi-finales', 'troisieme_place' => 'Match pour la 3e place', 'finale' => 'Finale',
    ];

    private const ORDRE = ['groupes' => 1, 'trente_deuxieme_finale' => 2, 'seizieme_finale' => 3, 'huitieme_finale' => 4,
        'quart_finale' => 5, 'demi_finale' => 6, 'troisieme_place' => 7, 'finale' => 8];

    /** Crée le match de chaque duel qui n'en a pas encore. Retourne le nombre de matchs créés. */
    public function creerMatchs(Phase $phase): int
    {
        $n = 0;
        DB::transaction(function () use ($phase, &$n) {
            $numero = (int) Fixture::where('tournoi_id', $phase->tournoi_id)->count();
            // Un duel qui a déjà un vainqueur sans match (équipe exemptée du premier tour) n'a pas de match à jouer
            foreach (Croisement::where('phase_id', $phase->id)->whereNull('fixture_id')->whereNull('gagnant_id')->orderBy('position_croisement')->get() as $c) {
                $f = Fixture::create([
                    'tournoi_id' => $phase->tournoi_id, 'phase_id' => $phase->id,
                    'equipe_domicile_id' => $c->equipe1_id, 'equipe_exterieur_id' => $c->equipe2_id,
                    'statut' => 'planifie', 'num_match' => (string) (++$numero),
                ]);
                $c->update(['fixture_id' => $f->id]);
                $n++;
            }
        });

        return $n;
    }

    /** Désigne le vainqueur des duels dont le match est terminé sans égalité. Retourne les duels à départager. */
    public function determinerVainqueurs(Phase $phase): array
    {
        $aDepartager = [];
        foreach (Croisement::with('fixture')->where('phase_id', $phase->id)->whereNull('gagnant_id')->get() as $c) {
            $f = $c->fixture;
            if (! $f || $f->statut?->value !== 'termine' || $f->score_domicile === null) {
                continue;
            }
            // Au score, sinon aux tirs au but ; nul sans tirs au but : l'organisation départage
            $gagnant = $f->vainqueurId();
            if (! $gagnant) {
                $aDepartager[] = $c->id;

                continue;
            }
            $c->update(['gagnant_id' => $gagnant]);
        }

        return $aDepartager;
    }

    public function designerVainqueur(Croisement $c, int $equipeId): void
    {
        abort_unless(in_array($equipeId, [$c->equipe1_id, $c->equipe2_id], true), 422);
        $c->update(['gagnant_id' => $equipeId]);
    }

    /** Phase éliminatoire la plus avancée du tournoi. */
    public function dernierePhase(Tournoi $t): ?Phase
    {
        return Phase::where('tournoi_id', $t->id)->where('type', '!=', 'groupes')->where('type', '!=', 'troisieme_place')
            ->orderByDesc('ordre')->first();
    }

    /** Crée le tour suivant avec les vainqueurs (et leurs matchs). */
    public function genererTourSuivant(Tournoi $t): array
    {
        $phase = $this->dernierePhase($t);
        if (! $phase) {
            return [false, 'Générez d’abord les croisements de la phase finale.'];
        }
        if ($phase->type?->value === 'finale') {
            $c = Croisement::where('phase_id', $phase->id)->first();
            if ($c?->gagnant_id) {
                $t->update(['champion_id' => $c->gagnant_id]);

                return [true, 'Le champion est enregistré : '.$c->gagnant?->nom.'.'];
            }

            return [false, 'La finale n’a pas encore de vainqueur.'];
        }

        $duels = Croisement::where('phase_id', $phase->id)->orderBy('position_croisement')->get();
        if ($duels->isEmpty() || $duels->contains(fn ($c) => ! $c->gagnant_id)) {
            return [false, 'Tous les duels de « '.$phase->nom.' » doivent avoir un vainqueur.'];
        }

        $type = match ($duels->count()) {
            32 => 'seizieme_finale', 16 => 'huitieme_finale', 8 => 'quart_finale', 4 => 'demi_finale', 2 => 'finale',
            default => null,
        };
        if (! $type) {
            return [false, 'Le nombre de vainqueurs ('.$duels->count().') ne permet pas un tour suivant automatique.'];
        }
        if (Phase::where('tournoi_id', $t->id)->where('type', $type)->exists()) {
            return [false, 'Le tour « '.self::NOMS[$type].' » existe déjà.'];
        }

        DB::transaction(function () use ($t, $type, $duels, &$suivante) {
            $suivante = Phase::create(['tournoi_id' => $t->id, 'type' => $type, 'nom' => self::NOMS[$type], 'ordre' => self::ORDRE[$type],
                'type_croisement' => $duels->first()->phase?->type_croisement?->value ?? 'tirage', 'statut' => 'en_attente']);
            // Tableau défini par l'organisation : « 1-3, 2-4 » (vainqueur du 1er match contre vainqueur du 3e…) ;
            // sinon les duels voisins (1-2, 3-4…).
            $index = Phase::where('tournoi_id', $t->id)->whereNotIn('type', ['groupes', 'troisieme_place'])->count() - 2;   // le nouveau tour est déjà créé
            $config = $t->systeme_croisement === SystemeCroisement::Personnalise ? TableauPersonnalise::pairesTour($t, $index) : null;
            $parPosition = $duels->values();
            $paires = $config && count($config) * 2 === $parPosition->count()
                ? collect($config)->map(fn ($p) => collect([$parPosition[$p[0] - 1], $parPosition[$p[1] - 1]]))
                : $duels->chunk(2)->values();
            foreach ($paires->values() as $i => $paire) {
                [$a, $b] = $paire->values()->all();
                Croisement::create(['tournoi_id' => $t->id, 'phase_id' => $suivante->id, 'equipe1_id' => $a->gagnant_id, 'equipe2_id' => $b->gagnant_id,
                    'position_croisement' => $i + 1]);
            }
        });
        $n = $this->creerMatchs($suivante);

        return [true, self::NOMS[$type].' créée : '.$n.' match(s) à programmer.'];
    }
}
