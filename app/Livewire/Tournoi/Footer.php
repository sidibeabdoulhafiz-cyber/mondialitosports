<?php

namespace App\Livewire\Tournoi;

use App\Models\Tournoi;
use Livewire\Component;

class Footer extends Component
{
    public ?Tournoi $tournoi = null;

    public function mount(?Tournoi $tournoi = null): void
    {
        $this->tournoi = $tournoi;
    }

    public function render()
    {
        return view('livewire.tournoi.footer');
    }
}
