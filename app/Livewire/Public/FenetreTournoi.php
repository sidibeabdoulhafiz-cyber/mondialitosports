<?php

namespace App\Livewire\Public;

use App\Models\Croisement;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Tournoi;
use Livewire\Component;

/**
 * Fenêtre « Tournoi actif » de la vitrine : où en est la compétition, le match du moment,
 * les équipes encore en course, et les raccourcis vers le module tournoi.
 * Se rafraîchit seule (toutes les 30 s) uniquement pendant un match en direct.
 */
class FenetreTournoi extends Component
{
    public string $format = 'large'; // large | compact

    public function render()
    {
        $tournoi = Tournoi::whereIn('statut', ['en_cours', 'ouvert'])
            ->orderByRaw("case statut when 'en_cours' then 0 else 1 end")
            ->latest('date_debut')
            ->withCount('equipes')
            ->first();

        if (! $tournoi) {
            return view('livewire.public.fenetre-tournoi', ['tournoi' => null]);
        }

        $q = fn () => Fixture::with(['equipeDomicile', 'equipeExterieur', 'phase', 'poule'])->where('tournoi_id', $tournoi->id);
        $direct = $q()->where('statut', 'encours')->first();
        $match = $direct
            ?? $q()->where('statut', 'planifie')->whereNotNull('date_planifie')->orderBy('date_planifie')->first()
            ?? $q()->where('statut', 'termine')->latest('date_planifie')->first();

        // Étape en cours : première phase non terminée (sinon la dernière)
        $phases = Phase::where('tournoi_id', $tournoi->id)->orderBy('ordre')->get();
        $etape = $phases->first(fn ($p) => ($p->statut?->value ?? $p->statut) !== 'termine') ?? $phases->last();

        // Encore en course : équipes du tour éliminatoire en cours qui n'ont pas perdu
        $enCourse = collect();
        if ($etape && ($etape->type?->value ?? $etape->type) !== 'groupes') {
            $enCourse = Croisement::with(['equipe1', 'equipe2'])->where('phase_id', $etape->id)->get()
                ->flatMap(fn ($c) => $c->gagnant_id
                    ? [$c->gagnant_id === $c->equipe1_id ? $c->equipe1 : $c->equipe2]
                    : [$c->equipe1, $c->equipe2])
                ->filter()->unique('id')->values();
        }

        $matchsRestants = $q()->whereIn('statut', ['planifie', 'encours', 'reporte'])->count();

        return view('livewire.public.fenetre-tournoi', compact('tournoi', 'match', 'direct', 'etape', 'enCourse', 'matchsRestants'));
    }
}
