<?php

namespace App\Livewire\Admin\Joueurs;

use App\Models\Joueur;
use Livewire\Component;


class DetailJoueur extends Component
{
    // Proprietés publiques
    public $joueurId;
    public $joueurConcerne;

    public function ouvrirModalEdit(int $joueurId)
    {
        $this->dispatch('open-modal-edit', id: $joueurId);
    }

    public function mount(Joueur $joueur)
    {
        $this->joueurId = $joueur->id;
        //recuperation du joueur avec ses stats
        $this->joueurConcerne = $joueur->load([
            'equipe.ville',
            'poste',
            'buts',
            'cartons',
            'licences',
            'buts.fixture.tournoi',   // ← pour savoir à quel tournoi appartient chaque but
            'cartons.fixture.tournoi', // ← idem
        ]);
    }



    public function render()
    {
        return view('livewire.admin.joueurs.detail-joueur');
    }
}
