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
        $this->tournois = Tournoi::orderByDesc('date_debut')->get();
        $this->tournoi_id = \App\Support\TournoiCourant::id();
        $this->phases = Phase::where('tournoi_id', $this->tournoi_id)->get();
        $this->statut = in_array(request()->query('statut'), ['planifie', 'encours', 'termine', 'reporte', 'annule'], true) ? request()->query('statut') : '';
    }

    public function updatedTournoiId($value)
    {
        \App\Support\TournoiCourant::definir((int) $value);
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

    public function filtrerStatut(string $statut): void
    {
        $this->statut = $statut;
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
            // Ordre de travail : en cours, puis à jouer (du plus proche), puis joués (du plus récent)
            ->orderByRaw("case statut when 'encours' then 0 when 'planifie' then 1 when 'reporte' then 2 else 3 end")
            ->orderByRaw("case when statut in ('planifie', 'reporte', 'encours') then date_planifie end asc")
            ->orderByDesc('date_planifie')
            ->paginate(20);

        $base = Fixture::when($this->tournoi_id, fn ($q) => $q->where('tournoi_id', $this->tournoi_id));
        $compteurs = (clone $base)->selectRaw('statut, count(*) as n')->groupBy('statut')->pluck('n', 'statut')->map(fn ($n) => (int) $n);
        $oublies = (clone $base)->whereIn('statut', ['planifie', 'encours'])->where('date_planifie', '<', now()->subHours(2))->count();

        return view('livewire.admin.fixtures.liste-fixtures', compact('fixtures', 'compteurs', 'oublies'));
    }
}
