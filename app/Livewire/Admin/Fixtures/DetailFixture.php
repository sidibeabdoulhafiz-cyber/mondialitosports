<?php

namespace App\Livewire\Admin\Fixtures;

use App\Models\Fixture;
use Livewire\Component;

class DetailFixture extends Component
{
    public $fixture;

    public function ouvrirModalEdit($id)
    {
        $this->dispatch('ouvre-modal-edition', id: $id);
    }

    public function mount(Fixture $fixture)
    {
        $this->fixture = $fixture->load([
            'equipeDomicile.ville',
            'equipeExterieur.ville',
            'phase',
            'tournoi',
            'arbitre',
            'buts.joueur.equipe',
            'cartons.joueur.equipe',
        ]);
    }
    public function render()
    {
        return view('livewire.admin.fixtures.detail-fixture');
    }
}
