<?php

namespace App\Livewire\Compte;

use App\Models\Equipe;
use App\Services\EffectifService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Règles du tournoi pour le président, dans son espace : l'essentiel, les règles de l'effectif et le schéma complet. */
#[Layout('layouts.espace')]
class ReglesEquipe extends Component
{
    use Concerns\AccesEquipe;

    public Equipe $equipe;

    public function mount(Equipe $equipe, EffectifService $service): void
    {
        $this->equipe = $equipe;
        $this->garde(lecture: true);
    }

    public function render()
    {
        return view('livewire.compte.regles-equipe', [
            'tournoi' => $this->equipe->tournoi,
            'essentiel' => \App\Support\SchemaTournoi::essentiel($this->equipe->tournoi),
            'effectif' => EffectifService::regles($this->equipe),
        ])->title('Règles du tournoi | '.$this->equipe->nom);
    }
}
