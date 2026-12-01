<?php

namespace App\Livewire\Carrieres;

use App\Models\Club;
use App\Services\StatistiquesCarriere;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Bilan d'une équipe sur toutes ses participations : matchs, victoires, buts, titres, buteurs, présidents, entraîneurs. */
#[Layout('layouts.public')]
class FicheClub extends Component
{
    public Club $club;

    public function mount(Club $club): void
    {
        abort_unless($club->equipes()->whereHas('tournoi', fn ($t) => $t->publics())->exists(), 404);
        $this->club = $club;
    }

    public function render(StatistiquesCarriere $stats)
    {
        $equipes = $this->club->equipes()->with(['userPresident:id,name', 'entraineur'])->get();
        $bilan = $stats->bilanEquipes($equipes);
        Seo::page('Bilan de '.$this->club->nom.' dans les tournois Mondialito Sports.');

        return view('livewire.carrieres.fiche-club', [
            'bilan' => $bilan, 'totaux' => $stats->totaux($bilan),
            'buteurs' => $stats->buteurs($bilan->pluck('equipe.id')),
            'csc' => $stats->butsContreSonCamp($bilan->pluck('equipe.id')),
        ])->title($this->club->nom.' · Bilan | Mondialito Sports');
    }
}
