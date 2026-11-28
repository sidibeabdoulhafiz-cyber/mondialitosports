<?php

namespace App\Livewire\Public;

use App\Models\Fixture;
use Livewire\Component;

class Navbar extends Component
{
    public function render()
    {
        return view('livewire.public.navbar', [
            // Affiche le point « en direct » sur le lien Tournoi quand un match se joue
            'enDirect' => Fixture::where('statut', 'encours')->exists(),
        ]);
    }
}
