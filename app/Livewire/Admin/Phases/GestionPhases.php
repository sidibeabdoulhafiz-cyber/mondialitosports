<?php

namespace App\Livewire\Admin\Phases;

use App\Enums\StatutPhase;
use App\Models\Croisement;
use App\Models\Phase;
use App\Models\Qualification;
use App\Models\Tournoi;
use App\Services\QualificationService;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class GestionPhases extends Component
{
    use WithPagination;
    public $tournoi_id = '';
    public $tournois = [];
    public $tournoiSelectionne;
    public $equipesQualifiees = 0;
    public $afficheSkeleton = false;
    public $croisementsGeneres = false;
    public $type_croisement = '';
    public $typeCroisement = '';
    public $meilleursQuatriemes = []; // Pour le modal de choix admin

    public function mount()
    {
        $this->equipesQualifiees = collect();

        $this->tournoi_id = \App\Support\TournoiCourant::id();
        $this->tournois = Tournoi::orderByDesc('date_debut')->get();

        if ($this->tournoi_id) {
            $this->tournoiSelectionne = Tournoi::with('equipes', 'poules.classements.equipe', 'classements')
                ->find($this->tournoi_id);
            $this->equipesQualifiees = Qualification::where('tournoi_id', $this->tournoi_id)
                ->with('equipe.poule')
                ->get();
        }


        if ($this->tournoiSelectionne?->phases->first()?->statut === StatutPhase::Terminer) {
            if ($this->tournoi_id) {
                $this->tournoiSelectionne = Tournoi::with('equipes', 'poules.classements.equipe', 'phases')
                    ->find($this->tournoi_id);
                $this->equipesQualifiees = Qualification::where('tournoi_id', $this->tournoi_id)
                    ->with('equipe.poule')
                    ->get();
            }
        }

        $this->croisementsGeneres = $this->tournoi_id
            ? Croisement::where('tournoi_id', $this->tournoi_id)->exists()
            : false;
        $this->typeCroisement = Phase::where('tournoi_id', $this->tournoi_id)
            ->value('type_croisement');
    }
    public function voirCroisements()
    {
        $this->redirectRoute('admin.phases.croisements', navigate: true);
    }
    public function supprimerCroisements($id)
    {
        // Charger le tournoi avec ses relations
        $tournoi = Tournoi::with(['phases', 'croisements'])->find($id);

        if (!$tournoi) {
            Flux::toast(
                heading: 'Erreur',
                text: 'Tournoi introuvable',
                variant: 'danger'
            );
            return;
        }

        // Récupérer les phases à supprimer (toutes sauf type = groupes)
        $phasesASupprimer = $tournoi->phases()->where('type', '!=', 'groupes');

        // Vérifier s’il y a des phases ou croisements à supprimer
        if (!$phasesASupprimer->exists() && !$tournoi->croisements()->exists()) {
            Flux::toast(
                heading: 'Erreur',
                text: 'Aucune donnée à supprimer',
                variant: 'danger'
            );
            return;
        }

        // Supprimer uniquement les phases non-groupes
        $phasesASupprimer->delete();

        // Supprimer les croisements associés
        $tournoi->croisements()->delete();

        Flux::toast(
            heading: 'Succès',
            text: 'Phases (hors groupes) et croisements supprimés avec succès',
            variant: 'success'
        );

        $this->updatedTournoiId();
    }



    public function updatedTournoiId()
    {
        \App\Support\TournoiCourant::definir((int) $this->tournoi_id);
        if (!$this->tournoi_id) {
            $this->tournoiSelectionne = null;
            $this->equipesQualifiees = [];
            return;
        }
        $this->croisementsGeneres = Croisement::where('tournoi_id', $this->tournoi_id)->exists();

        // Récupérer les équipes qualifiées (3 premiers de chaque poule + éventuellement 1 meilleur 4e)
        $this->equipesQualifiees = Qualification::where('tournoi_id', $this->tournoi_id)
            ->with('equipe.poule')
            ->get();

        $this->tournoiSelectionne = Tournoi::with('equipes', 'poules.classements.equipe', 'phases')
            ->findOrFail($this->tournoi_id);

        $croisement = Croisement::where('tournoi_id', $this->tournoi_id)->first();
        $this->type_croisement = $croisement->type_croisement ?? '';
    }

    public function determinerQualifies()
    {

        $result = (new QualificationService())
            ->determinerQualifies($this->tournoiSelectionne);

        if (!$result['success']) {

            // S'il y a égalité entre meilleurs 4e → modal pour l'admin
            if (($result['action'] ?? null) === 'admin_choisis') {
                $this->meilleursQuatriemes = $result['meilleurs_4e'] ?? [];
                Flux::modal('modal-choix-4e')->show();
            } else {
                Flux::toast(
                    heading: 'Erreur',
                    text: $result['message'],
                    variant: 'danger'
                );
            }
            return;
        }

        // ← Vérifier si des qualifiés existent déjà
        $dejaDetermines = Qualification::where('tournoi_id', $this->tournoi_id)->exists();

        if ($dejaDetermines) {
            Flux::toast(
                heading: 'Déjà effectué',
                text: 'Les équipes qualifiées ont déjà été déterminées pour ce tournoi.',
                variant: 'warning'
            );

            // Charger quand même pour affichage
            $this->equipesQualifiees = Qualification::where('tournoi_id', $this->tournoi_id)
                ->with('equipe.poule')
                ->get();
            return;
        }

        Flux::toast(
            heading: 'Succès',
            text: $result['message'],
            variant: 'success'
        );
        //Rechargement: Récupérer les équipes qualifiées (3 premiers de chaque poule + éventuellement 1 meilleur 4e)
        $this->equipesQualifiees = Qualification::where('tournoi_id', $this->tournoi_id)
            ->with('equipe.poule')
            ->get();
        return;
    }

    public function selectionnerMeilleur4e(int $equipeId)
    {
        $equipe = collect($this->meilleursQuatriemes)
            ->firstWhere('equipe_id', $equipeId);

        if (!$equipe) {
            Flux::toast(heading: 'Erreur', text: 'Équipe introuvable.', variant: 'danger');
            return;
        }

        DB::transaction(function () use ($equipe) {
            // Supprimer les anciens qualifiés
            Qualification::where('tournoi_id', $this->tournoi_id)->delete();

            // Requalifier les équipes normales (3 premiers de chaque poule)
            $qualifies = (new QualificationService())->extraireQualifies($this->tournoiSelectionne);

            foreach ($qualifies as $q) {
                Qualification::create([
                    'tournoi_id' => $this->tournoi_id,
                    'equipe_id'  => $q['equipe_id'],
                    'poule_id'   => $q['poule']['id'],
                    'type'   => 'tirage',
                    'rang'       => $q['rang'] ?? null,
                ]);
            }

            // Ajouter le 4e choisi par l'admin
            Qualification::create([
                'tournoi_id' => $this->tournoi_id,
                'equipe_id'  => $equipe['equipe_id'],
                'poule_id'   => $equipe['poule']['id'],
                'rang'       => 4,
                'type'       => 'admin_choix',
            ]);
        });

        $this->meilleursQuatriemes = [];
        Flux::modal('modal-choix-4e')->close();

        $this->equipesQualifiees = Qualification::where('tournoi_id', $this->tournoi_id)
            ->with('equipe.poule')
            ->get();

        Flux::toast(
            heading: 'Succès',
            text: $equipe['equipe_nom'] . ' qualifiée ! ✅',
            variant: 'success'
        );
    }

    public function actualiserQualifies()
    {
        // Supprimer les anciens
        Qualification::where('tournoi_id', $this->tournoi_id)->delete();

        // Recalculer
        $result = (new QualificationService())
            ->determinerQualifies($this->tournoiSelectionne);

        if (!$result['success']) {
            if (($result['action'] ?? null) === 'admin_choisis') {
                $this->meilleursQuatriemes = $result['meilleurs_4e'] ?? [];
                Flux::modal('modal-choix-4e')->show();
            } else {
                Flux::toast(heading: 'Erreur', text: $result['message'], variant: 'danger');
            }
            return;
        }

        // Recharger
        $this->equipesQualifiees = Qualification::where('tournoi_id', $this->tournoi_id)
            ->with('equipe.poule')
            ->get();

        Flux::toast(
            heading: 'Actualisé',
            text: 'Qualifiés mis à jour depuis le classement actuel ✅',
            variant: 'success'
        );
    }

    public function confirmerGenerationCroisements()
    {
        $this->dispatch('ouvre-modal-croisement-type');
    }
    // #On[('croisement-generer')];
    public function render()
    {
        return view('livewire.admin.phases.gestion-phases');
    }
}
