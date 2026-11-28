<?php

namespace App\Livewire\Admin\Fixtures;

use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Tournoi;
use Flux\Flux;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class ListeFixtures extends Component
{
    use WithPagination;
    public $tournoi_id = '';
    public $statut = '';
    public $phase_id = '';
    public $poule_id = '';
    public $phaseSelectionnee = '';
    public $phases = [];
    public $tournois = [];

    public function mount()
    {
        $this->tournois = Tournoi::all();
        $tournoiActif = Tournoi::where('statut', 'en_cours')->first();
        $this->tournoi_id = $tournoiActif ? $tournoiActif->id : null;

        $this->phases = Phase::where('tournoi_id', $this->tournoi_id)->get();
        $matchEncours = Fixture::where('statut', 'encours')->count();
        //alerte match encours
        if ($matchEncours > 0) {
            Flux::toast(
                heading: 'ATTENTION',
                text: 'Match (s) encours oubliés ⚠️',
                variant: 'danger'
            );
        }
    }

    public function updatedTournoiId($value)
    {
        $this->phases = Phase::where('tournoi_id', $value)->get();
        $this->phase_id = '';  // reset phase quand tournoi change
        $this->resetPage();
        $this->phaseSelectionnee = '';
    }

    //changement de statut
    public function changerStatut(Fixture $fixture, $statut)
    {
        if ($statut !== $fixture->statut) {

            $fixture->changerStatut($statut);
            // 🔔 Message succès (Flux)
            Flux::toast(
                heading: 'Succès',
                text: 'Statut changé avec succès ✅',
                variant: 'success'
            );
        } else {
            // 🔔 Message attention (Flux)
            Flux::toast(
                heading: 'danger',
                text: 'Statut déjà actif ✅',
                variant: 'danger'
            );
        }
    }
    public function supprimer(Fixture $fixture)
    {
        $fixture->delete();
        // 🔔 Message succès (Flux)
        Flux::toast(
            heading: 'Succès',
            text: 'Match supprimé avec succès ✅',
            variant: 'success'
        );
    }

    public function voir($id)
    {
        $this->redirectRoute('admin.match.datail_match', ['match' => $id], navigate: true);
    }


    public function updatedPhaseId()
    {
        $this->resetPage();

        $this->phaseSelectionnee = Phase::with(['poules' => function ($q) {
            if ($this->poule_id) {
                $q->where('id', $this->poule_id);
            }
        }])
            ->where('tournoi_id', $this->tournoi_id)
            ->where('id', $this->phase_id)
            ->first();
    }


    public function ouvrirModal()
    {
        $this->dispatch('ouvre-modal-creation');
    }

    public function ouvrirModalEdit($id)
    {
        $this->dispatch('ouvre-modal-edition', id: $id);
    }

    public function updatedStatut()
    {
        $this->resetPage();
    }

    //acces a la feuille de match pour la saisie des scores des matchs
    public function saisirScore($id)
    {
        $this->redirectRoute('admin.match.feuille-match', ['id' => $id], navigate: true);
    }


    #[On('enregistrement-termine')]
    public function render()
    {
        $fixtures = Fixture::with(['tournoi', 'equipeDomicile', 'equipeExterieur', 'arbitre', 'phase', 'poule'])
            ->when($this->tournoi_id, fn($query) => $query->where('tournoi_id', $this->tournoi_id))
            ->when($this->phase_id, fn($query) => $query->where('phase_id', $this->phase_id))
            ->when(
                $this->poule_id,
                fn($query) =>
                $query->whereHas('poule', fn($q) => $q->where('id', $this->poule_id))
            )
            ->when($this->statut, fn($query) => $query->where('statut', $this->statut))
            ->latest()
            ->paginate(10);

        return view('livewire.admin.fixtures.liste-fixtures', compact('fixtures'));
    }
}
