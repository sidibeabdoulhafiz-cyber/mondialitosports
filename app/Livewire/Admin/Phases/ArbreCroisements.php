<?php

namespace App\Livewire\Admin\Phases;

use Livewire\Component;
use App\Models\Tournoi;
use App\Models\Croisement;

class ArbreCroisements extends Component
{
    public $tournoiId = null;
    public $croisements;
    public $tournois;

    public function mount()
    {
        $this->croisements = collect();

        $tournoiActif = Tournoi::where('statut', 'en_cours')->first();

        $this->tournoiId = $tournoiActif?->id;

        $this->tournois = Tournoi::all();

        $this->chargerCroisements();
    }

    public function updatedTournoiId()
    {
        $this->chargerCroisements();
    }

    public function chargerCroisements()
    {
        if (!$this->tournoiId) {
            $this->croisements = collect();
            return;
        }

        $this->croisements = Croisement::where(
            'tournoi_id',
            $this->tournoiId
        )
        ->with(['equipe1', 'equipe2'])
        ->get();
    }

    public function render()
    {
        return view('livewire.admin.phases.arbre-croisements');
    }
}