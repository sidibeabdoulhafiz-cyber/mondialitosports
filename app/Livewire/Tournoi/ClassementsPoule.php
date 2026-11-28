<?php

namespace App\Livewire\Tournoi;

use App\Models\Tournoi;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.tournoi')]
class ClassementsPoule extends Component
{
    public ?int $tournoiId = null;

    public function mount(Tournoi $tournoi): void
    {
        abort_unless($tournoi->estPublic() || auth()->user()?->estAdmin(), 404);
        $this->tournoiId = $tournoi->id;
    }

    public function render()
    {
        $tournoi = $this->tournoiId
            ? Tournoi::with([
                'poules' => fn ($q) => $q->orderBy('nom'),
                'poules.classements' => fn ($q) => $q->orderByDesc('points')->orderByDesc('difference_but')->orderByDesc('but_marque'),
                'poules.classements.equipe',
            ])->find($this->tournoiId)
            : null;

        Seo::page('Classements des poules du tournoi Mondialito, mis à jour après chaque match : points, buts marqués, différence de buts.');

        return view('livewire.tournoi.classements-poule', compact('tournoi'))
            ->title('Classements — '.$tournoi->nom)->layoutData(['tournoi' => $tournoi]);
    }
}
