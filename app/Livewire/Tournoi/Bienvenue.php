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
        // Tournoi mis en avant : celui en cours, sinon le plus récent ouvert ou terminé.
        $tournoi = Tournoi::whereIn('statut', ['en_cours', 'ouvert', 'termine'])
            ->withCount('equipes')
            ->orderByRaw("case statut when 'en_cours' then 0 when 'ouvert' then 1 else 2 end")
            ->latest('date_debut')
            ->first();

        // Derniers résultats joués (max 5)
        $derniersResultats = Fixture::where('statut', 'termine')
            ->with(['equipeDomicile', 'equipeExterieur', 'phase', 'poule'])
            ->when($tournoi, fn ($q) => $q->where('tournoi_id', $tournoi->id))
            ->orderByDesc('date_reelle')
            ->limit(2)
            ->get();

        // Prochains matchs à venir (max 5)
        $prochainsMatchs = Fixture::where('statut', 'planifie')
            ->with(['equipeDomicile', 'equipeExterieur', 'phase', 'poule'])
            ->when($tournoi, fn ($q) => $q->where('tournoi_id', $tournoi->id))
            ->orderByRaw('date_planifie is null')->orderBy('date_planifie')
            ->limit(2)
            ->get();

        if ($tournoi) {
            \App\Support\Seo::page(
                $tournoi->description ?: 'Suivez le tournoi '.$tournoi->nom.' en direct : matchs, résultats, classements et phase finale.',
                $tournoi->photo_couverture ?: $tournoi->logo,
            );
            \App\Support\Seo::jsonLd(\App\Support\SeoTournoi::evenement($tournoi));
        }

        return view('livewire.tournoi.bienvenue', [
            'tournoi'           => $tournoi,
            'derniersResultats' => $derniersResultats,
            'prochainsMatchs'   => $prochainsMatchs,
        ])->title($tournoi ? $tournoi->nom.' — Tournoi Mondialito' : 'Tournoi Mondialito — Suivi en direct');
    }
}