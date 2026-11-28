<?php

namespace App\Livewire\Tournoi;

use App\Models\Tournoi;
use Livewire\Component;

class Footer extends Component
{
    public ?Tournoi $tournoiActif = null;

    public function mount(): void
    {
        $this->tournoiActif = Tournoi::where('statut', 'en_cours')->first();
    }

    public function render()
    {
        return view('livewire.tournoi.footer');
    }
}