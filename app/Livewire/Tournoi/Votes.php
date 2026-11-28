<?php

namespace App\Livewire\Tournoi;

use App\Concerns\EspaceTournoi;
use App\Models\Tournoi;
use App\Models\Vote;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Votes et distinctions de ce tournoi. */
#[Layout('layouts.tournoi')]
class Votes extends Component
{
    use EspaceTournoi;

    public function mount(Tournoi $tournoi): void
    {
        $this->ouvrirTournoi($tournoi);
    }

    public function render()
    {
        Seo::page('Votes et distinctions de '.$this->tournoi->nom.' : meilleur joueur, meilleur buteur, fair-play…');

        return view('livewire.tournoi.votes', [
            'votes' => Vote::publies()->where('tournoi_id', $this->tournoi->id)->withCount('candidats')->latest('id')->get(),
        ])->title('Votes — '.$this->tournoi->nom)->layoutData(['tournoi' => $this->tournoi]);
    }
}
