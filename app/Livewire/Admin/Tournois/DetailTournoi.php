<?php

namespace App\Livewire\Admin\Tournois;

use App\Models\Tournoi;
use Livewire\Component;

class DetailTournoi extends Component
{
    public Tournoi $tournoi;

    // Onglet actif
    public string $ongletActif = 'equipes';

    public function mount(Tournoi $tournoi): void
    {
        $this->tournoi = $tournoi;
    }

    public function changerOnglet(string $onglet): void
    {
        $this->ongletActif = $onglet;
    }

    public function render()
    {
        return view('livewire.admin.tournois.detail-tournoi', [

            'phases' => $this->tournoi->phases()
                ->withCount('poules')
                ->orderBy('ordre')
                ->get(),

            'equipes' => $this->tournoi->equipes()
                ->with(['ville', 'userPresident', 'poule'])
                ->orderBy('statut')
                ->get(),

            'fixtures' => $this->tournoi->fixtures()
                ->with([
                    'equipeDomicile',
                    'equipeExterieur',
                    'phase',
                    'poule',
                    'arbitre'
                ])
                ->orderBy('date_planifie')
                ->get(),

            'classements' => $this->tournoi->classements()
                ->with(['equipe', 'poule'])
                ->orderBy('poule_id')
                ->orderBy('rang')
                ->get()
                ->groupBy('poule_id'),
        ]);
    }
}
