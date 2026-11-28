<?php

namespace App\Livewire\Admin\Equipe;

use App\Models\Equipe;
use App\Models\Fixture;
use Livewire\Component;

class DetailEquipe extends Component
{
    public Equipe $equipe;
    public $fixtures;

    public function mount(Equipe $equipe)
    {
        $this->equipe = $equipe->load([
            'joueurs.poste',
            'ville',
            'poule',
            'buts',
            'cartons',
            'licences',
        ]);

        // Tous les matchs (domicile + extérieur)
        $this->fixtures = Fixture::with(['equipeDomicile', 'equipeExterieur'])
            ->where('equipe_domicile_id', $equipe->id)
            ->orWhere('equipe_exterieur_id', $equipe->id)
            ->orderBy('date_planifie')
            ->get();
    }
    public function render()
    {
        return view('livewire.admin.equipe.detail-equipe');
    }
}
