<?php

namespace App\Livewire\Admin;

use App\Models\Actualite;
use App\Models\Equipe;
use App\Models\Fixture;
use App\Models\Paiement;
use App\Models\Tournoi;
use Livewire\Attributes\On;
use Livewire\Component;

class Dashboard extends Component
{
    public function demandeApprobation($id, $statut)
    {
        $this->dispatch('approbation-demande', id: $id, statut: $statut);
    }

    public function raaafraichir() {}
    
    #[On('modification-effectue')]
    public function render()
    {
        return view(
            'livewire.admin.dashboard',
            [
                'totalTournoisActifs' => Tournoi::whereIn('statut', ['en_cours', 'ouvert'])->count(),
                'totalEquipes' => Equipe::where('statut', 'approuve')->count(),
                'totalMatchs' => Fixture::count(),
                'totalPaiements' => Paiement::where('statut', 'confirme')->sum('prix'),
                'equipesEnAttente' => Equipe::where('statut', 'en_attente')
                    ->with(['tournoi', 'userPresident'])
                    ->latest()
                    ->take(5)
                    ->get(),
                'dernieresActualites' => Actualite::where('est_publie', true)->with('user')->latest('published_at')->take(5)->get(),
            ]
        );
    }
}
