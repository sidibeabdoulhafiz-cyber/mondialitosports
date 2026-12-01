<?php

namespace App\Livewire\Carrieres;

use App\Models\Sportif;
use App\Services\StatistiquesCarriere;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Carrière publique d'un joueur : tous ses tournois, toutes ses équipes, ses buts, cartons et distinctions. */
#[Layout('layouts.public')]
class FicheJoueur extends Component
{
    public Sportif $sportif;

    public function mount(Sportif $sportif): void
    {
        abort_unless($sportif->joueurs()->whereHas('equipe.tournoi', fn ($t) => $t->publics())->exists(), 404);
        $this->sportif = $sportif;
    }

    public function render(StatistiquesCarriere $stats)
    {
        $nom = $this->sportif->nomComplet();
        Seo::page('Carrière de '.$nom.' sur Mondialito Sports : tournois, équipes, buts et distinctions.');

        return view('livewire.carrieres.fiche-joueur', ['c' => $stats->sportif($this->sportif)])->title($nom.' · Carrière | Mondialito Sports');
    }
}
