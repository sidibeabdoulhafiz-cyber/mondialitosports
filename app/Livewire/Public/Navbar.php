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
            // Ce qui rapporte, mis en avant : billets en vente et vote ouvert du tournoi en cours
            'billetsEnVente' => \App\Support\AVendre::billets($actif),
            'voteOuvert' => \App\Support\AVendre::votes($actif),
        ]);
    }
}
