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
        return view('livewire.tournoi.navbar');
    }
}
