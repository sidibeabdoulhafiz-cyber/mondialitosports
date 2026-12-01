<?php

namespace App\Livewire\Tournoi;

use App\Models\Tournoi;
use App\Services\StatistiquesCarriere;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Statistiques du tournoi : buteurs, attaques, défenses, discipline et buts contre son camp. */
#[Layout('layouts.tournoi')]
class Statistiques extends Component
{
    public Tournoi $tournoi;

    public function mount(Tournoi $tournoi): void
    {
        abort_unless($tournoi->estPublic() || auth()->user()?->estAdmin(), 404);
        $this->tournoi = $tournoi;
    }

    public function render(StatistiquesCarriere $stats)
    {
        Seo::page('Statistiques du tournoi '.$this->tournoi->nom.' : meilleurs buteurs, attaques, défenses, discipline.');

        return view('livewire.tournoi.statistiques', ['s' => $stats->tournoi($this->tournoi)])
            ->title('Statistiques | '.$this->tournoi->nom)->layoutData(['tournoi' => $this->tournoi]);
    }
}
