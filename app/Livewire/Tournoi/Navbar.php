<?php

namespace App\Livewire\Tournoi;

use App\Models\Tournoi;
use Livewire\Component;

class Navbar extends Component
{
    public ?Tournoi $tournoiActif = null;

    public function mount(): void
    {
        // Tournoi mis en avant : celui en cours, sinon le plus récent ouvert ou terminé.
        $this->tournoiActif = Tournoi::whereIn('statut', ['en_cours', 'ouvert', 'termine'])
            ->orderByRaw("case statut when 'en_cours' then 0 when 'ouvert' then 1 else 2 end")
            ->latest('date_debut')
            ->first();
    }

    public function render()
    {
        return view('livewire.tournoi.navbar');
    }
}
