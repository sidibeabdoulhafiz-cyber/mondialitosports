<?php

namespace App\Livewire\Admin\Poules;

use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Poule;
use App\Models\Tournoi;
use App\Services\GenerateurMatchsService;
use App\Services\TiragePouleService;
use Flux\Flux;
use Livewire\Attributes\On;
use Livewire\Component;

class GestionPoules extends Component
{
    public $tournoi_id = '';
    public $tournois = [];
    public $poules = '';
    public $idPouleSupprimer = '';
    public $nomTournoi = '';
    public $nbrEquipe = '-';

    public function mount()
    {
        $this->tournois = Tournoi::all();
        $tournoiActif = Tournoi::where('statut', 'en_cours')->first();
        $this->tournoi_id = $tournoiActif ? $tournoiActif->id : null;
        if ($tournoiActif) {
            $this->poules     = Poule::where('tournoi_id', $this->tournoi_id)
                ->with('equipes.ville')
                ->get();
        }

        $this->poules = collect();
    }

    public function resetFields()
    {
        $this->nomTournoi = 'Aucun tournoi choisi ❗';
        $this->nbrEquipe  = '-';
        $this->poules     = collect();
    }

    public function updatedTournoiId()
    {
        if (!$this->tournoi_id) {
            return $this->resetFields();
        }

        $tournoi = Tournoi::with('equipes')->findOrFail($this->tournoi_id);
        $this->nomTournoi = $tournoi->nom;
        $this->nbrEquipe  = $tournoi->equipes->count();
        $this->poules     = Poule::where('tournoi_id', $this->tournoi_id)
            ->with('equipes.ville')
            ->get();
    }

    //  Modals

    public function ouvreModalCreationPoule()
    {
        $this->dispatch('open-modal-poule');
    }

    public function ouvreModalEditionPoule(int $pouleId)
    {
        $this->dispatch('open-modal-poule-edit', id: $pouleId);
    }

    public function confirmerTirage()
    {
        Flux::modal('modal-tirage')->show();
    }

    public function confirmerGenerationMatchs()
    {
        if (!$this->tournoi_id) {
            Flux::toast(
                heading: 'Tournoi requis',
                text: 'Veuillez sélectionner un tournoi.',
                variant: 'danger'
            );
            return;
        }
        Flux::modal('confirm-matchs')->show();
    }

    public function genererMatchsPoules()
    {
        if (!$this->tournoi_id) {
            Flux::toast(heading: 'Erreur', text: 'Choisissez un tournoi.', variant: 'danger');
            return;
        }

        $result = (new GenerateurMatchsService())->genererMatchs((int) $this->tournoi_id);

        Flux::modal('confirm-matchs')->close();

        Flux::toast(
            heading: $result['success'] ? 'Succès' : 'Erreur',
            text: $result['message'],
            variant: $result['success'] ? 'success' : 'danger'
        );
    }

    public function deleteEquipePouleConfirmation()
    {
        Flux::modal('modal-suppression-equipe-poule')->show();
    }

    // Actions 

    public function lancerTirage()
    {
        if (!$this->tournoi_id) {
            Flux::toast(
                heading: 'Tournoi requis',
                text: 'Veuillez sélectionner un tournoi.',
                variant: 'danger'
            );
            return;
        }

        $tournoi = Tournoi::findOrFail($this->tournoi_id);
        (new TiragePouleService())->tirerAleatoire($tournoi);

        $this->poules = Poule::where('tournoi_id', $this->tournoi_id)
            ->with('equipes.ville')
            ->get();

        $this->nbrEquipe = $this->poules->sum(fn($p) => $p->equipes->count());

        Flux::modal('modal-tirage')->close();
        Flux::toast(
            heading: 'Succès',
            text: 'Tirage effectué avec succès ! ✅',
            variant: 'success'
        );
    }

    public function supprimerPouleEtEquipe()
    {
        //recuperation et suppresion des equipes
        $equipe = Equipe::where('poule_id', $this->idPouleSupprimer)->update(['poule_id' => null]);
        $poule = Poule::find($this->idPouleSupprimer)->delete();
        Flux::modal('modal-suppression-equipe&poule')->close();

        Flux::toast(
            heading: 'Poule supprimé',
            text: 'Poule supprimé avec succes.',
            variant: 'success'
        );
    }
    public function confirmSupprimerPouleEtEquipe(int $id)
    {
        $this->idPouleSupprimer = $id;
        //ouverture du modal de suppression de la poule et ses equipes
        Flux::modal('modal-suppression-equipe&poule')->show();
    }

    public function supprimerEquipesPoule()
    {
        if (!$this->tournoi_id) {
            Flux::toast(
                heading: 'Tournoi requis',
                text: 'Veuillez sélectionner un tournoi.',
                variant: 'danger'
            );
            return;
        }

        Equipe::where('tournoi_id', $this->tournoi_id)
            ->update(['poule_id' => null]);

        $this->poules = Poule::where('tournoi_id', $this->tournoi_id)
            ->with('equipes.ville')
            ->get();

        Flux::modal('modal-suppression-equipe-poule')->close();
        Flux::toast(
            heading: 'Succès',
            text: 'Poules vidées avec succès ! ✅',
            variant: 'success'
        );
    }

    // ─── Listener rafraîchissement ─────────────────────────────
    #[On('modification-effectue')]
    public function rafraichir()
    {
        if ($this->tournoi_id) {
            $this->updatedTournoiId();
        }
    }

    public function render()
    {
        return view('livewire.admin.poules.gestion-poules', [
            'nbrEquipeParPoule' => Tournoi::where('id', $this->tournoi_id)->value('max_equipe_poule') ?? '4',

        ]);
    }
}
