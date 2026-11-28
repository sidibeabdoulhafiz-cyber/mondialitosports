<?php

namespace App\Livewire\Admin\Classements;

use App\Models\Poule;
use App\Models\Tournoi;
use Livewire\Component;

class ListeClassements extends Component
{
    public $tournoi_id = '';
    public $tournois = [];

    public function mount()
    {
        $this->tournois = Tournoi::all();
        $tournoiActif =Tournoi::where('statut', 'en_cours')->first();
        $this->tournoi_id = $tournoiActif ? $tournoiActif->id : null;
    }

    public function updatedTournoiId()
    {
        //je viens
    }

    public function render()
    {
        $poules = Poule::when($this->tournoi_id, fn($q) => $q->where('tournoi_id', $this->tournoi_id))
            ->with([
                'classements.equipe.ville',
                'equipes',
            ])
            ->get();

        return view('livewire.admin.classements.liste-classements', compact('poules'));
    }
}
