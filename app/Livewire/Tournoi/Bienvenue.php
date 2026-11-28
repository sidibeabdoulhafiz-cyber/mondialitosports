<?php

namespace App\Livewire\Tournoi;

use App\Models\{Tournoi, Fixture};
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.tournoi')]
#[Title('Bienvenue — Tournoi Mondialito')]
class Bienvenue extends Component
{
    public function render()
    {
        $tournoi = Tournoi::where('statut', 'en_cours')
            ->withCount('equipes')
            ->first();

        // Derniers résultats joués (max 5)
        $derniersResultats = Fixture::where('statut', 'termine')
            ->with(['equipeDomicile', 'equipeExterieur', 'poule.phase'])
            ->when($tournoi, fn($q) => $q->whereHas('poule.phase',
                fn($q2) => $q2->where('tournoi_id', $tournoi->id)
            ))
            ->orderByDesc('date_reelle')
            ->limit(2)
            ->get();

        // Prochains matchs à venir (max 5)
        $prochainsMatchs = Fixture::where('statut', ['planifie'])
            ->with(['equipeDomicile', 'equipeExterieur', 'poule.phase'])
            ->when($tournoi, fn($q) => $q->whereHas('poule.phase',
                fn($q2) => $q2->where('tournoi_id', $tournoi->id)
            ))
            ->orderBy('num_match')
            ->limit(2)
            ->get();

        return view('livewire.tournoi.bienvenue', [
            'tournoi'           => $tournoi,
            'derniersResultats' => $derniersResultats,
            'prochainsMatchs'   => $prochainsMatchs,
        ]);
    }
}