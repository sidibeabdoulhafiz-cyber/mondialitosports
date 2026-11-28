<?php

namespace App\Livewire\Tournoi;

use App\Models\Tournoi;
use Livewire\Component;

class Footer extends Component
{
    public ?Tournoi $tournoiActif = null;

    public function mount(): void
    {
        $this->tournoiActif = null; // le pied de page n'affiche plus de données du tournoi
    }

    public function render()
    {
        return view('livewire.tournoi.footer');
    }
}