<?php

namespace App\Livewire\Tournoi;

use App\Models\Tournoi;
use Livewire\Component;

class Navbar extends Component
{
    public ?Tournoi $tournoiActif = null;

    public function mount(?Tournoi $tournoi = null): void
    {
        $this->tournoiActif = $tournoi ?? Tournoi::actif();
    }

    public function render()
    {
        $id = $this->tournoiActif?->id;

        return view('livewire.tournoi.navbar', [
            // Onglets supplémentaires, seulement s'il y a du contenu pour ce tournoi
            'aBillets' => $id && \App\Support\AVendre::offres($this->tournoiActif)->isNotEmpty(),
            'aVotes' => $id && \App\Models\Vote::publies()->where('tournoi_id', $id)->exists(),
            'billetsEnVente' => \App\Support\AVendre::billets($this->tournoiActif),
            'voteOuvert' => \App\Support\AVendre::votes($this->tournoiActif),
            'aLicences' => $id && ($this->tournoiActif?->prix_licence > 0 || \App\Models\Licence::where('tournoi_id', $id)->exists()),
        ]);
    }
}
