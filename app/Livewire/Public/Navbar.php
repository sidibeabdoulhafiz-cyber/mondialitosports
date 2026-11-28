<?php

namespace App\Livewire\Public;

use App\Models\Fixture;
use App\Models\Tournoi;
use Livewire\Component;

class Navbar extends Component
{
    public function render()
    {
        return view('livewire.public.navbar', [
            // Affiche le point « en direct » sur le lien Tournoi quand un match se joue
            'tournoiActif' => $actif = Tournoi::actif(),
            'enDirect' => $actif && Fixture::where('tournoi_id', $actif->id)->where('statut', 'encours')->exists(),
        ]);
    }
}
